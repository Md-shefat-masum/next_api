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
        Schema::create('general_infos', function (Blueprint $table) {
            $table->id();
            $table->longText('short_description')->nullable();
            $table->longText('address')->nullable();
            $table->longText('google_map_link')->nullable();
            $table->longText('meta_description')->nullable();
            $table->longText('custom_css')->nullable();
            $table->longText('custom_js')->nullable();
            $table->longText('header_script')->nullable();
            $table->longText('footer_script')->nullable();
            $table->integer('google_analytic_status')->nullable();
            $table->integer('google_tag_manager_status')->nullable();
            $table->integer('fb_pixel_status')->nullable();
            $table->integer('messenger_chat_status')->nullable();
            $table->integer('tawk_chat_status')->nullable();
            $table->integer('crisp_chat_status')->nullable();
            $table->integer('guest_checkout')->nullable()->default(1);
            $table->longText('about_us')->nullable();
            $table->string('slug')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('creator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('general_infos');
    }
};
