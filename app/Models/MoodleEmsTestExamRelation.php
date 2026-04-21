<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MoodleEmsTestExamRelation extends Model
{
    use HasFactory;

    protected $table = 'moodle_ems_test_exam_relations';

    protected $fillable = [
        'moodle_activity_id',
        'ems_test_exam_id',
        'ems_test_exam_name',
        'ems_test_exam_data'
    ];

    protected $casts = [
        'ems_test_exam_data' => 'array'
    ];

    // Relationship with ApiMoodle
    public function moodleActivity()
    {
        return $this->belongsTo(ApiMoodle::class, 'moodle_activity_id');
    }
}