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
        Schema::create('product_purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_warehouse_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_cartoon_id')->nullable();
            $table->unsignedBigInteger('product_supplier_id')->nullable();
            $table->unsignedBigInteger('product_purchase_quotation_id')->nullable();
            $table->date('date')->nullable();
            $table->double('subtotal');
            $table->integer('discount_amount')->nullable();
            $table->double('calculated_discount_amount');
            $table->string('order_status');
            $table->text('other_charge_type')->nullable();
            $table->double('other_charge_percentage');
            $table->double('other_charge_amount');
            $table->double('round_off');
            $table->double('total');
            $table->text('note')->nullable();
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
        Schema::dropIfExists('product_purchase_returns');
    }
};
