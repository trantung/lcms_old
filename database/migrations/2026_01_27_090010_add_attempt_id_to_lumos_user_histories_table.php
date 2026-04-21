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
        Schema::table('lumos_user_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('attempt_id')
                ->nullable()
                ->after('lumos_reading_id');

            $table->foreign('attempt_id')
                ->references('id')
                ->on('lumos_reading_attempts')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_user_histories', function (Blueprint $table) {
            $table->dropForeign(['attempt_id']);
            $table->dropColumn('attempt_id');
        });
    }
};

