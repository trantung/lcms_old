<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `user_id` VARCHAR(255) NULL COMMENT 'EMS student id (string) if provided'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `lang` VARCHAR(5) NOT NULL DEFAULT 'en' COMMENT 'Language: en|vi'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `question_text` TEXT NOT NULL COMMENT 'Writing Task 2 prompt text'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `essay_text` LONGTEXT NOT NULL COMMENT 'Student essay text'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `model` VARCHAR(255) NULL COMMENT 'OpenAI model used'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `prompt_version` VARCHAR(30) NOT NULL DEFAULT 'v1' COMMENT 'Prompt version for reproducibility'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `system_prompt` LONGTEXT NULL COMMENT 'System prompt used for this request'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `openai_response` LONGTEXT NULL COMMENT 'Assistant response content (JSON string)'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `openai_raw` JSON NULL COMMENT 'Raw OpenAI response payload (debug/audit)'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `input_tokens` INT NULL COMMENT 'Prompt tokens from usage'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `output_tokens` INT NULL COMMENT 'Completion tokens from usage'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'success' COMMENT 'success|error'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `error_message` TEXT NULL COMMENT 'Error message if status=error'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Created time'");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Updated time'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `user_id` VARCHAR(255) NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `lang` VARCHAR(5) NOT NULL DEFAULT 'en' COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `question_text` TEXT NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `essay_text` LONGTEXT NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `model` VARCHAR(255) NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `prompt_version` VARCHAR(30) NOT NULL DEFAULT 'v1' COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `system_prompt` LONGTEXT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `openai_response` LONGTEXT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `openai_raw` JSON NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `input_tokens` INT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `output_tokens` INT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'success' COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `error_message` TEXT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
        DB::statement("ALTER TABLE `writing_task2_ai_logs` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
    }
};


