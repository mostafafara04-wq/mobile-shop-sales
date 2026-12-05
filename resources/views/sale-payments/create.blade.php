@extends('layouts.app')
@section('title', 'إضافة دفعة')

@section('content')
    <x-page-head title="إضافة دفعة" sub="تسجيل دفعة جديدة مرتبطة بعميل وفاتورة مبيعات.">
        <a href="{{ route('sale-payments.index') }}" class="btn">← رجوع للمدفوعات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('sale-payments.store') }}">
            @csrf

            <div class="field">
                <label>اختر العميل</label>
                <select id="customer_id" name="customer_id" class="form-control" required></select>
                @error('customer_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="field">
                <label>اختر فاتورة المبيعات</label>
                <select id="sale_id" name="sale_id" class="form-control" disabled required></select>
                @error('sale_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
                <small id="remaining_info" style="display:none; margin-top: 6px;"></small>
            </div>

            <div class="frow">
                <div class="field">
                    <label>المبلغ</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        name="amount"
                        id="amount"
                        required
                        placeholder="أدخل المبلغ"
                    >
                    @error('amount')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label>تاريخ الدفع</label>
                    <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}">
                    @error('payment_date')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="field">
                <label>ملاحظات</label>
                <textarea name="notes">{{ old('notes') }}</textarea>
                @error('notes')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="actions">
                <a href="{{ route('sale-payments.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ الدفعة</button>
            </div>
        </form>
    </div>

    <style>
        /* الحاوية الأساسية */
        .select2-container {
            width: 100% !important;
        }

        /* الصندوق الأساسي للـ select */
        .select2-container--default .select2-selection--single {
            background-color: var(--panel2) !important;
            border: 1px solid var(--line) !important;
            border-radius: 8px !important;
            height: 42px !important;
            display: flex !important;
            align-items: center !important;
            color: var(--text) !important;
            font-family: inherit !important;
        }

        /* النص داخل الصندوق */
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: var(--text) !important;
            line-height: 42px !important;
            padding-right: 10px !important;
        }

        /* السهم */
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
        }

        /* القائمة المنسدلة */
        .select2-container--default .select2-dropdown {
            background-color: var(--panel2) !important;
            border: 1px solid var(--line) !important;
            border-radius: 8px !important;
        }

        /* العناصر داخل القائمة */
        .select2-container--default .select2-results__option {
            color: var(--text) !important;
            padding: 8px !important;
            cursor: pointer !important;
        }

        /* العنصر المختار أو hover */
        .select2-container--default .select2-results__option--highlighted {
            background-color: var(--pri) !important;
            color: #fff !important;
        }
    </style>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {

            // اختيار العميل
            $('#customer_id').select2({
                placeholder: 'اختر العميل',
                width: '100%',
                allowClear: true,
                ajax: {
                    url: '/api/customers',
                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        return {
                            results: data.map(c => ({
                                id: c.id,
                                text: c.name
                            }))
                        };
                    }
                }
            });

            // تهيئة قائمة الفواتير
            function initializeSales(customerId) {
                let saleSelect = $('#sale_id');

                // مسح الاختيار القديم
                saleSelect.val(null).empty();
                $('#amount').val('').removeAttr('max');
                $('#remaining_info').hide().text('');

                // لو مفيش عميل، نقفل قائمة الفواتير
                if (!customerId) {
                    saleSelect.prop('disabled', true);
                    return;
                }

                saleSelect.prop('disabled', false);

                // تهيئة Select2 للفواتير الخاصة بالعميل
                saleSelect.select2({
                    placeholder: 'اختر فاتورة عليها مبلغ متبقي',
                    width: '100%',
                    allowClear: true,
                    ajax: {
                        url: `/sale-payments/customer-sales/${customerId}`,
                        dataType: 'json',
                        delay: 250,
                        processResults: function(data) {
                            return {
                                results: data.map(sale => ({
                                    id: sale.id,
                                    text: sale.text,
                                    remaining_amount: sale.remaining_amount
                                }))
                            };
                        }
                    }
                });
            }

            // عند تغيير العميل
            $('#customer_id').on('change', function() {
                let customerId = $(this).val();

                // تدمير Select2 القديم قبل إعادة تهيئته
                if ($('#sale_id').hasClass('select2-hidden-accessible')) {
                    $('#sale_id').select2('destroy');
                }

                initializeSales(customerId);
            });

            // عند اختيار فاتورة
            $('#sale_id').on('select2:select', function(e) {
                let sale = e.params.data;
                let remaining = parseFloat(sale.remaining_amount);

                // تحديد أقصى مبلغ يمكن دفعه
                $('#amount')
                    .attr('max', remaining)
                    .val('');

                $('#remaining_info')
                    .text('المبلغ المتبقي على الفاتورة: ' + remaining.toFixed(2))
                    .show();
            });

            // عند إلغاء اختيار الفاتورة
            $('#sale_id').on('select2:clear', function() {
                $('#amount').val('').removeAttr('max');
                $('#remaining_info').hide().text('');
            });

            // منع إدخال مبلغ أكبر من المتبقي
            $('form').on('submit', function(e) {
                let amount = parseFloat($('#amount').val());
                let maxAmount = parseFloat($('#amount').attr('max'));

                if (!$('#sale_id').val()) {
                    e.preventDefault();
                    alert('من فضلك اختر فاتورة المبيعات.');
                    return;
                }

                if (amount <= 0 || isNaN(amount)) {
                    e.preventDefault();
                    alert('من فضلك أدخل مبلغ صحيح.');
                    return;
                }

                if (!isNaN(maxAmount) && amount > maxAmount) {
                    e.preventDefault();
                    alert('المبلغ أكبر من المبلغ المتبقي على الفاتورة.');
                }
            });

        });
    </script>
@endpush
