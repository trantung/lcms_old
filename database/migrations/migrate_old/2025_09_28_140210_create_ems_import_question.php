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
        Schema::create('ems_import_questions', function (Blueprint $table) {
            $table->id();
            $table->longText('data_import')->nullable();
            $table->string('question_id')->default(0);
            $table->tinyInteger('status')->default(0);
            $table->longText('response')->nullable();
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ems_import_questions');
    }
};
