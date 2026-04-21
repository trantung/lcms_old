<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContextCategory extends Model
{
    use HasFactory;
    
    protected $table = "context_category";
    public $fillable = ['openai_context_id', 'category_id'];
    public $timestamps = true;
}
