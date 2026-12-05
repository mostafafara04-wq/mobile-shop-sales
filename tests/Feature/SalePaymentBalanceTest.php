<?php

namespace Tests\Feature;

use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\SalesController;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalePaymentBalanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->integer('stock');
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('payment_method');
            $table->decimal('total', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('remaining_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->decimal('amount', 10, 2);
            $table->date('payment_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::table('customers')->insert(['created_at' => now(), 'updated_at' => now()]);
        DB::table('products')->insert([
            'name' => 'Test product',
            'price' => 10000,
            'stock' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_initial_payment_and_later_collection_are_kept_when_collection_is_added(): void
    {
        $sale = $this->createSaleWithInitialPayment();

        $this->assertSame(200000, $this->cents($sale->paid_amount));
        $this->assertSame(800000, $this->cents($sale->remaining_amount));

        $this->addCollection($sale, 1000);

        $this->assertSame(300000, $this->cents($sale->fresh()->paid_amount));
        $this->assertSame(700000, $this->cents($sale->fresh()->remaining_amount));
        $this->assertSame(1, SalePayment::where('sale_id', $sale->id)->count());
    }

    public function test_updating_later_collection_preserves_initial_payment_without_duplicate_rows(): void
    {
        $sale = $this->createSaleWithInitialPayment();
        $payment = $this->addCollection($sale, 1000);

        app(SalePaymentController::class)->update(
            Request::create('/sale-payments/' . $payment->id, 'PUT', [
                'customer_id' => 1,
                'sale_id' => $sale->id,
                'amount' => 1500,
            ]),
            $payment
        );

        $this->assertSame(350000, $this->cents($sale->fresh()->paid_amount));
        $this->assertSame(650000, $this->cents($sale->fresh()->remaining_amount));
        $this->assertSame(1, SalePayment::where('sale_id', $sale->id)->count());
        $this->assertSame(150000, $this->cents(SalePayment::firstOrFail()->amount));
    }

    public function test_deleting_later_collection_preserves_initial_payment(): void
    {
        $sale = $this->createSaleWithInitialPayment();
        $payment = $this->addCollection($sale, 1000);

        app(SalePaymentController::class)->destroy($payment);

        $this->assertSame(200000, $this->cents($sale->fresh()->paid_amount));
        $this->assertSame(800000, $this->cents($sale->fresh()->remaining_amount));
        $this->assertSame(0, SalePayment::where('sale_id', $sale->id)->count());
    }

    public function test_moving_collection_between_sales_preserves_each_initial_payment(): void
    {
        $oldSale = $this->createSaleWithInitialPayment();
        $newSale = $this->createSaleWithInitialPayment();
        $payment = $this->addCollection($oldSale, 500);

        app(SalePaymentController::class)->update(
            Request::create('/sale-payments/' . $payment->id, 'PUT', [
                'customer_id' => 1,
                'sale_id' => $newSale->id,
                'amount' => 700,
            ]),
            $payment
        );

        $this->assertSame(200000, $this->cents($oldSale->fresh()->paid_amount));
        $this->assertSame(800000, $this->cents($oldSale->fresh()->remaining_amount));
        $this->assertSame(270000, $this->cents($newSale->fresh()->paid_amount));
        $this->assertSame(730000, $this->cents($newSale->fresh()->remaining_amount));
        $this->assertSame(1, SalePayment::where('sale_id', $newSale->id)->count());
    }

    private function createSaleWithInitialPayment(): Sale
    {
        app(SalesController::class)->store(Request::create('/sales', 'POST', [
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'payment_method' => 'cash',
            'payment_type' => 'آجل',
            'paid_amount' => 2000,
            'customer_id' => 1,
        ]));

        return Sale::latest('id')->firstOrFail();
    }

    private function addCollection(Sale $sale, int $amount): SalePayment
    {
        app(SalePaymentController::class)->store(Request::create('/sale-payments', 'POST', [
            'customer_id' => $sale->customer_id,
            'sale_id' => $sale->id,
            'amount' => $amount,
        ]));

        return SalePayment::firstOrFail();
    }

    private function cents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
