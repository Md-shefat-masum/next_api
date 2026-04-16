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
        if (!Schema::hasTable('error_logs')) {
            Schema::create('error_logs', function (Blueprint $table) {
                $table->id();
                $table->string('file_name')->nullable();
                $table->integer('line_number')->nullable();
                $table->text('error_message');
                $table->string('endpoint')->nullable();
                $table->string('method', 10)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('region', 100)->nullable();
                $table->string('exception_class')->nullable();
                $table->unsignedInteger('status_code')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->json('metadata')->nullable(); // For trace, context, fixed status, etc.
                $table->timestamp('occurred_at');
                $table->timestamps();

            // Indexes for better query performance
                $table->index('occurred_at');
                $table->index('status_code');
                $table->index('user_id');
                $table->index('file_name');
                $table->index(['endpoint', 'method']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('error_logs');
    }
};
