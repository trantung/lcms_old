<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MoodleEmsReadingFlowRelation extends Model
{
    use HasFactory;

    protected $table = 'moodle_ems_readingflow_relations';

    protected $fillable = [
        'moodle_activity_id',
        'lumos_reading_id',
        'lumos_reading_title',
        'lumos_reading_slug',
        'lumos_reading_data'
    ];

    protected $casts = [
        'lumos_reading_data' => 'array'
    ];
}

