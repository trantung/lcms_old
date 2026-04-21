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
        Schema::create('ems_question_prepares', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_vocabulary_id')->nullable();
            $table->text('data_import');
            $table->text('openai_response')->nullable();
            $table->unsignedBigInteger('ems_question_id')->nullable()->default(0);
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ems_question_prepares');
    }
};
