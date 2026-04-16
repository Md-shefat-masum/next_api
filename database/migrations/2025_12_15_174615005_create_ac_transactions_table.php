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
        if (!Schema::hasTable('ac_transactions')) {
            Schema::create('ac_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->date('transaction_date')->nullable();
                $table->unsignedBigInteger('debit_account_id')->nullable();
                $table->unsignedBigInteger('credit_account_id')->nullable();
                $table->double('debit_amt');
                $table->double('credit_amt');
                $table->unsignedBigInteger('ref_accounts_id')->nullable();
                $table->unsignedBigInteger('ref_moneytransfer_id')->nullable();
                $table->unsignedBigInteger('ref_moneydeposits_id')->nullable();
                $table->unsignedBigInteger('ref_salespayments_id')->nullable();
                $table->unsignedBigInteger('ref_salespaymentsreturn_id')->nullable();
                $table->unsignedBigInteger('ref_purchasepayments_id')->nullable();
                $table->unsignedBigInteger('ref_purchasepaymentsreturn_id')->nullable();
                $table->unsignedBigInteger('ref_expense_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->date('created_date')->nullable();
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
        Schema::dropIfExists('ac_transactions');
    }
};
