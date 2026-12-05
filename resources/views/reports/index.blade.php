@extends('layouts.app')
@section('title', 'التقارير')

@section('content')
    <x-page-head title="التقارير" sub="اختر نوع التقرير لعرضه">
        <a href="{{ route('dashboard') }}" class="btn">← رجوع للوحة التحكم</a>
    </x-page-head>

    <div class="card">
        <form method="GET" action="{{ route('reports.show') }}">
            <div class="field">
                <label>اختر التقرير</label>
                <select name="report_type" class="form-control" required>
                    <option value="">-- اختر تقرير --</option>
                    <option value="expenses">تقرير المصاريف</option>
                    <option value="sales">تقرير المبيعات</option>
                    <option value="purchases">تقرير المشتريات</option>
                    <option value="supplier_payments">تقرير مدفوعات الموردين</option>
                    <option value="cashbox">تقرير الخزنة</option>
                    <option value="low_stock">تقرير النواقص</option>
                </select>
                @error('report_type')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="actions mt-3">
                <button type="submit" class="btn pri">عرض التقرير</button>
            </div>
        </form>
    </div>
@endsection
