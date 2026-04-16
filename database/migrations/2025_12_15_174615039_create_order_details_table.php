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
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->integer('store_id')->nullable();
            $table->integer('color_id')->nullable();
            $table->integer('size_id')->nullable();
            $table->integer('region_id')->nullable();
            $table->integer('sim_id')->nullable();
            $table->integer('storage_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('warehouse_room_id')->nullable();
            $table->unsignedBigInteger('warehouse_room_cartoon_id')->nullable();
            $table->integer('warrenty_id')->nullable();
            $table->integer('device_condition_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->double('qty')->nullable();
            $table->double('unit_price')->nullable();
            $table->double('total_price')->nullable();
            $table->double('special_discount')->nullable();
            $table->double('reward_points')->nullable();
            $table->string('slug')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('creator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
