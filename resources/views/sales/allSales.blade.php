@extends('layouts.app')
@section('title', 'سجل المبيعات')

@section('content')
    <x-page-head title="سجل المبيعات" sub="عرض جميع عمليات البيع السابقة." />

    <div class="card">
        <table class="sales-table" style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th>رقم العملية</th>
                    <th>العميل</th>
                    <th>التاريخ</th>
                    <th>طريقة الدفع</th>
                    <th>الإجمالي</th>
                    <th>المدفوع (له)</th>
                    <th>المتبقي عليه</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @foreach ($sales as $sale)
                    <tr>
                        <td>{{ $sale->id }}</td>

                        <td>{{ $sale->customer->name ?? '—' }}</td>

                        <td>{{ $sale->created_at->format('Y-m-d H:i') }}</td>

                        <td>{{ $sale->payment_method }}</td>

                        <td>{{ number_format($sale->total, 2) }} ج.م</td>

                        <td style="color:#16a34a;font-weight:bold">
                            {{ number_format($sale->paid_amount ?? $sale->total, 2) }} ج.م
                        </td>

                        <td style="color:{{ ($sale->remaining_amount ?? 0) > 0 ? '#dc2626' : '#16a34a' }};font-weight:bold">
                            {{ number_format($sale->remaining_amount ?? 0, 2) }} ج.م
                        </td>

                        <td>
                            <button type="button" class="toggle-details btn sec" data-id="{{ $sale->id }}">
                                ⬇ عرض التفاصيل
                            </button>
                        </td>
                    </tr>

                    <tr class="details-row" id="details-{{ $sale->id }}" style="display:none;background:var(--panel2)">
                        <td colspan="8">
                            <table style="width:100%;border-collapse:collapse">
                                <thead>
                                    <tr>
                                        <th>المنتج</th>
                                        <th>الكمية</th>
                                        <th>السعر</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($sale->items as $item)
                                        <tr>
                                            <td>{{ $item->product->name }}</td>

                                            <td>{{ $item->quantity }}</td>

                                            <td>{{ number_format($item->price, 2) }} ج.م</td>

                                            <td>
                                                {{ number_format($item->quantity * $item->price, 2) }} ج.م
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('click', e => {
            const btn = e.target.closest('.toggle-details');

            if (btn) {
                const id = btn.dataset.id;
                const row = document.getElementById('details-' + id);

                row.style.display =
                    row.style.display === 'none' ? '' : 'none';
            }
        });
    </script>
@endpush
