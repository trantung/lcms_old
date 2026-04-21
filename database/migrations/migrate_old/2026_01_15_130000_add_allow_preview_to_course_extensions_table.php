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
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->tinyInteger('allow_preview')->default(0)->after('moodle_course_id')->comment('Cho phép học sinh xem khóa học dù chưa đăng ký (0: không, 1: có)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->dropColumn('allow_preview');
        });
    }
};

