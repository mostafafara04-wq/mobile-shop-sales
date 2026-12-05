@extends('layouts.app')
@section('title', 'تفاصيل فاتورة شراء')

@section('content')
    <x-page-head title="فاتورة شراء رقم {{ $purchase->id }}" sub="تفاصيل الفاتورة والمنتجات المرتبطة بها">
        <a href="{{ route('purchases.index') }}" class="btn">← رجوع </a>
        <a href="{{ route('purchases.print', $purchase->id) }}" target="_blank" class="btn pri">🖨️ طباعة</a>
    </x-page-head>

    <!-- تفاصيل الفاتورة -->
    <div class="card mb-4">
        <h3>تفاصيل الفاتورة</h3>
        <div class="kv">
            <span>المورد:</span> <span>{{ $purchase->supplier->name }}</span>
            <span>إجمالي المبلغ:</span> <span>{{ $purchase->total_amount }} ج.م</span>
            <span>تاريخ الشراء:</span> <span>{{ $purchase->purchase_date }}</span>
            <span>ملاحظات:</span> <span>{{ $purchase->notes ?? '-' }}</span>
        </div>
    </div>

    <!-- المنتجات في الفاتورة -->
    <div class="card">
        <h3>المنتجات المشتراة</h3>
        <table>
            <thead>
                <tr>
                    <th>المنتج</th>
                    <th>الكود</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchase->items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->product->code }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $item->unit_price }} ج.م</td>
                        <td>{{ $item->line_total }} ج.م</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">لا توجد منتجات مسجلة في هذه الفاتورة</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
