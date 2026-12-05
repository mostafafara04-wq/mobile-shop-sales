@extends('layouts.app')
@section('title', 'إضافة مورد')

@section('content')
    <x-page-head title="إضافة مورد" sub="أدخل بيانات المورد الجديد.">
        <a href="{{ route('suppliers.index') }}" class="btn">← رجوع للموردين</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('suppliers.store') }}">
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
                <label>اسم المورد</label>
                <input name="name" required>
            </div>

            <div class="field">
                <label>رقم التليفون</label>
                <input name="phone" type="number">
            </div>

            <div class="field">
                <label>العنوان</label>
                <input name="address">
            </div>

            <div class="actions">
                <a href="{{ route('suppliers.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ المورد</button>
            </div>
        </form>
    </div>
@endsection
