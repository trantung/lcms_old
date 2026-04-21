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
        Schema::table('lms_activity', function (Blueprint $table) {
            $table->tinyInteger('status')->default(0)->after('visible')->comment('0: chưa xử lý, 1: đã xử lý');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_activity', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
