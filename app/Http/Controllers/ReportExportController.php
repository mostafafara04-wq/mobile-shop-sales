<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Reports\ReportQueries;
use App\Services\Reports\ReportWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReportExportController extends Controller
{
    private const REPORTS = [
        'expenses' => 'تقرير المصاريف',
        'sales' => 'تقرير المبيعات',
        'purchases' => 'تقرير المشتريات',
        'supplier-payments' => 'تقرير مدفوعات الموردين',
        'cashbox' => 'تقرير الخزنة',
        'low-stock' => 'تقرير النواقص',
    ];

    public function __invoke(Request $request, string $report, string $format)
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        [$headers, $rows, $total] = $this->reportData($report, $request);
        $title = self::REPORTS[$report];
        $period = $this->periodLabel($request);

        if ($format === 'pdf') {
            $autoPrint = $request->boolean('print');
            return response()->view('reports.print', compact('title', 'period', 'headers', 'rows', 'total', 'autoPrint'));
        }

        $path = ReportWorkbook::create($title, $period, $headers, $rows, $total);
        $filename = Str::slug($report).'-'.now()->format('Ymd-His').'.xlsx';
        return response()->streamDownload(function () use ($path): void {
            $file = fopen($path, 'rb');
            if ($file === false) {
                @unlink($path);
                return;
            }

            try {
                fpassthru($file);
            } finally {
                fclose($file);
                @unlink($path);
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function reportData(string $report, Request $request): array
    {
        switch ($report) {
            case 'expenses':
                $query = ReportQueries::expenses($request);
                return [
                    ['التاريخ', 'النوع', 'الوصف', 'القيمة (ج.م)'],
                    $query->orderBy('expense_date', 'desc')->lazy(500)->map(fn ($item) => [
                        $item->expense_date, $item->category, $item->description, $item->amount,
                    ]),
                    (clone $query)->sum('amount'),
                ];

            case 'sales':
                $query = ReportQueries::sales($request);
                return [
                    ['التاريخ', 'العميل', 'الإجمالي (ج.م)'],
                    $query->orderBy('created_at', 'desc')->lazy(500)->map(fn ($item) => [
                        $item->created_at, $item->customer->name ?? '-', $item->total,
                    ]),
                    (clone $query)->sum('total'),
                ];

            case 'purchases':
                $query = ReportQueries::purchases($request);
                return [
                    ['التاريخ', 'المورد', 'الإجمالي (ج.م)'],
                    $query->orderBy('purchase_date', 'desc')->lazy(500)->map(fn ($item) => [
                        $item->purchase_date, $item->supplier->name ?? '-', $item->total_amount,
                    ]),
                    (clone $query)->sum('total_amount'),
                ];

            case 'supplier-payments':
                $query = ReportQueries::supplierPayments($request);
                return [
                    ['التاريخ', 'المورد', 'المبلغ (ج.م)'],
                    $query->orderBy('payment_date', 'desc')->lazy(500)->map(fn ($item) => [
                        $item->payment_date, $item->supplier->name ?? '-', $item->amount,
                    ]),
                    (clone $query)->sum('amount'),
                ];

            case 'cashbox':
                $totals = ReportQueries::cashbox($request);

                return [
                    ['البيان', 'القيمة (ج.م)'],
                    collect([
                        ['المبيعات', $totals['sales']],
                        ['المصاريف', $totals['expenses']],
                        ['مدفوعات الموردين', $totals['supplierPayments']],
                        ['الرصيد في الخزنة', $totals['balance']],
                    ]),
                    null,
                ];

            case 'low-stock':
                $hasCode = Schema::hasColumn('products', 'code');
                $query = Product::query()->where('stock', '<=', 3)->orderBy('stock');
                $columns = $hasCode ? ['code', 'name', 'stock', 'price'] : ['name', 'stock', 'price'];

                return [
                    $hasCode
                        ? ['كود المنتج', 'اسم المنتج', 'الكمية الحالية', 'السعر (ج.م)']
                        : ['اسم المنتج', 'الكمية الحالية', 'السعر (ج.م)'],
                    $query->lazy(500, $columns)->map(fn ($product) => $hasCode
                        ? [$product->code, $product->name, $product->stock, $product->price]
                        : [$product->name, $product->stock, $product->price]),
                    null,
                ];
        }

        abort(404);
    }

    private function periodLabel(Request $request): string
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');

        return ($from || $to)
            ? 'الفترة: '.($from ?: '—').' إلى '.($to ?: '—')
            : 'الفترة: جميع التواريخ';
    }
}
