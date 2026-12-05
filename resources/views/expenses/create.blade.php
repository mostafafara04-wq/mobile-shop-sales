@extends('layouts.app')
@section('title', 'إضافة مصروف')

@section('content')
    <x-page-head title="إضافة مصروف" sub="أدخل بيانات المصروف الجديد.">
        <a href="{{ route('expenses.index') }}" class="btn">← رجوع للمصاريف</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('expenses.store') }}">
            @csrf

            {{-- عرض الأخطاء --}}
            @if ($errors->any())
                <div class="alert alert-danger mb-3" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="field">
                <label>نوع المصروف</label>
                <input type="text" name="category" value="{{ old('category') }}" required>
            </div>

            <div class="field">
                <label>الوصف (اختياري)</label>
                <input type="text" name="description" value="{{ old('description') }}">
            </div>

            <div class="frow">
                <div class="field">
                    <label>القيمة</label>
                    <input type="number" name="amount" step="0.01" value="{{ old('amount') }}" required>
                </div>
                <div class="field">
                    <label>التاريخ</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date') }}" required>
                </div>
            </div>

            <div class="actions">
                <a href="{{ route('expenses.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">حفظ المصروف</button>
            </div>
        </form>
    </div>
@endsection
