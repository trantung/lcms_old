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
        Schema::create('lumos_class_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lumos_class_id');
            $table->unsignedBigInteger('student_id')->comment('ID học sinh');
            $table->timestamps();
            
            $table->foreign('lumos_class_id')->references('id')->on('lumos_class')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->unique(['lumos_class_id', 'student_id'], 'lumos_class_student_unique');
            $table->index(['lumos_class_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_class_students');
    }
};

