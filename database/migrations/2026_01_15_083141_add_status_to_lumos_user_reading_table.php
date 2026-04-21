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
        Schema::table('lumos_user_reading', function (Blueprint $table) {
            $table->tinyInteger('status')->default(0)->after('deadline')->comment('0: không có deadline, 1: có deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_user_reading', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
