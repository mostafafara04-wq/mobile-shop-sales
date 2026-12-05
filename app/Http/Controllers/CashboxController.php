<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\SupplierPayment;
use App\Models\Purchase;
use App\Models\Sale; // موديل المبيعات
use Carbon\CarbonImmutable;

class CashboxController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');



        // المصاريف
        $expenses = Expense::query()
            ->when($from, fn($q) => $q->where('expense_date', '>=', $from))
            ->when($to, fn($q) => $q->where('expense_date', '<=', $to))
            ->sum('amount');

        // مدفوعات الموردين
        $supplierPayments = SupplierPayment::query()
            ->when($from, fn($q) => $q->where('payment_date', '>=', $from))
            ->when($to, fn($q) => $q->where('payment_date', '<=', $to))
            ->sum('amount');

        // فواتير الموردين (المشتريات)
        $supplierInvoices = Purchase::query()
            ->when($from, fn($q) => $q->where('purchase_date', '>=', $from))
            ->when($to, fn($q) => $q->where('purchase_date', '<=', $to))
            ->sum('total_amount');

        $supplierRemaining = $supplierInvoices - $supplierPayments;

        // المبيعات
        $sales = Sale::query()
            ->when($from, fn($q) => $q->where('created_at', '>=', CarbonImmutable::parse($from)->startOfDay()))
            ->when($to, fn($q) => $q->where('created_at', '<', CarbonImmutable::parse($to)->startOfDay()->addDay()))
            ->sum('paid_amount');

        // الرصيد في الخزنة
        $cashboxBalance =  $sales - $expenses - $supplierPayments;

        return view('cashbox.index', compact(
            'expenses',
            'supplierPayments',
            'supplierRemaining',
            'sales',
            'cashboxBalance',
            'from',
            'to'
        ));
    }
}
