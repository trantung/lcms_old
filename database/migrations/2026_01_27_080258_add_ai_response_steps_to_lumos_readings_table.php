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
        Schema::table('lumos_readings', function (Blueprint $table) {
            $table->longText('ai_response_step1')->nullable()->after('ai_response');
            $table->longText('ai_response_step2')->nullable()->after('ai_response_step1');
            $table->longText('ai_response_step3')->nullable()->after('ai_response_step2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_readings', function (Blueprint $table) {
            $table->dropColumn([
                'ai_response_step1',
                'ai_response_step2',
                'ai_response_step3',
            ]);
        });
    }
};
