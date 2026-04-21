<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider selection
    |--------------------------------------------------------------------------
    |
    | You can switch between different AI providers per feature.
    | Current supported providers: "openai", "gemini".
    |
    */

    'writing_task1_provider' => env('WRITING_TASK1_PROVIDER', 'gemini'),
    'writing_task2_provider' => env('WRITING_TASK2_PROVIDER', 'gemini'),
];


