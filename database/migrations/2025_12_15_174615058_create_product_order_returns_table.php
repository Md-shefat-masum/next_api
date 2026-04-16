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
        Schema::create('product_order_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_order_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_id')->nullable();
            $table->unsignedBigInteger('product_warehouse_room_cartoon_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('return_date')->nullable();
            $table->text('return_reason')->nullable();
            $table->double('other_charge_amount');
            $table->double('discount_amount');
            $table->double('calculated_discount_amount');
            $table->double('round_off_from_total');
            $table->double('decimal_round_off');
            $table->double('subtotal');
            $table->double('total');
            $table->string('refund_method');
            $table->string('refund_status');
            $table->text('note')->nullable();
            $table->string('return_status');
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
        Schema::dropIfExists('product_order_returns');
    }
};
