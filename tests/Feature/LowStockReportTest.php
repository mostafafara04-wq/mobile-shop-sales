<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReportExportController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LowStockReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->string('code')->nullable();
            $table->timestamps();
        });
    }

    public function test_report_includes_stock_three_two_and_zero_ordered_lowest_first_without_writing_data(): void
    {
        $this->addProduct('Three', 3, 'P-3');
        $this->addProduct('Four', 4, 'P-4');
        $this->addProduct('Zero', 0, 'P-0');
        $this->addProduct('Two', 2, 'P-2');
        $before = DB::table('products')->orderBy('id')->get()->map(fn ($product) => (array) $product)->all();

        $view = app(ReportsController::class)->lowStock();
        $products = $view->getData()['products'];

        $this->assertSame(['Zero', 'Two', 'Three'], $products->getCollection()->pluck('name')->all());
        $this->assertSame(['P-0', 'P-2', 'P-3'], $products->getCollection()->pluck('code')->all());
        $after = DB::table('products')->orderBy('id')->get()->map(fn ($product) => (array) $product)->all();
        $this->assertSame($before, $after);
    }

    public function test_report_works_when_products_table_has_no_code_column(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('code');
        });
        $this->addProduct('Low stock', 1);

        $view = app(ReportsController::class)->lowStock();

        $this->assertFalse($view->getData()['hasCode']);
        $this->assertSame(['Low stock'], $view->getData()['products']->getCollection()->pluck('name')->all());
    }

    public function test_empty_report_has_no_products(): void
    {
        $this->addProduct('Available', 4);

        $view = app(ReportsController::class)->lowStock();

        $this->assertCount(0, $view->getData()['products']);
    }

    public function test_reports_selection_redirects_to_low_stock_report(): void
    {
        $response = app(ReportsController::class)->show(
            Request::create('/reports/show', 'GET', ['report_type' => 'low_stock'])
        );

        $this->assertSame(route('reports.lowStock'), $response->getTargetUrl());
    }

    public function test_low_stock_export_uses_the_shared_print_report_and_filters_products(): void
    {
        $this->addProduct('Low stock', 3, 'P-3');
        $this->addProduct('Available', 4, 'P-4');

        $response = app(ReportExportController::class)->__invoke(
            Request::create('/reports/low-stock/export/pdf', 'GET', ['print' => 1]),
            'low-stock',
            'pdf'
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('تقرير النواقص', $response->getContent());
        $this->assertStringContainsString('Low stock', $response->getContent());
        $this->assertStringNotContainsString('Available', $response->getContent());
        $this->assertStringContainsString('window.print()', $response->getContent());
    }

    private function addProduct(string $name, int $stock, ?string $code = null): void
    {
        $product = [
            'name' => $name,
            'category' => 'test',
            'price' => 25.50,
            'stock' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('products', 'code')) {
            $product['code'] = $code;
        }

        DB::table('products')->insert($product);
    }
}
