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
            $table->string('source')->default('lumos')->after('status')->comment('lumos: từ lumos, lms: từ admin/lms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_user_reading', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
