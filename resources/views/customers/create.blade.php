@extends('layouts.app')
@section('title', 'إضافة عميل')

@section('content')
    <x-page-head title="إضافة عميل" sub="أدخل بيانات العميل الجديد.">
        <a href="{{ route('customers.index') }}" class="btn">← رجوع للعملاء</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            @if ($errors->any())
                <div class="alert alert-danger" style="margin-bottom:15px;">
                    <ul style="margin:0; padding-right:20px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="field">
                <label>الاسم بالكامل</label>
                <input type="text" name="name" required>
            </div>

            <div class="frow">
                <div class="field">
                    <label>الهاتف</label>
                    <input type="text" name="phone" required>
                </div>
                <div class="field">
                    <label>البريد الإلكتروني (اختياري)</label>
                    <input type="email" name="email">
                </div>
            </div>

            <div class="field">
                <label>العنوان (اختياري)</label>
                <input type="text" name="address">
            </div>

            <div class="actions">
                <a href="{{ route('customers.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ العميل</button>
            </div>
        </form>
    </div>
@endsection
