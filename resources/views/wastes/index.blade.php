@extends('layouts.app')
@section('title', 'الهالك')

@section('content')
    <x-page-head title="الهالك" sub="كل المنتجات التي تم تسجيلها كهالك.">
        <a href="{{ route('wastes.create') }}" class="btn pri">+ تسجيل هالك جديد</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <table id="wastes-table">
                <thead>
                    <tr>
                        <th> التاريخ</th>
                        <th> المنتج</th>
                        <th> الكمية</th>
                        <th> السبب</th>
                        <th> الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($wastes as $waste)
                        <tr>
                            <td>{{ $waste->waste_date }}</td>
                            <td><b>{{ $waste->product->name }}</b></td>
                            <td>{{ $waste->quantity }}</td>
                            <td>{{ $waste->reason ?? '-' }}</td>
                            <td>
                                <a href="{{ route('wastes.edit', $waste->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف" data-open="m-delete-{{ $waste->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $waste->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف الهالك الخاص بالمنتج <b>{{ $waste->product->name }}</b>؟</p>
                                    <form method="POST" action="{{ route('wastes.destroy', $waste->id) }}">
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
                            <td colspan="5" class="text-center"> لا توجد سجلات هالك بعد</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $wastes->links() }}
        </div>
    </div>
@endsection
