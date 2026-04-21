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
        Schema::create('context_customers', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('openai_context_id')->default(0);
            $table->string('user_id')->nullable();
            $table->integer('number_task_done')->default(0);
            $table->integer('is_finish')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('context_customers');
    }
};
