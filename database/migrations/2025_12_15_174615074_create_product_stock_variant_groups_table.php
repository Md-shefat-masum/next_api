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
        Schema::create('product_stock_variant_groups', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->integer('is_fixed')->nullable();
            $table->integer('is_stock_related')->nullable()->default(1);
            $table->integer('sort_order')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->unsignedBigInteger('creator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stock_variant_groups');
    }
};
