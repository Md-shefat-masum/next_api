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
        Schema::create('product_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_cartoon_id')->nullable();
            $table->unsignedBigInteger('product_supplier_id')->nullable();
            $table->unsignedBigInteger('product_order_quotation_id')->nullable();
            $table->date('sale_date')->nullable();
            $table->date('due_date')->nullable();
            $table->double('subtotal');
            $table->integer('discount_amount')->nullable();
            $table->double('calculated_discount_amount');
            $table->string('order_status');
            $table->text('other_charge_type')->nullable();
            $table->double('other_charge_percentage');
            $table->double('other_charge_amount');
            $table->double('round_off_from_total');
            $table->double('decimal_round_off')->nullable();
            $table->double('total');
            $table->double('paid_amount')->nullable();
            $table->double('due_amount')->nullable();
            $table->text('note')->nullable();
            $table->integer('is_returned');
            $table->text('return_ids')->nullable();
            $table->double('delivery_fee')->nullable();
            $table->text('address')->nullable();
            $table->text('order_note')->nullable();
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
        Schema::dropIfExists('product_orders');
    }
};
