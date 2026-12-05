<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SupplierPaymentTest extends TestCase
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

    public function test_valid_supplier_payment_is_created_for_its_supplier_invoice(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');

        $this->operator()->post(route('supplier_payments.store'), [
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '25.10',
            'payment_date' => '2026-10-25',
        ])->assertRedirect(route('supplier_payments.index'));

        $this->assertDatabaseHas('supplier_payments', [
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '25.10',
        ]);
    }

    public function test_payment_that_exceeds_invoice_total_is_rejected_without_changing_existing_payments(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $existing = $this->payment($supplier, $purchase, '90.00');

        $this->operator()->from('/supplier_payments')->post(route('supplier_payments.store'), [
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '10.01',
            'payment_date' => '2026-10-25',
        ])->assertRedirect('/supplier_payments')->assertSessionHas('error');

        $this->assertDatabaseCount('supplier_payments', 1);
        $this->assertDatabaseHas('supplier_payments', ['id' => $existing->id, 'amount' => '90.00']);
    }

    public function test_payment_update_recalculates_total_without_counting_old_amount_twice(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $target = $this->payment($supplier, $purchase, '80.00');
        $other = $this->payment($supplier, $purchase, '10.00');

        $this->operator()->put(route('supplier_payments.update', $target), [
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '90.00',
            'payment_date' => '2026-10-25',
        ])->assertRedirect(route('supplier_payments.index'));

        $this->assertDatabaseHas('supplier_payments', ['id' => $target->id, 'amount' => '90.00']);
        $this->assertDatabaseHas('supplier_payments', ['id' => $other->id, 'amount' => '10.00']);
    }

    public function test_payment_update_over_invoice_total_is_rejected_without_mutating_either_payment(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $target = $this->payment($supplier, $purchase, '80.00');
        $other = $this->payment($supplier, $purchase, '10.00');

        $this->operator()->from('/supplier_payments')->put(route('supplier_payments.update', $target), [
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '90.01',
            'payment_date' => '2026-10-25',
        ])->assertRedirect('/supplier_payments')->assertSessionHas('error');

        $this->assertDatabaseHas('supplier_payments', ['id' => $target->id, 'amount' => '80.00']);
        $this->assertDatabaseHas('supplier_payments', ['id' => $other->id, 'amount' => '10.00']);
    }

    public function test_payment_update_without_purchase_id_keeps_its_existing_invoice_constraint(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $target = $this->payment($supplier, $purchase, '80.00');
        $other = $this->payment($supplier, $purchase, '10.00');

        $this->operator()->from('/supplier_payments')->put(route('supplier_payments.update', $target), [
            'supplier_id' => $supplier->id,
            'amount' => '90.01',
            'payment_date' => '2026-10-25',
        ])->assertRedirect('/supplier_payments')->assertSessionHas('error');

        $this->assertDatabaseHas('supplier_payments', [
            'id' => $target->id,
            'purchase_id' => $purchase->id,
            'amount' => '80.00',
        ]);
        $this->assertDatabaseHas('supplier_payments', ['id' => $other->id, 'amount' => '10.00']);
    }

    public function test_payment_cannot_be_linked_to_an_invoice_owned_by_another_supplier(): void
    {
        $supplier = $this->supplier('Supplier A');
        $otherSupplier = $this->supplier('Supplier B');
        $purchase = $this->purchase($supplier, '100.00');

        $this->operator()->from('/supplier_payments')->post(route('supplier_payments.store'), [
            'supplier_id' => $otherSupplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '10.00',
            'payment_date' => '2026-10-25',
        ])->assertRedirect('/supplier_payments')->assertSessionHas('error');

        $this->assertDatabaseCount('supplier_payments', 0);

        $payment = $this->payment($supplier, $purchase, '10.00');
        $this->operator()->from('/supplier_payments')->put(route('supplier_payments.update', $payment), [
            'supplier_id' => $otherSupplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '15.00',
            'payment_date' => '2026-10-25',
        ])->assertRedirect('/supplier_payments')->assertSessionHas('error');

        $this->assertDatabaseHas('supplier_payments', [
            'id' => $payment->id,
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => '10.00',
        ]);
    }

    public function test_deleting_payment_removes_only_the_selected_payment(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $target = $this->payment($supplier, $purchase, '25.00');
        $other = $this->payment($supplier, $purchase, '30.00');

        $this->operator()->delete(route('supplier_payments.destroy', $target))
            ->assertRedirect(route('supplier_payments.index'));

        $this->assertDatabaseMissing('supplier_payments', ['id' => $target->id]);
        $this->assertDatabaseHas('supplier_payments', ['id' => $other->id, 'amount' => '30.00']);
        $this->assertSame(3000, $this->paidCents($purchase));
    }

    public function test_purchase_update_below_paid_total_is_rejected_without_changing_items_or_stock(): void
    {
        $supplier = $this->supplier();
        $product = $this->product('Existing stock', 4);
        $purchase = $this->purchase($supplier, '100.00');
        $this->addItem($purchase, $product, 2, '50.00');
        $this->payment($supplier, $purchase, '70.00');

        $this->operator()->from('/purchases')->put(route('purchases.update', $purchase), [
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-10-25',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => '30.00']],
        ])->assertRedirect('/purchases')->assertSessionHas('error');

        $this->assertSame(4, (int) $product->fresh()->stock);
        $this->assertEquals(100.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => '50.00',
        ]);
        $this->assertSame(7000, $this->paidCents($purchase));
    }

    public function test_failed_payment_update_rolls_back_database_trigger_side_effects(): void
    {
        $supplier = $this->supplier();
        $purchase = $this->purchase($supplier, '100.00');
        $payment = $this->payment($supplier, $purchase, '20.00');

        DB::unprepared("CREATE TRIGGER fail_supplier_payment_update BEFORE UPDATE ON supplier_payments BEGIN UPDATE purchases SET total_amount = '1.00' WHERE id = NEW.purchase_id; SELECT RAISE(ABORT, 'simulated payment update failure'); END;");
        $this->withoutExceptionHandling();
        $exception = null;

        try {
            $this->operator()->put(route('supplier_payments.update', $payment), [
                'supplier_id' => $supplier->id,
                'purchase_id' => $purchase->id,
                'amount' => '30.00',
                'payment_date' => '2026-10-25',
            ]);
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertEquals(100.00, (float) $purchase->fresh()->total_amount);
        $this->assertDatabaseHas('supplier_payments', ['id' => $payment->id, 'amount' => '20.00']);
    }

    private function operator(): static
    {
        $operator = new User();
        $operator->forceFill(['id' => 1, 'name' => 'Test Operator', 'email' => 'operator@example.test']);

        return $this->actingAs($operator);
    }

    private function supplier(string $name = 'Supplier'): Supplier
    {
        return Supplier::create(['name' => $name]);
    }

    private function purchase(Supplier $supplier, string $total): Purchase
    {
        return Purchase::create([
            'supplier_id' => $supplier->id,
            'total_amount' => $total,
            'purchase_date' => '2026-10-25',
        ]);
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

    private function addItem(Purchase $purchase, Product $product, int $quantity, string $price): PurchaseItem
    {
        return PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $price,
        ]);
    }

    private function payment(Supplier $supplier, Purchase $purchase, string $amount): SupplierPayment
    {
        return SupplierPayment::create([
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'amount' => $amount,
            'payment_date' => '2026-10-25',
        ]);
    }

    private function paidCents(Purchase $purchase): int
    {
        return $purchase->supplierPayments()->pluck('amount')->reduce(
            fn (int $total, $amount): int => $total + $this->amountToCents($amount),
            0
        );
    }

    private function amountToCents(int|float|string $amount): int
    {
        [$units, $fraction] = array_pad(explode('.', trim((string) $amount), 2), 2, '');

        return ((int) $units * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
