<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonStepMoodleMapping extends Model
{
    protected $fillable = [
        'lesson_step_id',
        'moodle_course_id',
        'moodle_section_id',
        'moodle_activity_id',
        'sync_status',
        'error_message',
    ];

    /**
     * Get the lesson step that owns this mapping
     */
    public function lessonStep()
    {
        return $this->belongsTo(LessonStep::class);
    }
}
