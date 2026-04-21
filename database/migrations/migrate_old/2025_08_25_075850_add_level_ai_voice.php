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
        Schema::table('openai_contexts', function (Blueprint $table) {
            $table->string('level_ai_voice')->after('context_ai')->default('B1');
            $table->string('file_path_ai_voice_greeting')->after('context_ai')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('openai_contexts', function (Blueprint $table) {
            $table->dropColumn('level_ai_voice');
            $table->dropColumn('file_path_ai_voice_greeting');
        });
    }
};
