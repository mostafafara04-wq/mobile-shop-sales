@extends('layouts.app')

@section('title', 'تقرير المصاريف')

@section('content')

    <x-page-head title="تقرير المصاريف" sub="عرض المصاريف حسب الفترة">
        <a href="{{ route('reports.index') }}" class="btn">
            ← رجوع للتقارير
        </a>
    </x-page-head>

    <div class="card mb-3">
        <form method="GET" action="{{ route('reports.expenses') }}" class="frow">

            <div class="field">
                <label>من تاريخ</label>
                <input type="date" name="from_date" value="{{ $from }}">
            </div>

            <div class="field">
                <label>إلى تاريخ</label>
                <input type="date" name="to_date" value="{{ $to }}">
            </div>

            <div class="field">
                <label>عدد الصفوف</label>
                <select name="per_page">
                    <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                    <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>
                        الكل
                    </option>
                </select>
            </div>

            <div class="actions">
                <button type="submit" class="btn pri">
                    عرض التقرير
                </button>
            </div>

        </form>
    </div>
    @include('reports.export-buttons', ['reportKey' => 'expenses'])

    <div class="card">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>
                إجمالي المصاريف:
                <span class="text-danger">
                    {{ number_format($total, 2) }} ج.م
                </span>
            </h4>

            <small>
                عدد النتائج:
                {{ count($expenses) }}
            </small>
        </div>

        <table class="table">

            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>النوع</th>
                    <th>الوصف</th>
                    <th>القيمة</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date }}</td>
                        <td>{{ $expense->category }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ number_format($expense->amount, 2) }} ج.م</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center">
                            لا توجد بيانات
                        </td>
                    </tr>
                @endforelse

            </tbody>

        </table>

        @if (method_exists($expenses, 'links'))
            <div class="mt-3">
                {{ $expenses->links() }}
            </div>
        @endif

    </div>

@endsection
