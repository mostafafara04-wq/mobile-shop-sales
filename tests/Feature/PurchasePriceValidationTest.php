<?php

namespace Tests\Feature;

use App\Http\Controllers\PurchaseController;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PurchasePriceValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('supplier_id');
            $table->decimal('total_amount', 10, 2);
            $table->date('purchase_date');
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->date('payment_date');
            $table->timestamps();
        });
    }

    public function test_store_allows_purchase_prices_below_or_equal_to_sale_prices(): void
    {
        $supplier = $this->supplier();
        $lower = $this->product('Lower price', '100.00');
        $equal = $this->product('Equal price', '150.00');

        $response = $this->storePurchase($supplier, [
            $this->item($lower, '99.99'),
            $this->item($equal, '150.00'),
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('purchase_items', 2);
    }

    public function test_store_rejects_a_purchase_price_above_the_sale_price_with_details(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Screen', '150.00');

        $response = $this->storePurchase($supplier, [$this->item($product, '160.00')]);

        $this->assertSame(302, $response->getStatusCode());
        $message = session('errors')->first('items');
        $this->assertStringContainsString('Screen', $message);
        $this->assertStringContainsString('150.00', $message);
        $this->assertStringContainsString('160.00', $message);
        $this->assertStringContainsString('تعديل سعر بيع المنتج أولًا', $message);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
        $this->assertSame(0, (int) $product->fresh()->stock);
    }

    public function test_store_rejects_the_entire_invoice_when_only_one_item_exceeds_sale_price(): void
    {
        $supplier = $this->supplier();
        $allowed = $this->product('Allowed', '100.00');
        $rejected = $this->product('Rejected', '150.00');

        $response = $this->storePurchase($supplier, [
            $this->item($allowed, '90.00'),
            $this->item($rejected, '151.00'),
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
        $this->assertSame(0, (int) $allowed->fresh()->stock);
        $this->assertSame(0, (int) $rejected->fresh()->stock);
    }

    public function test_update_allows_purchase_prices_below_or_equal_to_sale_prices(): void
    {
        $supplier = $this->supplier();
        $first = $this->product('Below', '100.00', 1);
        $second = $this->product('Equal', '150.00');
        $purchase = $this->purchase($supplier, $first, '80.00');

        $response = $this->updatePurchase($purchase, [
            $this->item($first, '99.99'),
            $this->item($second, '150.00'),
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseCount('purchase_items', 2);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $second->id,
            'unit_price' => '150.00',
        ]);
    }

    public function test_update_rejects_a_purchase_price_above_the_sale_price(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Battery', '150.00', 1);
        $purchase = $this->purchase($supplier, $product, '100.00');

        $response = $this->updatePurchase($purchase, [$this->item($product, '160.00')]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('Battery', (string) session('error'));
        $this->assertStringContainsString('150.00', (string) session('error'));
        $this->assertStringContainsString('160.00', (string) session('error'));
        $this->assertSame(1, PurchaseItem::where('purchase_id', $purchase->id)->count());
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'unit_price' => '100.00',
        ]);
        $this->assertEquals(100.00, (float) $purchase->fresh()->total_amount);
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_update_does_not_partially_save_when_one_of_multiple_items_is_rejected(): void
    {
        $supplier = $this->supplier();
        $existing = $this->product('Existing', '100.00', 1);
        $rejected = $this->product('Too expensive', '150.00');
        $purchase = $this->purchase($supplier, $existing, '80.00');

        $response = $this->updatePurchase($purchase, [
            $this->item($existing, '90.00'),
            $this->item($rejected, '151.00'),
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(1, PurchaseItem::where('purchase_id', $purchase->id)->count());
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $existing->id,
            'unit_price' => '80.00',
        ]);
        $this->assertEquals(80.00, (float) $purchase->fresh()->total_amount);
        $this->assertSame(1, (int) $existing->fresh()->stock);
        $this->assertSame(0, (int) $rejected->fresh()->stock);
    }

    private function supplier(): Supplier
    {
        return Supplier::create(['name' => 'Test Supplier']);
    }

    private function product(string $name, string $price, int $stock = 0): Product
    {
        return Product::create([
            'name' => $name,
            'category' => 'Test',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    private function item(Product $product, string $unitPrice): array
    {
        return [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $unitPrice,
        ];
    }

    private function purchase(Supplier $supplier, Product $product, string $unitPrice): Purchase
    {
        $purchase = Purchase::create([
            'supplier_id' => $supplier->id,
            'total_amount' => $unitPrice,
            'purchase_date' => '2026-11-17',
        ]);

        $purchase->items()->create($this->item($product, $unitPrice));

        return $purchase;
    }

    private function storePurchase(Supplier $supplier, array $items)
    {
        return app(PurchaseController::class)->store(Request::create('/purchases', 'POST', [
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-11-17',
            'items' => $items,
        ]));
    }

    private function updatePurchase(Purchase $purchase, array $items)
    {
        return app(PurchaseController::class)->update(
            Request::create('/purchases/' . $purchase->id, 'PUT', [
                'supplier_id' => $purchase->supplier_id,
                'purchase_date' => '2026-11-17',
                'items' => $items,
            ]),
            $purchase
        );
    }
}
