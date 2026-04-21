<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoodleEmsRelation extends Model
{
    protected $table = 'moodle_ems_relations';
    
    protected $fillable = [
        'moodle_id',
        'ems_exercise_id',
        'ems_exercise_name',
        'ems_exercise_data',
        'order'
    ];
    
    protected $casts = [
        'ems_exercise_data' => 'array'
    ];
}
