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
        Schema::table('api_user_question_parts', function (Blueprint $table) {
<<<<<<< HEAD:database/migrations/2024_07_08_081904_add_column_writing_task_into_api_user_question_part.php
            if (!Schema::hasColumn('api_user_question_parts', 'writing_task_number')) {
                $table->integer('writing_task_number')->default(2);
            }
=======
            $table->bigInteger('user_question_id')->change();
>>>>>>> production:database/migrations/migrate_old/2024_11_07_104213_change_type_.php
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
