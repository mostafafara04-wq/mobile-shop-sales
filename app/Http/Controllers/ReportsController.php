<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use App\Services\Reports\ReportQueries;

class ReportsController extends Controller
{
    // صفحة اختيار التقرير
    public function index()
    {
        return view('reports.index');
    }

    // توجيه حسب نوع التقرير
    public function show(Request $request)
    {
        $type = $request->input('report_type');

        switch ($type) {
            case 'expenses':
                return redirect()->route('reports.expenses');

            case 'sales':
                return redirect()->route('reports.sales');

            case 'purchases':
                return redirect()->route('reports.purchases');

            case 'supplier_payments':
                return redirect()->route('reports.supplierPayments');

            case 'cashbox':
                return redirect()->route('reports.cashbox');

            case 'low_stock':
                return redirect()->route('reports.lowStock');

            default:
                return back()->withErrors([
                    'report_type' => 'من فضلك اختر نوع تقرير صحيح.'
                ]);
        }
    }

    // تقرير المصاريف
    public function expenses(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        $query = ReportQueries::expenses($request);

        $total = (clone $query)->sum('amount');

        $perPage = $request->input('per_page', 20);
        $perPage = $perPage === 'all' ? 'all' : min(100, max(1, (int) $perPage));

        if ($perPage === 'all') {
            $expenses = $query
                ->orderBy('expense_date', 'desc')
                ->get();
        } else {
            $expenses = $query
                ->orderBy('expense_date', 'desc')
                ->paginate((int) $perPage)
                ->withQueryString();
        }

        return view('reports.expenses', compact(
            'expenses',
            'total',
            'from',
            'to',
            'perPage'
        ));
    }

    // تقرير المبيعات
    public function sales(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        $query = ReportQueries::sales($request);

        $total = (clone $query)->sum('total');

        $perPage = $request->input('per_page', 20);
        $perPage = $perPage === 'all' ? 'all' : min(100, max(1, (int) $perPage));

        if ($perPage === 'all') {
            $sales = $query
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $sales = $query
                ->orderBy('created_at', 'desc')
                ->paginate((int) $perPage)
                ->withQueryString();
        }

        return view('reports.sales', compact(
            'sales',
            'total',
            'from',
            'to',
            'perPage'
        ));
    }

    // تقرير المشتريات
    public function purchases(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        $query = ReportQueries::purchases($request);

        $total = (clone $query)->sum('total_amount');

        $perPage = $request->input('per_page', 20);
        $perPage = $perPage === 'all' ? 'all' : min(100, max(1, (int) $perPage));

        if ($perPage === 'all') {
            $purchases = $query
                ->orderBy('purchase_date', 'desc')
                ->get();
        } else {
            $purchases = $query
                ->orderBy('purchase_date', 'desc')
                ->paginate((int) $perPage)
                ->withQueryString();
        }

        return view('reports.purchases', compact(
            'purchases',
            'total',
            'from',
            'to',
            'perPage'
        ));
    }

    // تقرير مدفوعات الموردين
    public function supplierPayments(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        $query = ReportQueries::supplierPayments($request);

        $total = (clone $query)->sum('amount');

        $perPage = $request->input('per_page', 20);
        $perPage = $perPage === 'all' ? 'all' : min(100, max(1, (int) $perPage));

        if ($perPage === 'all') {
            $payments = $query
                ->orderBy('payment_date', 'desc')
                ->get();
        } else {
            $payments = $query
                ->orderBy('payment_date', 'desc')
                ->paginate((int) $perPage)
                ->withQueryString();
        }

        return view('reports.supplier_payments', compact(
            'payments',
            'total',
            'from',
            'to',
            'perPage'
        ));
    }

    // تقرير الخزنة
    public function cashbox(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        $totals = ReportQueries::cashbox($request);

        return view('reports.cashbox', compact(
            'totals',
            'from',
            'to'
        ) + $totals);
    }

    // تقرير النواقص
    public function lowStock()
    {
        $hasCode = Schema::hasColumn('products', 'code');
        $columns = ['name', 'stock', 'price'];

        if ($hasCode) {
            $columns[] = 'code';
        }

        $products = Product::query()
            ->select($columns)
            ->where('stock', '<=', 3)
            ->orderBy('stock')
            ->paginate(20)
            ->withQueryString();

        return view('reports.low_stock', compact('products', 'hasCode'));
    }
}
