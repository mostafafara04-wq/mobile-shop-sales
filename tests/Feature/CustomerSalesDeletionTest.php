<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerController;
use App\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerSalesDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->decimal('balance', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->decimal('price', 10, 2);
            $table->integer('stock');
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('payment_method');
            $table->decimal('total', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('remaining_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('payment_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function test_customer_with_sales_cannot_be_deleted_and_financial_records_remain(): void
    {
        $customer = $this->customer();
        $productId = DB::table('products')->insertGetId([
            'name' => 'Test product',
            'category' => 'test',
            'price' => 100,
            'stock' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $saleId = DB::table('sales')->insertGetId([
            'customer_id' => $customer->id,
            'payment_method' => 'cash',
            'total' => 200,
            'paid_amount' => 75,
            'remaining_amount' => 125,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $saleItemId = DB::table('sale_items')->insertGetId([
            'sale_id' => $saleId,
            'product_id' => $productId,
            'quantity' => 2,
            'price' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $paymentId = DB::table('sale_payments')->insertGetId([
            'sale_id' => $saleId,
            'amount' => 25,
            'payment_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = app(CustomerController::class)->destroy($customer);

        $this->assertSame(route('customers.index'), $response->getTargetUrl());
        $this->assertSame('لا يمكن حذف العميل لارتباطه بفواتير مبيعات.', session('error'));
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('sales', [
            'id' => $saleId,
            'paid_amount' => 75,
            'remaining_amount' => 125,
        ]);
        $this->assertDatabaseHas('sale_items', ['id' => $saleItemId, 'sale_id' => $saleId]);
        $this->assertDatabaseHas('sale_payments', ['id' => $paymentId, 'sale_id' => $saleId]);
    }

    public function test_customer_without_sales_is_deleted_as_before(): void
    {
        $customer = $this->customer();

        $response = app(CustomerController::class)->destroy($customer);

        $this->assertSame(route('customers.index'), $response->getTargetUrl());
        $this->assertSame('تم حذف العميل', session('success'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('sale_payments', 0);
    }

    private function customer(): Customer
    {
        return Customer::create([
            'name' => 'Test customer',
            'phone' => '01000000000',
            'balance' => 0,
        ]);
    }
}
