@extends('layouts.app')
@section('title', 'إضافة دفعة')

@section('content')
    <x-page-head title="إضافة دفعة" sub="أدخل بيانات الدفع الجديدة.">
        <a href="{{ route('supplier_payments.index') }}" class="btn">← رجوع للمدفوعات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('supplier_payments.store') }}">
            @csrf

            <div class="field">
                <label>المورد</label>
                <select id="supplier_id" name="supplier_id" class="form-control" required></select>
            </div>

            <div class="field">
                <label>الفاتورة</label>
                <select id="purchase_id" name="purchase_id" class="form-control"></select>
            </div>

            <div class="field">
                <label>المبلغ</label>
                <input name="amount" type="number" step="0.01" min="0" required>
            </div>

            <div class="field">
                <label>تاريخ الدفع</label>
                <input name="payment_date" type="date" required>
            </div>

            <div class="actions">
                <a href="{{ route('supplier_payments.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ الدفعة</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')

    <script>
        $(document).ready(function() {
            // تحميل الموردين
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

            // لما تختار مورد، يجيب الفواتير الخاصة بيه
            $('#supplier_id').on('change', function() {
                let supplierId = $(this).val();

                $('#purchase_id').empty().trigger('change').select2({
                    placeholder: 'اختر الفاتورة',
                    width: '100%',
                    ajax: {
                        url: `/api/suppliers/${supplierId}/purchases`,
                        dataType: 'json',
                        delay: 250,
                        processResults: data => ({
                            results: data
                        })
                    }
                });
            });
        });
    </script>
@endpush
