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
        if (!Schema::hasTable('ac_accounts')) {
            Schema::create('ac_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('count_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->unsignedBigInteger('parent_id');
                $table->string('account_type');
                $table->string('normal_balance');
                $table->integer('is_system_account')->nullable();
                $table->integer('is_control_account')->nullable();
                $table->double('balance');
                $table->text('note')->nullable();
                $table->unsignedBigInteger('delete_bit');
                $table->unsignedBigInteger('paymenttypes_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('expense_id')->nullable();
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
        Schema::dropIfExists('ac_accounts');
    }
};
