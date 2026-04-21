<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class EmsQuestionPrepare extends Model
{
    use HasFactory;
    protected $table = "ems_question_prepares";
    public $fillable = ['moodle_vocabulary_id', 'data_import', 'status', 'ems_question_id', 'openai_response'];
    public $timestamps = true;
    
}
