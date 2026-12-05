<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SaleItem;
use App\Models\RepairItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PurchaseInventoryTest extends TestCase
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

        $permissionTablesMigration = require base_path(
            'vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub'
        );
        $permissionTablesMigration->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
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
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->decimal('total_amount', 10, 2);
            $table->date('purchase_date');
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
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

        Schema::create('repairs', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        Schema::create('repair_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repair_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_id')->nullable()->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function test_creating_purchase_calculates_total_and_increases_each_product_stock_once(): void
    {
        $supplier = $this->supplier();
        $first = $this->product('First', 0);
        $second = $this->product('Second', 4);

        $this->operator()->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'total_amount' => '999.99',
            'purchase_date' => '2026-10-23',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2, 'unit_price' => '12.50'],
                ['product_id' => $second->id, 'quantity' => 3, 'unit_price' => '7.25'],
            ],
        ])->assertRedirect(route('purchases.index'));

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('purchase_items', 2);
        $this->assertEquals(46.75, (float) DB::table('purchases')->value('total_amount'));
        $this->assertSame(2, (int) $first->fresh()->stock);
        $this->assertSame(7, (int) $second->fresh()->stock);
    }

    public function test_replacing_purchase_items_applies_quantity_difference_and_repeating_update_does_not_double_stock(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Phone case', 6);
        $purchase = $this->purchase($supplier, '10.00', [[$product, 2, '5.00']]);
        $payload = [
            'supplier_id' => $supplier->id,
            'total_amount' => '10.00',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $product->id, 'quantity' => 4, 'unit_price' => '5.00']],
        ];

        $this->operator()->put(route('purchases.update', $purchase), $payload)->assertRedirect(route('purchases.index'));
        $this->operator()->put(route('purchases.update', $purchase), $payload)->assertRedirect(route('purchases.index'));

        $this->assertSame(8, (int) $product->fresh()->stock);
        $this->assertEquals(20.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseCount('purchase_items', 1);
        $this->assertSame(4, (int) $purchase->items()->firstOrFail()->quantity);
    }

    public function test_adding_a_product_through_purchase_update_increases_its_stock(): void
    {
        $supplier = $this->supplier();
        $existing = $this->product('Existing', 2);
        $added = $this->product('Added', 0);
        $purchase = $this->purchase($supplier, '8.00', [[$existing, 2, '4.00']]);

        $this->operator()->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '8.00',
            'purchase_date' => '2026-10-23',
            'items' => [
                ['product_id' => $existing->id, 'quantity' => 2, 'unit_price' => '4.00'],
                ['product_id' => $added->id, 'quantity' => 3, 'unit_price' => '2.00'],
            ],
        ])->assertRedirect(route('purchases.index'));

        $this->assertSame(2, (int) $existing->fresh()->stock);
        $this->assertSame(3, (int) $added->fresh()->stock);
        $this->assertEquals(14.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseCount('purchase_items', 2);
    }

    public function test_deleting_a_purchase_item_reverses_stock_and_recalculates_invoice_total(): void
    {
        $supplier = $this->supplier();
        $removed = $this->product('Removed', 2);
        $remaining = $this->product('Remaining', 1);
        $purchase = $this->purchase($supplier, '20.00', [
            [$removed, 2, '5.00'],
            [$remaining, 1, '10.00'],
        ]);
        $item = $purchase->items()->where('product_id', $removed->id)->firstOrFail();

        $this->operator()->from('/purchases/' . $purchase->id)->delete(route('purchaseItems.destroy', ['item' => $item->id]))
            ->assertRedirect('/purchases/' . $purchase->id);

        $this->assertSame(0, (int) $removed->fresh()->stock);
        $this->assertSame(1, (int) $remaining->fresh()->stock);
        $this->assertEquals(10.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseMissing('purchase_items', ['id' => $item->id]);
    }

    public function test_changing_unit_price_recalculates_total_without_changing_stock(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Battery', 3);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 3, '6.00']]);

        $this->operator()->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '18.00',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => '8.00']],
        ])->assertRedirect(route('purchases.index'));

        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertEquals(24.00, (float) $purchase->fresh()->total_amount);
        $this->assertEquals(8.00, (float) $purchase->items()->firstOrFail()->unit_price);
    }

    public function test_deleting_purchase_reverses_inventory_and_cascades_its_items(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Screen', 5);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->delete(route('purchases.destroy', $purchase))->assertRedirect(route('purchases.index'));

        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertDatabaseMissing('purchases', ['id' => $purchase->id]);
        $this->assertDatabaseCount('purchase_items', 0);
    }

    public function test_purchase_deletion_is_rejected_if_reversal_would_make_stock_negative(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Partly sold', 1);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->from('/purchases')->delete(route('purchases.destroy', $purchase))
            ->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertDatabaseCount('purchase_items', 1);
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_purchase_update_is_rejected_if_reversing_old_quantity_would_make_stock_negative(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Partly used', 1);
        $replacement = $this->product('Replacement item', 0);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '0.00',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $replacement->id, 'quantity' => 1, 'unit_price' => '1.00']],
        ])->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertEquals(20.00, (float) $purchase->fresh()->total_amount);
        $this->assertSame(1, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('purchase_items', 1);
    }

    public function test_purchase_creation_rejects_missing_or_empty_items(): void
    {
        $supplier = $this->supplier();

        $this->operator()->from('/purchases')->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'total_amount' => '500.00',
            'purchase_date' => '2026-10-23',
        ])->assertRedirect('/purchases')->assertSessionHasErrors('items');

        $this->operator()->from('/purchases')->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'total_amount' => '500.00',
            'purchase_date' => '2026-10-23',
            'items' => [],
        ])->assertRedirect('/purchases')->assertSessionHasErrors('items');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
    }

    public function test_purchase_edit_page_renders_existing_items_and_a_read_only_derived_total(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Editable product', 3);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->get(route('purchases.edit', $purchase))
            ->assertOk()
            ->assertSee('items[0][product_id]', false)
            ->assertSee('value="20" readonly', false);
    }

    public function test_purchase_update_rejects_empty_or_omitted_items_without_changing_data(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Existing line', 3);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '0.00',
            'purchase_date' => '2026-10-23',
            'items' => [],
        ])->assertRedirect('/purchases')->assertSessionHasErrors('items');

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '999.99',
            'purchase_date' => '2026-10-23',
        ])->assertRedirect('/purchases')->assertSessionHasErrors('items');

        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertEquals(20.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseCount('purchase_items', 1);
    }

    public function test_deleting_the_last_purchase_item_is_rejected_without_changing_stock_or_total(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Only line', 2);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);
        $item = $purchase->items()->firstOrFail();

        $this->operator()->from('/purchases')->delete(route('purchaseItems.destroy', $item))
            ->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertSame(2, (int) $product->fresh()->stock);
        $this->assertEquals(20.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseHas('purchase_items', ['id' => $item->id]);
    }

    public function test_purchase_totals_use_exact_cents_for_fractional_unit_prices(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Fractional price', 0);

        $this->operator()->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'total_amount' => '999.99',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => '0.10']],
        ])->assertRedirect(route('purchases.index'));

        $this->assertDatabaseHas('purchases', ['total_amount' => '0.30']);
        $purchase = Purchase::query()->firstOrFail();
        $this->operator()->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee('0.30 ج.م');
        $this->operator()->get(route('purchases.print', $purchase))
            ->assertOk()
            ->assertSee('0.30 ج.م');
    }

    public function test_purchase_list_displays_paid_and_remaining_amounts_in_exact_cents(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Paid in parts', 0);
        $purchase = $this->purchase($supplier, '0.50', [[$product, 1, '0.50']]);
        $this->payment($supplier, $purchase, '0.10');
        $this->payment($supplier, $purchase, '0.20');

        $this->operator()->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('0.30 ج.م')
            ->assertSee('0.20 ج.م');
    }

    public function test_purchase_item_cannot_be_removed_if_linked_payments_would_exceed_new_total(): void
    {
        $supplier = $this->supplier();
        $keep = $this->product('Keep', 2);
        $remove = $this->product('Remove', 2);
        $purchase = $this->purchase($supplier, '30.00', [
            [$keep, 2, '5.00'],
            [$remove, 2, '10.00'],
        ]);
        $this->payment($supplier, $purchase, '15.00');
        $item = $purchase->items()->where('product_id', $remove->id)->firstOrFail();

        $this->operator()->from('/purchases')->delete(route('purchaseItems.destroy', ['item' => $item->id]))
            ->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertDatabaseHas('purchase_items', ['id' => $item->id]);
        $this->assertEquals(30.00, (float) $purchase->fresh()->total_amount);
        $this->assertSame(2, (int) $keep->fresh()->stock);
        $this->assertSame(2, (int) $remove->fresh()->stock);
        $this->assertEquals(15.00, (float) $purchase->supplierPayments()->sum('amount'));
    }

    public function test_purchase_with_linked_supplier_payment_cannot_be_deleted_or_reassigned(): void
    {
        $supplier = $this->supplier('Supplier A');
        $otherSupplier = $this->supplier('Supplier B');
        $product = $this->product('Charged', 2);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);
        $this->payment($supplier, $purchase, '5.00');

        $this->operator()->from('/purchases')->delete(route('purchases.destroy', $purchase))
            ->assertRedirect('/purchases')->assertSessionHas('error');

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $otherSupplier->id,
            'total_amount' => '20.00',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => '10.00']],
        ])->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id, 'supplier_id' => $supplier->id]);
        $this->assertDatabaseCount('supplier_payments', 1);
        $this->assertSame(2, (int) $product->fresh()->stock);
    }

    public function test_purchase_total_cannot_be_reduced_below_existing_payments(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Paid item', 2);
        $purchase = $this->purchase($supplier, '100.00', [[$product, 2, '50.00']]);
        $this->payment($supplier, $purchase, '30.00');

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'total_amount' => '20.00',
            'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => '10.00']],
        ])->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertEquals(100.00, (float) $purchase->fresh()->total_amount);
        $this->assertEquals(30.00, (float) $purchase->supplierPayments()->sum('amount'));
        $this->assertSame(2, (int) $product->fresh()->stock);
    }

    public function test_product_deletion_is_rejected_when_purchase_history_exists(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Purchased product', 4);
        $purchase = $this->purchase($supplier, '20.00', [[$product, 2, '10.00']]);

        $this->operator()->from('/products')->delete(route('products.destroy', $product))
            ->assertRedirect('/products')->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 4]);
        $this->assertDatabaseHas('purchase_items', ['purchase_id' => $purchase->id, 'product_id' => $product->id]);
    }

    public function test_product_deletion_is_rejected_when_sales_or_repair_history_exists(): void
    {
        $product = $this->product('Historical product', 0);
        $saleId = DB::table('sales')->insertGetId(['created_at' => now(), 'updated_at' => now()]);
        SaleItem::create(['sale_id' => $saleId, 'product_id' => $product->id, 'quantity' => 1, 'price' => '20.00']);
        $repairId = DB::table('repairs')->insertGetId(['created_at' => now(), 'updated_at' => now()]);
        RepairItem::create(['repair_id' => $repairId, 'product_id' => $product->id, 'quantity' => 1, 'price' => '20.00']);

        $this->operator()->from('/products')->delete(route('products.destroy', $product))
            ->assertRedirect('/products')->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('sale_items', ['product_id' => $product->id]);
        $this->assertDatabaseHas('repair_items', ['product_id' => $product->id]);
    }

    public function test_supplier_deletion_is_rejected_when_purchases_or_payments_exist(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Supplier product', 2);
        $purchase = $this->purchase($supplier, '10.00', [[$product, 1, '10.00']]);
        $payment = $this->payment($supplier, $purchase, '5.00');

        $this->operator()->from('/suppliers')->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect('/suppliers')->assertSessionHas('error');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertDatabaseHas('purchase_items', ['purchase_id' => $purchase->id]);
        $this->assertDatabaseHas('supplier_payments', ['id' => $payment->id]);
        $this->assertSame(2, (int) $product->fresh()->stock);
    }

    public function test_failed_purchase_creation_rolls_back_invoice_items_and_prior_stock_changes(): void
    {
        $supplier = $this->supplier();
        $first = $this->product('First', 1);
        $second = $this->product('Second', 2);

        DB::unprepared("CREATE TRIGGER fail_second_purchase_stock BEFORE UPDATE OF stock ON products WHEN OLD.id = {$second->id} BEGIN SELECT RAISE(ABORT, 'simulated purchase stock failure'); END;");
        $this->withoutExceptionHandling();
        $exception = null;

        try {
            $this->operator()->post(route('purchases.store'), [
                'supplier_id' => $supplier->id,
                'total_amount' => '999.99',
                'purchase_date' => '2026-10-23',
                'items' => [
                    ['product_id' => $first->id, 'quantity' => 2, 'unit_price' => '1.00'],
                    ['product_id' => $second->id, 'quantity' => 3, 'unit_price' => '2.00'],
                ],
            ]);
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
        $this->assertSame(1, (int) $first->fresh()->stock);
        $this->assertSame(2, (int) $second->fresh()->stock);
    }

    public function test_failed_purchase_update_restores_old_lines_totals_and_inventory(): void
    {
        $supplier = $this->supplier();
        $first = $this->product('First', 1);
        $second = $this->product('Second', 2);
        $purchase = $this->purchase($supplier, '5.00', [[$first, 1, '5.00']]);

        DB::unprepared("CREATE TRIGGER fail_second_purchase_update_stock BEFORE UPDATE OF stock ON products WHEN OLD.id = {$second->id} BEGIN SELECT RAISE(ABORT, 'simulated purchase update stock failure'); END;");
        $this->withoutExceptionHandling();
        $exception = null;

        try {
            $this->operator()->put(route('purchases.update', $purchase), [
                'supplier_id' => $supplier->id,
                'total_amount' => '5.00',
                'purchase_date' => '2026-10-23',
                'items' => [
                    ['product_id' => $first->id, 'quantity' => 2, 'unit_price' => '4.00'],
                    ['product_id' => $second->id, 'quantity' => 2, 'unit_price' => '3.00'],
                ],
            ]);
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertEquals(5.00, (float) $purchase->fresh()->total_amount);
        $this->assertSame(1, (int) $first->fresh()->stock);
        $this->assertSame(2, (int) $second->fresh()->stock);
        $this->assertDatabaseCount('purchase_items', 1);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $first->id,
            'quantity' => 1,
            'unit_price' => 5.00,
        ]);
    }

    private function operator(): static
    {
        $operator = new User();
        $operator->forceFill(['id' => 1, 'name' => 'Test Operator', 'email' => 'operator@example.test']);
        $operator->givePermissionTo([
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'purchases.delete',
            'products.delete',
            'suppliers.delete',
        ]);

        return $this->actingAs($operator);
    }

    private function supplier(string $name = 'Supplier'): Supplier
    {
        return Supplier::create(['name' => $name]);
    }

    private function product(string $name, int $stock): Product
    {
        return Product::create([
            'name' => $name,
            'category' => 'test',
            'price' => '20.00',
            'stock' => $stock,
        ]);
    }

    /** @param list<array{Product, int, string}> $items */
    private function purchase(Supplier $supplier, string $total, array $items): Purchase
    {
        $purchase = Purchase::create([
            'supplier_id' => $supplier->id,
            'total_amount' => $total,
            'purchase_date' => '2026-10-23',
        ]);

        foreach ($items as [$product, $quantity, $unitPrice]) {
            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);
        }

        return $purchase;
    }

    private function payment(Supplier $supplier, Purchase $purchase, string $amount): SupplierPayment
    {
        return SupplierPayment::create([
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => $amount,
            'payment_date' => '2026-10-23',
        ]);
    }
}
