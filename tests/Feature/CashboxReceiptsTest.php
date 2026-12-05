<?php

namespace Tests\Feature;

use App\Http\Controllers\CashboxController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashboxReceiptsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->decimal('total', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->decimal('amount', 10, 2);
            $table->date('expense_date');
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table): void {
            $table->id();
            $table->decimal('amount', 10, 2);
            $table->date('payment_date');
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->decimal('total_amount', 10, 2);
            $table->date('purchase_date');
            $table->timestamps();
        });
    }

    public function test_cashbox_balance_uses_received_sale_amount_for_partially_paid_invoices(): void
    {
        DB::table('sales')->insert([
            'total' => 100,
            'paid_amount' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('expenses')->insert([
            'amount' => 3,
            'expense_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('supplier_payments')->insert([
            'amount' => 4,
            'payment_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $data = app(CashboxController::class)
            ->index(Request::create('/cashbox'))
            ->getData();

        $this->assertEquals(20, (float) $data['sales']);
        $this->assertEquals(13, (float) $data['cashboxBalance']);
    }
}
