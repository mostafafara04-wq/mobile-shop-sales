
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>فاتورة بيع رقم {{ $sale->id }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Tahoma, sans-serif;
            direction: rtl;
            padding: 25px;
            margin: 0;
            color: #222;
            background: #f4f4f4;
        }

        .invoice {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            background: white;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #333;
        }

        .shop-logo {
            width: 110px;
            height: 110px;
            object-fit: contain;
            display: block;
            margin: 0 auto 10px;
        }

        .header h2 {
            margin: 5px 0 12px;
            font-size: 26px;
            font-weight: bold;
        }

        .header h3 {
            margin: 8px 0;
        }

        .invoice-info {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px 8px;
            text-align: center;
        }

        th {
            background: #eee;
            font-weight: bold;
        }

        .totals {
            margin-top: 25px;
            width: 300px;
            max-width: 100%;
            margin-right: auto;
        }

        .totals p {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #eee;
            padding: 8px 0;
            margin: 0;
        }

        .totals .final {
            font-size: 19px;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            margin-top: 45px;
            padding-top: 15px;
            border-top: 1px dashed #aaa;
        }

        .toolbar {
            text-align: center;
            margin-bottom: 25px;
        }

        .toolbar button {
            padding: 10px 25px;
            border: none;
            background: #222;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
            font-size: 15px;
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .invoice {
                max-width: 100%;
                padding: 10px;
            }

            .toolbar {
                display: none !important;
            }

            th {
                background: #eee !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                size: A4;
                margin: 12mm;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <button type="button" onclick="window.print()">🖨️ طباعة الفاتورة</button>
    <button type="button" onclick="window.close()">إغلاق</button>
</div>

<div class="invoice">

    <div class="header">

        <img
            src="{{ asset('build/assets/logo.jpg') }}"
            alt="شعار النجار"
            class="shop-logo"
        >

        <h2>النجار لصيانة الهواتف</h2>

        <h3>فاتورة بيع رقم: {{ $sale->id }}</h3>

        <p>{{ $sale->created_at->format('Y-m-d H:i') }}</p>

    </div>

    <div class="invoice-info">

        <p>
            <strong>العميل:</strong>
            {{ $sale->customer->name ?? 'عميل نقدي' }}
        </p>

        <p>
            <strong>طريقة الدفع:</strong>
            {{ $sale->payment_method }}
        </p>

    </div>

    <table>

        <thead>
            <tr>
                <th>م</th>
                <th>المنتج</th>
                <th>الكمية</th>
                <th>سعر الوحدة</th>
                <th>الإجمالي</th>
            </tr>
        </thead>

        <tbody>

            @foreach($sale->items as $index => $item)

                <tr>
                    <td>{{ $index + 1 }}</td>

                    <td>
                        {{ $item->product->name ?? 'منتج محذوف' }}
                    </td>

                    <td>{{ $item->quantity }}</td>

                    <td>
                        {{ number_format($item->price, 2) }}
                    </td>

                    <td>
                        {{ number_format($item->price * $item->quantity, 2) }}
                    </td>
                </tr>

            @endforeach

        </tbody>

    </table>

    <div class="totals">

        <p class="final">
            <span>الإجمالي:</span>
            <span>{{ number_format($sale->total, 2) }}</span>
        </p>

        <p>
            <span>المدفوع:</span>
            <span>{{ number_format($sale->paid_amount, 2) }}</span>
        </p>

        <p>
            <span>المتبقي:</span>
            <span>{{ number_format($sale->remaining_amount, 2) }}</span>
        </p>

    </div>

    <div class="footer">
        <h3>شكراً لتعاملكم معنا </h3>
        <p>النجار لصيانة الهواتف</p>
    </div>

</div>

</body>
</html>
