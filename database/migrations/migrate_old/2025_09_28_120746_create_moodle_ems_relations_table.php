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
        Schema::create('moodle_ems_relations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_id')->comment('ID của data trong Moodle');
            $table->unsignedBigInteger('ems_exercise_id')->comment('ID của exercise trong EMS');
            $table->string('ems_exercise_name')->nullable()->comment('Tên exercise trong EMS');
            $table->json('ems_exercise_data')->nullable()->comment('Dữ liệu exercise từ EMS');
            $table->timestamps();
            
            // Indexes
            $table->index('moodle_id');
            $table->index('ems_exercise_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moodle_ems_relations');
    }
};
