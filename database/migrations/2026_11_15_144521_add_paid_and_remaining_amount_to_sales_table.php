<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('paid_amount', 10, 2)->default(0)->after('total');
            $table->decimal('remaining_amount', 10, 2)->default(0)->after('paid_amount');
        });

        // اعتبار الفواتير القديمة مدفوعة بالكامل للحفاظ على بياناتها.
        DB::table('sales')->update([
            'paid_amount' => DB::raw('total'),
            'remaining_amount' => 0,
        ]);
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'remaining_amount']);
        });
    }
};
