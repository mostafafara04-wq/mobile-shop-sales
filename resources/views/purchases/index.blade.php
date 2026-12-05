@extends('layouts.app')
@section('title', 'المشتريات')

@section('content')
    <x-page-head title="المشتريات" sub="كل فواتير الشراء المسجلة.">
        <a href="{{ route('purchases.create') }}" class="btn pri">+ إضافة فاتورة</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('purchases.index') }}" class="d-inline-block ms-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث..."
                        class="form-control d-inline-block" style="width:200px;">
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>رقم الفاتورة</th>
                        <th>المورد</th>
                        <th>إجمالي الفاتورة</th>
                        <th>المدفوع</th>
                        <th>الباقي</th>
                        <th>تاريخ الشراء</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>{{ $purchase->id }}</td>
                            <td>{{ $purchase->supplier->name }}</td>
                            <td>{{ $purchase->total_amount }} ج.م</td>
                            <td>{{ $purchase->paid_amount_display }} ج.م</td>
                            <td>{{ $purchase->remaining_amount_display }} ج.م</td>
                            <td>{{ $purchase->purchase_date }}</td>
                            <td>
                                <!-- زرار تعديل -->
                                <a href="{{ route('purchases.edit', $purchase->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <!-- زرار عرض -->
                                <a href="{{ route('purchases.show', $purchase->id) }}" class="btn sm" title="عرض">
                                    <i class="bi bi-eye"></i>
                                </a>

                                <!-- زرار حذف -->
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $purchase->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>

                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $purchase->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف الفاتورة رقم <b>{{ $purchase->id }}</b>؟</p>
                                    <form method="POST" action="{{ route('purchases.destroy', $purchase->id) }}">
                                        @csrf @method('DELETE')
                                        <div class="actions">
                                            <button type="button" class="btn" data-close>إلغاء</button>
                                            <button type="submit" class="btn pri">تأكيد الحذف</button>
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
            {{ $purchases->links() }}
        </div>
    </div>
@endsection
