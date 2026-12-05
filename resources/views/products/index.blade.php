@extends('layouts.app')
@section('title', 'المنتجات')

@section('content')
    <x-page-head title="المنتجات" sub="كل المنتجات المسجلة في النظام.">
        <a href="{{ route('products.create') }}" class="btn pri">+ إضافة منتج</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('products.index') }}" class="d-inline-block ms-3" id="searchForm">

                    <input type="text" id="searchInput" name="search" value="{{ request('search') }}"
                        placeholder="ابحث عن منتج..." class="form-control d-inline-block" style="width:200px;">
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>الكود</th>
                        <th>اسم المنتج</th>
                        <th>الفئة</th>
                        <th>السعر</th>
                        <th>المخزون</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td><span class="badge">{{ $product->code }}</span></td>
                            <td><b>{{ $product->name }}</b></td>
                            <td>{{ $product->category }}</td>
                            <td>{{ $product->price }} ج.م</td>
                            <td>{{ $product->stock }}</td>
                            <td>
                                <a href="{{ route('products.edit', $product->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $product->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <button type="button" class="btn sm" title="طباعة باركود"
                                    data-open="m-print-{{ $product->id }}">
                                    <i class="bi bi-printer"></i>
                                </button>
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $product->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف المنتج <b>{{ $product->name }}</b>؟</p>
                                    <form method="POST" action="{{ route('products.destroy', $product->id) }}">
                                        @csrf @method('DELETE')
                                        <div class="actions">
                                            <button type="button" class="btn" data-close>إلغاء</button>
                                            <button type="submit" class="btn pri">تأكيد الحذف</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- مودال الطباعة --}}
                        <div id="m-print-{{ $product->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>طباعة باركود</h5>
                                </div>
                                <div class="modal-body">
                                    <p>أدخل عدد النسخ المطلوب طباعتها للمنتج <b>{{ $product->name }}</b>:</p>
                                    <form method="GET" action="{{ route('products.print', $product->id) }}">
                                        @csrf
                                        <div class="form-group mb-3">
                                            <label for="qty-{{ $product->id }}" class="form-label fw-bold">
                                                عدد النسخ المطلوب
                                            </label>
                                            <input type="number" id="qty-{{ $product->id }}" name="qty"
                                                min="1" max="{{ $product->stock }}" value="1"
                                                class="form-control d-inline-block"    style="
        width: 180px;
        height: 40px;
        padding: 0 12px;
        background-color: var(--panel2) !important;
        color: var(--text) !important;
        border: 1px solid var(--line) !important;
        border-radius: 9px;
        font-size: 14px;
        outline: none;
        cursor: pointer;
        color-scheme: dark;
    "
                                                placeholder="أدخل العدد">
                                            <small class="text-muted d-block mt-1">
                                                الحد الأقصى: {{ $product->stock }} نسخة
                                            </small>
                                        </div>



                                        <div class="actions mt-3">
                                            <button type="button" class="btn" data-close>إلغاء</button>
                                            <button type="submit" class="btn pri">طباعة</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">لا توجد نتائج</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination d-flex justify-content-center mt-3">
            {{ $products->links() }}
        </div>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let debounceTimer;

                const searchInput = document.getElementById('searchInput');
                const searchForm = document.getElementById('searchForm');

                if (!searchInput || !searchForm) return;

                searchInput.addEventListener('input', function() {
                    clearTimeout(debounceTimer);

                    debounceTimer = setTimeout(function() {
                        searchForm.submit();
                    }, 500);
                });
            });
        </script>
    @endpush
@endsection
