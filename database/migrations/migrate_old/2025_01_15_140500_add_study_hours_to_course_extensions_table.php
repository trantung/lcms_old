<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->integer('study_hours')->nullable()->after('allow_preview')->comment('Tổng số giờ học dự kiến cho khóa học');
        });
    }

    public function down(): void
    {
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->dropColumn('study_hours');
        });
    }
};
