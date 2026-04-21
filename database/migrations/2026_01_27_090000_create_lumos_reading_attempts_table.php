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
        Schema::create('lumos_reading_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lumos_reading_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('attempt_no')->default(1);
            $table->longText('overall_comment')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('lumos_reading_id')
                ->references('id')
                ->on('lumos_readings')
                ->onDelete('cascade');

            $table->foreign('user_id')
                ->references('id')
                ->on('lumos_users')
                ->onDelete('cascade');

            $table->unique(['lumos_reading_id', 'user_id', 'attempt_no'], 'lumos_reading_attempts_unique_attempt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_reading_attempts');
    }
};

