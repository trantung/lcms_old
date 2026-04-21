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
        Schema::create('sso_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 255)->unique()->comment('Unique session identifier');
            $table->unsignedBigInteger('user_id')->nullable()->comment('User ID if available');
            $table->text('token')->comment('Authentication token');
            $table->json('user_info')->nullable()->comment('User information in JSON format');
            $table->timestamp('expired_at')->nullable()->comment('Session expiration time');
            $table->timestamps();
            
            $table->index('session_id');
            $table->index('user_id');
            $table->index('expired_at');
            $table->index(['session_id', 'expired_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sso_sessions');
    }
};