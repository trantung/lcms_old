<?php

namespace App\Token\Models;

use Illuminate\Database\Eloquent\Model;

class WritingTask2AiLog extends Model
{
    protected $table = 'writing_task2_ai_logs';

    protected $fillable = [
        'request_id',
        'user_id',
        'lang',
        'question_text',
        'essay_text',
        'model',
        'prompt_version',
        'system_prompt',
        'openai_response',
        'openai_raw',
        'input_tokens',
        'output_tokens',
        'status',
        'progress_status',
        'error_message',
    ];

    protected $casts = [
        'openai_raw' => 'array',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
    ];
}


