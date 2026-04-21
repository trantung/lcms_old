<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    
    protected $table = "categories";
    public $fillable = ['name', 'status'];
    public $timestamps = true;
    
    /**
     * Relationship with contexts through pivot table
     */
    public function contexts()
    {
        return $this->belongsToMany(OpenAiContext::class, 'context_category', 'category_id', 'openai_context_id');
    }
}
