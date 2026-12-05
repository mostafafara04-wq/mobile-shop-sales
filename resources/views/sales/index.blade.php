```blade
@extends('layouts.app')

@section('title', 'المبيعات')

@section('content')
    <x-page-head title="نقطة البيع" sub="ابحث عن منتج، أضفه للسلة، ثم استلم الدفع.">
        <a href="{{ route('sales.allSales') }}" class="btn pri">سجل المبيعات</a>
    </x-page-head>

    <div class="grid gpos">
        <div class="card">

            <label for="barcode-input" style="display:block;margin-bottom:6px;font-weight:bold">
                باركود المنتج
            </label>

            <input type="text" id="barcode-input" placeholder="امسح الباركود هنا..." autocomplete="off" autofocus
                style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:9px;padding:12px;margin-bottom:12px">

            <div id="scanner-message" role="status" style="margin-bottom:10px"></div>

            <input id="product-search" placeholder="ابحث باسم المنتج أو الكود..." autocomplete="off"
                style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:9px;padding:9px 12px;margin-bottom:12px">

            <div class="pgrid" id="pgrid">
                @foreach ($products as $product)
                    <button type="button" class="prod" data-id="{{ $product->id }}" data-code="{{ $product->code }}"
                        data-name="{{ $product->name }}" data-price="{{ $product->price }}"
                        data-stock="{{ $product->stock }}">
                        <span>{{ $product->name }}</span>
                        <small>
                            الكود: {{ $product->code }} ·
                            {{ $product->stock }} في المخزون
                        </small>
                        <b>{{ $product->price }} ج.م</b>
                    </button>
                @endforeach
            </div>

            <div class="pagination d-flex justify-content-center mt-3" id="products-pagination">
                {{ $products->links() }}
            </div>
        </div>

        <div class="card">
            <h3>السلة الحالية</h3>

            <form method="POST" action="{{ route('sales.store') }}" id="sale-form">
                @csrf

                <div style="margin-bottom:12px">
                    <label for="customer_id">العميل (اختياري):</label>
                    <select id="customer_id" name="customer_id" style="width:100%"></select>

                    @error('customer_id')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div id="cart"></div>

                <div class="total">
                    <span>الإجمالي</span>
                    <span id="total">0.00 ج.م</span>
                </div>

                {{-- طريقة الدفع --}}
                <div class="pay">
                    @foreach (['نقدي', 'بطاقة', 'محفظة إلكترونية'] as $m)
                        <label class="chip" data-pay>
                            <input type="radio" name="payment_method" value="{{ $m }}" hidden>
                            {{ $m }}
                        </label>
                    @endforeach

                    @error('payment_method')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror
                </div>

                {{-- نوع الدفع --}}
                <div style="margin-top:15px">
                    <label style="display:block;margin-bottom:10px">
                        نوع الدفع
                    </label>

                    <div class="pay">
                        <label class="chip on" data-payment-type>
                            <input type="radio" name="payment_type" value="فوري" checked hidden>
                            فوري
                        </label>

                        <label class="chip" data-payment-type>
                            <input type="radio" name="payment_type" value="آجل" hidden>
                            آجل
                        </label>
                    </div>
                </div>

                {{-- بيانات الدفع الآجل --}}
                <div id="deferred-payment" style="display:none;margin-top:15px">

                    <div style="margin-bottom:12px">
                        <label for="paid_amount">المبلغ المدفوع الآن:</label>

                        <input type="number" name="paid_amount" id="paid_amount" min="0" step="0.01"
                            value="0" placeholder="أدخل المبلغ المدفوع"
                            style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:9px;padding:12px;margin-bottom:12px">

                        @error('paid_amount')
                            <div class="alert alert-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="total">
                        <span>المتبقي على العميل</span>
                        <span id="remaining-display">0.00 ج.م</span>
                    </div>

                </div>

                <button type="submit" class="btn pri" style="width:100%">
                    إتمام البيع
                </button>

                <br><br>

                <button type="submit" formaction="{{ route('sales.storeAndPrint') }}" formmethod="POST" class="btn pri"
                    style="width:100%; margin-top:3px;">
                    إتمام البيع وطباعة الفاتورة
                </button>

                @if ($errors->any())
                    <div class="alert alert-danger" style="margin-top:10px">
                        <ul style="margin:0;padding:0;list-style:none">
                            @foreach ($errors->all() as $error)
                                <li>⚠ {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let cart = [];

        const cartDiv = document.getElementById('cart');
        const totalSpan = document.getElementById('total');
        const form = document.getElementById('sale-form');
        const pgrid = document.getElementById('pgrid');
        const barcodeInput = document.getElementById('barcode-input');
        const scannerMessage = document.getElementById('scanner-message');
        const searchInput = document.getElementById('product-search');
        const pagination = document.getElementById('products-pagination');

        // عناصر الدفع الآجل
        const deferredPayment = document.getElementById('deferred-payment');
        const paidAmountInput = document.getElementById('paid_amount');
        const remainingDisplay = document.getElementById('remaining-display');

        let barcodeBusy = false;
        let barcodeTimer = null;
        let searchTimeout = null;
        let searchController = null;

        // حساب إجمالي السلة
        function getCartTotal() {
            return cart.reduce((sum, item) => {
                return sum + (item.price * item.qty);
            }, 0);
        }

        // تحديث بيانات الدفع الآجل
        function updateDeferredPayment() {
            const paymentType = form.querySelector(
                'input[name="payment_type"]:checked'
            )?.value;

            if (!deferredPayment || !paidAmountInput || !remainingDisplay) {
                return;
            }

            if (paymentType === 'آجل') {
                deferredPayment.style.display = 'block';

                const total = getCartTotal();
                const paid = Math.max(
                    0,
                    Number(paidAmountInput.value) || 0
                );

                const remaining = total - paid;

                remainingDisplay.textContent =
                    Math.max(0, remaining).toFixed(2) + ' ج.م';
            } else {
                deferredPayment.style.display = 'none';
            }
        }

        // إضافة منتج إلى السلة
        function addProductToCart(product) {
            const productId = String(product.id);
            const availableStock = Number(product.stock);

            if (availableStock <= 0) {
                return {
                    success: false,
                    message: 'المنتج غير متاح في المخزون'
                };
            }

            const existingItem = cart.find(
                item => String(item.id) === productId
            );

            if (existingItem) {
                if (existingItem.qty >= existingItem.stock) {
                    return {
                        success: false,
                        message: 'لا توجد كمية إضافية متاحة في المخزون'
                    };
                }

                existingItem.qty++;
            } else {
                cart.push({
                    id: product.id,
                    name: product.name,
                    price: Number(product.price),
                    qty: 1,
                    stock: availableStock
                });
            }

            renderCart();

            return {
                success: true,
                message: `تمت إضافة ${product.name} إلى السلة`
            };
        }

        // معالجة الباركود وإضافة المنتج تلقائيًا
        async function processBarcode() {
            const code = barcodeInput.value.trim();

            if (!code || barcodeBusy) {
                return;
            }

            barcodeBusy = true;

            try {
                const response = await fetch(
                    `{{ url('/api/products') }}?term=${encodeURIComponent(code)}&barcode=1`
                );

                if (!response.ok) {
                    throw new Error('تعذر البحث عن المنتج');
                }

                const products = await response.json();

                const product = products.find(
                    p => String(p.code).trim() === code
                );

                if (!product) {
                    scannerMessage.textContent =
                        'المنتج غير موجود أو غير متاح في المخزون';
                    return;
                }

                const result = addProductToCart(product);

                scannerMessage.textContent = result.message;

                if (result.success) {
                    barcodeInput.value = '';
                }

            } catch (error) {
                console.error('Barcode error:', error);

                scannerMessage.textContent =
                    'حصل خطأ أثناء البحث عن المنتج';

            } finally {
                barcodeBusy = false;
                barcodeInput.focus();
            }
        }

        // الإضافة التلقائية بعد توقف الكتابة من الموبايل
        barcodeInput.addEventListener('input', function() {
            clearTimeout(barcodeTimer);

            barcodeTimer = setTimeout(function() {
                processBarcode();
            }, 300);
        });

        // دعم السكانر الذي يرسل Enter أيضًا
        barcodeInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();

                clearTimeout(barcodeTimer);
                processBarcode();
            }
        });

        // إضافة منتج عند الضغط عليه من قائمة المنتجات
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.prod');

            if (!btn) {
                return;
            }

            const product = {
                id: btn.dataset.id,
                code: btn.dataset.code,
                name: btn.dataset.name,
                price: Number(btn.dataset.price),
                stock: Number(btn.dataset.stock)
            };

            const result = addProductToCart(product);

            scannerMessage.textContent = result.message;
        });

        // عرض السلة وحساب الإجمالي
        function renderCart() {
            cartDiv.innerHTML = '';

            form.querySelectorAll('input[name^="items"]').forEach(input => {
                input.remove();
            });

            let total = 0;

            cart.forEach(item => {
                total += item.price * item.qty;

                const row = document.createElement('div');
                row.className = 'cart-row';

                const details = document.createElement('span');
                details.appendChild(document.createTextNode(item.name));

                const price = document.createElement('small');
                price.style.display = 'block';
                price.style.color = 'var(--mute)';
                price.textContent = `${item.price.toFixed(2)} ج.م`;

                details.appendChild(price);

                const quantity = document.createElement('span');
                quantity.className = 'qty';

                const decrease = document.createElement('button');
                decrease.type = 'button';
                decrease.textContent = '−';
                decrease.addEventListener('click', function() {
                    updateQty(item.id, -1);
                });

                const count = document.createElement('span');
                count.textContent = ` ${item.qty} `;

                const increase = document.createElement('button');
                increase.type = 'button';
                increase.textContent = '+';
                increase.addEventListener('click', function() {
                    updateQty(item.id, 1);
                });

                quantity.append(decrease, count, increase);
                row.append(details, quantity);
                cartDiv.appendChild(row);

                const productId = document.createElement('input');
                productId.type = 'hidden';
                productId.name = `items[${item.id}][product_id]`;
                productId.value = item.id;

                const productQty = document.createElement('input');
                productQty.type = 'hidden';
                productQty.name = `items[${item.id}][quantity]`;
                productQty.value = item.qty;

                form.append(productId, productQty);
            });

            totalSpan.textContent = total.toFixed(2) + ' ج.م';

            // تحديث المتبقي عند تغيير السلة
            updateDeferredPayment();
        }

        // تعديل كمية المنتج
        function updateQty(id, change) {
            const item = cart.find(
                i => String(i.id) === String(id)
            );

            if (!item) {
                return;
            }

            const newQty = item.qty + change;

            if (newQty > item.stock) {
                scannerMessage.textContent =
                    'الكمية المطلوبة أكبر من الكمية المتاحة في المخزون';
                return;
            }

            item.qty = newQty;

            if (item.qty <= 0) {
                cart = cart.filter(
                    i => String(i.id) !== String(id)
                );
            }

            renderCart();
        }

        // البحث عن المنتجات من السيرفر
        searchInput.addEventListener('input', function() {
            const term = this.value.trim();

            clearTimeout(searchTimeout);

            if (searchController) {
                searchController.abort();
                searchController = null;
            }

            if (term.length === 0) {
                window.location.reload();
                return;
            }

            searchTimeout = setTimeout(async function() {
                searchController = new AbortController();

                try {
                    const response = await fetch(
                        `{{ url('/api/products') }}?term=${encodeURIComponent(term)}`, {
                            signal: searchController.signal
                        }
                    );

                    if (!response.ok) {
                        throw new Error('فشل البحث عن المنتجات');
                    }

                    const products = await response.json();

                    pgrid.innerHTML = '';

                    if (products.length === 0) {
                        pgrid.textContent = 'لا توجد منتجات مطابقة للبحث';
                        pagination.style.display = 'none';
                        return;
                    }

                    products.forEach(p => {
                        const button = document.createElement('button');

                        button.type = 'button';
                        button.className = 'prod';
                        button.dataset.id = p.id;
                        button.dataset.code = p.code ?? '';
                        button.dataset.name = p.name;
                        button.dataset.price = p.price;
                        button.dataset.stock = p.stock;

                        const name = document.createElement('span');
                        name.textContent = p.name;

                        const details = document.createElement('small');
                        details.textContent =
                            `الكود: ${p.code ?? ''} · ${p.stock} في المخزون`;

                        const price = document.createElement('b');
                        price.textContent = `${p.price} ج.م`;

                        button.append(name, details, price);
                        pgrid.appendChild(button);
                    });

                    pagination.style.display = 'none';

                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error('Product search error:', error);

                        scannerMessage.textContent =
                            'حصل خطأ أثناء البحث عن المنتجات';
                    }
                }
            }, 300);
        });

        // اختيار وسيلة الدفع
        document.addEventListener('click', function(e) {
            const chip = e.target.closest('[data-pay]');

            if (!chip) {
                return;
            }

            document.querySelectorAll('[data-pay]').forEach(label => {
                label.classList.remove('on');
            });

            chip.classList.add('on');
            chip.querySelector('input').checked = true;
        });

        // اختيار نوع الدفع: فوري أو آجل
        document.addEventListener('click', function(e) {
            const chip = e.target.closest('[data-payment-type]');

            if (!chip) {
                return;
            }

            document.querySelectorAll('[data-payment-type]').forEach(label => {
                label.classList.remove('on');
            });

            chip.classList.add('on');
            chip.querySelector('input').checked = true;

            updateDeferredPayment();
        });

        // تحديث المتبقي عند كتابة المبلغ المدفوع
        paidAmountInput.addEventListener('input', function() {
            updateDeferredPayment();
        });

        // البحث عن العملاء باستخدام Select2
        $('#customer_id').select2({
            placeholder: 'اختر العميل (اختياري)',
            allowClear: true,
            width: '100%',
            ajax: {
                url: '{{ route('api.customers') }}',
                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return {
                        results: data.map(c => ({
                            id: c.id,
                            text: c.name
                        }))
                    };
                },
                cache: true
            }
        });

        // التحقق قبل إتمام البيع
        form.addEventListener('submit', function(e) {
            if (cart.length === 0) {
                e.preventDefault();
                alert('أضف منتجًا واحدًا على الأقل إلى السلة');
                return;
            }

            if (!form.querySelector('input[name="payment_method"]:checked')) {
                e.preventDefault();
                alert('اختر وسيلة الدفع أولًا');
                return;
            }

            const paymentType = form.querySelector(
                'input[name="payment_type"]:checked'
            )?.value;

            if (paymentType === 'آجل') {
                const customerId = $('#customer_id').val();

                if (!customerId) {
                    e.preventDefault();
                    alert('يجب اختيار العميل عند البيع بالآجل');
                    return;
                }

                const total = getCartTotal();
                const paid = Number(paidAmountInput.value);

                if (!Number.isFinite(paid) || paid < 0 || paid > total) {
                    e.preventDefault();
                    alert('تأكد أن المبلغ المدفوع صحيح ولا يتجاوز إجمالي الفاتورة');
                    return;
                }
            }
        });

        // تحديث الواجهة عند تحميل الصفحة
        updateDeferredPayment();
    </script>
@endpush
