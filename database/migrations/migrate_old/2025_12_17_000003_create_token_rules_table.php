<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique(); // daily_login|share|open_lesson|context_customer_chat|ai_grading|...
            $table->bigInteger('amount'); // positive for earn/grant, negative for spend (or store positive and interpret per rule)
            $table->boolean('enabled')->default(true);

            // Optional governance
            $table->string('direction', 10)->default('credit'); // credit|debit (helps UI/admin)
            $table->integer('daily_limit')->nullable(); // max times/day (optional)
            $table->integer('cooldown_seconds')->nullable(); // optional cooldown

            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_rules');
    }
};


