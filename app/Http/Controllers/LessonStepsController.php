<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LessonStep;
use App\Models\LessonStepMoodleMapping;
use App\Models\CommonMoodle;
use App\Jobs\GenerateLessonStepsJob;
use App\Jobs\SyncLessonStepsToMoodleJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class LessonStepsController extends Controller
{
    /**
     * Display a listing of courses that have lesson steps
     */
    public function index(Request $request)
    {
        // Get statistics
        $totalCount = LessonStep::count();
        $completedCount = LessonStep::where('status', 'completed')->count();
        $processingCount = LessonStep::where('status', 'processing')->count();
        $pendingCount = LessonStep::where('status', 'pending')->count();
        $failedCount = LessonStep::where('status', 'failed')->count();

        // Build course-level query (one row per course_id)
        $coursesQuery = LessonStep::select(
            'course_id',
            DB::raw('MAX(course_title) as course_title'),
            DB::raw('COUNT(DISTINCT section_id) as section_count'),
            DB::raw('COUNT(DISTINCT lesson_id) as lesson_count'),
            DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_lessons"),
            DB::raw('MAX(updated_at) as last_updated')
        )
            ->groupBy('course_id');

        // Filter by course_id
        if ($request->filled('course_id')) {
            $coursesQuery->where('course_id', 'like', '%' . $request->course_id . '%');
        }

        $courses = $coursesQuery
            ->orderBy('last_updated', 'desc')
            ->paginate(20);

        return view('lesson-steps.index', [
            'courses' => $courses,
            'totalCount' => $totalCount,
            'completedCount' => $completedCount,
            'processingCount' => $processingCount,
            'pendingCount' => $pendingCount,
            'failedCount' => $failedCount,
        ]);
    }

    /**
     * Show the form for creating a new lesson steps generation
     */
    public function create()
    {
        return view('lesson-steps.create');
    }

    /**
     * Store a newly created lesson steps generation
     */
    public function store(Request $request)
    {
        $request->validate([
            'json_file' => 'required|file|mimes:json|max:10240', // Max 10MB
            'min_steps' => 'nullable|integer|min:1|max:20',
            'max_steps' => 'nullable|integer|min:1|max:20',
        ]);

        try {
            // Read and parse JSON file
            $jsonContent = file_get_contents($request->file('json_file')->getRealPath());
            $jsonData = json_decode($jsonContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['json_file' => 'Invalid JSON file: ' . json_last_error_msg()]);
            }

            // Validate JSON structure
            if (empty($jsonData['course']) || !is_array($jsonData['course'])) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['json_file' => 'Invalid JSON structure: course data is required']);
            }

            $course = $jsonData['course'];

            if (empty($course['title'])) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['json_file' => 'Course title is required']);
            }

            if (empty($course['sections']) || !is_array($course['sections'])) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['json_file' => 'Course sections are required']);
            }

            // Extract course data
            $courseTitle = $course['title'];
            $originalCourseId = $course['id'] ?? null;

            if (empty($originalCourseId)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['json_file' => 'Course ID is required']);
            }

            // Check if course_id already exists and generate new one if needed
            $courseId = $originalCourseId;
            $counter = 1;

            while (LessonStep::where('course_id', $courseId)->exists()) {
                $courseId = $originalCourseId . '-' . $counter;
                $counter++;
            }

            // Get min/max steps from request or use defaults
            $minSteps = $request->input('min_steps') ?? 3;
            $maxSteps = $request->input('max_steps') ?? 6;

            // Dispatch jobs for each lesson
            $totalLessons = 0;
            $dispatchedJobs = [];

            foreach ($course['sections'] as $section) {
                $sectionId = $section['id'] ?? null;
                $sectionOrder = $section['order'] ?? null;
                $sectionTitle = $section['title'];

                if (!empty($section['lessons']) && is_array($section['lessons'])) {
                    foreach ($section['lessons'] as $lesson) {
                        $lessonId = $lesson['id'] ?? null;
                        $lessonTitle = $lesson['title'] ?? '';

                        if (empty($lessonTitle)) {
                            continue;
                        }

                        // Dispatch job for this lesson
                        GenerateLessonStepsJob::dispatch(
                            $courseId,
                            $courseTitle,
                            $sectionId,
                            $sectionTitle,
                            $sectionOrder,
                            $lessonId,
                            $lessonTitle,
                            $minSteps,
                            $maxSteps
                        );

                        $dispatchedJobs[] = [
                            'lesson_id' => $lessonId,
                            'lesson_title' => $lessonTitle
                        ];

                        $totalLessons++;
                    }
                }
            }

            $message = "Đã dispatch {$totalLessons} job(s) để generate lesson steps cho course: {$courseId}";
            
            if ($courseId !== $originalCourseId) {
                $message .= " (Course ID gốc '{$originalCourseId}' đã tồn tại, sử dụng '{$courseId}')";
            }

            return redirect()->route('lesson-steps.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Error processing lesson steps JSON file: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->withErrors(['json_file' => 'Error processing file: ' . $e->getMessage()]);
        }
    }

    /**
     * Show details of a course: sections and lessons
     */
    public function showCourse($courseId)
    {
        $steps = LessonStep::where('course_id', $courseId)
            ->with('moodleMapping')
            ->orderBy('section_order')
            ->orderBy('lesson_title')
            ->get();

        if ($steps->isEmpty()) {
            return redirect()->route('lesson-steps.index')
                ->with('error', "Không tìm thấy dữ liệu cho course_id '{$courseId}'.");
        }

        $courseTitle = $steps->first()->course_title ?? $courseId;

        // Get Moodle course ID from any mapping
        $moodleCourseId = null;
        $anyMapping = LessonStepMoodleMapping::whereIn('lesson_step_id', $steps->pluck('id'))
            ->whereNotNull('moodle_course_id')
            ->first();
        if ($anyMapping) {
            $moodleCourseId = $anyMapping->moodle_course_id;
        }

        // Group by section
        $sections = [];
        foreach ($steps as $step) {
            $sectionKey = $step->section_id ?? ('section-' . ($step->section_title ?? ''));
            if (!isset($sections[$sectionKey])) {
                $sections[$sectionKey] = [
                    'id' => $step->section_id,
                    'order' => $step->section_order,
                    'title' => $step->section_title,
                    'lessons' => [],
                ];
            }

            // Get sync status from mapping
            $mapping = $step->moodleMapping;
            $syncStatus = $mapping ? $mapping->sync_status : null;
            $moodleActivityId = $mapping ? $mapping->moodle_activity_id : null;
            $moodleSectionId = $mapping ? $mapping->moodle_section_id : null;
            $errorMessage = $mapping ? $mapping->error_message : null;

            $sections[$sectionKey]['lessons'][] = [
                'lesson_id' => $step->lesson_id,
                'lesson_title' => $step->lesson_title,
                'status' => $step->status,
                'steps_count' => is_array($step->steps) ? count($step->steps) : 0,
                'sync_status' => $syncStatus,
                'moodle_activity_id' => $moodleActivityId,
                'moodle_section_id' => $moodleSectionId,
                'error_message' => $errorMessage,
            ];
        }

        // Re-index sections
        $sections = array_values($sections);

        return view('lesson-steps.course', [
            'courseId' => $courseId,
            'courseTitle' => $courseTitle,
            'sections' => $sections,
            'moodleCourseId' => $moodleCourseId,
        ]);
    }

    /**
     * Show details of a specific lesson (steps)
     */
    public function showLesson($courseId, $lessonId)
    {
        $lessonStep = LessonStep::where('course_id', $courseId)
            ->where('lesson_id', $lessonId)
            ->firstOrFail();

        return view('lesson-steps.lesson', [
            'courseId' => $courseId,
            'lessonId' => $lessonId,
            'lessonStep' => $lessonStep,
        ]);
    }

    /**
     * Sync a course to Moodle (dispatches job)
     */
    public function syncToMoodle($courseId)
    {
        try {
            // Get all lessons of this course
            $allLessons = LessonStep::where('course_id', $courseId)->get();

            if ($allLessons->isEmpty()) {
                return redirect()->route('lesson-steps.course.show', $courseId)
                    ->with('error', "Không có lesson nào trong course '{$courseId}'.");
            }

            // Check if ALL lessons are completed
            $incompleteLessons = $allLessons->filter(function($lesson) {
                return $lesson->status !== 'completed';
            });

            if ($incompleteLessons->count() > 0) {
                // Build error message with details of incomplete lessons
                $incompleteDetails = $incompleteLessons->take(10)->map(function($lesson) {
                    $statusText = [
                        'pending' => 'Chờ xử lý',
                        'processing' => 'Đang xử lý',
                        'failed' => 'Thất bại'
                    ][$lesson->status] ?? $lesson->status;
                    
                    return "• {$lesson->lesson_title} (ID: {$lesson->lesson_id}) - Status: {$statusText}";
                })->implode('<br>');

                $message = "Không thể đồng bộ course '{$courseId}' sang Moodle. ";
                $message .= "Tất cả lessons phải hoàn thành (completed) trước khi sync. ";
                $message .= "Hiện có {$incompleteLessons->count()} lesson chưa hoàn thành:<br><br>{$incompleteDetails}";
                
                if ($incompleteLessons->count() > 10) {
                    $message .= "<br>... và " . ($incompleteLessons->count() - 10) . " lesson khác.";
                }

                return redirect()->route('lesson-steps.course.show', $courseId)
                    ->with('error', $message)
                    ->with('incomplete_lessons', $incompleteLessons->pluck('id')->toArray());
            }

            // All lessons are completed, dispatch job
            SyncLessonStepsToMoodleJob::dispatch($courseId);

            Log::info("Dispatched sync to Moodle job for course_id: {$courseId}");

            return redirect()->route('lesson-steps.course.show', $courseId)
                ->with('success', "Đã gửi yêu cầu đồng bộ course '{$courseId}' sang Moodle. Quá trình sync sẽ được thực hiện trong background. Vui lòng refresh trang để xem kết quả.");

        } catch (\Exception $e) {
            Log::error("Error dispatching sync to Moodle job: " . $e->getMessage());
            return redirect()->route('lesson-steps.course.show', $courseId)
                ->with('error', "Lỗi khi gửi yêu cầu đồng bộ: " . $e->getMessage());
        }
    }

    /**
     * Download sample JSON file for lesson steps
     */
    public function downloadSample()
    {
        $path = storage_path('sample.json');

        if (!file_exists($path)) {
            abort(404, 'Sample JSON file not found at storage/sample.json');
        }

        return response()->download($path, 'lesson_steps_sample.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
