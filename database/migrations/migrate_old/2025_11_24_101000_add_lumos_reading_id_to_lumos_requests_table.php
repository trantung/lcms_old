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
        Schema::table('lumos_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('lumos_reading_id')->nullable()->after('id');
            $table->foreign('lumos_reading_id')->references('id')->on('lumos_readings')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_requests', function (Blueprint $table) {
            $table->dropForeign(['lumos_reading_id']);
            $table->dropColumn('lumos_reading_id');
        });
    }
};

