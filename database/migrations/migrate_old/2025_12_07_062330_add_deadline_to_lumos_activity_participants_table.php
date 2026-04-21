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
        Schema::table('lumos_activity_participants', function (Blueprint $table) {
            $table->dateTime('deadline')->nullable()->after('student_id')->comment('Thời hạn hoàn thành bài tập');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_activity_participants', function (Blueprint $table) {
            $table->dropColumn('deadline');
        });
    }
};
