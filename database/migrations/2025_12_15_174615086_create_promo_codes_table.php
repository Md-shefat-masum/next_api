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
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->longText('description')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('expire_date')->nullable();
            $table->integer('type')->nullable();
            $table->double('value')->nullable();
            $table->double('minimum_order_amount')->nullable();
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
        Schema::dropIfExists('promo_codes');
    }
};
