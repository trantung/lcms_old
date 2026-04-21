<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('writing_task1_ai_logs', function (Blueprint $table) {
            $table->string('request_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('writing_task1_ai_logs', function (Blueprint $table) {
            $table->dropUnique(['request_id']);
            $table->dropColumn('request_id');
        });
    }
};


