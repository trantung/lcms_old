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
        Schema::create('lumos_user_reading', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('lumos_reading_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('lumos_users')->onDelete('cascade');
            $table->foreign('lumos_reading_id')->references('id')->on('lumos_readings')->onDelete('cascade');
            $table->unique(['user_id', 'lumos_reading_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_user_reading');
    }
};

