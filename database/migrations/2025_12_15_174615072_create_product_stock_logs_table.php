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
        Schema::create('product_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('variant_combination_id')->nullable();
            $table->integer('has_variant')->nullable();
            $table->unsignedBigInteger('product_sales_id')->nullable();
            $table->unsignedBigInteger('product_purchase_id')->nullable();
            $table->unsignedBigInteger('product_return_id')->nullable();
            $table->integer('quantity')->nullable();
            $table->string('type');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('creator')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stock_logs');
    }
};
