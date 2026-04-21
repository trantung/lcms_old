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
        Schema::create('lms_activity_suggestions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id')->comment('ID từ listActivities.id');
            $table->unsignedBigInteger('step_id')->comment('ID từ steps.id');
            $table->longText('data_suggestion')->comment('Nội dung câu gợi ý từ OpenAI (3-4 câu)');
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index('activity_id');
            $table->index('step_id');
            $table->index(['activity_id', 'step_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_activity_suggestions');
    }
};
