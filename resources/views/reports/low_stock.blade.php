@extends('layouts.app')

@section('title', 'تقرير النواقص')

@section('content')
    <x-page-head title="تقرير النواقص" sub="المنتجات التي وصلت كميتها إلى 3 أو أقل">
        <a href="{{ route('reports.index') }}" class="btn">← رجوع للتقارير</a>
    </x-page-head>

    @include('reports.export-buttons', ['reportKey' => 'low-stock'])

    <div class="card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>المنتجات منخفضة المخزون</h4>
            <small>عدد النتائج: {{ $products->total() }}</small>
        </div>

        <table class="table">
            <thead>
                <tr>
                    @if ($hasCode)
                        <th>كود المنتج</th>
                    @endif
                    <th>اسم المنتج</th>
                    <th>الكمية الحالية</th>
                    <th>السعر</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        @if ($hasCode)
                            <td>{{ $product->code }}</td>
                        @endif
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->stock }}</td>
                        <td>{{ number_format($product->price, 2) }} ج.م</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $hasCode ? 4 : 3 }}" class="text-center">
                            لا توجد نواقص حاليًا.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="d-flex justify-content-center mt-3 no-print">
            {{ $products->links() }}
        </div>
    </div>
@endsection
