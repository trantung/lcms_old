<?php
// app/Models/VideoAi.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoAi extends Model
{
    use HasFactory;
    
    protected $table = 'video_ai';
    
    protected $fillable = [
        'topic',
        'name',
        'content',
        'file_path',
        'user_id',
        'video_id'
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}