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
            $table->datetime('deadline')->nullable()->after('lumos_reading_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_user_reading', function (Blueprint $table) {
            $table->dropColumn('deadline');
        });
    }
};
