@extends('layouts.app')
@section('title', 'تعديل مصروف')

@section('content')
    <x-page-head title="تعديل مصروف" sub="قم بتعديل بيانات المصروف.">
        <a href="{{ route('expenses.index') }}" class="btn">← رجوع للمصاريف</a>
    </x-page-head>

    <div class="card">
        <form method="POST" action="{{ route('expenses.update', $expense->id) }}">
            @csrf
            @method('PUT')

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
                <input type="text" name="category" value="{{ old('category', $expense->category) }}" required>
            </div>

            <div class="field">
                <label>الوصف (اختياري)</label>
                <input type="text" name="description" value="{{ old('description', $expense->description) }}">
            </div>

            <div class="frow">
                <div class="field">
                    <label>القيمة</label>
                    <input type="number" name="amount" step="0.01" value="{{ old('amount', $expense->amount) }}"
                        required>
                </div>
                <div class="field">
                    <label>التاريخ</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date) }}"
                        required>
                </div>
            </div>

            <div class="actions">
                <a href="{{ route('expenses.index') }}" class="btn">إلغاء</a>
                <button type="submit" class="btn pri">تحديث المصروف</button>
            </div>
        </form>
    </div>
@endsection
