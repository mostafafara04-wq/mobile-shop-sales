@extends('layouts.app')

@section('content')

<x-page-head title="لوحة التحكم" sub="أهلاً بعودتك — هذا وضع المحل اليوم." />

<div class="grid g4">
    <div class="card stat">
        <small>مبيعات اليوم</small>
        <b>{{ number_format($todaySales, 2) }} ج.م</b>
    </div>

    <div class="card stat">
        <small>مبيعات الشهر الحالي</small>
        <b>{{ number_format($monthSales, 2) }} ج.م</b>
    </div>

    <div class="card stat">
        <small>فواتير اليوم</small>
        <b>{{ $todayInvoices }}</b>
    </div>

    <div class="card stat">
        <small>مخزون منخفض</small>
        <b>{{ $lowStockCount }} صنف</b>
        <span class="trend dn">الكمية 3 أو أقل</span>
    </div>
</div>

<div class="grid g32">

    <div class="card">
        <h3>المبيعات — آخر 7 أيام <span class="badge b-mute">ج.م</span></h3>
        <div style="height: 280px; position: relative;">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    <div class="card">
        <h3>مخزون منخفض</h3>

        @forelse($lowStockProducts as $product)
            <div class="low">
                <div>
                    {{ $product->name }}
                    <small style="display:block;color:var(--mute)">
                        {{ $product->code }}
                    </small>
                </div>

                <span class="badge b-bad">
                    متبقي {{ $product->stock }}
                </span>
            </div>
        @empty
            <p>لا توجد منتجات منخفضة المخزون حاليًا.</p>
        @endforelse
    </div>

</div>

<div class="grid g2">
    <div class="card">
        <h3>
            أحدث المبيعات
            <a href="{{ route('sales.index') }}" class="btn sm">بيع جديد</a>
        </h3>

        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>الرقم</th>
                        <th>العميل</th>
                        <th>الإجمالي</th>
                        <th>الدفع</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($latestSales as $sale)
                        <tr>
                            <td>#{{ $sale->id }}</td>
                            <td>{{ $sale->customer?->name ?? 'عميل عابر' }}</td>
                            <td>{{ number_format($sale->total, 2) }} ج.م</td>
                            <td>{{ $sale->payment_method }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;">
                                لا توجد مبيعات حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('salesChart');

        if (!canvas || typeof Chart === 'undefined') return;

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'المبيعات',
                    data: @json($chartValues),
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });
</script>
@endpush
