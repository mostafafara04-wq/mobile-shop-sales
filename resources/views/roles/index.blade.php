    @extends('layouts.app')
    @section('title', 'إدارة الأدوار والصلاحيات')

    @section('content')
        <div class="roles-page">

            <x-page-head title="إدارة الأدوار والصلاحيات" sub="تحكم في أدوار المستخدمين وحدد الصلاحيات المتاحة لكل دور">
                <a href="{{ route('dashboard') }}" class="btn roles-back">
                    <i class="bi bi-arrow-right"></i>
                    العودة للوحة التحكم
                </a>
            </x-page-head>

            {{-- رسائل النظام --}}
            @if (session('success'))
                <div class="roles-alert roles-alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="roles-alert roles-alert-error">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="roles-alert roles-alert-error">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- رأس الصفحة --}}
            <div class="roles-hero">
                <div class="roles-hero-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>

                <div class="roles-hero-text">
                    <h2>مركز إدارة الصلاحيات</h2>
                    <p>أنشئ الأدوار ونظّم صلاحيات الوصول إلى أجزاء النظام.</p>
                </div>

                <button type="button" class="btn pri roles-add-btn" data-bs-toggle="modal" data-bs-target="#addRoleModal">
                    <i class="bi bi-plus-lg"></i>
                    إضافة دور جديد
                </button>
            </div>

            {{-- المحتوى الرئيسي --}}
            <div class="roles-layout">

                {{-- اختيار الدور --}}
                <aside class="card roles-sidebar">
                    <div class="roles-section-heading">
                        <div class="roles-heading-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <h3>الأدوار الموجودة</h3>
                            <p>اختر دورًا لإدارة صلاحياته</p>
                        </div>
                    </div>

                    <div class="roles-count">
                        <span>إجمالي الأدوار</span>
                        <strong>{{ $roles->count() }}</strong>
                    </div>

                    <form method="GET" action="" id="roleForm">
                        <label for="role_id" class="roles-label">اختيار الدور</label>

                        <div class="roles-select-wrap">
                            <i class="bi bi-person-badge"></i>

                            <select name="role_id" id="role_id" class="form-control roles-select"
                                onchange="if(this.value){document.getElementById('roleForm').action='/roles/'+this.value+'/permissions';document.getElementById('roleForm').submit();}">
                                <option value="">-- اختر دورًا --</option>

                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}"
                                        {{ isset($roleSelected) && $roleSelected->id == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    @if (isset($roleSelected))
                        <div class="roles-selected-card">
                            <span class="roles-selected-label">
                                <i class="bi bi-check-circle-fill"></i>
                                الدور المحدد حاليًا
                            </span>

                            <h4>{{ $roleSelected->name }}</h4>
                            <p>يمكنك تعديل الصلاحيات من القسم المجاور.</p>
                        </div>
                    @else
                        <div class="roles-empty-hint">
                            <i class="bi bi-hand-index-thumb"></i>
                            <p>اختر أحد الأدوار لعرض صلاحياته وإدارتها.</p>
                        </div>
                    @endif
                </aside>

                {{-- الصلاحيات --}}
                <section class="roles-main">
                    @if (isset($permissions) && isset($roleSelected))

                        <form method="POST" action="{{ route('roles.updatePermissions', $roleSelected->id) }}">
                            @csrf
                            @method('PUT')

                            <div class="card roles-permissions-header">
                                <div class="roles-permissions-title">
                                    <div class="roles-heading-icon">
                                        <i class="bi bi-sliders"></i>
                                    </div>

                                    <div>
                                        <h3>صلاحيات الدور</h3>
                                        <p>
                                            تعديل الصلاحيات الخاصة بدور
                                            <strong>{{ $roleSelected->name }}</strong>
                                        </p>
                                    </div>
                                </div>

                                <button type="submit" class="btn pri roles-save-top">
                                    <i class="bi bi-check2-circle"></i>
                                    حفظ التغييرات
                                </button>
                            </div>

                            <div class="roles-permission-groups">
                                @forelse ($permissionGroups as $groupName => $groupPermissions)
                                    <div class="card roles-group-card">
                                        <div class="roles-group-header">
                                            <div class="roles-group-heading">
                                                <span class="roles-group-icon">
                                                    <i class="bi bi-grid-1x2-fill"></i>
                                                </span>

                                                <div>
                                                    <h4>{{ $groupName }}</h4>
                                                    <span>{{ $groupPermissions->count() }} صلاحية</span>
                                                </div>
                                            </div>

                                            <button type="button" class="roles-group-toggle" data-group="{{ $loop->index }}"
                                                aria-label="تحديد أو إلغاء جميع صلاحيات المجموعة">
                                                <i class="bi bi-check2-square"></i>
                                                تحديد الكل
                                            </button>
                                        </div>

                                        <div class="roles-permission-grid">
                                            @foreach ($groupPermissions as $permission)
                                                <label class="roles-permission-item">
                                                    <span class="roles-permission-info">
                                                        @php
                                                            $labels = config('permissions');
                                                        @endphp

                                                        <span class="roles-permission-name">
                                                            {{ $labels[$permission->name] ?? $permission->name }}
                                                        </span>

                                                        <span class="roles-permission-description">
                                                            صلاحية ضمن مجموعة {{ $groupName }}
                                                        </span>
                                                    </span>

                                                    <span class="roles-switch">
                                                        <input type="checkbox" name="permissions[]"
                                                            value="{{ $permission->name }}"
                                                            {{ $roleSelected->hasPermissionTo($permission->name) ? 'checked' : '' }}>


                                                        <span class="roles-switch-track"></span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @empty
                                    <div class="card roles-no-permissions">
                                        <i class="bi bi-shield-exclamation"></i>
                                        <h4>لا توجد صلاحيات</h4>
                                        <p>لم يتم العثور على صلاحيات ضمن المجموعات المتاحة.</p>
                                    </div>
                                @endforelse
                            </div>

                            <div class="roles-save-footer">
                                <div class="roles-save-note">
                                    <i class="bi bi-info-circle"></i>
                                    احفظ التغييرات لتطبيق الصلاحيات الجديدة.
                                </div>

                                <button type="submit" class="btn pri roles-save-btn">
                                    <i class="bi bi-check-lg"></i>
                                    حفظ جميع التغييرات
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="card roles-welcome">
                            <div class="roles-welcome-icon">
                                <i class="bi bi-shield-lock"></i>
                            </div>

                            <h3>ابدأ بإدارة الصلاحيات</h3>

                            <p>
                                اختر دورًا من القائمة لعرض الصلاحيات المرتبطة به،
                                ثم فعّل أو عطّل الصلاحيات حسب احتياجك.
                            </p>

                            <button type="button" class="btn pri" onclick="document.getElementById('role_id').focus()">
                                <i class="bi bi-arrow-up-right-circle"></i>
                                اختيار دور
                            </button>
                        </div>
                    @endif
                </section>

            </div>
        </div>

        {{-- مودال إضافة دور --}}
        <div class="modal fade roles-modal" id="addRoleModal" tabindex="-1" aria-labelledby="addRoleLabel" aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('roles.store') }}" class="roles-modal-form">
                    @csrf

                    <div class="modal-content">
                        <div class="modal-header">
                            <div class="roles-modal-heading">
                                <div class="roles-modal-icon">
                                    <i class="bi bi-person-plus-fill"></i>
                                </div>

                                <div>
                                    <h5 class="modal-title" id="addRoleLabel">إضافة دور جديد</h5>
                                    <p>أنشئ دورًا جديدًا لإدارة صلاحيات المستخدمين.</p>
                                </div>
                            </div>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                        </div>

                        <div class="modal-body">
                            <label for="role_name" class="roles-label">اسم الدور</label>

                            <div class="roles-input-wrap">
                                <i class="bi bi-person-badge"></i>
                                <input type="text" id="role_name" name="name" class="form-control"
                                    placeholder="مثال: مدير المخزن" maxlength="255"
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
                                    required>
                            </div>

                            <small class="roles-input-hint">
                                اختر اسمًا واضحًا يعبّر عن مسؤوليات الدور.
                            </small>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn roles-cancel-btn" data-bs-dismiss="modal">إلغاء</button>

                            <button type="submit" class="btn pri">
                                <i class="bi bi-plus-lg"></i>
                                إنشاء الدور
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endsection

    @push('styles')
        <style>
            .roles-page {
                --roles-bg: #151a23;
                --roles-panel: #1c2330;
                --roles-border: rgba(255, 255, 255, .08);
                --roles-muted: #98a4b7;
                --roles-text: #edf2f9;
                --roles-accent: #6d8cff;
                --roles-green: #35c99a;
                color: var(--roles-text);
                direction: rtl;
            }

            .roles-page .card {
                background: var(--roles-panel);
                border: 1px solid var(--roles-border);
                border-radius: 16px;
                box-shadow: 0 8px 28px rgba(0, 0, 0, .10);
            }

            .roles-back {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: 1px solid var(--roles-border);
                border-radius: 10px;
            }

            .roles-hero {
                display: flex;
                align-items: center;
                gap: 16px;
                padding: 22px;
                margin: 18px 0 22px;
                border: 1px solid var(--roles-border);
                border-radius: 18px;
                background: linear-gradient(115deg, rgba(109, 140, 255, .13), rgba(53, 201, 154, .04));
            }

            .roles-hero-icon,
            .roles-heading-icon,
            .roles-modal-icon {
                display: grid;
                place-items: center;
                flex-shrink: 0;
                color: var(--roles-accent);
                background: rgba(109, 140, 255, .13);
                border: 1px solid rgba(109, 140, 255, .18);
                border-radius: 14px;
            }

            .roles-hero-icon {
                width: 58px;
                height: 58px;
                font-size: 26px;
            }

            .roles-hero-text {
                flex: 1;
            }

            .roles-hero-text h2 {
                margin: 0 0 6px;
                font-size: 21px;
                font-weight: 750;
                color: var(--roles-text);
            }

            .roles-hero-text p,
            .roles-section-heading p,
            .roles-permissions-title p {
                margin: 0;
                color: var(--roles-muted);
                font-size: 13px;
                line-height: 1.8;
            }

            .roles-add-btn,
            .roles-save-btn,
            .roles-save-top {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                border-radius: 10px;
                white-space: nowrap;
            }

            .roles-add-btn {
                padding: 11px 16px;
            }

            .roles-layout {
                display: grid;
                grid-template-columns: minmax(245px, 290px) minmax(0, 1fr);
                gap: 20px;
                align-items: start;
            }

            .roles-sidebar {
                padding: 20px;
                position: sticky;
                top: 18px;
            }

            .roles-section-heading,
            .roles-permissions-title,
            .roles-group-heading {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .roles-heading-icon {
                width: 44px;
                height: 44px;
                font-size: 19px;
            }

            .roles-section-heading h3,
            .roles-permissions-title h3 {
                margin: 0 0 4px;
                color: var(--roles-text);
                font-size: 16px;
                font-weight: 700;
            }

            .roles-count {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin: 22px 0;
                padding: 13px 14px;
                border: 1px solid var(--roles-border);
                background: rgba(255, 255, 255, .025);
                border-radius: 11px;
                color: var(--roles-muted);
                font-size: 13px;
            }

            .roles-count strong {
                display: grid;
                place-items: center;
                min-width: 30px;
                height: 30px;
                padding: 0 8px;
                color: #b9c8ff;
                background: rgba(109, 140, 255, .13);
                border-radius: 9px;
                font-size: 14px;
            }

            .roles-label {
                display: block;
                margin-bottom: 9px;
                color: #cbd5e4;
                font-size: 13px;
                font-weight: 650;
            }

            .roles-select-wrap,
            .roles-input-wrap {
                position: relative;
            }

            .roles-select-wrap>i,
            .roles-input-wrap>i {
                position: absolute;
                top: 50%;
                right: 13px;
                transform: translateY(-50%);
                color: var(--roles-muted);
                pointer-events: none;
            }

            .roles-page .roles-select,
            .roles-page .roles-input-wrap input {
                width: 100%;
                min-height: 45px;
                padding: 10px 38px 10px 12px;
                color: var(--roles-text);
                background-color: #171d28;
                border: 1px solid rgba(255, 255, 255, .11);
                border-radius: 10px;
                outline: none;
            }

            .roles-page .roles-select:focus,
            .roles-page .roles-input-wrap input:focus {
                border-color: var(--roles-accent);
                box-shadow: 0 0 0 3px rgba(109, 140, 255, .12);
            }

            .roles-page .roles-select option {
                color: var(--roles-text);
                background: #171d28;
            }

            .roles-selected-card {
                margin-top: 20px;
                padding: 15px;
                border: 1px solid rgba(53, 201, 154, .2);
                border-radius: 12px;
                background: rgba(53, 201, 154, .055);
            }

            .roles-selected-label {
                display: flex;
                align-items: center;
                gap: 7px;
                color: var(--roles-green);
                font-size: 12px;
            }

            .roles-selected-card h4 {
                margin: 13px 0 6px;
                font-size: 17px;
                font-weight: 750;
                overflow-wrap: anywhere;
            }

            .roles-selected-card p,
            .roles-empty-hint p {
                margin: 0;
                color: var(--roles-muted);
                font-size: 12px;
                line-height: 1.8;
            }

            .roles-empty-hint {
                margin-top: 22px;
                padding: 20px 12px;
                text-align: center;
                border: 1px dashed var(--roles-border);
                border-radius: 12px;
            }

            .roles-empty-hint>i {
                display: block;
                margin-bottom: 12px;
                color: var(--roles-muted);
                font-size: 26px;
            }

            .roles-main {
                min-width: 0;
            }

            .roles-permissions-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 18px 20px;
                margin-bottom: 18px;
            }

            .roles-save-top {
                padding: 10px 14px;
            }

            .roles-permission-groups {
                display: grid;
                gap: 16px;
            }

            .roles-group-card {
                overflow: hidden;
            }

            .roles-group-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
                padding: 17px 20px;
                border-bottom: 1px solid var(--roles-border);
                background: rgba(255, 255, 255, .018);
            }

            .roles-group-icon {
                display: grid;
                place-items: center;
                width: 39px;
                height: 39px;
                color: #b4c3ff;
                background: rgba(109, 140, 255, .12);
                border-radius: 11px;
                font-size: 17px;
            }

            .roles-group-heading h4 {
                margin: 0 0 4px;
                font-size: 15px;
                font-weight: 700;
                overflow-wrap: anywhere;
            }

            .roles-group-heading div>span {
                color: var(--roles-muted);
                font-size: 11px;
            }

            .roles-group-toggle {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 8px 10px;
                color: #bdc9ff;
                background: rgba(109, 140, 255, .08);
                border: 1px solid rgba(109, 140, 255, .15);
                border-radius: 8px;
                font-size: 12px;
                white-space: nowrap;
                cursor: pointer;
                transition: .2s;
            }

            .roles-group-toggle:hover {
                background: rgba(109, 140, 255, .17);
            }

            .roles-permission-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                padding: 16px;
            }

            .roles-permission-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                min-width: 0;
                padding: 14px;
                border: 1px solid var(--roles-border);
                border-radius: 11px;
                background: rgba(255, 255, 255, .018);
                cursor: pointer;
                transition: border-color .2s, background .2s;
            }

            .roles-permission-item:hover {
                border-color: rgba(109, 140, 255, .35);
                background: rgba(109, 140, 255, .045);
            }

            .roles-permission-info {
                display: flex;
                flex-direction: column;
                gap: 5px;
                min-width: 0;
            }

            .roles-permission-name {
                color: var(--roles-text);
                font-size: 13px;
                font-weight: 650;
                overflow-wrap: anywhere;
            }

            .roles-permission-description {
                color: var(--roles-muted);
                font-size: 11px;
                line-height: 1.6;
            }

            .roles-switch {
                position: relative;
                display: inline-flex;
                flex-shrink: 0;
                width: 43px;
                height: 24px;
            }

            .roles-switch input {
                position: absolute;
                width: 1px;
                height: 1px;
                opacity: 0;
            }

            .roles-switch-track {
                position: absolute;
                inset: 0;
                background: #343d4c;
                border: 1px solid rgba(255, 255, 255, .08);
                border-radius: 20px;
                transition: .22s;
            }

            .roles-switch-track::before {
                content: "";
                position: absolute;
                top: 2px;
                right: 2px;
                width: 18px;
                height: 18px;
                background: #dce3ee;
                border-radius: 50%;
                transition: .22s;
            }

            .roles-switch input:checked+.roles-switch-track {
                background: #35b98c;
                border-color: #35b98c;
            }

            .roles-switch input:checked+.roles-switch-track::before {
                transform: translateX(-19px);
                background: #fff;
            }

            .roles-switch input:focus-visible+.roles-switch-track {
                outline: 2px solid var(--roles-accent);
                outline-offset: 3px;
            }

            .roles-save-footer {
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-wrap: wrap;
                gap: 14px;
                margin-top: 18px;
                padding: 16px 18px;
                border: 1px solid var(--roles-border);
                border-radius: 14px;
                background: var(--roles-panel);
            }

            .roles-save-note {
                display: flex;
                align-items: center;
                gap: 8px;
                color: var(--roles-muted);
                font-size: 12px;
            }

            .roles-save-note i {
                color: var(--roles-accent);
                font-size: 16px;
            }

            .roles-save-btn {
                padding: 11px 18px;
            }

            .roles-welcome,
            .roles-no-permissions {
                padding: 55px 25px;
                text-align: center;
            }

            .roles-welcome-icon {
                display: grid;
                place-items: center;
                width: 76px;
                height: 76px;
                margin: 0 auto 20px;
                color: #aebfff;
                background: rgba(109, 140, 255, .12);
                border: 1px solid rgba(109, 140, 255, .18);
                border-radius: 23px;
                font-size: 32px;
            }

            .roles-welcome h3,
            .roles-no-permissions h4 {
                margin-bottom: 10px;
                color: var(--roles-text);
                font-size: 19px;
                font-weight: 750;
            }

            .roles-welcome p,
            .roles-no-permissions p {
                max-width: 390px;
                margin: 0 auto 22px;
                color: var(--roles-muted);
                font-size: 13px;
                line-height: 1.9;
            }

            .roles-no-permissions>i {
                display: block;
                margin-bottom: 15px;
                color: var(--roles-muted);
                font-size: 30px;
            }

            .roles-alert {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 13px 16px;
                margin-bottom: 15px;
                border: 1px solid transparent;
                border-radius: 11px;
                font-size: 13px;
                line-height: 1.8;
            }

            .roles-alert-success {
                color: #76e0b8;
                background: rgba(53, 201, 154, .09);
                border-color: rgba(53, 201, 154, .2);
            }

            .roles-alert-error {
                color: #ff9eaa;
                background: rgba(255, 95, 115, .08);
                border-color: rgba(255, 95, 115, .2);
            }

            .roles-modal .modal-content {
                color: var(--roles-text);
                background: #1c2330;
                border: 1px solid var(--roles-border);
                border-radius: 17px;
                overflow: hidden;
            }

            .roles-modal .modal-header,
            .roles-modal .modal-footer {
                padding: 18px 20px;
                border-color: var(--roles-border);
            }

            .roles-modal .modal-body {
                padding: 22px 20px;
            }

            .roles-modal-heading {
                display: flex;
                align-items: center;
                gap: 13px;
            }

            .roles-modal-icon {
                width: 45px;
                height: 45px;
                font-size: 20px;
            }

            .roles-modal .modal-title {
                color: var(--roles-text);
                font-size: 16px;
                font-weight: 750;
            }

            .roles-modal-heading p {
                margin: 5px 0 0;
                color: var(--roles-muted);
                font-size: 12px;
                line-height: 1.7;
            }

            .roles-modal .btn-close {
                filter: invert(1) grayscale(100%) brightness(200%);
            }

            .roles-input-hint {
                display: block;
                margin-top: 9px;
                color: var(--roles-muted);
                font-size: 11px;
            }

            .roles-cancel-btn {
                color: #d0d8e6;
                border: 1px solid var(--roles-border);
                border-radius: 9px;
            }

            @media (max-width: 1000px) {
                .roles-layout {
                    grid-template-columns: 1fr;
                }

                .roles-sidebar {
                    position: static;
                }

                .roles-selected-card {
                    margin-top: 15px;
                }
            }

            @media (max-width: 650px) {
                .roles-hero {
                    flex-wrap: wrap;
                    padding: 16px;
                }

                .roles-hero-icon {
                    width: 48px;
                    height: 48px;
                }

                .roles-hero-text {
                    flex-basis: calc(100% - 70px);
                }

                .roles-hero-text h2 {
                    font-size: 17px;
                }

                .roles-add-btn {
                    width: 100%;
                }

                .roles-permissions-header {
                    align-items: stretch;
                    flex-direction: column;
                }

                .roles-save-top {
                    width: 100%;
                }

                .roles-group-header {
                    align-items: flex-start;
                    flex-direction: column;
                }

                .roles-permission-grid {
                    grid-template-columns: 1fr;
                    padding: 11px;
                }

                .roles-save-footer {
                    align-items: stretch;
                    flex-direction: column;
                }

                .roles-save-btn {
                    width: 100%;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.roles-group-toggle').forEach(function(button) {
                    button.addEventListener('click', function() {
                        const group = this.dataset.group;
                        const checkboxes = document.querySelectorAll(
                            '.roles-permission-checkbox[data-group="' + group + '"]'
                        );

                        const shouldCheck = Array.from(checkboxes).some(function(checkbox) {
                            return !checkbox.checked;
                        });

                        checkboxes.forEach(function(checkbox) {
                            checkbox.checked = shouldCheck;
                        });

                        this.innerHTML = shouldCheck ?
                            '<i class="bi bi-dash-square"></i> إلغاء تحديد الكل' :
                            '<i class="bi bi-check2-square"></i> تحديد الكل';
                    });
                });
            });
        </script>
    @endpush
