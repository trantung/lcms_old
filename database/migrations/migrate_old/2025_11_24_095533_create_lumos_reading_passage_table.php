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
        Schema::create('lumos_reading_passage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lumos_reading_id');
            $table->string('code');
            $table->longText('content');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('hint_id')->nullable();
            $table->timestamps();

            $table->foreign('lumos_reading_id')->references('id')->on('lumos_readings')->onDelete('cascade');
            $table->foreign('role_id')->references('id')->on('lumos_roles')->onDelete('set null');
            $table->foreign('hint_id')->references('id')->on('lumos_hints')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_reading_passage');
    }
};

