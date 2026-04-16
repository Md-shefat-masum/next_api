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
        if (!Schema::hasTable('category_sub_category_brands')) {
            Schema::create('category_sub_category_brands', function (Blueprint $table) {
                $table->id();
                $table->integer('category_id')->nullable();
                $table->integer('subcategory_id')->nullable();
                $table->integer('brand_id')->nullable();
                $table->longText('brand_short_content')->nullable();
                $table->longText('brand_content')->nullable();
                $table->integer('status')->nullable()->default(1);
                $table->string('slug')->nullable();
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
        Schema::dropIfExists('category_sub_category_brands');
    }
};
