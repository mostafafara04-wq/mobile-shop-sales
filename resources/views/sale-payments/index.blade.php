@extends('layouts.app')
@section('title', 'مدفوعات المبيعات')

@section('content')
    <x-page-head title="مدفوعات المبيعات" sub="كل الدفعات المسجلة على فواتير المبيعات.">
        <a href="{{ route('sale-payments.create') }}" class="btn pri">+ إضافة دفعة</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('sale-payments.index') }}" id="searchForm">
                    <label for="search" class="form-label">🔍 بحث:</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control"
                        placeholder="ابحث عن دفعة...">
                </form>
            </div>

            <table id="payments-table">
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>رقم الفاتورة</th>
                        <th>المبلغ</th>
                        <th>تاريخ الدفع</th>
                        <th>ملاحظات</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <b>{{ $payment->sale?->customer?->name ?? 'غير محدد' }}</b>
                            </td>

                            <td>
                                #{{ $payment->sale_id }}
                            </td>

                            <td>{{ number_format($payment->amount, 2) }}</td>

                            <td>{{ $payment->payment_date ?? '—' }}</td>

                            <td>{{ $payment->notes ?? '—' }}</td>

                            <td>
                                <a href="{{ route('sale-payments.edit', $payment->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                          
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}

                    @empty
                        <tr>
                            <td colspan="6" class="text-center">لا توجد نتائج</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $payments->links() }}
        </div>
    </div>
@endsection
