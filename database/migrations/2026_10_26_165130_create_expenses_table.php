<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
 public function up()
{
    Schema::create('expenses', function (Blueprint $table) {
        $table->id();
        $table->string('category'); // نوع المصروف (إيجار، كهرباء، مرتبات...)
        $table->string('description')->nullable(); // وصف إضافي
        $table->decimal('amount', 10, 2); // القيمة
        $table->date('expense_date'); // تاريخ المصروف
        $table->timestamps();
    });
}

public function down()
{
    Schema::dropIfExists('expenses');
}

};
