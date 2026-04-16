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
        if (!Schema::hasTable('customer_contact_histories')) {
            Schema::create('customer_contact_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->date('date')->nullable();
                $table->text('note')->nullable();
                $table->string('contact_history_status');
                $table->string('priority');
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
        Schema::dropIfExists('customer_contact_histories');
    }
};
