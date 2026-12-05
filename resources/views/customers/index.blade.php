@extends('layouts.app')
@section('title', 'العملاء')

@section('content')
    <x-page-head title="العملاء" sub="كل من أصلح جهازاً أو اشترى من المحل.">
        <a href="{{ route('customers.create') }}" class="btn pri">+ إضافة عميل</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('customers.index') }}" id="searchForm">
                    <label for="search" class="form-label">🔍 بحث:</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control"
                        placeholder="ابحث عن عميل...">
                </form>
            </div>

            <table id="customers-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>رقم الهاتف</th>
                        <th>الايميل (اختياري)</th>
                        <th>العنوان (اختياري)</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td><b>{{ $customer->name }}</b></td>
                            <td>{{ $customer->phone }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->address }}</td>
                            <td>
                                <a href="{{ route('customers.edit', $customer->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $customer->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $customer->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف العميل <b>{{ $customer->name }}</b>؟</p>
                                    <form method="POST" action="{{ route('customers.destroy', $customer->id) }}">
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

        <div class="d-flex justify-content-center mt-4">
            {{ $customers->links() }}
        </div>
    </div>
@endsection
