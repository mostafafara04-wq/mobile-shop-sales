@extends('layouts.app')
@section('title', 'تعديل المنتج')

@section('content')
<x-page-head title="تعديل المنتج" sub="قم بتحديث بيانات المنتج.">
    <a href="{{ route('products.index') }}" class="btn">← رجوع للمنتجات</a>
</x-page-head>

<div class="card">
    <form method="POST" action="{{ route('products.update', $product->id) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label>اسم المنتج</label>
            <input type="text" name="name" value="{{ $product->name }}" required>
        </div>

        <div class="frow">
            <div class="field">
                <label>الفئة</label>
                <select name="category" required>
                    <option value="الشواحن" @selected($product->category == 'الشواحن')>الشواحن</option>
                    <option value="الكابلات" @selected($product->category == 'الكابلات')>الكابلات</option>
                    <option value="الجرابات" @selected($product->category == 'الجرابات')>الجرابات</option>
                    <option value="قطع الغيار" @selected($product->category == 'قطع الغيار')>قطع الغيار</option>
                </select>
            </div>
            <div class="field">
                <label>سعر البيع</label>
                <input type="number" name="price" min="0" value="{{ $product->price }}" required>
            </div>
        </div>

        <div class="field">
            <label>المخزون</label>
            <input type="number" name="stock" min="0" value="{{ $product->stock }}" required>
        </div>

        <div class="actions">
            <a href="{{ route('products.index') }}" class="btn">إلغاء</a>
            <button type="submit" class="btn pri">تحديث</button>
        </div>
    </form>
</div>
@endsection
