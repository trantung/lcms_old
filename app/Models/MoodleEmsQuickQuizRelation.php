<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MoodleEmsQuickQuizRelation extends Model
{
    use HasFactory;

    protected $table = 'moodle_ems_quickquiz_relations';

    protected $fillable = [
        'moodle_activity_id',
        'ems_quickquiz_id',
        'ems_quickquiz_name',
        'ems_quickquiz_data'
    ];

    protected $casts = [
        'ems_quickquiz_data' => 'array'
    ];
}
