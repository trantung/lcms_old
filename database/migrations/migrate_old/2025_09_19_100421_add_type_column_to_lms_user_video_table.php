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
        Schema::table('lms_user_video', function (Blueprint $table) {
            if (!Schema::hasColumn('lms_user_video', 'type')) {
                $table->string('type')->default('video')->after('video_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_user_video', function (Blueprint $table) {
            if (Schema::hasColumn('lms_user_video', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};
