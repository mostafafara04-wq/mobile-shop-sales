@extends('layouts.app')

@section('content')
    <div class="container">
        <h3>تفاصيل الدفعة</h3>

        <p><strong>العميل:</strong> {{ $payment->customer->name }}</p>
        <p><strong>الجهاز/الإصلاح:</strong> {{ $payment->repair->device }} - {{ $payment->repair->issue }}</p>
        <p><strong>المبلغ:</strong> {{ $payment->amount }}</p>
        <p><strong>تاريخ الدفع:</strong> {{ $payment->payment_date }}</p>
        <p><strong>ملاحظات:</strong> {{ $payment->notes }}</p>

        <a href="{{ route('payments.index') }}" class="btn btn-secondary">رجوع للقائمة</a>
    </div>
@endsection
