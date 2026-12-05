<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Repair;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class RepairStatusMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const STATUSES = [
        'تم الاستلام',
        'الفحص',
        'بانتظار الموافقة',
        'قيد الإصلاح',
        'جاهز',
        'تم التسليم',
        'مرفوض',
    ];

    public function test_database_accepts_all_seven_repair_statuses(): void
    {
        $customer = Customer::factory()->create();

        foreach (self::STATUSES as $status) {
            $repair = Repair::create([
                'customer_id' => $customer->id,
                'device' => 'Test phone',
                'issue' => 'Test issue',
                'status' => $status,
            ]);

            $this->assertSame($status, $repair->fresh()->status);
        }
    }

    public function test_database_rejects_a_status_outside_the_allowed_values(): void
    {
        $customer = Customer::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('repairs')->insert([
            'customer_id' => $customer->id,
            'device' => 'Test phone',
            'issue' => 'Test issue',
            'status' => 'not-a-valid-status',
        ]);
    }

    public function test_normal_repair_status_transitions_continue_to_work(): void
    {
        $repair = Repair::create([
            'customer_id' => Customer::factory()->create()->id,
            'device' => 'Test phone',
            'issue' => 'Test issue',
        ]);

        foreach (['الفحص', 'بانتظار الموافقة', 'قيد الإصلاح', 'جاهز', 'تم التسليم'] as $status) {
            $this->post(route('repairs.updateStatus', $repair))
                ->assertSessionHasNoErrors();

            $this->assertSame($status, $repair->fresh()->status);
        }
    }

    public function test_rejecting_a_repair_awaiting_approval_persists_the_rejected_status(): void
    {
        $repair = Repair::create([
            'customer_id' => Customer::factory()->create()->id,
            'device' => 'Test phone',
            'issue' => 'Test issue',
            'status' => 'بانتظار الموافقة',
        ]);

        $this->post(route('repairs.reject', $repair))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'status' => 'مرفوض',
        ]);
    }

    public function test_rollback_refuses_to_remove_rejected_while_a_repair_uses_it(): void
    {
        Repair::create([
            'customer_id' => Customer::factory()->create()->id,
            'device' => 'Test phone',
            'issue' => 'Test issue',
            'status' => 'مرفوض',
        ]);

        $migration = require base_path('database/migrations/2026_10_21_204026_add_rejected_to_repairs_status_enum.php');

        try {
            $migration->down();
            $this->fail('The migration rollback should refuse while a repair is rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Cannot roll back', $exception->getMessage());
        }

        $this->assertSame('مرفوض', Repair::query()->firstOrFail()->status);
    }
}
