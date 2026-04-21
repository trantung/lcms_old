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
        Schema::table('seo_articles', function (Blueprint $table) {
            $table->integer('token_input')->default(0)->after('tokens_used')->comment('Số token input');
            $table->integer('token_output')->default(0)->after('token_input')->comment('Số token output');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seo_articles', function (Blueprint $table) {
            $table->dropColumn(['token_input', 'token_output']);
        });
    }
};
