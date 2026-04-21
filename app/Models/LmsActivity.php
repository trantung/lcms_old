<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LmsActivity extends Model
{
    use HasFactory;
    
    protected $table = "lms_activity";
    
    public $fillable = [
        'course_id', 
        'section_id', 
        'activity_id', 
        'activity_type', 
        'activity_name',
        'activity_data',
        'position',
        'visible',
        'status'
    ];
    
    public $timestamps = true;
    
    protected $casts = [
        'activity_data' => 'array',
        'visible' => 'integer',
        'position' => 'integer'
    ];
    
    /**
     * Get activities by course ID
     */
    public static function getActivitiesByCourse($courseId)
    {
        return self::where('course_id', $courseId)
            ->orderBy('section_id')
            ->orderBy('position')
            ->get();
    }
    
    /**
     * Get activities by course ID and section ID
     */
    public static function getActivitiesByCourseAndSection($courseId, $sectionId)
    {
        return self::where('course_id', $courseId)
            ->where('section_id', $sectionId)
            ->orderBy('position')
            ->get();
    }
    
    /**
     * Get activities by type for a course
     */
    public static function getActivitiesByType($courseId, $activityType)
    {
        return self::where('course_id', $courseId)
            ->where('activity_type', $activityType)
            ->orderBy('section_id')
            ->orderBy('position')
            ->get();
    }
    
    /**
     * Sync activities for a course from Moodle data
     */
    public static function syncCourseActivities($courseId, $sectionsData)
    {
        // Get existing activities for this course
        $existingActivities = self::where('course_id', $courseId)->get()->keyBy(function($item) {
            return $item->section_id . '_' . $item->activity_id . '_' . $item->activity_type;
        });
        
        $processedKeys = [];
        
        foreach ($sectionsData as $section) {
            $sectionId = $section['id'];
            
            if (!empty($section['listActivities'])) {
                foreach ($section['listActivities'] as $activity) {
                    $activityId = $activity['id'];
                    $activityType = $activity['modname'];
                    $activityKey = $sectionId . '_' . $activityId . '_' . $activityType;
                    
                    $processedKeys[] = $activityKey;
                    
                    $activityData = [
                        'course_id' => $courseId,
                        'section_id' => $sectionId,
                        'activity_id' => $activityId,
                        'activity_type' => $activityType,
                        'activity_name' => $activity['name'] ?? '',
                        'activity_data' => json_encode($activity),
                        'position' => $activity['position'] ?? 0,
                        'visible' => $activity['visible'] ?? 1
                    ];
                    
                    if (isset($existingActivities[$activityKey])) {
                        // Update existing activity
                        $existingActivities[$activityKey]->update($activityData);
                    } else {
                        // Create new activity
                        self::create($activityData);
                    }
                }
            }
        }
        
        // Delete activities that no longer exist in Moodle
        $toDelete = $existingActivities->keys()->diff($processedKeys);
        if ($toDelete->isNotEmpty()) {
            self::where('course_id', $courseId)
                ->whereIn(
                    \DB::raw("CONCAT(section_id, '_', activity_id, '_', activity_type)"),
                    $toDelete->toArray()
                )
                ->delete();
        }
        
        return true;
    }
    
    /**
     * Sync sections for a course from Moodle data
     */
    public static function syncCourseSections($courseId, $sectionsData)
    {
        $processedSectionIds = [];
        
        foreach ($sectionsData as $section) {
            $sectionId = $section['id'];
            $processedSectionIds[] = $sectionId;
            
            // Check if section exists in LmsSection
            $existingSection = \App\Models\LmsSection::where('course_id', $courseId)
                ->where('section_id', $sectionId)
                ->first();
            
            if (!$existingSection) {
                // Create new section
                \App\Models\LmsSection::create([
                    'course_id' => $courseId,
                    'section_id' => $sectionId
                ]);
            }
        }
        
        // Delete sections that no longer exist in Moodle
        \App\Models\LmsSection::where('course_id', $courseId)
            ->whereNotIn('section_id', $processedSectionIds)
            ->delete();
            
        return true;
    }
}

