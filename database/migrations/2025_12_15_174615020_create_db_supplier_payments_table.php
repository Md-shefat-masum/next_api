<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('db_supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchasepayment_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->date('payment_date')->nullable();
            $table->double('payment');
            $table->date('created_date')->nullable();
            $table->unsignedBigInteger('creator')->nullable();
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('db_supplier_payments');
    }
};
