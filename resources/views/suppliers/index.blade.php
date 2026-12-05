@extends('layouts.app')
@section('title', 'الموردون')

@section('content')
    <x-page-head title="الموردون" sub="كل الموردين المسجلين في النظام.">
        <a href="{{ route('suppliers.create') }}" class="btn pri">+ إضافة مورد</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('suppliers.index') }}" class="d-inline-block ms-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث..."
                        class="form-control d-inline-block" style="width:200px;">
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>التليفون</th>
                        <th>العنوان</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td><b>{{ $supplier->name }}</b></td>
                            <td>{{ $supplier->phone }}</td>
                            <td>{{ $supplier->address }}</td>
                            <td>
                                <a href="{{ route('suppliers.edit', $supplier->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $supplier->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">لا توجد نتائج</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="pagination d-flex justify-content-center mt-3">
                {{ $suppliers->links() }}
            </div>
        </div>
    </div>

    {{-- المودالات --}}
    @foreach ($suppliers as $supplier)
        <div id="m-delete-{{ $supplier->id }}" class="modal-bg">
            <div class="modal">
                <div class="modal-head">
                    <h5>تأكيد الحذف</h5>
                </div>
                <div class="modal-body">
                    <p>هل أنت متأكد أنك تريد حذف المورد <b>{{ $supplier->name }}</b>؟</p>
                    <form method="POST" action="{{ route('suppliers.destroy', $supplier->id) }}">
                        @csrf @method('DELETE')
                        <div class="actions">
                            <button type="button" class="btn" data-close>إلغاء</button>
                            <button type="submit" class="btn pri">تأكيد الحذف</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection
