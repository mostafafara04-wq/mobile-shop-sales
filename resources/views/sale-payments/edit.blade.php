@extends('layouts.app')
@section('title', 'تعديل دفعة')

@section('content')
    @php
        $selectedCustomerId = old('customer_id', $payment->sale->customer_id);
        $selectedSaleId = old('sale_id', $payment->sale_id);

        $selectedSale = $sales->firstWhere('id', $selectedSaleId) ?? $payment->sale;

        $availableAmount = (float) $selectedSale->remaining_amount;

        // إضافة مبلغ الدفعة الحالية لأنها محسوبة بالفعل ضمن المدفوعات
        if ((int) $selectedSale->id === (int) $payment->sale_id) {
            $availableAmount += (float) $payment->amount;
        }
    @endphp

    <x-page-head title="تعديل دفعة" sub="تحديث بيانات الدفعة الحالية.">
        <a href="{{ route('sale-payments.index') }}" class="btn">← رجوع للمدفوعات</a>
    </x-page-head>

    <div class="card">
        <form action="{{ route('sale-payments.update', $payment->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="field">
                <label>العميل</label>

                <select name="customer_id" id="customer_id" class="form-control" required>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" {{ $selectedCustomerId == $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>

                @error('customer_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="field">
                <label>فاتورة المبيعات</label>

                <select name="sale_id" id="sale_id" class="form-control" required>
                    <option value="{{ $selectedSale->id }}" selected>
                        فاتورة رقم #{{ $selectedSale->id }}
                        - الإجمالي: {{ number_format($selectedSale->total, 2) }}
                        - المتاح: {{ number_format($availableAmount, 2) }}
                    </option>
                </select>

                @error('sale_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror

                <small id="remaining_info" style="display:block; margin-top:6px;">
                    المبلغ المتاح على الفاتورة:
                    {{ number_format($availableAmount, 2) }}
                </small>
            </div>

            <div class="frow">
                <div class="field">
                    <label>المبلغ</label>

                    <input type="number" step="0.01" min="0.01" name="amount" id="amount"
                        value="{{ old('amount', $payment->amount) }}" max="{{ $availableAmount }}" required>

                    @error('amount')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label>تاريخ الدفع</label>

                    <input type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date) }}">

                    @error('payment_date')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="field">
                <label>ملاحظات</label>

                <textarea name="notes">{{ old('notes', $payment->notes) }}</textarea>

                @error('notes')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="actions">
                <a href="{{ route('sale-payments.index') }}" class="btn">إلغاء</a>

                <button type="submit" class="btn pri">
                    تحديث الدفعة
                </button>
            </div>
        </form>
    </div>

    <style>
        .select2-container {
            width: 100% !important;
        }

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

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: var(--text) !important;
            line-height: 42px !important;
            padding-right: 10px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
        }

        .select2-container--default .select2-dropdown {
            background-color: var(--panel2) !important;
            border: 1px solid var(--line) !important;
            border-radius: 8px !important;
        }

        .select2-container--default .select2-results__option {
            color: var(--text) !important;
            padding: 8px !important;
            cursor: pointer !important;
        }

        .select2-container--default .select2-results__option--highlighted {
            background-color: var(--pri) !important;
            color: #fff !important;
        }
    </style>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {

            const paymentId = @json($payment->id);
            const customerSelect = $('#customer_id');
            const saleSelect = $('#sale_id');
            const amountInput = $('#amount');
            const remainingInfo = $('#remaining_info');

            // تهيئة قائمة العملاء
            customerSelect.select2({
                placeholder: 'اختر العميل',
                width: '100%'
            });

            // تهيئة قائمة الفواتير
            function initializeSales(customerId) {

                if (saleSelect.hasClass('select2-hidden-accessible')) {
                    saleSelect.select2('destroy');
                }

                saleSelect.empty();

                amountInput.val('').removeAttr('max');
                remainingInfo.hide().text('');

                if (!customerId) {
                    saleSelect.prop('disabled', true);
                    return;
                }

                saleSelect.prop('disabled', false);

                saleSelect.select2({
                    placeholder: 'اختر فاتورة عليها مبلغ متبقي',
                    width: '100%',
                    allowClear: true,

                    ajax: {
                        url: `/sale-payments/customer-sales/${customerId}?payment_id=${paymentId}`,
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
            customerSelect.on('change', function() {
                initializeSales($(this).val());
            });

            // عند اختيار فاتورة
            saleSelect.on('select2:select', function(e) {
                const sale = e.params.data;
                const remaining = parseFloat(sale.remaining_amount);

                amountInput.val('').attr('max', remaining);

                remainingInfo
                    .text('المبلغ المتاح على الفاتورة: ' + remaining.toFixed(2))
                    .show();
            });

            // عند إلغاء اختيار الفاتورة
            saleSelect.on('select2:clear', function() {
                amountInput.val('').removeAttr('max');
                remainingInfo.hide().text('');
            });

            // التحقق قبل إرسال النموذج
            $('form').on('submit', function(e) {

                const amount = parseFloat(amountInput.val());
                const maxAmount = parseFloat(amountInput.attr('max'));

                if (!saleSelect.val()) {
                    e.preventDefault();
                    alert('من فضلك اختر فاتورة المبيعات.');
                    return;
                }

                if (isNaN(amount) || amount <= 0) {
                    e.preventDefault();
                    alert('من فضلك أدخل مبلغ صحيح.');
                    return;
                }

                if (!isNaN(maxAmount) && amount > maxAmount) {
                    e.preventDefault();
                    alert('المبلغ أكبر من المبلغ المتاح على الفاتورة.');
                }
            });

        });
    </script>
@endpush
