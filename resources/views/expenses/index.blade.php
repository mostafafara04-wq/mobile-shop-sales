@extends('layouts.app')
@section('title', 'المصاريف')

@section('content')
    <x-page-head title="المصاريف" sub="كل مصروفات المحل الشهرية واليومية.">
        <a href="{{ route('expenses.create') }}" class="btn pri">+ إضافة مصروف</a>
    </x-page-head>

    <div class="card">
        <div class="tw">
            <div class="toolbar mb-3">
                <form method="GET" action="{{ route('expenses.index') }}" id="searchForm">
                    <label for="search" class="form-label"> بحث:</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control"
                        placeholder="ابحث عن مصروف...">
                </form>
            </div>

            <table id="expenses-table">
                <thead>
                    <tr>
                        <th> التاريخ</th>
                        <th> النوع</th>
                        <th> الوصف</th>
                        <th> القيمة</th>
                        <th> الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_date }}</td>
                            <td><b>{{ $expense->category }}</b></td>
                            <td>{{ $expense->description ?? '-' }}</td>
                            <td>{{ number_format($expense->amount, 2) }} ج.م</td>
                            <td>
                                <a href="{{ route('expenses.edit', $expense->id) }}" class="btn sm" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" class="btn sm" title="حذف"
                                    data-open="m-delete-{{ $expense->id }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        {{-- مودال الحذف --}}
                        <div id="m-delete-{{ $expense->id }}" class="modal-bg">
                            <div class="modal">
                                <div class="modal-head">
                                    <h5>تأكيد الحذف</h5>
                                </div>
                                <div class="modal-body">
                                    <p>هل أنت متأكد أنك تريد حذف المصروف <b>{{ $expense->category }}</b>؟</p>
                                    <form method="POST" action="{{ route('expenses.destroy', $expense->id) }}">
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
                            <td colspan="5" class="text-center"> لا توجد مصاريف مسجلة بعد</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $expenses->links() }}
        </div>
    </div>
@endsection
