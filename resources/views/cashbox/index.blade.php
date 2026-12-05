@extends('layouts.app')

@section('title', 'شاشة الخزنة')

@section('content')

<div class="cashbox-page" dir="rtl">

<style>
    .cashbox-page {
        --cash-bg: #0b1220;
        --cash-card: #111c2e;
        --cash-border: rgba(148, 163, 184, .15);
        --cash-text: #f1f5f9;
        --cash-muted: #94a3b8;

        color: var(--cash-text);
        padding: 10px 0 30px;
    }

    .cashbox-page * {
        box-sizing: border-box;
    }

    /* Header */
    .cashbox-page .cash-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 28px;
        flex-wrap: wrap;
    }

    .cashbox-page .cash-title {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .cashbox-page .cash-title-icon {
        width: 58px;
        height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 17px;
        background: rgba(59, 130, 246, .13);
        border: 1px solid rgba(59, 130, 246, .25);
        color: #60a5fa;
        font-size: 27px;
    }

    .cashbox-page .cash-title h2 {
        font-size: 27px;
        font-weight: 800;
        margin: 0 0 8px;
        color: var(--cash-text);
    }

    .cashbox-page .cash-title p {
        color: var(--cash-muted);
        font-size: 14px;
        margin: 0;
        line-height: 1.8;
    }

    .cashbox-page .cash-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        background: rgba(16, 185, 129, .09);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, .2);
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
    }

    /* Date filter */
    .cashbox-page .cash-filter {
        background: linear-gradient(135deg, #111e32, #0e192a);
        border: 1px solid var(--cash-border);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 25px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .12);
    }

    .cashbox-page .filter-heading {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 22px;
    }

    .cashbox-page .filter-heading i {
        color: #60a5fa;
        font-size: 21px;
    }

    .cashbox-page .filter-heading h5 {
        color: var(--cash-text);
        font-size: 17px;
        font-weight: 700;
        margin: 0;
    }

    .cashbox-page .cash-label {
        display: block;
        color: #cbd5e1;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 9px;
    }

    .cashbox-page .cash-input {
        width: 100%;
        min-height: 48px;
        color: #f1f5f9 !important;
        background-color: #0b1525 !important;
        border: 1px solid #293a52 !important;
        border-radius: 11px !important;
        padding: 10px 13px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
        color-scheme: dark;
    }

    .cashbox-page .cash-input:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, .13) !important;
    }

    .cashbox-page .cash-filter-btn {
        min-height: 48px;
        width: 100%;
        border: none;
        border-radius: 11px;
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        transition: transform .2s, box-shadow .2s;
    }

    .cashbox-page .cash-filter-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 7px 18px rgba(37, 99, 235, .25);
        background: linear-gradient(135deg, #60a5fa, #2563eb);
    }

    .cashbox-page .cash-filter-btn i {
        margin-left: 7px;
    }

    /* Section heading */
    .cashbox-page .stats-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }

    .cashbox-page .stats-heading h4 {
        font-size: 18px;
        font-weight: 800;
        margin: 0;
        color: var(--cash-text);
    }

    .cashbox-page .stats-heading span {
        font-size: 12px;
        color: var(--cash-muted);
    }

    /* Financial cards */
    .cashbox-page .cash-stat {
        --accent: #60a5fa;
        --accent-rgb: 96, 165, 250;

        position: relative;
        height: 100%;
        min-height: 190px;
        overflow: hidden;
        padding: 23px;
        border-radius: 18px;
        background:
            radial-gradient(
                circle at 100% 0%,
                rgba(var(--accent-rgb), .10),
                transparent 55%
            ),
            linear-gradient(145deg, #142137, #101a2b);
        border: 1px solid rgba(var(--accent-rgb), .24);
        border-top: 3px solid var(--accent);
        box-shadow: 0 8px 25px rgba(0, 0, 0, .10);
        transition: transform .22s ease, border-color .22s ease,
                    box-shadow .22s ease;
    }

    .cashbox-page .cash-stat:hover {
        transform: translateY(-5px);
        border-color: rgba(var(--accent-rgb), .55);
        box-shadow: 0 14px 30px rgba(0, 0, 0, .18);
    }

    .cashbox-page .cash-stat.green {
        --accent: #34d399;
        --accent-rgb: 52, 211, 153;
    }

    .cashbox-page .cash-stat.blue {
        --accent: #60a5fa;
        --accent-rgb: 96, 165, 250;
    }

    .cashbox-page .cash-stat.red {
        --accent: #fb7185;
        --accent-rgb: 251, 113, 133;
    }

    .cashbox-page .cash-stat.orange {
        --accent: #fbbf24;
        --accent-rgb: 251, 191, 36;
    }

    .cashbox-page .cash-stat.gray {
        --accent: #94a3b8;
        --accent-rgb: 148, 163, 184;
    }

    .cashbox-page .cash-stat.purple {
        --accent: #a78bfa;
        --accent-rgb: 167, 139, 250;
    }

    .cashbox-page .stat-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 23px;
    }

    .cashbox-page .stat-label {
        color: #cbd5e1;
        font-size: 14px;
        font-weight: 600;
        margin: 4px 0 0;
        line-height: 1.7;
    }

    .cashbox-page .stat-icon {
        width: 53px;
        height: 53px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 15px;
        color: var(--accent);
        background: rgba(var(--accent-rgb), .13);
        border: 1px solid rgba(var(--accent-rgb), .18);
        font-size: 23px;
    }

    .cashbox-page .stat-value {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 7px;
        color: var(--accent);
        font-size: clamp(21px, 2vw, 29px);
        font-weight: 800;
        line-height: 1.5;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .cashbox-page .stat-currency {
        font-size: 14px;
        font-weight: 600;
        white-space: nowrap;
    }

    .cashbox-page .stat-footer {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-top: 14px;
        color: #94a3b8;
        font-size: 12px;
        line-height: 1.7;
    }

    .cashbox-page .stat-footer i {
        color: var(--accent);
        font-size: 14px;
    }

    .cashbox-page .stat-watermark {
        position: absolute;
        left: 14px;
        bottom: 12px;
        color: rgba(var(--accent-rgb), .055);
        font-size: 72px;
        pointer-events: none;
        transform: rotate(-12deg);
    }

    /* Highlight the current cash balance */
    .cashbox-page .cash-stat.balance {
        background:
            radial-gradient(
                circle at 100% 0%,
                rgba(167, 139, 250, .17),
                transparent 60%
            ),
            linear-gradient(145deg, #1a2141, #11182e);
        border-color: rgba(167, 139, 250, .35);
        border-top-color: #a78bfa;
    }

    .cashbox-page .cash-stat.balance .stat-value {
        font-size: clamp(24px, 2.3vw, 32px);
    }

    /* Responsive */
    @media (max-width: 767px) {
        .cashbox-page {
            padding-top: 4px;
        }

        .cashbox-page .cash-title h2 {
            font-size: 22px;
        }

        .cashbox-page .cash-title-icon {
            width: 49px;
            height: 49px;
            font-size: 23px;
        }

        .cashbox-page .cash-badge {
            width: 100%;
            justify-content: center;
        }

        .cashbox-page .cash-filter {
            padding: 18px;
            border-radius: 15px;
        }

        .cashbox-page .cash-stat {
            min-height: 175px;
            padding: 19px;
        }

        .cashbox-page .stat-top {
            margin-bottom: 18px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .cashbox-page .cash-stat,
        .cashbox-page .cash-filter-btn {
            transition: none;
        }
    }
</style>

{{-- Page Header --}}
<div class="cash-header">
    <div class="cash-title">
        <div class="cash-title-icon">
            <i class="bi bi-wallet2"></i>
        </div>

        <div>
            <h2>شاشة الخزنة</h2>
            <p>تابع حركة الأموال والمدفوعات والمصاريف في مكان واحد.</p>
        </div>
    </div>

    <div class="cash-badge">
        <i class="bi bi-shield-check"></i>
        متابعة الحسابات المالية
    </div>
</div>

{{-- Date Filter --}}
<form method="GET" action="{{ route('cashbox.index') }}" class="cash-filter">

    <div class="filter-heading">
        <i class="bi bi-calendar3"></i>
        <h5>فلترة حسب الفترة الزمنية</h5>
    </div>

    <div class="row g-3 align-items-end">

        <div class="col-12 col-md-4">
            <label for="from_date" class="cash-label">من تاريخ</label>

            <input
                type="date"
                id="from_date"
                name="from_date"
                value="{{ $from }}"
                class="cash-input"
            >
        </div>

        <div class="col-12 col-md-4">
            <label for="to_date" class="cash-label">إلى تاريخ</label>

            <input
                type="date"
                id="to_date"
                name="to_date"
                value="{{ $to }}"
                class="cash-input"
            >
        </div>

        <div class="col-12 col-md-4">
            <button type="submit" class="cash-filter-btn">
                <i class="bi bi-funnel"></i>
                تطبيق الفلترة
            </button>
        </div>

    </div>
</form>

{{-- Financial Summary --}}
<div class="stats-heading">
    <h4>
        <i class="bi bi-grid-1x2 me-1"></i>
        الملخص المالي
    </h4>

    <span>القيم بالجنيه المصري</span>
</div>

<div class="row g-3 mb-4">



    {{-- Sales --}}
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="cash-stat blue">

            <div class="stat-top">
                <div>
                    <div class="stat-label">المبيعات</div>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-cart3"></i>
                </div>
            </div>

            <div class="stat-value">
                {{ number_format($sales, 2) }}
                <span class="stat-currency">ج.م</span>
            </div>

            <div class="stat-footer">
                <i class="bi bi-graph-up-arrow"></i>
                إجمالي قيمة المبيعات المسجلة
            </div>

            <i class="bi bi-bar-chart-line-fill stat-watermark"></i>
        </div>
    </div>

    {{-- Expenses --}}
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="cash-stat red">

            <div class="stat-top">
                <div>
                    <div class="stat-label">المصاريف</div>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>

            <div class="stat-value">
                {{ number_format($expenses, 2) }}
                <span class="stat-currency">ج.م</span>
            </div>

            <div class="stat-footer">
                <i class="bi bi-arrow-up-right-circle"></i>
                إجمالي المصاريف المسجلة
            </div>

            <i class="bi bi-receipt-cutoff stat-watermark"></i>
        </div>
    </div>

    {{-- Supplier Payments --}}
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="cash-stat orange">

            <div class="stat-top">
                <div>
                    <div class="stat-label">مدفوعات الموردين</div>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-truck"></i>
                </div>
            </div>

            <div class="stat-value">
                {{ number_format($supplierPayments, 2) }}
                <span class="stat-currency">ج.م</span>
            </div>

            <div class="stat-footer">
                <i class="bi bi-credit-card"></i>
                إجمالي المبالغ المدفوعة للموردين
            </div>

            <i class="bi bi-truck stat-watermark"></i>
        </div>
    </div>

    {{-- Supplier Remaining --}}
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="cash-stat gray">

            <div class="stat-top">
                <div>
                    <div class="stat-label">المتبقي للموردين</div>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>

            <div class="stat-value">
                {{ number_format($supplierRemaining, 2) }}
                <span class="stat-currency">ج.م</span>
            </div>

            <div class="stat-footer">
                <i class="bi bi-hourglass-split"></i>
                المبالغ المتبقية المستحقة للموردين
            </div>

            <i class="bi bi-box-seam stat-watermark"></i>
        </div>
    </div>

    {{-- Cashbox Balance --}}
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="cash-stat purple balance">

            <div class="stat-top">
                <div>
                    <div class="stat-label">الرصيد في الخزنة</div>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-safe2"></i>
                </div>
            </div>

            <div class="stat-value">
                {{ number_format($cashboxBalance, 2) }}
                <span class="stat-currency">ج.م</span>
            </div>

            <div class="stat-footer">
                <i class="bi bi-shield-check"></i>
                الرصيد الحالي حسب حسابات النظام
            </div>

            <i class="bi bi-safe2-fill stat-watermark"></i>
        </div>
    </div>

</div>

</div>

@endsection
