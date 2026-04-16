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
        // Laravel already creates migrations table, so we just add custom fields if needed
        if (!Schema::hasTable('migrations')) {
            Schema::create('migrations', function (Blueprint $table) {
                $table->id();
                $table->string('migration');
                $table->integer('batch');
            });
        }
        
        // Add custom fields if they don't exist
        if (Schema::hasTable('migrations')) {
            Schema::table('migrations', function (Blueprint $table) {
                if (!Schema::hasColumn('migrations', 'slug')) {
                    $table->string('slug')->nullable()->after('batch');
                }
                if (!Schema::hasColumn('migrations', 'status')) {
                    $table->tinyInteger('status')->default(1)->after('slug');
                }
                if (!Schema::hasColumn('migrations', 'creator')) {
                    $table->unsignedBigInteger('creator')->nullable()->after('status');
                }
                if (!Schema::hasColumn('migrations', 'created_at')) {
                    $table->timestamps();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('migrations');
    }
};
