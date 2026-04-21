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
        Schema::create('lumos_reading_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lumos_reading_id');
            $table->integer('prompt_step_id');
            $table->timestamps();
            
            // Add foreign key constraint
            $table->foreign('lumos_reading_id')
                ->references('id')
                ->on('lumos_readings')
                ->onDelete('cascade');
            
            // Add indexes for better performance
            $table->index('lumos_reading_id');
            $table->index('prompt_step_id');
            $table->index(['lumos_reading_id', 'prompt_step_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_reading_status');
    }
};
