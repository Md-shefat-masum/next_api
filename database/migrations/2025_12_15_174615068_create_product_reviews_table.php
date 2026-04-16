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
        if (!Schema::hasTable('product_reviews')) {
            Schema::create('product_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('user_id');
                $table->double('rating')->default(0);
                $table->longText('review')->nullable();
                $table->longText('reply')->nullable();
                $table->string('slug');
                $table->tinyInteger('status')->default(0)->comment('0=>Pending; 1=>Approved');
                $table->unsignedBigInteger('creator')->nullable();
                $table->timestamps();
            });
        } else {
            // Add missing columns if table exists
            Schema::table('product_reviews', function (Blueprint $table) {
                if (!Schema::hasColumn('product_reviews', 'slug')) {
                    $table->string('slug')->after('reply');
                }
                if (!Schema::hasColumn('product_reviews', 'creator')) {
                    $table->unsignedBigInteger('creator')->nullable()->after('status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
