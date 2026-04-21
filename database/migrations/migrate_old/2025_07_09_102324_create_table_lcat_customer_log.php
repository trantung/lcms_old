<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lcat_customer_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('context_customer_id')->default(0);
            $table->string('user_id')->nullable();
            $table->string('file_path')->nullable();
            $table->longText('lcat_response')->nullable();
            $table->longText('lcat_format')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lcat_customer_logs');
    }
    
};
