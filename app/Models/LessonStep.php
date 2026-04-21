<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonStep extends Model
{
    protected $fillable = [
        'course_id',
        'course_title',
        'section_id',
        'section_title',
        'section_order',
        'lesson_id',
        'lesson_title',
        'openai_response',
        'steps',
        'status',
        'error_message',
        'job_id'
    ];

    protected $casts = [
        'steps' => 'array',
        'section_order' => 'integer'
    ];

    /**
     * Find or create a lesson step record
     */
    public static function findOrCreateForLesson($courseId, $courseTitle, $sectionId, $sectionTitle, $sectionOrder, $lessonId, $lessonTitle)
    {
        return self::firstOrCreate(
            [
                'course_id' => $courseId,
                'section_id' => $sectionId,
                'lesson_id' => $lessonId
            ],
            [
                'course_title' => $courseTitle,
                'section_title' => $sectionTitle,
                'section_order' => $sectionOrder,
                'lesson_title' => $lessonTitle,
                'status' => 'pending'
            ]
        );
    }

    /**
     * Get the Moodle mapping for this lesson step
     */
    public function moodleMapping()
    {
        return $this->hasOne(LessonStepMoodleMapping::class);
    }
}
