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
        if (!Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_category_id')->nullable();
                $table->unsignedBigInteger('customer_source_type_id')->nullable();
                $table->unsignedBigInteger('reference_by')->nullable();
                $table->double('due')->nullable();
                $table->double('paid')->nullable();
                $table->double('balance')->nullable();
                $table->timestamp('last_buy')->nullable();
                $table->timestamp('last_transaction')->nullable();
                $table->text('address')->nullable();
                $table->double('available_advance');
                $table->text('info')->nullable();
                $table->unsignedBigInteger('creator')->nullable();
                $table->string('status');
                $table->string('slug')->nullable();
                $table->timestamps();
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
