@extends('layouts.app')
@section('title', 'تعديل فاتورة شراء')

@section('content')
    <x-page-head title="تعديل فاتورة شراء" sub="عدل بيانات الفاتورة وعناصرها.">
        <a href="{{ route('purchases.index') }}" class="btn">← رجوع للمشتريات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('purchases.update', $purchase->id) }}" id="purchase-form">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="field" role="alert">
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="field">
                <label>المورد</label>
                <select name="supplier_id" required>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ $purchase->supplier_id == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>إجمالي الفاتورة</label>
                <input id="total_amount" type="number" step="0.01" min="0" value="{{ $purchase->total_amount }}" readonly>
            </div>

            <div class="field">
                <label>تاريخ الشراء</label>
                <input name="purchase_date" type="date" value="{{ $purchase->purchase_date }}" required>
            </div>

            <h4 style="margin-top:20px">المنتجات في الفاتورة</h4>
            <table id="items-table" class="table">
                <thead>
                    <tr>
                        <th>المنتج</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $index => $item)
                        <tr>
                            <td>
                                <div class="field">
                                    <label>المنتج</label>
                                    <select name="items[{{ $index }}][product_id]" class="form-control product-select" required>
                                        <option value="{{ $item->product_id }}" selected>
                                            {{ $item->product?->code }} - {{ $item->product?->name }}
                                        </option>
                                    </select>
                                </div>
                            </td>
                            <td>
                                <div class="field">
                                    <label>الكمية</label>
                                    <input type="number" name="items[{{ $index }}][quantity]" value="{{ $item->quantity }}" min="1" required class="form-control qty">
                                </div>
                            </td>
                            <td>
                                <div class="field">
                                    <label>سعر الوحدة</label>
                                    <input type="number" name="items[{{ $index }}][unit_price]" value="{{ $item->unit_price }}" step="0.01" min="0" required class="form-control price">
                                </div>
                            </td>
                            <td>
                                <div class="field">
                                    <label>الإجمالي</label>
                                    <div class="line-total">0 ج.م</div>
                                </div>
                            </td>
                            <td><button type="button" class="btn sm remove-row">🗑️</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div id="items-error" class="field" role="alert" aria-live="polite" hidden>
                يجب أن تحتوي الفاتورة على عنصر واحد على الأقل.
            </div>
            <button type="button" class="btn" id="add-item">+ إضافة منتج</button>

            <div class="actions">
                <a href="{{ route('purchases.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث الفاتورة</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let nextRowId = {{ $purchase->items->count() }};
            $('.product-select').each(function() {
                initializeProductSelect($(this));
            });
            calculateInvoiceTotal();

            function initializeProductSelect(select) {
                select.select2({
                    placeholder: 'اختر المنتج',
                    width: '100%',
                    ajax: {
                        url: '{{ route('api.products') }}',
                        dataType: 'json',
                        delay: 250,
                        data: params => ({ term: params.term }),
                        processResults: data => ({ results: data })
                    }
                });
            }

            $('#add-item').on('click', function() {
                const rowId = nextRowId++;
                const row = $(`
                    <tr>
                        <td><div class="field"><label>المنتج</label><select name="items[${rowId}][product_id]" class="form-control product-select" required></select></div></td>
                        <td><div class="field"><label>الكمية</label><input type="number" name="items[${rowId}][quantity]" value="1" min="1" required class="form-control qty"></div></td>
                        <td><div class="field"><label>سعر الوحدة</label><input type="number" name="items[${rowId}][unit_price]" value="0.00" step="0.01" min="0" required class="form-control price"></div></td>
                        <td><div class="field"><label>الإجمالي</label><div class="line-total">0.00 ج.م</div></div></td>
                        <td><button type="button" class="btn sm remove-row">🗑️</button></td>
                    </tr>
                `);
                $('#items-table tbody').append(row);
                initializeProductSelect(row.find('.product-select'));
                $('#items-error').prop('hidden', true);
                calculateInvoiceTotal();
            });

            $(document).on('click', '.remove-row', function() {
                if ($('#items-table tbody tr').length <= 1) {
                    $('#items-error').text('يجب أن تحتوي الفاتورة على عنصر واحد على الأقل.').prop('hidden', false);
                    return;
                }
                $(this).closest('tr').remove();
                calculateInvoiceTotal();
            });

            $(document).on('input change', '.qty, .price', calculateInvoiceTotal);

            $('#purchase-form').on('submit', function(event) {
                const hasItems = $('#items-table tbody tr').length > 0;
                $('#items-error').prop('hidden', hasItems);
                if (!hasItems) event.preventDefault();
            });

            function calculateInvoiceTotal() {
                let totalCents = 0;
                $('#items-table tbody tr').each(function() {
                    const quantity = parseInt($(this).find('.qty').val(), 10) || 0;
                    const price = parseFloat($(this).find('.price').val()) || 0;
                    const lineCents = Math.round(price * 100) * quantity;
                    totalCents += lineCents;
                    $(this).find('.line-total').text((lineCents / 100).toFixed(2) + ' ج.م');
                });
                $('#total_amount').val((totalCents / 100).toFixed(2));
            }
        });
    </script>
@endpush
