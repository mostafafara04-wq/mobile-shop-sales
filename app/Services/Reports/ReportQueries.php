<?php

namespace App\Services\Reports;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SupplierPayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ReportQueries
{
    public static function expenses(Request $request): Builder
    {
        return self::period(Expense::query(), $request, 'expense_date');
    }

    public static function sales(Request $request): Builder
    {
        return self::period(Sale::query()->with('customer'), $request, 'created_at');
    }

    public static function purchases(Request $request): Builder
    {
        return self::period(Purchase::query()->with('supplier'), $request, 'purchase_date');
    }

    public static function supplierPayments(Request $request): Builder
    {
        return self::period(SupplierPayment::query()->with('supplier'), $request, 'payment_date');
    }

    public static function cashbox(Request $request): array
    {
        $sales = self::period(Sale::query(), $request, 'created_at')->sum('paid_amount');
        $expenses = self::period(Expense::query(), $request, 'expense_date')->sum('amount');
        $supplierPayments = self::period(SupplierPayment::query(), $request, 'payment_date')->sum('amount');

        return [
            'sales' => $sales,
            'expenses' => $expenses,
            'supplierPayments' => $supplierPayments,
            'balance' => $sales - $expenses - $supplierPayments,
        ];
    }

    private static function period(Builder $query, Request $request, string $column): Builder
    {
        return $query
            ->when($request->input('from_date'), function ($q, $from) use ($column) {
                $from = $column === 'created_at'
                    ? CarbonImmutable::parse($from)->startOfDay()
                    : $from;

                return $q->where($column, '>=', $from);
            })
            ->when($request->input('to_date'), function ($q, $to) use ($column) {
                if ($column === 'created_at') {
                    return $q->where($column, '<', CarbonImmutable::parse($to)->startOfDay()->addDay());
                }

                return $q->where($column, '<=', $to);
            });
    }
}
