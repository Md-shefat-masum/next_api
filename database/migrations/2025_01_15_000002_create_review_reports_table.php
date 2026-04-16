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
        Schema::create('review_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_id');
            $table->unsignedBigInteger('user_id');
            $table->string('reason')->nullable()->comment('spam, inappropriate, fake, other');
            $table->text('description')->nullable();
            $table->string('slug')->nullable();
            $table->tinyInteger('status')->default(0)->comment('0=>Pending; 1=>Reviewed; 2=>Resolved; 3=>Dismissed');
            $table->unsignedBigInteger('creator')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('review_id')->references('id')->on('product_reviews')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('creator')->references('id')->on('users')->onDelete('set null');
            
            // Index for faster queries
            $table->index(['review_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_reports');
    }
};

