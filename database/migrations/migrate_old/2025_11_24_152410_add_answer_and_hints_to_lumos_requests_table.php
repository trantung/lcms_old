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
            $table->text('answer')->nullable()->after('is_order')->comment('Answer for the request');
            $table->text('a_hint_01')->nullable()->after('answer')->comment('AI hint 01');
            $table->text('a_hint_02')->nullable()->after('a_hint_01')->comment('AI hint 02');
            $table->text('a_hint_03')->nullable()->after('a_hint_02')->comment('AI hint 03');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_requests', function (Blueprint $table) {
            $table->dropColumn(['answer', 'a_hint_01', 'a_hint_02', 'a_hint_03']);
        });
    }
};

