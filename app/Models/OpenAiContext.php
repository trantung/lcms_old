<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpenAiContext extends Model
{
    use HasFactory;
    use SoftDeletes;
    
    protected $table = "openai_contexts";
    public $fillable = ['prompt', 'system_role', 'user_role', 'context', 'task_content', 'status', 'context_ai', 'task1', 'task2', 'task3', 'image_url', 'tasks', 'greeting', 'number_click', 'name', 'suggestion_for_new_chat', 'level',  'level_ai_voice', 'file_path_ai_voice_greeting'];
    public $timestamps = true;
    
    /**
     * Relationship with categories through pivot table
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'context_category', 'openai_context_id', 'category_id');
    }
}
