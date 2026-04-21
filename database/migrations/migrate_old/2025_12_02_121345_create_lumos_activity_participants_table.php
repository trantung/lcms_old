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
        Schema::create('lumos_activity_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id')->comment('ID hoạt động');
            $table->unsignedBigInteger('teacher_id')->nullable()->comment('ID giáo viên (có thể null)');
            $table->unsignedBigInteger('student_id')->nullable()->comment('ID học sinh');
            $table->timestamps();
            
            $table->index(['activity_id', 'teacher_id', 'student_id'], 'lumos_act_participants_idx');
            $table->index('activity_id', 'lumos_act_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_activity_participants');
    }
};

