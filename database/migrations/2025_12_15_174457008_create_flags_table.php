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
        if (!Schema::hasTable('flags')) {
            Schema::create('flags', function (Blueprint $table) {
                $table->id();
                $table->string('icon')->nullable();
                $table->string('name');
                $table->tinyInteger('status')->default(1);
                $table->tinyInteger('featured')->default(0);
                $table->string('slug')->nullable();
                $table->double('serial')->default(1);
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
        Schema::dropIfExists('flags');
    }
};
