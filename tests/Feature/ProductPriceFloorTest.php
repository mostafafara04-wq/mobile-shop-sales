<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductPriceFloorTest extends TestCase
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

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->string('code')->nullable();
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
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
    }

    public function test_sale_price_below_latest_purchase_is_rejected_with_latest_price(): void
    {
        $product = $this->product();
        $this->purchase($product, '2026-01-10', '200.00');
        $this->purchase($product, '2026-02-01', '125.00');
        $this->purchase($product, '2026-02-01', '150.00');

        $response = $this->updateProduct($product, '149.99');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(20000, $this->cents($product->fresh()->price));
        $this->assertStringContainsString('150.00', session('errors')->first('price'));
        $this->assertDatabaseHas('purchase_items', ['unit_price' => '200.00']);
        $this->assertDatabaseHas('purchase_items', ['unit_price' => '125.00']);
        $this->assertDatabaseHas('purchase_items', ['unit_price' => '150.00']);
    }

    public function test_sale_price_equal_to_latest_purchase_is_allowed(): void
    {
        $product = $this->product();
        $this->purchase($product, '2026-02-01', '150.00');

        $response = $this->updateProduct($product, '150.00');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(15000, $this->cents($product->fresh()->price));
    }

    public function test_sale_price_above_latest_purchase_is_allowed(): void
    {
        $product = $this->product();
        $this->purchase($product, '2026-02-01', '150.00');

        $response = $this->updateProduct($product, '150.01');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(15001, $this->cents($product->fresh()->price));
    }

    public function test_sale_price_can_be_updated_when_product_has_no_purchase_history(): void
    {
        $product = $this->product();

        $response = $this->updateProduct($product, '90.00');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(9000, $this->cents($product->fresh()->price));
    }

    private function product(): Product
    {
        return Product::create([
            'name' => 'Test Product',
            'category' => 'Test',
            'price' => '200.00',
            'stock' => 5,
            'code' => 'P-1',
        ]);
    }

    private function purchase(Product $product, string $date, string $unitPrice): void
    {
        $purchaseId = DB::table('purchases')->insertGetId([
            'total_amount' => $unitPrice,
            'purchase_date' => $date,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('purchase_items')->insert([
            'purchase_id' => $purchaseId,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $unitPrice,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function updateProduct(Product $product, string $price)
    {
        return app(ProductController::class)->update(
            Request::create('/products/' . $product->id, 'PUT', [
                'name' => $product->name,
                'category' => $product->category,
                'price' => $price,
                'stock' => $product->stock,
            ]),
            $product
        );
    }

    private function cents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
