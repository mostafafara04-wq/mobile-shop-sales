@extends('layouts.app')
@section('title', 'تعديل دفعة')

@section('content')
    <x-page-head title="تعديل دفعة" sub="عدل بيانات الدفع.">
        <a href="{{ route('supplier_payments.index') }}" class="btn">← رجوع للمدفوعات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('supplier_payments.update', $supplierPayment->id) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label>المورد</label>
                <select name="supplier_id" required>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}"
                            {{ $supplierPayment->supplier_id == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>الفاتورة</label>
                <select name="purchase_id">
                    <option value="">بدون</option>
                    @foreach ($purchases as $purchase)
                        <option value="{{ $purchase->id }}"
                            {{ $supplierPayment->purchase_id == $purchase->id ? 'selected' : '' }}>
                            فاتورة رقم {{ $purchase->id }} - {{ $purchase->total_amount }} ج.م
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>المبلغ</label>
                <input name="amount" type="number" step="0.01" min="0" value="{{ $supplierPayment->amount }}"
                    required>
            </div>

            <div class="field">
                <label>تاريخ الدفع</label>
                <input name="payment_date" type="date" value="{{ $supplierPayment->payment_date }}" required>
            </div>

            <div class="actions">
                <a href="{{ route('supplier_payments.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث الدفعة</button>
            </div>
        </form>
    </div>
@endsection
