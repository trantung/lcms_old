<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Token\Models\TokenRule;

class TokenRuleSeeder extends Seeder
{
    public function run(): void
    {
        // Default rules: can be changed later in DB without code changes
        $defaults = [
            // Earn
            ['code' => 'daily_login', 'amount' => 50, 'direction' => 'credit'],
            ['code' => 'share', 'amount' => 20, 'direction' => 'credit'],
            ['code' => 'open_lesson', 'amount' => 5, 'direction' => 'credit'],
            ['code' => 'context_finish', 'amount' => 100, 'direction' => 'credit'],

            // Spend
            ['code' => 'context_customer_chat', 'amount' => 10, 'direction' => 'debit'],
            ['code' => 'ai_grading', 'amount' => 30, 'direction' => 'debit'],
            ['code' => 'writing_task1', 'amount' => 30, 'direction' => 'debit'],
            ['code' => 'writing_task2', 'amount' => 30, 'direction' => 'debit'],
        ];

        foreach ($defaults as $rule) {
            TokenRule::query()->updateOrCreate(
                ['code' => $rule['code']],
                [
                    'amount' => $rule['amount'],
                    'direction' => $rule['direction'],
                    'enabled' => true,
                ]
            );
        }
    }
}


