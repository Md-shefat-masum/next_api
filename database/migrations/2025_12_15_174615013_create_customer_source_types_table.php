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
        if (!Schema::hasTable('customer_source_types')) {
            Schema::create('customer_source_types', function (Blueprint $table) {
                $table->id();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('creator')->nullable();
                $table->string('status');
                $table->timestamps();
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_source_types');
    }
};
