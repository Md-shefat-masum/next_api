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
        if (!Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->string('user_unique_cart_no');
                $table->unsignedBigInteger('product_id');
                $table->integer('color_id')->nullable();
                $table->integer('size_id')->nullable();
                $table->integer('region_id')->nullable();
                $table->integer('sim_id')->nullable();
                $table->integer('storage_id')->nullable();
                $table->integer('warrenty_id')->nullable();
                $table->integer('device_condition_id')->nullable();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->double('qty');
                $table->double('unit_price');
                $table->double('total_price');
                $table->string('slug')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedBigInteger('creator')->nullable();
                $table->timestamps();
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
