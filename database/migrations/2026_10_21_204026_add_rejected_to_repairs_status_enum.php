<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            Schema::table('repairs', function (Blueprint $table): void {
                $table->enum('status', $this->allowedStatuses())
                    ->default('تم الاستلام')
                    ->change();
            });

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE repairs MODIFY status ENUM(
                'تم الاستلام',
                'الفحص',
                'بانتظار الموافقة',
                'قيد الإصلاح',
                'جاهز',
                'تم التسليم',
                'مرفوض'
            ) NOT NULL DEFAULT 'تم الاستلام'");

            return;
        }

        throw new RuntimeException("The repairs status migration does not support the [{$driver}] database driver.");
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            throw new RuntimeException("The repairs status migration does not support the [{$driver}] database driver.");
        }

        if (DB::table('repairs')->where('status', 'مرفوض')->exists()) {
            throw new RuntimeException('Cannot roll back the repairs status migration while repairs still have status "مرفوض". Resolve those repairs before retrying the rollback.');
        }

        if ($driver === 'sqlite') {
            Schema::table('repairs', function (Blueprint $table): void {
                $table->enum('status', $this->allowedStatuses(includeRejected: false))
                    ->default('تم الاستلام')
                    ->change();
            });

            return;
        }

        DB::statement("ALTER TABLE repairs MODIFY status ENUM(
            'تم الاستلام',
            'الفحص',
            'بانتظار الموافقة',
            'قيد الإصلاح',
            'جاهز',
            'تم التسليم'
        ) NOT NULL DEFAULT 'تم الاستلام'");
    }

    /**
     * Return the repair states defined by the application and its migrations.
     *
     * @return list<string>
     */
    private function allowedStatuses(bool $includeRejected = true): array
    {
        $statuses = [
            'تم الاستلام',
            'الفحص',
            'بانتظار الموافقة',
            'قيد الإصلاح',
            'جاهز',
            'تم التسليم',
        ];

        if ($includeRejected) {
            $statuses[] = 'مرفوض';
        }

        return $statuses;
    }
};
