<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesInventoryTest extends TestCase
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

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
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

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('payment_method');
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });
    }

    public function test_successful_multi_product_sale_records_prices_total_and_stock_deductions(): void
    {
        $first = $this->product('First', 12.50, 8);
        $second = $this->product('Second', 7.25, 5);

        $this->asOperator()->post(route('sales.store'), [
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 3],
            ],
        ])->assertRedirect(route('sales.index'));

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 2);
        $this->assertEquals(46.75, (float) DB::table('sales')->value('total'));
        $this->assertSame(6, (int) $first->fresh()->stock);
        $this->assertSame(2, (int) $second->fresh()->stock);
        $this->assertDatabaseHas('sale_items', [
            'product_id' => $first->id,
            'quantity' => 2,
            'price' => 12.50,
        ]);
        $this->assertDatabaseHas('sale_items', [
            'product_id' => $second->id,
            'quantity' => 3,
            'price' => 7.25,
        ]);
    }

    public function test_insufficient_stock_in_the_first_item_creates_no_invoice_or_deduction(): void
    {
        $product = $this->product('Low stock', 10, 1);

        $this->asOperator()->from('/sales')->post(route('sales.store'), [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect('/sales')->assertSessionHas('error');

        $this->assertNoPartialSale();
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_insufficient_stock_in_the_last_item_preserves_all_stock_and_creates_no_partial_sale(): void
    {
        $first = $this->product('Available', 10, 5);
        $last = $this->product('Low stock', 20, 1);

        $this->asOperator()->from('/sales')->post(route('sales.store'), [
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $last->id, 'quantity' => 2],
            ],
        ])->assertRedirect('/sales')->assertSessionHas('error');

        $this->assertNoPartialSale();
        $this->assertSame(5, (int) $first->fresh()->stock);
        $this->assertSame(1, (int) $last->fresh()->stock);
    }

    public function test_duplicate_product_lines_are_aggregated_before_stock_is_checked(): void
    {
        $product = $this->product('Repeated', 3.25, 5);

        $this->asOperator()->from('/sales')->post(route('sales.store'), [
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ])->assertRedirect('/sales')->assertSessionHas('error');

        $this->assertNoPartialSale();
        $this->assertSame(5, (int) $product->fresh()->stock);
        $this->assertGreaterThanOrEqual(0, (int) $product->fresh()->stock);
    }

    public function test_database_failure_during_later_item_insert_rolls_back_invoice_items_and_stock(): void
    {
        $first = $this->product('First', 10, 5);
        $second = $this->product('Second', 20, 5);

        DB::unprepared("CREATE TRIGGER fail_second_sale_item BEFORE INSERT ON sale_items WHEN NEW.product_id = {$second->id} BEGIN SELECT RAISE(ABORT, 'simulated sale item failure'); END;");
        $this->withoutExceptionHandling();

        $exception = null;

        try {
            $this->asOperator()->post(route('sales.store'), [
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $first->id, 'quantity' => 2],
                    ['product_id' => $second->id, 'quantity' => 2],
                ],
            ]);
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertNoPartialSale();
        $this->assertSame(5, (int) $first->fresh()->stock);
        $this->assertSame(5, (int) $second->fresh()->stock);
        $this->assertGreaterThanOrEqual(0, (int) $first->fresh()->stock);
        $this->assertGreaterThanOrEqual(0, (int) $second->fresh()->stock);
    }

    public function test_empty_sale_items_are_rejected_by_current_required_validation(): void
    {
        $this->asOperator()->from('/sales')->post(route('sales.store'), [
            'payment_method' => 'cash',
            'items' => [],
        ])->assertRedirect('/sales')->assertSessionHasErrors(['items']);

        $this->assertNoPartialSale();
    }

    private function product(string $name, float $price, int $stock): Product
    {
        return Product::create([
            'name' => $name,
            'category' => 'test',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    private function asOperator(): static
    {
        $operator = new User();
        $operator->forceFill(['id' => 1, 'name' => 'Test Operator', 'email' => 'operator@example.test']);

        return $this->actingAs($operator);
    }

    private function assertNoPartialSale(): void
    {
        $this->assertSame(0, DB::table('sales')->count());
        $this->assertSame(0, DB::table('sale_items')->count());
    }
}
