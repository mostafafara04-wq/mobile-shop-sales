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
        Schema::create('wastes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade'); // المنتج المرتبط
            $table->integer('quantity'); // الكمية الهالكة
            $table->string('reason')->nullable(); // سبب الهالك (كسر، انتهاء صلاحية...)
            $table->date('waste_date'); // تاريخ تسجيل الهالك
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wastes');
    }

};
