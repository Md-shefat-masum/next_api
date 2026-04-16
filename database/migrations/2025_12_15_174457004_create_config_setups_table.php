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
        if (!Schema::hasTable('config_setups')) {
            Schema::create('config_setups', function (Blueprint $table) {
                $table->id();
                $table->string('icon')->nullable();
                $table->string('name')->nullable();
                $table->string('code')->nullable();
                $table->string('industry')->nullable();
                $table->tinyInteger('status')->default(1);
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
        Schema::dropIfExists('config_setups');
    }
};
