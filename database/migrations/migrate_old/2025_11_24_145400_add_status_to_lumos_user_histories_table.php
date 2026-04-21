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
            $table->tinyInteger('status')->default(1)->after('data')->comment('1 = valid, 0 = invalid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_user_histories', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};

