<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LmsStudentHistory extends Model
{
    protected $table = 'lms_student_history';
    
    protected $fillable = [
        'student_id',
        'content',
        'feedback'
    ];

    protected $casts = [
        'content' => 'array'
    ];
}
