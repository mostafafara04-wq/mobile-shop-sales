@extends('layouts.app')
@section('title', 'مدفوعات الموردين')

@section('content')
    <x-page-head title="مدفوعات الموردين" sub="كل المدفوعات المسجلة للموردين.">
        <a href="{{ route('supplier_payments.create') }}" class="btn pri">+ إضافة دفعة</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('supplier_payments.index') }}" class="d-inline-block ms-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث..."
                        class="form-control d-inline-block" style="width:200px;">
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>المورد</th>
                        <th>الفاتورة</th>
                        <th>المبلغ</th>
                        <th>تاريخ الدفع</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->supplier->name }}</td>
                            <td>{{ $payment->purchase ? $payment->purchase->id : '-' }}</td>
                            <td>{{ $payment->amount }} ج.م</td>
                            <td>{{ $payment->payment_date }}</td>
                            <td>
                                <a href="{{ route('supplier_payments.edit', $payment->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $payment->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $payment->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف الدفعة رقم <b>{{ $payment->id }}</b>؟</p>
                                    <form method="POST" action="{{ route('supplier_payments.destroy', $payment->id) }}">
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
                            <td colspan="5" class="text-center">لا توجد نتائج</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination d-flex justify-content-center mt-3">
            {{ $payments->links() }}
        </div>
    </div>
@endsection
