@extends('layouts.app')
@section('title', 'إدارة المستخدمين')

@section('content')
    <x-page-head title="إدارة المستخدمين" sub="حدد الدور لكل مستخدم">
        <a href="{{ route('dashboard') }}" class="btn">← رجوع للوحة التحكم</a>
    </x-page-head>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الدور الحالي</th>
                    <th>تحديث الدور</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            @if ($user->roles && $user->roles->count() > 0)
                                {{ $user->roles->pluck('name')->join(', ') }}
                            @else
                                بدون دور
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('users.updateRole', $user->id) }}">
                                @csrf
                                @method('PUT')

                                <div class="d-flex align-items-center gap-2 user-role-form"> <label
                                        class="text-light fw-bold mb-0">الدور</label>

                                    <select name="role"
                                        style="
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
                                        class="form-select">

                                        @foreach ($roles as $role)
                                            <option value="{{ $role->name }}"
                                                style="background: var(--panel2); color: var(--text);"
                                                {{ $user->hasRole($role->name) ? 'selected' : '' }}>
                                                {{ ucfirst($role->name) }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button type="submit" class="btn btn-success btn-sm">حفظ</button>
                                </div>
                            </form>


                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <style>
        .form-select {
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 14px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            border-color: #4caf50;
            box-shadow: 0 0 5px rgba(76, 175, 80, 0.5);
        }

        .btn-success {
            margin-left: 10px;
            border-radius: 8px;
        }

        .user-role-form {
            flex-wrap: wrap;
            min-width: 0;
        }

        .user-role-form select {
            flex: 1;
            min-width: 100px;
            width: 180px;
        }

        .user-role-form button {
            flex-shrink: 0;
        }

        @media (max-width: 768px) {
            .user-role-form {
                gap: 8px;
            }

            .user-role-form label {
                display: none;
            }

            .user-role-form select {
                width: 100%;
                min-width: 0;
            }

            .user-role-form button {
                margin-left: 0;
            }
        }
    </style>
@endsection
