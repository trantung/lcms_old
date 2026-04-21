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
        Schema::create('lumos_user_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->integer('step_id');
            $table->longText('data');
            $table->unsignedBigInteger('lumos_reading_id')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('lumos_users')->onDelete('cascade');
            $table->foreign('lumos_reading_id')->references('id')->on('lumos_readings')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_user_histories');
    }
};

