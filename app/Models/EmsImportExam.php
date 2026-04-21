<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmsImportExam extends Model
{
    protected $table = 'ems_import_exams';
    
    protected $fillable = [
        'topic_name',
        'ems_question_ids',
        'data_import',
        'data_response',
        'status'
    ];
    
    protected $casts = [
        'status' => 'integer',
    ];
}
