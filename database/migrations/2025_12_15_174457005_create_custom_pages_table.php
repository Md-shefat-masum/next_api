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
        if (!Schema::hasTable('custom_pages')) {
            Schema::create('custom_pages', function (Blueprint $table) {
                $table->id();
                $table->string('image')->nullable();
                $table->string('page_title')->nullable();
                $table->longText('description')->nullable();
                $table->string('slug');
                $table->tinyInteger('status')->default(1);
                $table->string('meta_title')->nullable();
                $table->string('meta_keyword')->nullable();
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
        Schema::dropIfExists('custom_pages');
    }
};
