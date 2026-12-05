<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>طباعة فاتورة شراء رقم {{ $purchase->id }}</title>
    <style>
        body {
            font-family: "Tahoma", sans-serif;
            direction: rtl;
            background: #fff;
            color: #000;
            margin: 20px;
        }
        h2, h3 {
            margin: 0 0 10px;
        }
        .invoice-header {
            margin-bottom: 20px;
        }
        .kv span {
            display: inline-block;
            margin: 5px 15px 5px 0;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th, table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }
        table th {
            background: #f0f0f0;
        }
        .total {
            margin-top: 20px;
            text-align: left;
            font-size: 18px;
            font-weight: bold;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="invoice-header">
        <h2>فاتورة شراء رقم {{ $purchase->id }}</h2>
        <h3>تفاصيل الفاتورة</h3>
        <div class="kv">
            <span>المورد: {{ $purchase->supplier->name }}</span>
            <span>تاريخ الشراء: {{ $purchase->purchase_date }}</span>
            <span>إجمالي المبلغ: {{ $purchase->total_amount }} ج.م</span>
            <span>ملاحظات: {{ $purchase->notes ?? '-' }}</span>
        </div>
    </div>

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
                    <td colspan="5">لا توجد منتجات مسجلة في هذه الفاتورة</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        الإجمالي الكلي: {{ $purchase->total_amount }} ج.م
    </div>

    <div class="no-print" style="margin-top:20px;">
        <button onclick="window.print()">🖨️ طباعة</button>
        <a href="{{ route('purchases.show', $purchase->id) }}">↩ رجوع للتفاصيل</a>
    </div>

</body>
</html>
