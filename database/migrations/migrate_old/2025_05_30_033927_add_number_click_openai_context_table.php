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
            // $table->string('name')->nullable();
            // $table->string('image_url')->nullable();
            // $table->text('tasks')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('openai_contexts', function (Blueprint $table) {
            $table->dropColumn('name');
            $table->dropColumn('image_url');
            $table->dropColumn('tasks');
        });
    }
};
