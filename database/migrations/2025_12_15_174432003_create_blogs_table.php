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
        if (!Schema::hasTable('blogs')) {
            Schema::create('blogs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('image');
                $table->string('title');
                $table->mediumText('short_description')->nullable();
                $table->longText('description')->nullable();
                $table->string('tags')->nullable();
                $table->string('slug');
                $table->tinyInteger('status')->default(1);
                $table->string('meta_title')->nullable();
                $table->string('meta_keywords')->nullable();
                $table->longText('meta_description')->nullable();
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
        Schema::dropIfExists('blogs');
    }
};
