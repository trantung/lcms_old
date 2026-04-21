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
        Schema::create('moodle_topics', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // stepbystep, quickquiz, testexam, hvp, checkmatepdf, etc.
            $table->string('code');
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moodle_topics');
    }
};
