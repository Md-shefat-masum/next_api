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
        Schema::create('product_unit_pricing', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->double('unit_value')->nullable()->default(1);
            $table->double('price')->nullable();
            $table->double('discount_price')->nullable();
            $table->integer('discount_percent')->nullable();
            $table->double('reward_points')->nullable();
            $table->integer('is_default')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->string('slug')->nullable();
            $table->unsignedBigInteger('creator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_unit_pricing');
    }
};
