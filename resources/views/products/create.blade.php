@extends('layouts.app')
@section('title', 'إضافة منتج')

@section('content')
    <x-page-head title="إضافة منتج" sub="أدخل بيانات المنتج الجديد.">
        <a href="{{ route('products.index') }}" class="btn">← رجوع للمنتجات</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('products.store') }}">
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
                <label>اسم المنتج</label>
                <input name="name" required>
            </div>

            <div class="frow">
                <div class="field">
                    <label>الفئة</label>
                    <select name="category" required>
                        <option value="الشواحن">الشواحن</option>
                        <option value="الكابلات">الكابلات</option>
                        <option value="الجرابات">الجرابات</option>
                        <option value="قطع الغيار">قطع الغيار</option>
                    </select>
                </div>
                <div class="field">
                    <label>سعر البيع</label>
                    <input name="price" type="number" min="0" required>
                </div>
            </div>

            <div class="field">
                <label>الكمية الافتتاحية</label>
                <input name="stock" type="number" min="0" required>
            </div>

            <div class="actions">
                <a href="{{ route('products.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ المنتج</button>
            </div>
        </form>
    </div>
@endsection
