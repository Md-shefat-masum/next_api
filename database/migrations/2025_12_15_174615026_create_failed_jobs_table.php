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
        // Laravel's jobs migration already creates failed_jobs table
        // So we just add our custom fields if table exists
        if (Schema::hasTable('failed_jobs')) {
            Schema::table('failed_jobs', function (Blueprint $table) {
                if (!Schema::hasColumn('failed_jobs', 'slug')) {
                    $table->string('slug')->nullable()->after('failed_at');
                }
                if (!Schema::hasColumn('failed_jobs', 'status')) {
                    $table->tinyInteger('status')->default(1)->after('slug');
                }
                if (!Schema::hasColumn('failed_jobs', 'creator')) {
                    $table->unsignedBigInteger('creator')->nullable()->after('status');
                }
            });
        } else {
            // Fallback: create table if it doesn't exist (shouldn't happen)
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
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
        // Only drop our custom columns, not the entire table
        if (Schema::hasTable('failed_jobs')) {
            Schema::table('failed_jobs', function (Blueprint $table) {
                if (Schema::hasColumn('failed_jobs', 'slug')) {
                    $table->dropColumn('slug');
                }
                if (Schema::hasColumn('failed_jobs', 'status')) {
                    $table->dropColumn('status');
                }
                if (Schema::hasColumn('failed_jobs', 'creator')) {
                    $table->dropColumn('creator');
                }
            });
        }
    }
};
