<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('repairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade'); // العميل
            $table->string('device'); // موديل الجهاز
            $table->string('issue'); // وصف العطل
            $table->foreignId('tech_id')->nullable()->constrained('users')->onDelete('set null'); // الفني
            $table->decimal('price', 10, 2)->nullable(); // التقدير
            $table->enum('status', [
                'تم الاستلام',
                'الفحص',
                'بانتظار الموافقة',
                'قيد الإصلاح',
                'جاهز',
                'تم التسليم'
                
            ])->default('تم الاستلام'); // الحالة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
