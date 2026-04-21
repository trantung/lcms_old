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
            $table->longText('ai_response')->nullable()->after('questions');
            $table->string('type')->nullable()->after('ai_response');
            $table->tinyInteger('is_order')->default(0)->after('type')->comment('0 = Unordered, 1 = Ordered');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_requests', function (Blueprint $table) {
            $table->dropColumn(['ai_response', 'type', 'is_order']);
        });
    }
};

