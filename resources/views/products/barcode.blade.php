<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>طباعة باركود المنتج</title>

    <style>
        :root {
            --primary: #2563eb;
            --background: #f3f4f6;
            --text: #111827;
            --muted: #6b7280;
            --border: #e5e7eb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: var(--background);
            color: var(--text);
            font-family: Tahoma, Arial, sans-serif;
        }

        .toolbar {
            max-width: 1000px;
            margin: 0 auto 24px;
            padding: 24px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 4px 16px rgb(0 0 0 / 5%);
        }

        .toolbar h1 {
            margin: 0 0 16px;
            font-size: 23px;
        }

        .product-info {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .info-item {
            padding: 10px 14px;
            background: #f9fafb;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #111827;
        }

        .hint {
            margin-top: 16px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .preview-title {
            max-width: 1000px;
            margin: 0 auto 12px;
            font-size: 17px;
        }

        /*
         * معاينة الملصقات على الشاشة.
         * المقاس الافتراضي 50 × 30 مم.
         */
        .labels {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: flex-start;
            gap: 10px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .label {
            width: 50mm;
            height: 30mm;
            padding: 2mm;
            overflow: hidden;
            background: #fff;
            border: 1px dashed #d1d5db;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .product-name {
            width: 100%;
            margin-bottom: 1.5mm;
            overflow: hidden;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.2;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .barcode-image {
            display: block;
            width: auto;
            max-width: 100%;
            height: 12mm;
            object-fit: contain;
            image-rendering: auto;
        }

        .product-code {
            margin-top: 1mm;
            font-family: Arial, sans-serif;
            font-size: 8pt;
            direction: ltr;
            unicode-bidi: isolate;
        }

        .empty-state {
            padding: 30px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            text-align: center;
        }

        @media print {
            @page {
                size: 50mm 30mm;
                margin: 0;
            }

            html,
            body {
                width: 50mm;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .toolbar,
            .preview-title,
            .screen-only,
            .empty-state {
                display: none !important;
            }

            .labels {
                display: block;
                width: 50mm;
                margin: 0;
                padding: 0;
            }

            .label {
                width: 50mm;
                height: 30mm;
                margin: 0;
                padding: 2mm;
                border: none;
                overflow: hidden;
                background: #fff;
                break-after: page;
                page-break-after: always;
            }

            .label:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            .product-name {
                font-size: 8pt;
            }

            .barcode-image {
                max-width: 46mm;
                height: 12mm;
            }

            .product-code {
                font-size: 8pt;
            }

            .store-name {
                margin-top: 1mm;
                font-size: 4pt;
                font-weight: bold;
                text-align: center;
                white-space: nowrap;
            }
        }
    </style>
</head>

<body>

    <section class="toolbar">
        <h1>معاينة وطباعة باركود المنتج</h1>

        @if ($product)
            <div class="product-info">
                <div class="info-item">
                    <strong>المنتج:</strong>
                    {{ $product->name }}
                </div>

                <div class="info-item">
                    <strong>كود المنتج:</strong>
                    <span dir="ltr">{{ $product->code }}</span>
                </div>


                <div class="info-item">
                    <strong>عدد الملصقات:</strong>
                    {{ $qty }}
                </div>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    🖨️ طباعة الباركود
                </button>

                <button type="button" class="btn btn-secondary" onclick="window.close()">
                    إغلاق
                </button>
            </div>

            <p class="hint">
                عند الضغط على الطباعة، اختَر الطابعة الحرارية من نافذة المتصفح.
                تأكد من اختيار مقاس الملصق الصحيح وإلغاء الهوامش إن أمكن.
                مقاس الصفحة الحالي 50 × 30 مم، ويمكن تعديله ليتناسب مع رول الطابعة.
            </p>
        @else
            <div class="empty-state">
                لم يتم اختيار منتج. ارجع إلى صفحة المنتجات واختر المنتج المطلوب.
            </div>
        @endif
    </section>

    @if ($product && !empty($labels))
        <h2 class="preview-title screen-only">
            معاينة الملصقات قبل الطباعة
        </h2>

        <main class="labels">
            @foreach ($labels as $label)
                <article class="label">
                    <div class="product-name">
                        {{ $product->name }}
                    </div>

                    <img class="barcode-image" src="{{ $label }}" alt="Barcode {{ $product->code }}">


                    <div class="product-code">
                        {{ $product->code }}
                    </div>

                    <div class="store-name">
                        مركز النجار لصيانة الهواتف
                    </div>
                </article>
            @endforeach
        </main>
    @endif

</body>

</html>
