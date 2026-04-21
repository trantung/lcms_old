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
            $table->text('suggestion_for_new_chat')->after('context_ai')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('openai_contexts', function (Blueprint $table) {
            $table->dropColumn('suggestion_for_new_chat');
        });
    }
};
