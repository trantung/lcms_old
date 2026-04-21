<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoArticle extends Model
{
    protected $table = 'seo_articles';
    
    protected $fillable = [
        'user_id',
        'ai_provider',
        'title',
        'topic',
        'keyword',
        'word_count',
        'keyword_percentage',
        'h2_h3_structure',
        'openai_response',
        'html_content',
        'file_path',
        'tokens_used',
        'token_input',
        'token_output'
    ];
    
    protected $casts = [
        'h2_h3_structure' => 'array',
        'openai_response' => 'array',
        'word_count' => 'integer',
        'keyword_percentage' => 'decimal:2',
        'tokens_used' => 'integer',
        'token_input' => 'integer',
        'token_output' => 'integer'
    ];
}
