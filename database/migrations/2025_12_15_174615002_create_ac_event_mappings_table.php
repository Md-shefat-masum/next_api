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
        if (!Schema::hasTable('ac_event_mappings')) {
            Schema::create('ac_event_mappings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('debit_account_id')->nullable();
                $table->unsignedBigInteger('credit_account_id')->nullable();
                $table->unsignedBigInteger('secondary_debit_account_id')->nullable();
                $table->unsignedBigInteger('secondary_credit_account_id')->nullable();
                $table->integer('is_active')->nullable()->default(1);
                $table->text('note')->nullable();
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
        Schema::dropIfExists('ac_event_mappings');
    }
};
