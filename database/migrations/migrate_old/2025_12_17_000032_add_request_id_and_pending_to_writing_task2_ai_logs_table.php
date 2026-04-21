<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->string('request_id')->nullable()->unique()->after('id');
        });

        // Change default to pending to support async flow (existing rows remain unchanged)
        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->dropUnique(['request_id']);
            $table->dropColumn('request_id');
        });

        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('success')->change();
        });
    }
};


