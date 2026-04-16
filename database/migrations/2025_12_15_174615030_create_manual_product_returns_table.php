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
        Schema::create('manual_product_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_code')->comment('Unique return code: MR{YYMM}{0001}');
            $table->unsignedBigInteger('customer_id');
            $table->date('return_date');
            $table->text('return_reason')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0.00);
            $table->decimal('total', 10, 2)->default(0.00);
            $table->enum('refund_method', ['wallet'])->default('wallet')->comment('Manual returns always go to wallet');
            $table->enum('refund_status', ['pending', 'completed'])->default('completed');
            $table->text('note')->nullable();
            $table->enum('return_status', ['approved', 'pending', 'rejected'])->default('approved');
            $table->unsignedBigInteger('creator')->nullable();
            $table->string('slug')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manual_product_returns');
    }
};
