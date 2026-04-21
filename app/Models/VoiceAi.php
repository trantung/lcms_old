<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoiceAi extends Model
{
    use HasFactory;
    
    protected $table = "voice_ais";
    public $fillable = ['context_customer_id', 'lcat_log_id', 'file_path'];
    public $timestamps = true;
}
