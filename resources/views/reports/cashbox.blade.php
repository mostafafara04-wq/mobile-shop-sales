@extends('layouts.app')
@section('title', 'تقرير الخزنة')

@section('content')
    <x-page-head title="تقرير الخزنة" sub="ملخص حركة الأموال حسب الفترة المحددة.">
        <a href="{{ route('reports.index') }}" class="btn">← رجوع للتقارير</a>
    </x-page-head>

    <div class="card mb-3 no-print">
        <form method="GET" action="{{ route('reports.cashbox') }}" class="frow">
            <div class="field">
                <label for="from_date">من تاريخ</label>
                <input id="from_date" type="date" name="from_date" value="{{ $from }}">
            </div>
            <div class="field">
                <label for="to_date">إلى تاريخ</label>
                <input id="to_date" type="date" name="to_date" value="{{ $to }}">
            </div>
            <div class="actions">
                <button type="submit" class="btn pri">عرض التقرير</button>
            </div>
        </form>
    </div>

    @include('reports.export-buttons', ['reportKey' => 'cashbox'])

    <div class="card print-area">
        <h4>ملخص حركة الخزنة</h4>
        <table class="table">
            <tbody>

                <tr>
                    <th>المبيعات</th>
                    <td>{{ number_format($sales, 2) }} ج.م</td>
                </tr>
                <tr>
                    <th>المصاريف</th>
                    <td>{{ number_format($expenses, 2) }} ج.م</td>
                </tr>
                <tr>
                    <th>مدفوعات الموردين</th>
                    <td>{{ number_format($supplierPayments, 2) }} ج.م</td>
                </tr>
                <tr>
                    <th>الرصيد في الخزنة</th>
                    <td><strong>{{ number_format($balance, 2) }} ج.م</strong></td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection

@push('styles')
    <style>
        @media print {
            body * { visibility: hidden; }
            .print-area, .print-area * { visibility: visible; }
            .print-area { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
            table { border-collapse: collapse; width: 100%; }
            table th, table td { border: 1px solid #000; padding: 6px; text-align: center; }
        }
    </style>
@endpush
