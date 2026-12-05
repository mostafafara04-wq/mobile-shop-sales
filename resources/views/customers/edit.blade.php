@extends('layouts.app')
@section('title', 'تعديل العميل')

@section('content')
    <x-page-head title="تعديل العميل" sub="قم بتحديث بيانات العميل.">
        <a href="{{ route('customers.index') }}" class="btn">← رجوع للعملاء</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('customers.update', $customer->id) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label>الاسم</label>
                <input type="text" name="name" value="{{ $customer->name }}" required>
            </div>

            <div class="frow">
                <div class="field">
                    <label>رقم الهاتف</label>
                    <input type="text" name="phone" value="{{ $customer->phone }}" required>
                </div>
                <div class="field">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ $customer->email }}">
                </div>
            </div>

            <div class="field">
                <label>العنوان</label>
                <input type="text" name="address" value="{{ $customer->address }}">
            </div>

            <div class="actions">
                <a href="{{ route('customers.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث</button>
            </div>
        </form>
    </div>
@endsection
