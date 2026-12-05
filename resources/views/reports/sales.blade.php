@extends('layouts.app')

@section('title', 'تقرير المبيعات')

@section('content')

<x-page-head title="تقرير المبيعات" sub="عرض المبيعات حسب الفترة">
    <a href="{{ route('reports.index') }}" class="btn">
        ← رجوع للتقارير
    </a>
</x-page-head>

<div class="card mb-3">

    <form method="GET" action="{{ route('reports.sales') }}" class="frow">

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
                <option value="20" {{ request('per_page',20) == 20 ? 'selected' : '' }}>
                    20
                </option>

                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>
                    50
                </option>

                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>
                    100
                </option>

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

@include('reports.export-buttons', ['reportKey' => 'sales'])

<div class="card">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h4>
            إجمالي المبيعات:
            <span class="text-success">
                {{ number_format($total, 2) }} ج.م
            </span>
        </h4>

        <small>
            عدد النتائج:

            @if(method_exists($sales,'total'))
                {{ $sales->total() }}
            @else
                {{ $sales->count() }}
            @endif

        </small>

    </div>

    <table class="table">

        <thead>
            <tr>
                <th>التاريخ</th>
                <th>العميل</th>
                <th>الإجمالي</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($sales as $sale)

                <tr>
                    <td>{{ $sale->created_at }}</td>

                    <td>
                        {{ $sale->customer->name ?? '-' }}
                    </td>

                    <td>
                        {{ number_format($sale->total, 2) }} ج.م
                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="3" class="text-center">
                        لا توجد بيانات
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    @if(method_exists($sales,'links'))
        <div class="d-flex justify-content-center mt-3 no-print">
            {{ $sales->links() }}
        </div>
    @endif

</div>

@endsection
