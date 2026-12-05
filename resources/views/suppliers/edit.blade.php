@extends('layouts.app')
@section('title', 'تعديل مورد')

@section('content')
    <x-page-head title="تعديل مورد" sub="عدل بيانات المورد.">
        <a href="{{ route('suppliers.index') }}" class="btn">← رجوع للموردين</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('suppliers.update', $supplier->id) }}">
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
            @method('PUT')

            <div class="field">
                <label>اسم المورد</label>
                <input name="name" value="{{ $supplier->name }}" required>
            </div>

            <div class="field">
                <label>رقم التليفون</label>
                <input name="phone" type="number" value="{{ $supplier->phone }}">
            </div>

            <div class="field">
                <label>العنوان</label>
                <input name="address" value="{{ $supplier->address }}">
            </div>

            <div class="actions">
                <a href="{{ route('suppliers.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث المورد</button>
            </div>
        </form>
    </div>
@endsection
