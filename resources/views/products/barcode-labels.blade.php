@extends('layouts.app')

@section('title', 'معاينة ملصقات الباركود')

@section('content')
    <x-page-head title="معاينة ملصقات الباركود" sub="اختر منتجًا وحدد عدد الملصقات لمعاينتها وطباعتها من المتصفح.">
        <a href="{{ route('products.index') }}" class="btn">رجوع للمنتجات</a>
    </x-page-head>

    <section class="card label-controls">
        <form method="GET" action="{{ route('products.barcode-labels') }}" id="label-form">
            <div class="label-form-grid">
                <div class="label-search-wrap">
                    <label for="product-search">ابحث عن المنتج بالاسم أو الكود</label>
                    <input id="product-search" type="search" class="form-control" autocomplete="off"
                        placeholder="اكتب حرفين على الأقل للبحث" aria-describedby="search-help">
                    <small id="search-help">تظهر حتى 20 نتيجة مطابقة.</small>
                    <div id="product-results" class="product-results" role="listbox" aria-label="نتائج المنتجات"></div>
                    <input type="hidden" name="product_id" id="product-id" value="{{ old('product_id', $product?->id) }}">
                    <div id="selected-product" class="selected-product" @if (!$product) hidden @endif>
                        @if ($product)
                            المنتج المحدد: <strong>{{ $product->name }}</strong> — {{ $product->code }}
                        @endif
                    </div>
                    @error('product_id') <div class="label-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="label-qty">عدد الملصقات (1–{{ $maxCopies }})</label>
                    <input id="label-qty" type="number" name="qty" min="1" max="{{ $maxCopies }}"
                        value="{{ old('qty', request('qty', 1)) }}" class="form-control" required>
                    @error('qty') <div class="label-error">{{ $message }}</div> @enderror
                </div>
                <div class="label-actions">
                    <button type="submit" class="btn pri">معاينة الملصقات</button>
                    @if (count($labels))
                        <button type="button" class="btn" onclick="window.print()">طباعة الملصقات</button>
                    @endif
                </div>
            </div>
        </form>
    </section>

    @if (count($labels))
        <p class="preview-note">معاينة {{ count($labels) }} ملصقًا بمقاس افتراضي 50 × 30 مم. المقاس النهائي يعتمد على إعدادات الطابعة والمتصفح.</p>
        <div class="label-preview-grid" aria-label="معاينة الملصقات">
            @foreach ($labels as $barcodeImage)
                <article class="barcode-label">
                    <div class="shop-name">مركز النجار لصيانة الهواتف</div>
                    <div class="product-name" title="{{ $product->name }}">{{ $product->name }}</div>
                    <img class="barcode-image" src="{{ $barcodeImage }}" alt="باركود {{ $product->code }}">
                    <div class="product-code">{{ $product->code }}</div>
                </article>
            @endforeach
        </div>
    @else
        <div class="card label-empty">ابحث عن منتج واختره، ثم اضغط «معاينة الملصقات» لعرض الملصق.</div>
    @endif
@endsection

@push('styles')
    <style>
        /* عدّل هذين المتغيرين عند استخدام مقاس ملصق مختلف. */
        :root { --label-width: 50mm; --label-height: 30mm; }
        .label-form-grid { display:grid; grid-template-columns:minmax(260px, 2fr) minmax(130px, .7fr) auto; gap:18px; align-items:end; }
        .label-form-grid label { display:block; margin-bottom:7px; font-weight:600; }
        .label-search-wrap { position:relative; }
        #search-help { display:block; margin-top:5px; opacity:.72; }
        .product-results { position:absolute; z-index:5; inset-inline:0; top:100%; background:#fff; color:#111; box-shadow:0 5px 18px #0002; max-height:240px; overflow:auto; }
        .product-results:empty { display:none; }
        .product-result { display:block; width:100%; padding:9px 12px; border:0; border-bottom:1px solid #eee; background:#fff; color:#111; text-align:right; cursor:pointer; }
        .product-result:hover, .product-result:focus { background:#f1f1f1; }
        .selected-product { margin-top:8px; font-size:.9rem; }
        .label-error { color:#b42318; margin-top:6px; }
        .label-actions { display:flex; gap:8px; }
        .preview-note { margin:18px 0 10px; }
        .label-preview-grid { display:flex; flex-wrap:wrap; gap:14px; align-items:flex-start; }
        .barcode-label { box-sizing:border-box; width:var(--label-width); height:var(--label-height); overflow:hidden; padding:1.2mm 2mm; background:#fff; color:#000; border:1px dashed #aaa; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; font-family:Arial, sans-serif; }
        .shop-name { width:100%; font-size:7pt; line-height:1.15; white-space:nowrap; }
        .product-name { width:100%; margin-top:.6mm; font-size:9pt; line-height:1.1; font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .barcode-image { display:block; width:auto; max-width:100%; height:12mm; object-fit:contain; }
        .product-code { max-width:100%; font-family:monospace; font-size:8pt; line-height:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .label-empty { margin-top:18px; }
        @media (max-width:800px) { .label-form-grid { grid-template-columns:1fr; } .label-actions { flex-wrap:wrap; } }
        @page { size:50mm 30mm; margin:0; }
        @media print {
            html, body { width:var(--label-width); margin:0 !important; padding:0 !important; background:#fff !important; }
            body * { visibility:hidden !important; }
            .label-preview-grid, .label-preview-grid * { visibility:visible !important; }
            .label-preview-grid { display:block !important; position:absolute; inset:0 auto auto 0; margin:0; padding:0; }
            .barcode-label { width:var(--label-width); height:var(--label-height); margin:0; padding:1.2mm 2mm; border:0; break-after:page; page-break-after:always; }
            .barcode-label:last-child { break-after:auto; page-break-after:auto; }
        }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const input = document.getElementById('product-search');
            const results = document.getElementById('product-results');
            const productId = document.getElementById('product-id');
            const selected = document.getElementById('selected-product');
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                productId.value = '';
                selected.hidden = true;
                const term = input.value.trim();
                if (term.length < 2) { results.replaceChildren(); return; }
                timer = setTimeout(async () => {
                    try {
                        const response = await fetch(`{{ route('api.products.barcode-labels.search') }}?term=${encodeURIComponent(term)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!response.ok) throw new Error('تعذر البحث عن المنتجات');
                        const products = await response.json();
                        results.replaceChildren();
                        products.forEach(product => {
                            const option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'product-result';
                            option.setAttribute('role', 'option');
                            option.textContent = product.text;
                            option.addEventListener('click', () => {
                                productId.value = product.id;
                                input.value = product.text;
                                selected.textContent = `المنتج المحدد: ${product.name} — ${product.code || 'بدون كود'}`;
                                selected.hidden = false;
                                results.replaceChildren();
                            });
                            results.append(option);
                        });
                        if (!products.length) results.textContent = 'لا توجد نتائج مطابقة';
                    } catch (error) {
                        results.textContent = error.message;
                    }
                }, 250);
            });
            document.getElementById('label-form').addEventListener('submit', event => {
                if (!productId.value) {
                    event.preventDefault();
                    selected.hidden = false;
                    selected.textContent = 'اختر منتجًا من نتائج البحث أولًا.';
                }
            });
        })();
    </script>
@endpush
