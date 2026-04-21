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

        // token_wallets
        DB::statement("ALTER TABLE `token_wallets` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `user_id` VARCHAR(255) NOT NULL COMMENT 'EMS student id (string) - key used by FE/context_customers.user_id'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `balance` BIGINT NOT NULL DEFAULT 0 COMMENT 'Current token balance'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `lifetime_earned` BIGINT NOT NULL DEFAULT 0 COMMENT 'Total tokens credited (all-time)'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `lifetime_spent` BIGINT NOT NULL DEFAULT 0 COMMENT 'Total tokens debited (all-time)'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Created time'");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Updated time'");

        // token_transactions
        DB::statement("ALTER TABLE `token_transactions` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `user_id` VARCHAR(255) NOT NULL COMMENT 'EMS student id (string)'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `amount` BIGINT NOT NULL COMMENT 'Signed amount: +credit, -debit'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `type` VARCHAR(20) NOT NULL COMMENT 'grant|earn|spend|refund|adjust'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `reason_code` VARCHAR(60) NOT NULL COMMENT 'Rule code: daily_login|share|open_lesson|context_customer_chat|ai_grading|...'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `ref_type` VARCHAR(60) NULL COMMENT 'Idempotency reference type (day/share/lesson/chat_message/grading/...)'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `ref_id` VARCHAR(120) NULL COMMENT 'Idempotency reference id (YYYY-MM-DD, uuid, lesson id, ...)'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `meta` JSON NULL COMMENT 'Extra metadata (ip, ua, channel, etc.)'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Created time'");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Updated time'");

        // token_rules
        DB::statement("ALTER TABLE `token_rules` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `code` VARCHAR(60) NOT NULL COMMENT 'Rule code (unique): daily_login|share|open_lesson|context_customer_chat|ai_grading|...'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `amount` BIGINT NOT NULL COMMENT 'Rule amount (positive number, interpreted by direction)'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Enable/disable rule'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `direction` VARCHAR(10) NOT NULL DEFAULT 'credit' COMMENT 'credit=earn/grant, debit=spend'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `daily_limit` INT NULL COMMENT 'Optional: max times per day'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `cooldown_seconds` INT NULL COMMENT 'Optional: cooldown in seconds'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `meta` JSON NULL COMMENT 'Extra rule config'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Created time'");
        DB::statement("ALTER TABLE `token_rules` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Updated time'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Remove comments by setting empty comment
        DB::statement("ALTER TABLE `token_wallets` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `user_id` VARCHAR(255) NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `balance` BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `lifetime_earned` BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `lifetime_spent` BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_wallets` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");

        DB::statement("ALTER TABLE `token_transactions` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `user_id` VARCHAR(255) NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `amount` BIGINT NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `type` VARCHAR(20) NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `reason_code` VARCHAR(60) NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `ref_type` VARCHAR(60) NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `ref_id` VARCHAR(120) NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `meta` JSON NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_transactions` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");

        DB::statement("ALTER TABLE `token_rules` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `code` VARCHAR(60) NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `amount` BIGINT NOT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `direction` VARCHAR(10) NOT NULL DEFAULT 'credit' COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `daily_limit` INT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `cooldown_seconds` INT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `meta` JSON NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
        DB::statement("ALTER TABLE `token_rules` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''");
    }
};


