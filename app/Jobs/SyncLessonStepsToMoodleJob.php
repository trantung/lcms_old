<?php

namespace App\Jobs;

use App\Models\LessonStep;
use App\Models\LessonStepMoodleMapping;
use App\Models\CommonMoodle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncLessonStepsToMoodleJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $courseId;

    /**
     * Create a new job instance.
     */
    public function __construct($courseId)
    {
        $this->courseId = $courseId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("Starting sync to Moodle job for course_id: {$this->courseId}");

            // Get all completed lesson steps for this course
            $lessonSteps = LessonStep::where('course_id', $this->courseId)
                ->where('status', 'completed')
                ->orderBy('section_order')
                ->orderBy('lesson_id')
                ->get();

            if ($lessonSteps->isEmpty()) {
                Log::warning("No completed lessons found for course_id: {$this->courseId}");
                return;
            }

            $courseTitle = $lessonSteps->first()->course_title ?? $this->courseId;
            $moodleCourseId = null;
            $sectionMapping = []; // Map section_id -> moodle section number

            // Step 1: Check if course already exists in Moodle (via mapping)
            $existingMappings = LessonStepMoodleMapping::whereIn('lesson_step_id', $lessonSteps->pluck('id'))
                ->whereNotNull('moodle_course_id')
                ->first();

            if ($existingMappings) {
                $moodleCourseId = $existingMappings->moodle_course_id;
                Log::info("Using existing Moodle course ID: {$moodleCourseId}");
            } else {
                // Step 2: Create course in Moodle
                // Default category ID - you may want to make this configurable
                $defaultCategoryId = getenv('MOODLE_DEFAULT_CATEGORY_ID') ?? 1;

                $courseResponse = CommonMoodle::core_course_create_courses(
                    $courseTitle,
                    $this->courseId, // shortname/code
                    $defaultCategoryId,
                    1 // visible
                );

                Log::info('Course creation response: ' . json_encode($courseResponse));

                // Handle response - could be success or error (course already exists)
                if (isset($courseResponse['errorcode'])) {
                    // Check if course already exists (shortnametaken)
                    if ($courseResponse['errorcode'] === 'shortnametaken') {
                        Log::info("Course with shortname '{$this->courseId}' already exists, fetching existing course...");
                        
                        // Get existing course by shortname
                        $existingCourseResponse = CommonMoodle::core_course_get_courses_by_field($this->courseId, 'shortname');
                        
                        if (isset($existingCourseResponse['errorcode']) || empty($existingCourseResponse['courses'])) {
                            throw new \Exception("Failed to find existing course with shortname '{$this->courseId}': " . ($existingCourseResponse['message'] ?? 'Unknown error'));
                        }
                        
                        $moodleCourseId = $existingCourseResponse['courses'][0]['id'] ?? null;
                        
                        if (!$moodleCourseId) {
                            throw new \Exception("Failed to extract course ID from existing course response");
                        }
                        
                        Log::info("Found existing Moodle course with ID: {$moodleCourseId}");
                    } else {
                        throw new \Exception("Failed to create course in Moodle: " . ($courseResponse['message'] ?? 'Unknown error'));
                    }
                } else {
                    // Success - extract course ID from response
                    // Response format: [{"id": 17, "shortname": "course-test-1"}]
                    if (is_array($courseResponse) && isset($courseResponse[0]['id'])) {
                        $moodleCourseId = $courseResponse[0]['id'];
                    } elseif (isset($courseResponse['courses'][0]['id'])) {
                        $moodleCourseId = $courseResponse['courses'][0]['id'];
                    } else {
                        throw new \Exception("Invalid response when creating course in Moodle. Response: " . json_encode($courseResponse));
                    }
                    
                    Log::info("Created new Moodle course with ID: {$moodleCourseId}");
                }
            }

            // Save moodle_course_id to all lesson step mappings
            foreach ($lessonSteps as $lessonStep) {
                $mapping = LessonStepMoodleMapping::firstOrCreate(
                    ['lesson_step_id' => $lessonStep->id],
                    [
                        'moodle_course_id' => $moodleCourseId,
                        'sync_status' => 'pending',
                    ]
                );
                
                // Update moodle_course_id if not set
                if (!$mapping->moodle_course_id) {
                    $mapping->update(['moodle_course_id' => $moodleCourseId]);
                }
            }

            // Step 3: Group lessons by section and create sections
            $sectionData = [];
            
            foreach ($lessonSteps as $lessonStep) {
                $sectionKey = $lessonStep->section_id ?? ('section-' . ($lessonStep->section_title ?? ''));
                
                if (!isset($sectionData[$sectionKey])) {
                    $sectionData[$sectionKey] = [
                        'id' => $lessonStep->section_id,
                        'title' => $lessonStep->section_title ?? 'Untitled Section',
                        'order' => $lessonStep->section_order ?? 999,
                    ];
                }
            }

            // Sort sections by order
            uasort($sectionData, function($a, $b) {
                return $a['order'] <=> $b['order'];
            });

            // Build sections array in order
            $sections = [];
            foreach ($sectionData as $sectionKey => $sectionInfo) {
                $sections[] = [
                    'name' => $sectionInfo['title']
                ];
            }

            // Create sections in Moodle (only if not already created)
            $existingSectionMappings = LessonStepMoodleMapping::whereIn('lesson_step_id', $lessonSteps->pluck('id'))
                ->whereNotNull('moodle_section_id')
                ->get()
                ->groupBy('moodle_section_id');

            if ($existingSectionMappings->isEmpty() && !empty($sections)) {
                $sectionsResponse = CommonMoodle::local_custom_service_create_sections_multiple(
                    $moodleCourseId,
                    $sections
                );

                if (isset($sectionsResponse['errorcode'])) {
                    throw new \Exception("Failed to create sections in Moodle: " . ($sectionsResponse['message'] ?? 'Unknown error'));
                }

                // Map section IDs - response format: {"sections": [{"sectionid": 175, "sectionnumber": 3, ...}, ...]}
                if (isset($sectionsResponse['sections']) && is_array($sectionsResponse['sections'])) {
                    $sectionIndex = 0;
                    foreach ($sectionData as $sectionKey => $sectionInfo) {
                        if (isset($sectionsResponse['sections'][$sectionIndex])) {
                            $responseSection = $sectionsResponse['sections'][$sectionIndex];
                            $sectionMapping[$sectionKey] = [
                                'id' => $responseSection['sectionid'] ?? null,
                                'section' => $responseSection['sectionnumber'] ?? ($sectionIndex + 1)
                            ];
                            $sectionIndex++;
                        }
                    }
                }
            } else {
                // Use existing section mappings
                foreach ($existingSectionMappings as $moodleSectionId => $mappings) {
                    $firstMapping = $mappings->first();
                    $lessonStep = LessonStep::find($firstMapping->lesson_step_id);
                    if ($lessonStep) {
                        $sectionKey = $lessonStep->section_id ?? ('section-' . ($lessonStep->section_title ?? ''));
                        // Get section number from Moodle API
                        $sectionsData = CommonMoodle::local_custom_service_get_sections($moodleCourseId);
                        if (isset($sectionsData) && is_array($sectionsData)) {
                            foreach ($sectionsData as $section) {
                                if (isset($section['id']) && $section['id'] == $moodleSectionId) {
                                    $sectionMapping[$sectionKey] = [
                                        'id' => $moodleSectionId,
                                        'section' => $section['section'] ?? null
                                    ];
                                    break;
                                }
                            }
                        }
                    }
                }
            }

            // Step 4: Create activities (stepbystep) for each lesson
            $successCount = 0;
            $failCount = 0;
            $errors = [];

            foreach ($lessonSteps as $lessonStep) {
                try {
                    // Check if already mapped
                    $mapping = LessonStepMoodleMapping::where('lesson_step_id', $lessonStep->id)->first();
                    
                    if ($mapping && $mapping->sync_status === 'completed' && $mapping->moodle_activity_id) {
                        Log::info("Lesson step {$lessonStep->id} already synced, skipping");
                        $successCount++;
                        continue;
                    }

                    // Create or update mapping
                    if (!$mapping) {
                        $mapping = LessonStepMoodleMapping::create([
                            'lesson_step_id' => $lessonStep->id,
                            'moodle_course_id' => $moodleCourseId,
                            'sync_status' => 'processing',
                        ]);
                    } else {
                        $mapping->update([
                            'moodle_course_id' => $moodleCourseId,
                            'sync_status' => 'processing',
                            'error_message' => null,
                        ]);
                    }

                    // Get section number
                    $sectionKey = $lessonStep->section_id ?? ('section-' . ($lessonStep->section_title ?? ''));
                    $sectionNumber = isset($sectionMapping[$sectionKey]) 
                        ? $sectionMapping[$sectionKey]['section'] 
                        : 1;

                    // Update section ID in mapping if available
                    if (isset($sectionMapping[$sectionKey]['id'])) {
                        $mapping->moodle_section_id = $sectionMapping[$sectionKey]['id'];
                        $mapping->save();
                    }

                    // Convert steps to Moodle contents format
                    $steps = is_array($lessonStep->steps) ? $lessonStep->steps : [];
                    $contents = $this->convertStepsToMoodleContents($steps);

                    if (empty($contents)) {
                        throw new \Exception("No valid steps to sync");
                    }

                    // Create stepbystep activity
                    $activityResponse = CommonMoodle::mod_stepbystep_create_stepbystep_with_contents(
                        $moodleCourseId,
                        $lessonStep->lesson_title ?? 'Untitled Lesson',
                        $sectionNumber,
                        $contents
                    );

                    Log::info("Activity creation response for lesson step {$lessonStep->id}: " . json_encode($activityResponse));

                    if (isset($activityResponse['errorcode'])) {
                        $errorMsg = "Moodle API error: " . ($activityResponse['message'] ?? 'Unknown error');
                        $errorMsg .= " (Error code: " . $activityResponse['errorcode'] . ")";
                        if (isset($activityResponse['debuginfo'])) {
                            $errorMsg .= " | Debug: " . $activityResponse['debuginfo'];
                        }
                        Log::error("Failed to create activity for lesson step {$lessonStep->id}. Response: " . json_encode($activityResponse));
                        throw new \Exception($errorMsg);
                    }

                    // Extract activity ID (cmid) from response
                    // Response format: {"stepbystep": {"id": 212, "cmid": 212, ...}, "contents": [...]}
                    $activityId = null;
                    if (isset($activityResponse['stepbystep']['cmid'])) {
                        $activityId = $activityResponse['stepbystep']['cmid'];
                    } elseif (isset($activityResponse['stepbystep']['id'])) {
                        $activityId = $activityResponse['stepbystep']['id'];
                    } elseif (isset($activityResponse['cmid'])) {
                        $activityId = $activityResponse['cmid'];
                    } elseif (isset($activityResponse['id'])) {
                        $activityId = $activityResponse['id'];
                    }

                    if (!$activityId) {
                        throw new \Exception("Failed to extract activity ID (cmid) from Moodle response. Response: " . json_encode($activityResponse));
                    }

                    // Update mapping as completed
                    $mapping->update([
                        'moodle_activity_id' => $activityId,
                        'sync_status' => 'completed',
                        'error_message' => null,
                    ]);

                    $successCount++;
                    Log::info("Successfully synced lesson step {$lessonStep->id} to Moodle activity {$activityId}");

                } catch (\Exception $e) {
                    $failCount++;
                    $errorMsg = $e->getMessage();
                    $errors[] = "Lesson '{$lessonStep->lesson_title}' (ID: {$lessonStep->lesson_id}): {$errorMsg}";
                    
                    // Update mapping with error
                    if (isset($mapping)) {
                        $mapping->update([
                            'sync_status' => 'failed',
                            'error_message' => $errorMsg,
                        ]);
                    }

                    Log::error("Failed to sync lesson step {$lessonStep->id} (Lesson ID: {$lessonStep->lesson_id}, Title: {$lessonStep->lesson_title}): {$errorMsg}", [
                        'lesson_step_id' => $lessonStep->id,
                        'lesson_id' => $lessonStep->lesson_id,
                        'lesson_title' => $lessonStep->lesson_title,
                        'error' => $errorMsg,
                        'exception' => get_class($e),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            $message = "Đã đồng bộ course '{$this->courseId}' sang Moodle. ";
            $message .= "Thành công: {$successCount}, Thất bại: {$failCount}";
            
            if (!empty($errors)) {
                $errorSummary = implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $errorSummary .= "...";
                }
                Log::warning("Sync completed with errors: {$errorSummary}");
            }

            Log::info("Sync to Moodle job completed for course_id: {$this->courseId}. Success: {$successCount}, Failed: {$failCount}");

        } catch (\Exception $e) {
            Log::error("Error in sync to Moodle job for course_id {$this->courseId}: " . $e->getMessage());
            throw $e; // Re-throw to trigger job failure and retry
        }
    }

    /**
     * Convert lesson steps to Moodle contents format
     */
    private function convertStepsToMoodleContents($steps)
    {
        $contents = [];

        foreach ($steps as $step) {
            $stepOrder = $step['step_order'] ?? null;
            $title = $step['title'] ?? '';
            $content = $step['content'] ?? '';

            if (empty($title) && empty($content)) {
                continue; // Skip empty steps
            }

            // Convert content tags to HTML if needed
            $htmlContent = $this->convertContentTagsToHtml($content);

            $contents[] = [
                'type' => 'text',
                'main_title' => $title,
                'sub_heading' => "Step " . ($stepOrder ?? ''),
                'content_paragraphs' => $htmlContent,
                'response_text' => 'Tiếp theo',
            ];
        }

        return $contents;
    }

    /**
     * Convert custom tags to HTML
     */
    private function convertContentTagsToHtml($content)
    {
        // Convert [bold]...[/bold] to <strong>...</strong>
        $content = preg_replace('/\[bold\](.*?)\[\/bold\]/i', '<strong>$1</strong>', $content);
        
        // Convert [highlight]...[/highlight] to <mark>...</mark>
        $content = preg_replace('/\[highlight\](.*?)\[\/highlight\]/i', '<mark>$1</mark>', $content);
        
        // Convert [warning]...[/warning] to <div class="alert alert-warning">...</div>
        $content = preg_replace('/\[warning\](.*?)\[\/warning\]/i', '<div class="alert alert-warning">$1</div>', $content);
        
        // Convert [note]...[/note] to <div class="note">...</div>
        $content = preg_replace('/\[note\](.*?)\[\/note\]/i', '<div class="note">$1</div>', $content);
        
        // Convert [example]...[/example] to <div class="example">...</div>
        $content = preg_replace('/\[example\](.*?)\[\/example\]/i', '<div class="example">$1</div>', $content);
        
        // Convert line breaks to <br> or <p>
        $content = nl2br($content);

        // Wrap in <p> tags if not already wrapped
        if (strpos($content, '<p>') === false && strpos($content, '<div') === false) {
            $content = '<p>' . $content . '</p>';
        }

        return $content;
    }
}
