<aside class="sidebar" id="sidebar">

    {{-- Brand --}}
    <div class="brand">
        <span class="logo">F</span>
        <div>
            <b>النجار</b>
            <small>صيانة وإكسسوارات</small>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="sidebar-nav">
        @can('dashboard')
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">
                <i class="bi bi-grid-1x2"></i>
                <span>لوحة التحكم</span>
            </a>
        @endcan
        @can('customers.view')
            <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'on' : '' }}">
                <i class="bi bi-people"></i>
                <span>العملاء</span>
            </a>
        @endcan

        @can('products.view')
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'on' : '' }}">
                <i class="bi bi-box-seam"></i>
                <span>المنتجات</span>
            </a>
        @endcan

        @can('wastes.view')
            <a href="{{ route('wastes.index') }}" class="{{ request()->routeIs('wastes.*') ? 'on' : '' }}">
                <i class="bi bi-recycle"></i>
                <span>الهوالك</span>
            </a>
        @endcan

        @can('sales.view')
            <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.*') ? 'on' : '' }}">
                <i class="bi bi-cart3"></i>
                <span>المبيعات</span>
            </a>
        @endcan

        @can('sale_payments.view')
            <a href="{{ route('sale-payments.index') }}" class="{{ request()->routeIs('sale-payments.*') ? 'on' : '' }}">
                <i class="bi bi-wallet2"></i>
                <span>مدفوعات العملاء</span>
            </a>
        @endcan

        @can('suppliers.view')
            <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'on' : '' }}">
                <i class="bi bi-truck"></i>
                <span>الموردون</span>
            </a>
        @endcan

        @can('purchases.view')
            <a href="{{ route('purchases.index') }}" class="{{ request()->routeIs('purchases.*') ? 'on' : '' }}">
                <i class="bi bi-bag-check"></i>
                <span>المشتريات</span>
            </a>
        @endcan

        @can('supplier_payments.view')
            <a href="{{ route('supplier_payments.index') }}"
                class="{{ request()->routeIs('supplier_payments.*') ? 'on' : '' }}">
                <i class="bi bi-cash-stack"></i>
                <span>مدفوعات الموردين</span>
            </a>
        @endcan

        @can('expenses.view')
            <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'on' : '' }}">
                <i class="bi bi-receipt"></i>
                <span>المصروفات</span>
            </a>
        @endcan

        @can('cashbox.view')
            <a href="{{ route('cashbox.index') }}" class="{{ request()->routeIs('cashbox.*') ? 'on' : '' }}">
                <i class="bi bi-safe2"></i>
                <span>الخزنة</span>
            </a>
        @endcan

        @can('reports.view')
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'on' : '' }}">
                <i class="bi bi-bar-chart-line"></i>
                <span>التقارير</span>
            </a>
        @endcan

        @can('roles.view')
            <a href="{{ route('roles.index') }}" class="{{ request()->routeIs('roles.*') ? 'on' : '' }}">
                <i class="bi bi-shield-lock"></i>
                <span>الصلاحيات</span>
            </a>
        @endcan

        @can('users.view')
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}">
                <i class="bi bi-person-gear"></i>
                <span>المستخدمين</span>
            </a>
        @endcan

    </nav>

    {{-- Sidebar Footer --}}
    <div class="side-foot">
        <div class="branch-info">
            <i class="bi bi-geo-alt"></i>
            <span>الفرع: طنطا – الرئيسي</span>
        </div>

        <small>Developed by Mostafa Faragalla</small>

        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i>
                <span>تسجيل الخروج</span>
            </button>
        </form>
    </div>
    <style>
        .logout-form {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .logout-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 16px;
            border: 1px solid rgba(239, 68, 68, 0.18);
            border-radius: 10px;
            background: rgba(239, 68, 68, 0.08);
            color: #f87171;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .logout-btn i {
            font-size: 18px;
            transition: transform 0.25s ease;
        }

        .logout-btn:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #fff;
            box-shadow: 0 5px 15px rgba(220, 38, 38, 0.2);
            transform: translateY(-2px);
        }

        .logout-btn:hover i {
            transform: translateX(-3px);
        }

        .logout-btn:active {
            transform: translateY(0);
        }
    </style>

</aside>
