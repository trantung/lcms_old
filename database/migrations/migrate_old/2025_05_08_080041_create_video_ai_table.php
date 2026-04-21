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
        Schema::create('video_ai', function (Blueprint $table) {
            $table->id();
            $table->string('topic')->nullable();
            $table->string('name')->nullable();
            $table->longText('content')->nullable();
            $table->string('file_path')->nullable();
            $table->bigInteger('user_id');
            $table->timestamps();
            
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_ai');
    }
};
