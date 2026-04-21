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
        Schema::table('lumos_users', function (Blueprint $table) {
            $table->string('username')->unique()->nullable()->after('email')->comment('Username for login');
            $table->tinyInteger('lumos_role_id')->default(2)->after('username')->comment('1: admin, 2: giáo viên');
            $table->index('lumos_role_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lumos_users', function (Blueprint $table) {
            $table->dropIndex(['lumos_role_id']);
            $table->dropColumn(['username', 'lumos_role_id']);
        });
    }
};

