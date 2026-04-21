<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Token system configuration (single product)
    |--------------------------------------------------------------------------
    |
    | - All amounts are integers (points/tokens).
    | - Timezone is used for "daily" rules (UTC+7 per requirement).
    |
    */

    'timezone' => env('TOKEN_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    // Initial token granted when a wallet is created for the first time
    'initial_grant' => (int) env('TOKEN_INITIAL_GRANT', 100),

    // Default rules (can be overridden by DB rules table if you enable it later)
    'rules' => [
        // Earn
        'daily_login' => 10,
        'share' => 20,
        'open_lesson' => 5,
        'context_finish' => 30,

        // Spend
        'context_customer_chat' => 10,
        'ai_grading' => 30,
        'writing_task1' => 30,
        'writing_task2' => 30,
    ],
];


