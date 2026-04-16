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
        if (!Schema::hasTable('about_us')) {
            Schema::create('about_us', function (Blueprint $table) {
                $table->id();
                $table->string('banner_bg')->nullable();
                $table->string('image')->nullable();
                $table->string('section_sub_title')->nullable();
                $table->string('section_title')->nullable();
                $table->longText('section_description')->nullable();
                $table->string('btn_icon_class')->nullable();
                $table->string('btn_text')->nullable();
                $table->string('btn_link')->nullable();
                $table->string('slug')->nullable();
                $table->tinyInteger('status')->default(1);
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
        Schema::dropIfExists('about_us');
    }
};
