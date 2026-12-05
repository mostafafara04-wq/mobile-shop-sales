@extends('layouts.app')
@section('title', 'إضافة فاتورة شراء')

@section('content')
    <x-page-head title="إضافة فاتورة شراء" sub="أدخل بيانات الفاتورة الجديدة.">
        <a href="{{ route('purchases.index') }}" class="btn">← رجوع للمشتريات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('purchases.store') }}" id="purchase-form">
            @csrf

            @if ($errors->any())
                <div class="field" role="alert">
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- المورد -->
            <div class="field">
                <label>المورد</label>
                <select id="supplier_id" name="supplier_id" class="form-control" required></select>
            </div>

            <!-- الإجمالي للعرض فقط؛ الخادم يعيد احتسابه من العناصر -->
            <div class="field">
                <label>إجمالي الفاتورة</label>
                <input id="total_amount" type="number" step="0.01" min="0" readonly>
            </div>

            <div id="items-error" class="field" role="alert" aria-live="polite" hidden>
                أضف عنصرًا واحدًا على الأقل إلى الفاتورة.
            </div>

            <!-- تاريخ الشراء -->
            <div class="field">
                <label>تاريخ الشراء</label>
                <input name="purchase_date" type="date" required>
            </div>

            <!-- المنتجات -->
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
                <tbody></tbody>
            </table>
            <button type="button" class="btn" id="add-item">+ إضافة منتج</button>

            <div class="actions mt-3">
                <a href="{{ route('purchases.index') }}" class="btn">إلغاء</a>
            <button type="submit" class="btn pri">حفظ الفاتورة</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let nextRowId = 0;
            // الموردين
            $('#supplier_id').select2({
                placeholder: 'اختر المورد',
                width: '100%',
                ajax: {
                    url: '{{ route('api.suppliers') }}',
                    dataType: 'json',
                    delay: 250,
                    data: params => ({
                        term: params.term
                    }),
                    processResults: data => ({
                        results: data
                    })
                }
            });

            // إضافة صف منتج جديد
            $('#add-item').on('click', function() {
                let rowId = nextRowId++;
                $('#items-table tbody').append(`
<tr>
    <td>
        <div class="field">
            <label>المنتج</label>
            <select name="items[${rowId}][product_id]" class="form-control product-select" required></select>
        </div>
    </td>
    <td>
        <div class="field">
            <label>الكمية</label>
                    <input type="number" name="items[${rowId}][quantity]" value="1" min="1" required class="form-control qty">
        </div>
    </td>
    <td>
        <div class="field">
            <label>سعر الوحدة</label>
                    <input type="number" name="items[${rowId}][unit_price]" step="0.01" min="0" required class="form-control price">
        </div>
    </td>
    <td>
        <div class="field">
            <label>الإجمالي</label>
            <div class="line-total">0 ج.م</div>
        </div>
    </td>
    <td>
        <button type="button" class="btn sm remove-row">🗑️</button>
    </td>
</tr>
`);
                $('#items-error').prop('hidden', true);

                // تهيئة Select2 للمنتجات
                $('.product-select').last().select2({
                    placeholder: 'اختر المنتج',
                    width: '100%',
                    ajax: {
                        url: '{{ route('api.products.purchase') }}',
                        dataType: 'json',
                        delay: 250,
                        data: params => ({
                            term: params.term
                        }),
                        processResults: data => ({
                            results: data
                        })
                    }
                });
            });

            // حذف صف
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                calculateInvoiceTotal();
                $('#items-error').prop('hidden', $('#items-table tbody tr').length > 0);
            });

            $('#purchase-form').on('submit', function(event) {
                const hasItems = $('#items-table tbody tr').length > 0;
                $('#items-error').prop('hidden', hasItems);
                if (!hasItems) {
                    event.preventDefault();
                }
            });

            // تحديث الإجمالي لكل صف + إجمالي الفاتورة
            $(document).on('input', '.qty, .price', function() {
                let row = $(this).closest('tr');
                let qty = parseFloat(row.find('.qty').val()) || 0;
                let price = parseFloat(row.find('.price').val()) || 0;
                let lineTotal = qty * price;
                row.find('.line-total').text(lineTotal.toFixed(2) + ' ج.م');

                calculateInvoiceTotal();
            });

            // دالة لحساب إجمالي الفاتورة كله
            function calculateInvoiceTotal() {
                let totalCents = 0;
                $('#items-table tbody tr').each(function() {
                    let qty = parseFloat($(this).find('.qty').val()) || 0;
                    let price = parseFloat($(this).find('.price').val()) || 0;
                    let lineCents = Math.round(price * 100) * qty;
                    totalCents += lineCents;
                    $(this).find('.line-total').text((lineCents / 100).toFixed(2) + ' ج.م');
                });
                $('#total_amount').val((totalCents / 100).toFixed(2));
            }
        });
    </script>
@endpush
