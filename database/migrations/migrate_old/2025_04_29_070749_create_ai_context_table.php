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
        if (!Schema::hasTable('openai_contexts')) {
            Schema::create('openai_contexts', function (Blueprint $table) {
                $table->id();
                $table->text('prompt')->nullable();
                $table->text('system_role')->nullable();
                $table->text('user_role')->nullable();
                $table->text('context')->nullable();
                $table->text('task_content')->nullable();
                $table->integer('status')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('openai_contexts');
    }
};
