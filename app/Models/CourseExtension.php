<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CourseExtension extends Model
{
    protected $table = 'course_extensions';
    
    protected $fillable = [
        'moodle_course_id',
        'additional_data',
        'allow_preview',
        'study_hours'
    ];
    
    protected $casts = [
        'additional_data' => 'array',
        'allow_preview' => 'integer',
        'study_hours' => 'integer'
    ];
    
    /**
     * Get course types for this course extension
     */
    public function courseTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            CourseType::class,
            'course_course_types',
            'moodle_course_id',
            'course_type_id'
        );
    }
    
    /**
     * Get course extension by Moodle course ID
     */
    public static function getByMoodleCourseId($courseId)
    {
        return self::where('moodle_course_id', $courseId)->first();
    }
    
    /**
     * Create or update course extension with multiple course types
     */
    public static function createOrUpdate($courseId, $courseTypeIds, $additionalData = null)
    {
        $extension = self::updateOrCreate(
            ['moodle_course_id' => $courseId],
            ['additional_data' => $additionalData]
        );
        
        // Sync course types
        if (is_array($courseTypeIds)) {
            $extension->courseTypes()->sync($courseTypeIds);
        }
        
        return $extension;
    }
    
    /**
     * Get course type IDs for a course
     */
    public static function getCourseTypeIds($courseId)
    {
        $extension = self::getByMoodleCourseId($courseId);
        if ($extension) {
            return $extension->courseTypes()->pluck('course_types.id')->toArray();
        }
        return [];
    }
}
