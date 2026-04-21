<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiFe\ActivitySuggestionController;
use App\Models\CommonMoodle;
use App\Models\CommonEms;
use App\Models\MoodleEmsRelation;
use App\Models\MoodleEmsTestExamRelation;
use App\Models\CourseExtension;
use App\Models\MoodleEmsQuickQuizRelation;
use App\Models\MoodleEmsReadingFlowRelation;
use App\Models\Lumos\LumosReading;
use App\Models\CourseType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MoodleCategoryController extends Controller
{
    /**
     * Display the Moodle category management interface
     */
    public function index(): View
    {
        if(Auth::user()->id != 1) {
            $data = [];
            return view('dashboard', compact('data'));
        }
        return view('moodle-category.index');
    }

    /**
     * Get all categories with their courses
     */
    public function getCategories()
    {
        // MoodleEmsRelation::truncate();
        // MoodleEmsTestExamRelation::truncate();
        // MoodleEmsQuickQuizRelation::truncate();

        try {
            $response = CommonMoodle::core_course_get_categories();

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            $categories = $response ?? [];
            
            // Get courses for each category
            foreach ($categories as &$category) {
                $coursesResponse = CommonMoodle::core_course_get_courses_by_category_id($category['id']);
                $category['courses'] = $coursesResponse['courses'] ?? [];
            }

            return response()->json([
                'success' => true,
                'data' => $categories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get courses by category ID
     */
    public function getCoursesByCategory($categoryId)
    {
        try {
            $response = CommonMoodle::core_course_get_courses_by_category_id($categoryId);
            
            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'data' => $response['courses'] ?? []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving courses: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new category
     */
    public function createCategory(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'parent_id' => 'integer|min:0',
                'code' => 'string|max:100'
            ]);

            $response = CommonMoodle::core_course_create_categories(
                $request->name,
                $request->parent_id ?? 0,
                $request->code ?? ''
            );

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new course
     */
    public function createCourse(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'category_id' => 'required|integer|min:0',
                'code' => 'string|max:100'
            ]);

            $response = CommonMoodle::core_course_create_courses(
                $request->name,
                $request->code ?? '',
                $request->category_id,
                1 // visible
            );

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Course created successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating course: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a category
     */
    public function updateCategory(Request $request, $categoryId)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'parent_id' => 'integer|min:0',
                'code' => 'nullable|string|max:100',
                'description' => 'nullable|string'
            ]);

            $data = [
                'id' => $categoryId,
                'name' => $request->name,
                'parent_id' => $request->parent_id ?? 0,
                'code' => $request->code,
                'description' => $request->description
            ];

            $response = CommonMoodle::core_course_update_categories($data);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Category updated successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a category
     */
    public function deleteCategory($categoryId)
    {
        try {
            $response = CommonMoodle::core_course_delete_categories($categoryId);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get course details
     */
    public function getCourseDetails($courseId)
    {
        try {
            $response = CommonMoodle::core_course_get_courses_by_field($courseId);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            $courseData = $response['courses'][0] ?? null;
            
            if ($courseData) {
                // Get course extension data (course types and allow_preview)
                try {
                    $courseTypeIds = CourseExtension::getCourseTypeIds($courseId);
                    
                    // Get allow_preview from CourseExtension
                    $courseExtension = CourseExtension::getByMoodleCourseId($courseId);
                    $allowPreview = $courseExtension ? ($courseExtension->allow_preview ?? 0) : 0;
                    
                    // Get study_hours from CourseExtension
                    $studyHours = $courseExtension ? ($courseExtension->study_hours ?? 0) : 0;
                    
                    Log::info('Retrieved course types for course:', [
                        'courseId' => $courseId,
                        'courseTypeIds' => $courseTypeIds,
                        'allow_preview' => $allowPreview,
                        'study_hours' => $studyHours
                    ]);
                    
                    // Ensure we return an array of integers
                    $courseData['type_course'] = is_array($courseTypeIds) 
                        ? array_map('intval', $courseTypeIds) 
                        : [];
                    $courseData['allow_preview'] = $allowPreview;
                    $courseData['study_hours'] = $studyHours;
                } catch (\Exception $e) {
                    Log::error('Error retrieving course types:', [
                        'courseId' => $courseId,
                        'error' => $e->getMessage()
                    ]);
                    
                    $courseData['type_course'] = []; // Default empty array
                    $courseData['allow_preview'] = 0; // Default to 0
                    $courseData['study_hours'] = 0; // Default to 0
                }
            }

            return response()->json([
                'success' => true,
                'data' => $courseData
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving course details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a course
     */
    public function updateCourseMoodle(Request $request, $courseId)
    {
        try {
            $request->validate([
                'fullname' => 'required|string|max:255',
                'shortname' => 'required|string|max:100',
                'categoryid' => 'required|integer',
                'idnumber' => 'string|max:100|nullable',
                'summary' => 'string|nullable',
                'visible' => 'integer|in:0,1',
                'startdate' => 'date|nullable',
                'enddate' => 'date|nullable',
                'lang' => 'string|nullable',
                'format' => 'string|nullable',
                'maxbytes' => 'integer|nullable',
                'typeCourse' => 'nullable',
                'courseImage' => 'file|image|max:262144', // 250MB max
                'allow_preview' => 'integer|in:0,1|nullable',
                'study_hours' => 'nullable|integer|min:0'
            ]);

            // Convert dates to timestamp
            $startdate = $request->startdate ? strtotime($request->startdate . ' ' . ($request->starttime ?? '00:00')) : 0;
            $enddate = $request->enddate ? strtotime($request->enddate . ' ' . ($request->endtime ?? '23:59')) : 0;

            $data = [
                'id' => $courseId,
                'fullname' => $request->fullname,
                'shortname' => $request->shortname,
                'categoryid' => $request->categoryid,
                'idnumber' => $request->idnumber ?? '',
                'summary' => $request->summary ?? '',
                'visible' => $request->visible ?? 1,
                'startdate' => $startdate,
                'enddate' => $enddate,
                'lang' => $request->lang ?? '',
                'format' => $request->format ?? 'topics',
                'maxbytes' => $request->maxbytes ?? 0
            ];

            // Update course via Moodle API
            $response = CommonMoodle::core_course_update_courses($data);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            // Handle image upload if provided
            if ($request->hasFile('courseImage')) {
                $file = $request->file('courseImage');
                $filename = $file->getClientOriginalName();
                $filecontent = base64_encode(file_get_contents($file->getPathname()));
                
                $uploadResponse = CommonMoodle::uploadImageCourse($courseId, $filecontent, $filename);
                
                if (isset($uploadResponse['errorcode'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Course updated but image upload failed: ' . $uploadResponse['message']
                    ], 500);
                }
            }

            // Handle allow_preview update (always check, even if typeCourse not provided)
            if ($request->has('allow_preview')) {
                $allowPreview = (int)$request->input('allow_preview', 0);
                
                // Update or create course extension with allow_preview
                $extension = CourseExtension::updateOrCreate(
                    ['moodle_course_id' => $courseId],
                    ['allow_preview' => $allowPreview]
                );
                
                Log::info('Course allow_preview updated:', [
                    'courseId' => $courseId,
                    'allow_preview' => $allowPreview
                ]);
            }

            // Handle study_hours update if provided
            if ($request->has('study_hours')) {
                $studyHours = (int)$request->input('study_hours', 0);

                // Update or create course extension with study_hours
                $extension = CourseExtension::updateOrCreate(
                    ['moodle_course_id' => $courseId],
                    ['study_hours' => $studyHours]
                );
                
                Log::info('Course study_hours updated:', [
                    'courseId' => $courseId,
                    'study_hours' => $studyHours
                ]);
            }

            // Handle course types update if provided
            if ($request->has('typeCourse')) {
                $courseTypeIds = $request->input('typeCourse', []);
                
                Log::info('Course type input received:', [
                    'courseId' => $courseId,
                    'rawInput' => $courseTypeIds,
                    'inputType' => gettype($courseTypeIds),
                    'allInputs' => $request->all()
                ]);
                
                // Handle different input formats
                if (is_string($courseTypeIds)) {
                    // If it's a string like "1,2,3", split by comma
                    $courseTypeIds = !empty($courseTypeIds) ? explode(',', $courseTypeIds) : [];
                } elseif (is_array($courseTypeIds)) {
                    // If it's already an array, check if it contains comma-separated strings
                    $processedArray = [];
                    foreach ($courseTypeIds as $item) {
                        if (is_string($item) && strpos($item, ',') !== false) {
                            // Split comma-separated string
                            $processedArray = array_merge($processedArray, explode(',', $item));
                        } else {
                            $processedArray[] = $item;
                        }
                    }
                    $courseTypeIds = $processedArray;
                }
                
                // Filter out empty values and convert to integers
                $courseTypeIds = array_filter(array_map('intval', $courseTypeIds));
                
                Log::info('Processed course type IDs:', [
                    'courseId' => $courseId,
                    'processedIds' => $courseTypeIds
                ]);
                
                // Validate course type IDs exist in database
                if (!empty($courseTypeIds)) {
                    $validCourseTypeIds = CourseType::whereIn('id', $courseTypeIds)->pluck('id')->toArray();
                    $invalidIds = array_diff($courseTypeIds, $validCourseTypeIds);
                    
                    if (!empty($invalidIds)) {
                        Log::error('Invalid course type IDs:', [
                            'courseId' => $courseId,
                            'invalidIds' => $invalidIds,
                            'validIds' => $validCourseTypeIds
                        ]);
                        
                        return response()->json([
                            'success' => false,
                            'message' => 'Invalid course type IDs: ' . implode(', ', $invalidIds)
                        ], 422);
                    }
                }

                // Get or create extension for course types
                $extension = CourseExtension::firstOrCreate(
                    ['moodle_course_id' => $courseId],
                    ['allow_preview' => 0]
                );
                
                // Sync course types
                if (is_array($courseTypeIds)) {
                    $extension->courseTypes()->sync($courseTypeIds);
                }
                
                Log::info('Course types updated successfully:', [
                    'courseId' => $courseId,
                    'courseTypeIds' => $courseTypeIds
                ]);
                
                // Update course types in EMS API (if needed)
                // $emsResponse = CommonEms::updateCourseTypes($courseId, $courseTypeIds);
                
                // if ($emsResponse === false) {
                //     return response()->json([
                //         'success' => false,
                //         'message' => 'Course updated but failed to update course type in EMS'
                //     ], 500);
                // }
            }

            return response()->json([
                'success' => true,
                'message' => 'Course updated successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating course: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a course
     */
    public function deleteCourse($courseId)
    {
        try {
            // Use core_course_delete_courses service
            $response = CommonMoodle::core_course_delete_courses($courseId);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $response['message']
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Course deleted successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting course: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new section in a course
     */
    public function createSectionCourse(Request $request)
    {
        try {
            $request->validate([
                'courseId' => 'required|integer|min:1'
            ]);

            $courseId = $request->input('courseId');
            
            // Get current section count
            $contentsResponse = CommonMoodle::core_course_get_contents($courseId);
            if (isset($contentsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error getting course contents: ' . $contentsResponse['message']
                ], 500);
            }
            
            $sectionCount = count($contentsResponse ?? []);
            $sectionName = 'Topic ' . ($sectionCount + 1);
            
            // Create section via Moodle API
            $createSectionResponse = CommonMoodle::local_custom_service_create_sections($courseId, 1);

            if (isset($createSectionResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $createSectionResponse['message']
                ], 500);
            }

            if (isset($createSectionResponse[0]['sectionid'])) {
                return response()->json([
                    'success' => true,
                    'message' => 'Section created successfully',
                    'data' => [
                        'sectionId' => $createSectionResponse[0]['sectionid'],
                        'sectionNum' => $createSectionResponse[0]['sectionnumber'] ?? 1
                    ]
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid data received from Moodle API'
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating section: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show course detail page with sections and activities
     */
    public function showCourseDetail($courseId)
    {
        try {
            if(Auth::user()->id != 1) {
                $data = [];
                return view('dashboard', compact('data'));
            }
            // Get course basic info
            $courseResponse = CommonMoodle::core_course_get_courses_by_field($courseId);
            if (isset($courseResponse['errorcode'])) {
                return redirect()->back()->with('error', 'Failed to load course: ' . $courseResponse['message']);
            }
            
            $course = $courseResponse['courses'][0] ?? null;
            if (!$course) {
                return redirect()->back()->with('error', 'Course not found');
            }

            // Get course contents (sections and activities)
            $contentsResponse = CommonMoodle::core_course_get_contents($courseId);

            if (isset($contentsResponse['errorcode'])) {
                return redirect()->back()->with('error', 'Failed to load course contents: ' . $contentsResponse['message']);
            }

            $sections = $contentsResponse ?? [];

            return view('moodle-category.course-detail', compact('course', 'sections'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error loading course detail: ' . $e->getMessage());
        }
    }

    /**
     * Get list of exercises from EMS
     */
    public function getExerciseList(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $name = $request->input('name', '');
            $idExercise = $request->input('idExercise', null);
            $search = $request->input('search', '');

            // Call EMS API to get exercise list with pagination
            $exerciseData = CommonEms::getListExercise($idExercise, $name, $limit, $page, $search);
            
            if (!$exerciseData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể lấy danh sách exercise từ EMS'
                ], 500);
            }

            $exerciseResponse = json_decode($exerciseData, true);
            
            if (isset($exerciseResponse['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi từ EMS API: ' . $exerciseResponse['message']
                ], 500);
            }

            // Parse response structure
            $exercises = [];
            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => 0,
                'last_page' => 1
            ];

            if (isset($exerciseResponse['data'])) {
                $exercises = $exerciseResponse['data'];
                $pagination['total'] = $exerciseResponse['total'] ?? count($exercises);
                $pagination['last_page'] = ceil($pagination['total'] / $limit);
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $exercises,
                    'pagination' => $pagination
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy danh sách exercise: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getSectionById($section_id, $course_id)
    {
        $sectionData = CommonMoodle::local_custom_service_get_sections($course_id);

        // Mảng lưu trữ kết quả
        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $section_id) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        // Trả về mảng kết quả thay vì JsonResponse
        return $arr['sections'];
    }

    /**
     * Create quiz activity from EMS exercise
     */
    public function createActivityQuiz(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'courseId' => 'required|integer|min:1',
                'sectionId' => 'required|integer|min:1',
                'quizName' => 'required|string|max:255',
                'exercises' => 'required|array|min:1',
                'exercises.*.id' => 'required|integer|min:1',
                'exercises.*.name' => 'required|string|max:255',
                'exercises.*.data' => 'nullable|array'
            ]);

            $courseId = $request->input('courseId');
            $sectionId = $request->input('sectionId');
            $quizName = $request->input('quizName');
            $exercises = $request->input('exercises', []);

            // Get section number from Moodle
            $sectionsResponse = $this->getSectionById($sectionId, $courseId);

            if (isset($sectionsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error getting sections: ' . $sectionsResponse['message']
                ], 500);
            }

            // Find the section number for the given section ID
            $sectionNumber = $sectionsResponse['sectionnum'];

            if ($sectionNumber === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            // Create quiz activity in Moodle
            $createQuizResponse = CommonMoodle::local_custom_service_create_activity_quiz(
                $courseId,
                $quizName,
                $sectionNumber
            );

            if (isset($createQuizResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $createQuizResponse['message']
                ], 500);
            }

            if (!isset($createQuizResponse['cmid'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from Moodle API'
                ], 500);
            }

            $quizId = $createQuizResponse['cmid'];

            // Create relation records for each exercise
            $relationIds = [];
            foreach ($exercises as $index => $exercise) {
                $relation = MoodleEmsRelation::create([
                    'moodle_id' => $quizId,
                    'ems_exercise_id' => $exercise['id'],
                    'ems_exercise_name' => $exercise['name'],
                    'ems_exercise_data' => $exercise['data'] ?? [],
                    'order' => $index
                ]);
                $relationIds[] = $relation->id;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Quiz created successfully with ' . count($exercises) . ' exercises',
                'data' => [
                    'quizId' => $quizId,
                    'quizName' => $quizName,
                    'exercises' => $exercises,
                    'relationIds' => $relationIds
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating quiz: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get exercises for a specific activity
     */
    public function getActivityExercises(Request $request, $activityId)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $search = $request->input('search', '');
            $status = $request->input('status', '');
            $type = $request->input('type', '');

            $query = MoodleEmsRelation::where('moodle_id', $activityId);

            // Apply search filter
            if (!empty($search)) {
                if (is_numeric($search)) {
                    $query->where('ems_exercise_id', $search);
                } else {
                    $query->where('ems_exercise_name', 'like', '%' . $search . '%');
                }
            }

            // Apply status filter
            if (!empty($status)) {
                if ($status === 'active') {
                    $query->whereHas('exercise', function($q) {
                        $q->where('isActive', true);
                    });
                } elseif ($status === 'inactive') {
                    $query->whereHas('exercise', function($q) {
                        $q->where('isActive', false);
                    });
                }
            }

            // Apply type filter
            if (!empty($type)) {
                if ($type === 'ielts') {
                    $query->whereHas('exercise', function($q) {
                        $q->where('exerciseType', 1);
                    });
                } elseif ($type === 'general') {
                    $query->whereHas('exercise', function($q) {
                        $q->where('exerciseType', 0);
                    });
                }
            }

            // Get total count for pagination
            $total = $query->count();

            // Apply pagination and ordering
            $exercises = $query->orderBy('order')
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get();

            // Enhance exercises with EMS data
            $enhancedExercises = [];
            foreach ($exercises as $exercise) {
                $exerciseData = is_array($exercise->ems_exercise_data) ? $exercise->ems_exercise_data : json_decode($exercise->ems_exercise_data, true) ?? [];
                $enhancedExercise = $exercise->toArray();
                $enhancedExercise['timeAllow'] = $exerciseData['timeAllow'] ?? null;
                $enhancedExercise['exerciseType'] = $exerciseData['exerciseType'] ?? 0;
                $enhancedExercise['isActive'] = $exerciseData['isActive'] ?? true;
                $enhancedExercise['rounds'] = $exerciseData['rounds'] ?? [];
                $enhancedExercise['description'] = $exerciseData['description'] ?? '';
                $enhancedExercises[] = $enhancedExercise;
            }

            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'last_page' => ceil($total / $limit)
            ];

            return response()->json([
                'success' => true,
                'data' => $enhancedExercises,
                'pagination' => $pagination
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving exercises: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update exercise order for an activity
     */
    public function updateExerciseOrder(Request $request)
    {
        try {
            $request->validate([
                'activityId' => 'required|integer|min:1',
                'exerciseOrders' => 'required|array',
                'exerciseOrders.*.id' => 'required|integer|min:1',
                'exerciseOrders.*.order' => 'required|integer|min:0'
            ]);

            $activityId = $request->input('activityId');
            $exerciseOrders = $request->input('exerciseOrders');

            DB::beginTransaction();

            foreach ($exerciseOrders as $exerciseOrder) {
                MoodleEmsRelation::where('moodle_id', $activityId)
                    ->where('id', $exerciseOrder['id'])
                    ->update(['order' => $exerciseOrder['order']]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Exercise order updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating exercise order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove exercise from activity
     */
    public function removeExerciseFromActivity(Request $request)
    {
        try {
            $request->validate([
                'activityId' => 'required|integer|min:1',
                'relationId' => 'required|integer|min:1'
            ]);

            $activityId = $request->input('activityId');
            $relationId = $request->input('relationId');

            // Verify the relation belongs to the activity
            $relation = MoodleEmsRelation::where('moodle_id', $activityId)
                ->where('id', $relationId)
                ->first();

            if (!$relation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exercise not found in this activity'
                ], 404);
            }

            $relation->delete();

            return response()->json([
                'success' => true,
                'message' => 'Exercise removed successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error removing exercise: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add exercises to activity
     */
    public function addExercisesToActivity(Request $request)
    {
        try {
            $request->validate([
                'activityId' => 'required|integer|min:1',
                'exercises' => 'required|array',
                'exercises.*.id' => 'required|integer|min:1',
                'exercises.*.name' => 'required|string',
                'exercises.*.data' => 'array'
            ]);

            $activityId = $request->input('activityId');
            $exercises = $request->input('exercises');

            // Get current max order for this activity
            $maxOrder = MoodleEmsRelation::where('moodle_id', $activityId)
                ->max('order') ?? -1;

            DB::beginTransaction();

            $addedExercises = [];
            foreach ($exercises as $index => $exercise) {
                // Check if exercise already exists in this activity
                $existingRelation = MoodleEmsRelation::where('moodle_id', $activityId)
                    ->where('ems_exercise_id', $exercise['id'])
                    ->first();

                if ($existingRelation) {
                    continue; // Skip if already exists
                }

                $relation = MoodleEmsRelation::create([
                    'moodle_id' => $activityId,
                    'ems_exercise_id' => $exercise['id'],
                    'ems_exercise_name' => $exercise['name'],
                    'ems_exercise_data' => $exercise['data'] ?? [],
                    'order' => $maxOrder + $index + 1
                ]);

                $addedExercises[] = $relation;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($addedExercises) . ' exercises added successfully',
                'data' => $addedExercises
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error adding exercises: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update section position
     */
    public function updateSectionPosition(Request $request)
    {
        try {
            $request->validate([
                'sectionId' => 'required|integer|min:1',
                'courseId' => 'required|integer|min:1',
                'newPosition' => 'required|integer|min:0'
            ]);

            $sectionId = $request->input('sectionId');
            $courseId = $request->input('courseId');
            $newPosition = $request->input('newPosition');

            // Get section details
            $sectionDetail = $this->getSectionById($sectionId, $courseId);
            
            if (!$sectionDetail || isset($sectionDetail['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            $dataUpdate = [
                'courseid' => $courseId,
                'sectionnumber' => $sectionDetail['sectionnum'],
                'position' => $newPosition,
            ];

            $actionUpdate = CommonMoodle::local_custom_service_move_section($dataUpdate);

            if (!$actionUpdate || !isset($actionUpdate['errorcode'])) {
                return response()->json([
                    'success' => true,
                    'message' => 'Section moved successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $actionUpdate['message'] ?? 'Failed to move section'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error moving section: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update activity position
     */
    public function updateActivityPosition(Request $request)
    {
        try {
            $request->validate([
                'activityId' => 'required|integer|min:1',
                'targetActivityId' => 'required|integer|min:1',
                'courseId' => 'required|integer|min:1',
                'newSectionId' => 'required|integer|min:1'
            ]);

            $activityId = $request->input('activityId');
            $targetActivityId = $request->input('targetActivityId');
            $courseId = $request->input('courseId');
            $newSectionId = $request->input('newSectionId');

            // Get section details
            $sectionDetail = $this->getSectionById($newSectionId, $courseId);
            
            if (!$sectionDetail || isset($sectionDetail['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            $dataUpdate = [
                'courseid' => $courseId,
                'moduleid' => $activityId,
                'targetmoduleid' => $targetActivityId,
                'newsection' => $sectionDetail['sectionnum'] ?? 1,
            ];

            $actionUpdate = CommonMoodle::local_custom_service_move_activity_before_after($dataUpdate);

            if (!$actionUpdate || !isset($actionUpdate['errorcode'])) {
                return response()->json([
                    'success' => true,
                    'message' => 'Activity moved successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $actionUpdate['message'] ?? 'Failed to move activity'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error moving activity: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get activity detail for quiz settings
     */
    public function detailActivityMoodles(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $activityType = $request->input('activity_type', 'quiz');

            // Lấy dữ liệu activity từ Moodle API
            $moduleContent = CommonMoodle::core_course_get_course_module($activityId);
            
            if (!isset($moduleContent['cm'])) {
                return response()->json(['error' => 'Activity not found in Moodle']);
            }

            // Lấy course content để có thông tin sections
            $courseId = $moduleContent['cm']['course'];
            $getCourseContent = CommonMoodle::core_course_get_contents($courseId);

            $detail = CommonMoodle::local_custom_service_get_detail_module($activityId, $activityType);
            $detailData = json_decode($detail['data'], true);

            // Tạo section data từ course content
            $sectionData = [];
            foreach ($getCourseContent as $content) {
                $sectionData[] = [
                    'id' => $content['id'],
                    'moodle_name' => $content['name'],
                    'section' => $content['section'],
                    'summary' => $content['summary'] ?? '',
                    'visible' => $content['visible'] ?? 1,
                    'uservisible' => $content['uservisible'] ?? true
                ];
            }

            if ($activityType === 'quiz' && $detailData) {
                foreach ([
                    'completionminattempts', 'attempts', 'preferredbehaviour', 'shuffleanswers',
                    'grademethod', 'reviewattempt', 'reviewcorrectness', 'reviewmarks',
                    'reviewmaxmarks', 'reviewrightanswer', 'reviewspecificfeedback',
                    'reviewgeneralfeedback', 'reviewoverallfeedback'
                ] as $field) {
                    $moduleContent['cm'][$field] = $detailData[$field] ?? null;
                }
            }

            // Lấy availability data
            $str_availability_cmid = '';
            if (!empty($moduleContent['cm']['availability'])) {
                $availability = json_decode($moduleContent['cm']['availability'], true);
                if (isset($availability['c']) && is_array($availability['c'])) {
                    $cmids = [];
                    foreach ($availability['c'] as $completion) {
                        if ($completion['type'] == 'completion') {
                            $cmids[] = $completion['cm'];
                        }
                    }
                    $str_availability_cmid = implode(',', $cmids);
                }
            }

            // Merge thêm thông tin cần thiết
            $moduleContent['cm']['main_id'] = $activityId;
            $moduleContent['cm']['moodle_type'] = $activityType;
            $moduleContent['cm']['parent_id'] = $moduleContent['cm']['section'] ?? 1;

            return response()->json([
                'success' => true,
                'data' => [
                    'main' => (object)[
                        'id' => $activityId,
                        'moodle_id' => $activityId,
                        'moodle_name' => $moduleContent['cm']['name'] ?? 'Quiz',
                        'moodle_type' => $activityType,
                        'parent_id' => $moduleContent['cm']['section'] ?? 1,
                        'visible' => $moduleContent['cm']['visible'] ?? 1,
                    ],
                    'data' => $moduleContent,
                    'sectionData' => $sectionData,
                    'selectedParentId' => $moduleContent['cm']['section'] ?? 1,
                    'str_availability_cmid' => $str_availability_cmid
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting activity details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get availability details for activity completion (simplified version)
     */
    public function detailAvailabilityMoodles(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $sectionId = $request->input('section_id');

            // Lấy course content từ Moodle
            $moduleContent = CommonMoodle::core_course_get_course_module($activityId);
            $courseId = $moduleContent['cm']['course'];
            $getCourseContent = CommonMoodle::core_course_get_contents($courseId);

            $array_csr_info = [];
            $str_availability_cmid = '';

            // Lấy availability data
            if (!empty($moduleContent['cm']['availability'])) {
                $availability = json_decode($moduleContent['cm']['availability'], true);
                if (isset($availability['c']) && is_array($availability['c'])) {
                    $cmids = [];
                    foreach ($availability['c'] as $completion) {
                        if ($completion['type'] == 'completion') {
                            $cmids[] = $completion['cm'];
                        }
                    }
                    $str_availability_cmid = implode(',', $cmids);
                }
            }

            // Tạo danh sách sections và activities
            foreach ($getCourseContent as $content) {
                // Thêm section
                $array_csr_info[] = [
                    'level' => 1,
                    'id' => $content['id'],
                    'moodle_name' => $content['name'],
                    'moodle_id' => $content['id'],
                    'section' => $content['section'],
                    'summary' => $content['summary'] ?? '',
                    'visible' => $content['visible'] ?? 1,
                    'uservisible' => $content['uservisible'] ?? true
                ];

                // Thêm activities trong section (trừ activity hiện tại)
                if (!empty($content['modules'])) {
                    foreach ($content['modules'] as $module) {
                        if ($module['id'] != $activityId) {
                            $array_csr_info[] = [
                                'level' => 2,
                                'id' => $module['id'],
                                'moodle_name' => $module['name'],
                                'moodle_id' => $module['id'],
                                'moodle_type' => $module['modname'],
                                'section_id' => $content['id']
                            ];
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'array_csr_info' => $array_csr_info,
                    'str_availability_cmid' => $str_availability_cmid,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting availability details: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateActivityQuiz(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $quizName = $request->input('quiz_name');
            $quizStatus = $request->input('quiz_status');
            $attempts = $request->input('attempts');
            $grademethod = $request->input('grademethod');
            $preferredbehaviour = $request->input('preferredbehaviour');
            $completion = $request->input('completion');
            $completionview = $request->input('completionview') ? 1 : 0;
            $completionminattempts = $request->input('completionminattempts') ? 1 : 0;
            $completionpass = $request->input('completionpass') ? 1 : 0;
            $quizGradePass = $request->input('quiz_grade_pass');
            $availabilityItem = $request->input('availability_item');

            // Get activity details to get course and section info
            $moduleContent = CommonMoodle::core_course_get_course_module($activityId);
            
            if (!isset($moduleContent['cm'])) {
                return response()->json(['error' => 'Activity not found'], 404);
            }

            $courseId = $moduleContent['cm']['course'];
            $sectionId = $request->input('quiz-parent');

            // Prepare data for update
            $updateData = [
                'quiz_name' => $quizName,
                'quiz_visible' => $quizStatus,
                'attempts' => $attempts,
                'grademethod' => $grademethod,
                'preferredbehaviour' => $preferredbehaviour,
                'completion' => $completion,
                'completionview' => $completionview,
                'completionminattempts' => $completionminattempts,
                'completionpass' => $completionpass,
                'gradePass' => $quizGradePass,
                'gradeQuiz' => 100, // Default grade
                'section_id' => $sectionId,
                'activity_id' => $activityId,
                'course_id' => $courseId,
                'availability_item' => $availabilityItem
            ];

            // Call CommonMoodle update function
            $result = CommonMoodle::local_custom_service_update_activity_quiz($updateData);

            if (isset($result['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Có lỗi xảy ra khi cập nhật quiz'
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật quiz thành công',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTestExamList(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $name = $request->input('name', '');
            $idTestExam = $request->input('idTestExam', null);

            // Call EMS API to get test exam list with pagination
            $search = $request->input('search', '');
            $testExamData = CommonEms::getListTestExam($idTestExam, $name, $limit, $page, $search);
            
            if (!$testExamData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể lấy danh sách test exam từ EMS'
                ], 500);
            }

            $testExamResponse = json_decode($testExamData, true);
            
            if (isset($testExamResponse['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi từ EMS API: ' . $testExamResponse['message']
                ], 500);
            }

            // Parse response structure
            $testExams = [];
            $pagination = [
                'current_page' => 1,
                'per_page' => 10,
                'total' => 0,
                'last_page' => 1
            ];

            if (isset($testExamResponse['data']['data'])) {
                $testExams = $testExamResponse['data']['data'];
                $pagination = $testExamResponse['data']['pagination'] ?? $pagination;
            } elseif (isset($testExamResponse['data'])) {
                $testExams = $testExamResponse['data'];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $testExams,
                    'pagination' => $pagination
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createTestExamActivity(Request $request)
    {
        try {
            $sectionId = $request->input('section_id');
            $testExamId = $request->input('test_exam_id');
            $testExamName = $request->input('test_exam_name');
            $courseId = $request->input('course_id');

            // Get section number from Moodle
            $sectionsResponse = $this->getSectionById($sectionId, $courseId);

            if (isset($sectionsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error getting sections: ' . $sectionsResponse['message']
                ], 500);
            }

            // Find the section number for the given section ID
            $sectionNumber = $sectionsResponse['sectionnum'];

            if ($sectionNumber === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }
            
            // Create test exam activity in Moodle
            $result = CommonMoodle::mod_testexam_create_testexam(
                $courseId,
                $testExamName,
                $sectionNumber
            );
            
            if (isset($result['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Có lỗi xảy ra khi tạo test exam activity'
                ], 400);
            }
            
            // Create relation record between activity and test exam
            $activityId = $result['cmid'] ?? null;
            if ($activityId) {
                // Get full test exam data from EMS for storing in relation
                $testExamData = CommonEms::getListTestExam();
                $fullTestExamData = null;
                
                if ($testExamData) {
                    $testExams = json_decode($testExamData, true);
                    if (isset($testExams['data']['data'])) {
                        foreach ($testExams['data']['data'] as $exam) {
                            if ($exam['idTestExam'] == $testExamId) {
                                $fullTestExamData = $exam;
                                break;
                            }
                        }
                    }
                }
                
                // Create relation between activity and test exam from EMS
                MoodleEmsTestExamRelation::create([
                    'moodle_activity_id' => $activityId,
                    'ems_test_exam_id' => $testExamId,
                    'ems_test_exam_name' => $testExamName,
                    'ems_test_exam_data' => $fullTestExamData ? json_encode($fullTestExamData) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Tạo test exam activity thành công',
                'data' => [
                    'activity_id' => $activityId,
                    'test_exam_id' => $testExamId,
                    'test_exam_name' => $testExamName
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTestExamDetails(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $search = $request->input('search', '');
            $status = $request->input('status', '');
            $type = $request->input('type', '');
            
            // Get current test exam relation
            $currentRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activityId)->first();
            
            $currentTestExam = null;
            if ($currentRelation) {
                // Parse the stored test exam data
                $testExamData = json_decode($currentRelation->ems_test_exam_data, true);
                $currentTestExam = [
                    'id' => $currentRelation->ems_test_exam_id,
                    'name' => $currentRelation->ems_test_exam_name,
                    'data' => $testExamData
                ];
            }
            
            // Get all available test exams from EMS with filters
            $testExamData = CommonEms::getListTestExam(null, null, $limit, $page, $search);
            $availableTestExams = [];
            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => 0,
                'last_page' => 1
            ];

            if ($testExamData) {
                $testExams = json_decode($testExamData, true);
                if (isset($testExams['data'])) {
                    $allTestExams = $testExams['data'];
                    
                    // Apply status filter
                    if (!empty($status)) {
                        $allTestExams = array_filter($allTestExams, function($testExam) use ($status) {
                            if ($status === 'active') {
                                return isset($testExam['isActive']) && $testExam['isActive'] === true;
                            } elseif ($status === 'inactive') {
                                return isset($testExam['isActive']) && $testExam['isActive'] === false;
                            }
                            return true;
                        });
                    }
                    
                    // Apply type filter
                    if (!empty($type)) {
                        $allTestExams = array_filter($allTestExams, function($testExam) use ($type) {
                            if ($type === 'ielts') {
                                return isset($testExam['testExamType']) && $testExam['testExamType'] == 1;
                            } elseif ($type === 'general') {
                                return isset($testExam['testExamType']) && $testExam['testExamType'] == 0;
                            }
                            return true;
                        });
                    }
                    
                    // Remove current test exam from available list
                    if ($currentTestExam) {
                        $allTestExams = array_filter($allTestExams, function($testExam) use ($currentTestExam) {
                            return $testExam['idTestExam'] != $currentTestExam['id'];
                        });
                    }
                    
                    // Apply client-side pagination (since EMS API doesn't support all filters)
                    $total = count($allTestExams);
                    $offset = ($page - 1) * $limit;
                    $availableTestExams = array_slice($allTestExams, $offset, $limit);
                    
                    $pagination = [
                        'current_page' => $page,
                        'per_page' => $limit,
                        'total' => $total,
                        'last_page' => ceil($total / $limit)
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'current_test_exam' => $currentTestExam,
                    'available_test_exams' => array_values($availableTestExams),
                    'pagination' => $pagination
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeTestExamFromActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            
            // Find and delete the relation
            $relation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activityId)->first();
            
            if (!$relation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy test exam được gán cho activity này'
                ], 404);
            }
            
            $relation->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa test exam khỏi activity thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function changeTestExamForActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $newTestExamId = $request->input('test_exam_id');
            $newTestExamName = $request->input('test_exam_name');
            
            // Find existing relation
            $relation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activityId)->first();
            
            // Get full test exam data from EMS
            $testExamData = CommonEms::getListTestExam();
            $fullTestExamData = null;
            
            if ($testExamData) {
                $testExams = json_decode($testExamData, true);
                if (isset($testExams['data']['data'])) {
                    foreach ($testExams['data']['data'] as $exam) {
                        if ($exam['idTestExam'] == $newTestExamId) {
                            $fullTestExamData = $exam;
                            break;
                        }
                    }
                }
            }

            if (!$relation) {
                MoodleEmsTestExamRelation::create([
                    'moodle_activity_id' => $activityId,
                    'ems_test_exam_id' => $newTestExamId,
                    'ems_test_exam_name' => $newTestExamName,
                    'ems_test_exam_data' => $fullTestExamData ? json_encode($fullTestExamData) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                // Update the relation
                $relation->update([
                    'ems_test_exam_id' => $newTestExamId,
                    'ems_test_exam_name' => $newTestExamName,
                    'ems_test_exam_data' => $fullTestExamData ? json_encode($fullTestExamData) : null,
                    'updated_at' => now(),
                ]);
            }
            
            
            return response()->json([
                'success' => true,
                'message' => 'Đã thay đổi test exam thành công',
                'data' => [
                    'new_test_exam_id' => $newTestExamId,
                    'new_test_exam_name' => $newTestExamName
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get course structure(s) with sections, activities, test exams and exercises
     * Can get single course by course_id or all courses if no course_id provided
     */
    public function getCourseStructure(Request $request)
    {
        try {
            $courseId = $request->input('course_id');
            
            // Get course structure using new API service
            $courseStructureResponse = CommonMoodle::local_custom_service_ai_get_course_content($courseId);
            
            if (isset($courseStructureResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $courseStructureResponse['message']
                ], 500);
            }

            if (empty($courseStructureResponse)) {
                return response()->json([
                    'success' => true,
                    'data' => $courseId ? null : []
                ]);
            }

            // Helper function to process course data
            $processCourseData = function($courseData) {
                $listSection = [];
                
                // Get course_id for fetching section is_free data
                $courseId = $courseData['idCourse'] ?? null;
                
                // Get section is_free status from database
                $sectionIsFreeMap = [];
                if ($courseId) {
                    try {
                        $sectionRecords = \App\Models\LmsSection::where('course_id', $courseId)->get();
                        foreach ($sectionRecords as $sectionRecord) {
                            // Store both string and integer keys to handle type mismatch
                            $sectionIdKey = $sectionRecord->section_id;
                            $sectionIsFreeMap[(string)$sectionIdKey] = $sectionRecord->is_free ?? 0;
                            $sectionIsFreeMap[(int)$sectionIdKey] = $sectionRecord->is_free ?? 0;
                        }
                    } catch (\Exception $e) {
                        Log::error('Error retrieving section is_free in getCourseStructure:', [
                            'courseId' => $courseId,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                
                foreach ($courseData['listSection'] as $section) {
                    $sectionId = $section['id'];
                    // Try both string and integer keys
                    $isFree = $sectionIsFreeMap[(string)$sectionId] ?? $sectionIsFreeMap[(int)$sectionId] ?? 0;
                    
                    $sectionData = [
                        'id' => $sectionId,
                        'name' => $section['name'],
                        'visible' => $section['visible'],
                        'summary' => $section['summary'],
                        'summaryformat' => $section['summaryformat'],
                        'section' => $section['section'],
                        'hiddenbynumsections' => $section['hiddenbynumsections'],
                        'uservisible' => $section['uservisible'],
                        'is_free' => $isFree,
                        'listActivities' => []
                    ];

                    // Process listActivities and add testExam and listExercise
                    foreach ($section['listActivities'] as $activity) {
                        $activityData = $activity;
                        
                        // Add testExam data
                        $testExamRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activity['id'])->first();
                        $activityData['listTestExam'] = $testExamRelation ? [
                            'idTestExam' => $testExamRelation->ems_test_exam_id
                        ] : null;

                        // Add listExercise data
                        $exercises = MoodleEmsRelation::where('moodle_id', $activity['id'])
                            ->orderBy('order')
                            ->get();
                        
                        $activityData['listExercise'] = [];
                        foreach ($exercises as $exercise) {
                            $activityData['listExercise'][] = [
                                'idExercise' => $exercise->ems_exercise_id
                            ];
                        }

                        $quickQuizRelation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activity['id'])->first();
                        $activityData['listQuickQuiz'] = $quickQuizRelation ? [
                            'idQuickQuiz' => $quickQuizRelation->ems_quickquiz_id
                        ] : null;

                        $readingFlowRelation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activity['id'])->first();
                        $activityData['listReadingFlow'] = $readingFlowRelation ? [
                            'lumos_reading_id' => $readingFlowRelation->lumos_reading_id,
                            'lumos_reading_slug' => $readingFlowRelation->lumos_reading_slug
                        ] : null;

                        $sectionData['listActivities'][] = $activityData;
                    }

                    $listSection[] = $sectionData;
                }

                // Get course types and allow_preview for this course
                $courseTypeIds = [];
                $allowPreview = 0;
                $studyHours = null;
                try {
                    $courseTypeIds = CourseExtension::getCourseTypeIds($courseData['idCourse']);
                    $courseTypeIds = is_array($courseTypeIds) ? array_map('intval', $courseTypeIds) : [];
                    
                    // Get allow_preview from CourseExtension
                    $courseExtension = CourseExtension::getByMoodleCourseId($courseData['idCourse']);
                    $allowPreview = $courseExtension ? ($courseExtension->allow_preview ?? 0) : 0;
                    $studyHours = $courseExtension ? $courseExtension->study_hours : null;
                } catch (\Exception $e) {
                    Log::error('Error retrieving course types in getCourseStructure:', [
                        'courseId' => $courseData['idCourse'],
                        'error' => $e->getMessage()
                    ]);
                }

                return [
                    'idCourse' => $courseData['idCourse'],
                    'name' => $courseData['name'],
                    'description' => $courseData['description'],
                    'thumbnail' => $courseData['thumbnail'],
                    'typeCourse' => $courseTypeIds,
                    'allow_preview' => $allowPreview,
                    'study_hours' => $studyHours,
                    'listSection' => $listSection
                ];
            };

            // Process response based on whether it's single course or multiple courses
            if ($courseId) {
                // Single course request
                $courseData = $courseStructureResponse[0] ?? null;
                if (!$courseData) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Course not found'
                    ], 404);
                }
                
                $response = $processCourseData($courseData);
            } else {
                // All courses request
                $allCourses = [];
                foreach ($courseStructureResponse as $courseData) {
                    $allCourses[] = $processCourseData($courseData);
                }
                $response = $allCourses;
            }

            return response()->json([
                'success' => true,
                'data' => $response
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving course structure: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get course structure with sections, videos, exercises and test exams
     */
    // public function getCourseStructure(Request $request)
    // {
    //     try {
    //         $courseId = $request->input('course_id');
            
    //         if (!$courseId) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Course ID is required'
    //             ], 400);
    //         }

    //         // Get course basic info
    //         $courseResponse = CommonMoodle::core_course_get_courses_by_field($courseId);
    //         if (isset($courseResponse['errorcode'])) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Error from Moodle API: ' . $courseResponse['message']
    //             ], 500);
    //         }
            
    //         $course = $courseResponse['courses'][0] ?? null;
    //         if (!$course) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Course not found'
    //             ], 404);
    //         }

    //         // Get course contents (sections and activities)
    //         $contentsResponse = CommonMoodle::core_course_get_contents($courseId);
    //         if (isset($contentsResponse['errorcode'])) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Error from Moodle API: ' . $contentsResponse['message']
    //             ], 500);
    //         }

    //         $sections = $contentsResponse ?? [];
    //         $listSection = [];

    //         foreach ($sections as $section) {
    //             if($section['section'] == 0) {
    //                 continue;
    //             }
    //             $sectionData = [
    //                 'idSection' => $section['id'],
    //                 'name' => $section['name'] ?: 'Section ' . $section['section'],
    //                 'listVideo' => [],
    //                 'listTestExam' => []
    //             ];

    //             // Process activities in this section
    //             if (!empty($section['modules'])) {
    //                 foreach ($section['modules'] as $module) {
    //                     // Check if it's a video/forum activity (for listVideo)
    //                     if (in_array($module['modname'], ['stepbystep', 'checkmatepdf', 'hvp', 'forum', 'resource', 'url', 'page', 'book', 'quiz'])) {
    //                         $videoData = [
    //                             'idVideo' => $module['id'],
    //                             'name' => $module['name'],
    //                             'url' => $module['url'] ?? '',
    //                             'listExercise' => []
    //                         ];

    //                         // Get exercises for this activity if it's a quiz
    //                         if (in_array($module['modname'], ['stepbystep', 'checkmatepdf', 'hvp'])) {
    //                             $exercises = MoodleEmsRelation::where('moodle_id', $module['id'])
    //                                 ->orderBy('order')
    //                                 ->get();
                                
    //                             foreach ($exercises as $exercise) {
    //                                 $videoData['listExercise'][] = [
    //                                     'idExercise' => $exercise->ems_exercise_id
    //                                 ];
    //                             }
    //                         }

    //                         $sectionData['listVideo'][] = $videoData;
    //                     }

    //                     // Check if it's a test exam activity
    //                     if ($module['modname'] === 'testexam') {
    //                         $testExamRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $module['id'])->first();
    //                         if ($testExamRelation) {
    //                             $sectionData['listTestExam'][] = [
    //                                 'idTestExam' => $testExamRelation->ems_test_exam_id
    //                             ];
    //                         }
    //                     }
    //                 }
    //             }

    //             $listSection[] = $sectionData;
    //         }

    //         // Build response structure
    //         $response = [
    //             'duration' => 100000, // Default duration in milliseconds
    //             'typeCourse' => 0, // Default course type
    //             'isActive' => $course['visible'] == 1,
    //             'name' => $course['fullname'],
    //             'description' => $course['summary'] ?? '',
    //             'thumbnail' => $course['courseimage'] ?? 'https://google.com/thumbnail.png',
    //             'listSection' => $listSection
    //         ];

    //         return response()->json([
    //             'success' => true,
    //             'data' => $response
    //         ]);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Error retrieving course structure: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    /**
     * Get all courses with their structure
     */
    // public function getAllCoursesStructure(Request $request)
    // {
    //     try {
    //         // Get all categories with courses
    //         $response = CommonMoodle::core_course_get_categories();

    //         if (isset($response['errorcode'])) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Error from Moodle API: ' . $response['message']
    //             ], 500);
    //         }

    //         $categories = $response ?? [];
    //         $allCourses = [];

    //         foreach ($categories as $category) {
    //             // Get courses for each category
    //             $coursesResponse = CommonMoodle::core_course_get_courses_by_category_id($category['id']);
                
    //             if (!isset($coursesResponse['errorcode'])) {
    //                 $courses = $coursesResponse['courses'] ?? [];
                    
    //                 foreach ($courses as $course) {
    //                     // Get course structure for each course
    //                     $courseStructure = $this->getCourseStructureData($course['id']);
    //                     if ($courseStructure) {
    //                         $allCourses[] = $courseStructure;
    //                     }
    //                 }
    //             }
    //         }

    //         return response()->json([
    //             'success' => true,
    //             'data' => $allCourses
    //         ]);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Error retrieving all courses structure: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    /**
     * Helper method to get course structure data
     */
    // private function getCourseStructureData($courseId)
    // {
    //     try {
    //         // Get course basic info
    //         $courseResponse = CommonMoodle::core_course_get_courses_by_field($courseId);
    //         if (isset($courseResponse['errorcode']) || empty($courseResponse['courses'])) {
    //             return null;
    //         }
            
    //         $course = $courseResponse['courses'][0];

    //         // Get course contents (sections and activities)
    //         $contentsResponse = CommonMoodle::core_course_get_contents($courseId);
    //         if (isset($contentsResponse['errorcode'])) {
    //             return null;
    //         }

    //         $sections = $contentsResponse ?? [];
    //         $listSection = [];

    //         foreach ($sections as $section) {
    //             if($section['section'] == 0) {
    //                 continue;
    //             }
    //             $sectionData = [
    //                 'idSection' => $section['id'],
    //                 'name' => $section['name'] ?: 'Section ' . $section['section'],
    //                 'listVideo' => [],
    //                 'listTestExam' => []
    //             ];

    //             // Process activities in this section
    //             if (!empty($section['modules'])) {
    //                 foreach ($section['modules'] as $module) {
    //                     // Check if it's a video/forum activity (for listVideo)
    //                     if (in_array($module['modname'], ['stepbystep', 'checkmatepdf', 'hvp', 'forum', 'resource', 'url', 'page', 'book', 'quiz'])) {
    //                         $videoData = [
    //                             'idVideo' => $module['id'],
    //                             'name' => $module['name'],
    //                             'url' => $module['url'] ?? '',
    //                             'listExercise' => []
    //                         ];

    //                         // Get exercises for this activity if it's a quiz
    //                         if (in_array($module['modname'], ['stepbystep', 'checkmatepdf', 'hvp'])) {
    //                             $exercises = MoodleEmsRelation::where('moodle_id', $module['id'])
    //                                 ->orderBy('order')
    //                                 ->get();
                                
    //                             foreach ($exercises as $exercise) {
    //                                 $videoData['listExercise'][] = [
    //                                     'idExercise' => $exercise->ems_exercise_id
    //                                 ];
    //                             }
    //                         }


    //                         $sectionData['listVideo'][] = $videoData;
    //                     }

    //                     // Check if it's a test exam activity
    //                     if ($module['modname'] === 'testexam') {
    //                         $testExamRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $module['id'])->first();
    //                         if ($testExamRelation) {
    //                             $sectionData['listTestExam'][] = [
    //                                 'idTestExam' => $testExamRelation->ems_test_exam_id
    //                             ];
    //                         }
    //                     }
    //                 }
    //             }

    //             $listSection[] = $sectionData;
    //         }

    //         // Build response structure
    //         return [
    //             'duration' => 100000, // Default duration in milliseconds
    //             'typeCourse' => 0, // Default course type
    //             'isActive' => $course['visible'] == 1,
    //             'name' => $course['fullname'],
    //             'description' => $course['summary'] ?? '',
    //             'thumbnail' => $course['courseimage'] ?? 'https://google.com/thumbnail.png',
    //             'listSection' => $listSection
    //         ];

    //     } catch (\Exception $e) {
    //         return null;
    //     }
    // }

    // ==================== QUICK QUIZ FUNCTIONS ====================

    public function getQuickQuizList(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $name = $request->input('name', '');
            $idQuickQuiz = $request->input('idQuickQuiz', null);

            // Call EMS API to get quick quiz list with pagination
            $search = $request->input('search', '');
            $quickQuizData = CommonEms::getListQuickQuiz($idQuickQuiz, $name, $limit, $page, $search);
            
            if (!$quickQuizData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể lấy danh sách Quick Quiz từ EMS'
                ], 500);
            }

            $quickQuizResponse = json_decode($quickQuizData, true);
            
            if (isset($quickQuizResponse['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi từ EMS API: ' . $quickQuizResponse['message']
                ], 500);
            }

            // Parse response structure - new format
            $quickQuizzes = [];
            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => 0,
                'last_page' => 1
            ];

            if (isset($quickQuizResponse['data'])) {
                $quickQuizzes = $quickQuizResponse['data'];
                $pagination['total'] = $quickQuizResponse['total'] ?? count($quickQuizzes);
                $pagination['last_page'] = ceil($pagination['total'] / $limit);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $quickQuizzes,
                    'pagination' => $pagination
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createQuickQuizActivity(Request $request)
    {
        try {
            // Validate request data
            $request->validate([
                'section_id' => 'required|integer',
                'course_id' => 'required|integer',
                'quickquizzes' => 'required|array|min:1',
                'quickquizzes.*.id' => 'required|integer',
                'quickquizzes.*.name' => 'required|string|max:255',
                'quickquizzes.*.description' => 'nullable|string',
                'quickquizzes.*.rounds' => 'nullable|string',
            ]);

            $sectionId = $request->input('section_id');
            $courseId = $request->input('course_id');
            $quickQuizzes = $request->input('quickquizzes');

            // Get section number from Moodle
            $sectionsResponse = $this->getSectionById($sectionId, $courseId);

            if (isset($sectionsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error getting sections: ' . $sectionsResponse['message']
                ], 500);
            }

            // Find the section number for the given section ID
            $sectionNumber = $sectionsResponse['sectionnum'];

            if ($sectionNumber === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            $createdActivities = [];
            $errors = [];

            // Get full quick quiz data from EMS for storing in relations
            $quickQuizData = CommonEms::getListQuickQuiz();
            $allQuickQuizzes = [];
            
            if ($quickQuizData) {
                $quickQuizzesResponse = json_decode($quickQuizData, true);
                if (isset($quickQuizzesResponse['data']['data'])) {
                    foreach ($quickQuizzesResponse['data']['data'] as $quiz) {
                        $allQuickQuizzes[$quiz['idQuickQuiz']] = $quiz;
                    }
                }
            }

            foreach ($quickQuizzes as $quickQuizData) {
                $quickQuizId = $quickQuizData['id'];
                $quickQuizName = $quickQuizData['name'];
                $quickQuizDescription = $quickQuizData['description'] ?? '';
                $quickQuizRounds = $quickQuizData['rounds'] ?? '';
                
                try {
                    // Create quick quiz activity in Moodle
                    $result = CommonMoodle::mod_quickquiz_create_quickquiz(
                        $courseId,
                        $quickQuizName,
                        $sectionNumber
                    );
                    
                    if (isset($result['errorcode'])) {
                        $errors[] = "Không thể tạo activity cho Quick Quiz '{$quickQuizName}': " . $result['message'];
                        continue;
                    }
                    
                    // Create relation record between activity and quick quiz
                    $activityId = $result['cmid'] ?? null;
                    if ($activityId) {
                        $fullQuickQuizData = $allQuickQuizzes[$quickQuizId] ?? null;
                        
                        // Create relation between activity and quick quiz from EMS
                        MoodleEmsQuickQuizRelation::create([
                            'moodle_activity_id' => $activityId,
                            'ems_quickquiz_id' => $quickQuizId,
                            'ems_quickquiz_name' => $quickQuizName,
                            'ems_quickquiz_data' => $fullQuickQuizData ? json_encode($fullQuickQuizData) : null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $createdActivities[] = [
                            'activity_id' => $activityId,
                            'quickquiz_id' => $quickQuizId,
                            'quickquiz_name' => $quickQuizName
                        ];
                    } else {
                        $errors[] = "Không thể lấy activity ID cho Quick Quiz: {$quickQuizName}";
                    }
                } catch (\Exception $e) {
                    // Log error but continue with next quick quiz
                    Log::error("Error creating Quick Quiz activity for {$quickQuizName}: " . $e->getMessage());
                    $errors[] = "Lỗi khi tạo Quick Quiz '{$quickQuizName}': " . $e->getMessage();
                    continue;
                }
            }

            if (count($createdActivities) === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo bất kỳ Quick Quiz activity nào',
                    'errors' => $errors
                ], 500);
            }

            $message = count($createdActivities) === count($quickQuizzes) 
                ? 'Đã tạo tất cả Quick Quiz activities thành công'
                : "Đã tạo " . count($createdActivities) . "/" . count($quickQuizzes) . " Quick Quiz activities thành công";

            if (count($errors) > 0) {
                $message .= ". Một số lỗi: " . implode(', ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? "..." : "");
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'created_activities' => $createdActivities,
                    'total_created' => count($createdActivities),
                    'total_requested' => count($quickQuizzes),
                    'errors' => $errors
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getQuickQuizDetails(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            
            // Get current quick quiz relation
            $currentRelation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activityId)->first();
            
            $currentQuickQuiz = null;
            if ($currentRelation) {
                // Parse the stored quick quiz data
                $quickQuizData = json_decode($currentRelation->ems_quickquiz_data, true);
                $currentQuickQuiz = [
                    'id' => $currentRelation->ems_quickquiz_id,
                    'name' => $currentRelation->ems_quickquiz_name,
                    'data' => $quickQuizData
                ];
            }
            
            // Get all available quick quizzes from EMS
            $quickQuizData = CommonEms::getListQuickQuiz();
            $availableQuickQuizzes = [];
            
            if ($quickQuizData) {
                $quickQuizzes = json_decode($quickQuizData, true);
                if (isset($quickQuizzes['data'])) {
                    $availableQuickQuizzes = $quickQuizzes['data'];
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'current_quickquiz' => $currentQuickQuiz,
                    'available_quickquizzes' => $availableQuickQuizzes
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeQuickQuizFromActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            
            // Find and delete the relation
            $relation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activityId)->first();
            
            if (!$relation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy Quick Quiz được gán cho activity này'
                ], 404);
            }
            
            $relation->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa Quick Quiz khỏi activity thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function changeQuickQuizForActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $newQuickQuizId = $request->input('quickquiz_id');
            $newQuickQuizName = $request->input('quickquiz_name');
            
            // Find existing relation
            $relation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activityId)->first();
            
            // Get full quick quiz data from EMS
            $quickQuizData = CommonEms::getListQuickQuiz();
            $fullQuickQuizData = null;
            
            if ($quickQuizData) {
                $quickQuizzes = json_decode($quickQuizData, true);
                if (isset($quickQuizzes['data'])) {
                    foreach ($quickQuizzes['data'] as $quiz) {
                        if ($quiz['idQuickQuiz'] == $newQuickQuizId) {
                            $fullQuickQuizData = $quiz;
                            break;
                        }
                    }
                }
            }

            if (!$relation) {
                MoodleEmsQuickQuizRelation::create([
                    'moodle_activity_id' => $activityId,
                    'ems_quickquiz_id' => $newQuickQuizId,
                    'ems_quickquiz_name' => $newQuickQuizName,
                    'ems_quickquiz_data' => $fullQuickQuizData ? json_encode($fullQuickQuizData) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                // Update the relation
                $relation->update([
                    'ems_quickquiz_id' => $newQuickQuizId,
                    'ems_quickquiz_name' => $newQuickQuizName,
                    'ems_quickquiz_data' => $fullQuickQuizData ? json_encode($fullQuickQuizData) : null,
                    'updated_at' => now(),
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Đã thay đổi Quick Quiz thành công',
                'data' => [
                    'new_quickquiz_id' => $newQuickQuizId,
                    'new_quickquiz_name' => $newQuickQuizName
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==================== READING FLOW FUNCTIONS ====================

    public function getReadingFlowList(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            $search = $request->input('search', '');

            $query = LumosReading::query();

            // Apply search filter
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('title', 'like', '%' . $search . '%')
                      ->orWhere('slug', 'like', '%' . $search . '%');
                });
            }

            // Get total count for pagination
            $total = $query->count();

            // Apply pagination and ordering
            $readings = $query->orderBy('created_at', 'desc')
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get();

            // Format response
            $readingFlows = [];
            foreach ($readings as $reading) {
                $readingFlows[] = [
                    'id' => $reading->id,
                    'title' => $reading->title,
                    'slug' => $reading->slug,
                    'content' => $reading->content,
                    'created_at' => $reading->created_at ? $reading->created_at->format('Y-m-d H:i:s') : null,
                ];
            }

            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'last_page' => ceil($total / $limit)
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $readingFlows,
                    'pagination' => $pagination
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createReadingFlowActivity(Request $request)
    {
        try {
            // Validate request data
            $request->validate([
                'section_id' => 'required|integer',
                'course_id' => 'required|integer',
                'readingflows' => 'required|array|min:1',
                'readingflows.*.id' => 'required|integer|exists:lumos_readings,id',
            ]);

            $sectionId = $request->input('section_id');
            $courseId = $request->input('course_id');
            $readingFlows = $request->input('readingflows');

            // Get section number from Moodle
            $sectionsResponse = $this->getSectionById($sectionId, $courseId);

            if (isset($sectionsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error getting sections: ' . $sectionsResponse['message']
                ], 500);
            }

            // Find the section number for the given section ID
            $sectionNumber = $sectionsResponse['sectionnum'];

            if ($sectionNumber === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            $createdActivities = [];
            $errors = [];

            foreach ($readingFlows as $readingFlowData) {
                $readingId = $readingFlowData['id'];
                
                try {
                    // Get reading from database
                    $reading = LumosReading::find($readingId);
                    if (!$reading) {
                        $errors[] = "Không tìm thấy Reading với ID: {$readingId}";
                        continue;
                    }

                    $readingName = $reading->title;
                    $readingSlug = $reading->slug;

                    // Create reading flow activity in Moodle
                    $result = CommonMoodle::mod_readingflow_create_readingflow(
                        $courseId,
                        $readingName,
                        $sectionNumber,
                        $readingId,
                        $readingSlug
                    );
                    
                    if (isset($result['errorcode'])) {
                        $errors[] = "Không thể tạo activity cho Reading '{$readingName}': " . ($result['message'] ?? 'Unknown error');
                        continue;
                    }
                    
                    // Create relation record between activity and reading flow
                    $activityId = $result['cmid'] ?? null;
                    if ($activityId) {
                        // Create relation between activity and reading flow
                        MoodleEmsReadingFlowRelation::create([
                            'moodle_activity_id' => $activityId,
                            'lumos_reading_id' => $readingId,
                            'lumos_reading_title' => $readingName,
                            'lumos_reading_slug' => $readingSlug,
                            'lumos_reading_data' => $reading->toArray(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $createdActivities[] = [
                            'activity_id' => $activityId,
                            'reading_id' => $readingId,
                            'reading_title' => $readingName,
                            'reading_slug' => $readingSlug
                        ];
                    } else {
                        $errors[] = "Không thể lấy activity ID cho Reading: {$readingName}";
                    }
                } catch (\Exception $e) {
                    // Log error but continue with next reading flow
                    Log::error("Error creating Reading Flow activity for {$readingId}: " . $e->getMessage());
                    $errors[] = "Lỗi khi tạo Reading Flow '{$readingId}': " . $e->getMessage();
                    continue;
                }
            }

            if (count($createdActivities) === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo bất kỳ Reading Flow activity nào',
                    'errors' => $errors
                ], 500);
            }

            $message = count($createdActivities) === count($readingFlows) 
                ? 'Đã tạo tất cả Reading Flow activities thành công'
                : "Đã tạo " . count($createdActivities) . "/" . count($readingFlows) . " Reading Flow activities thành công";

            if (count($errors) > 0) {
                $message .= ". Một số lỗi: " . implode(', ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? "..." : "");
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'created_activities' => $createdActivities,
                    'total_created' => count($createdActivities),
                    'total_requested' => count($readingFlows),
                    'errors' => $errors
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getReadingFlowDetails(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            
            // Get current reading flow relation
            $currentRelation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activityId)->first();
            
            $currentReadingFlow = null;
            if ($currentRelation) {
                // Parse the stored reading flow data
                $readingData = is_array($currentRelation->lumos_reading_data) 
                    ? $currentRelation->lumos_reading_data 
                    : json_decode($currentRelation->lumos_reading_data, true);
                
                $currentReadingFlow = [
                    'id' => $currentRelation->lumos_reading_id,
                    'title' => $currentRelation->lumos_reading_title,
                    'slug' => $currentRelation->lumos_reading_slug,
                    'data' => $readingData
                ];
            }
            
            // Get all available reading flows from LumosReading
            $availableReadingFlows = LumosReading::orderBy('created_at', 'desc')->get();
            $formattedReadings = [];
            
            foreach ($availableReadingFlows as $reading) {
                // Skip current reading flow if exists
                if ($currentReadingFlow && $currentReadingFlow['id'] == $reading->id) {
                    continue;
                }
                
                $formattedReadings[] = [
                    'id' => $reading->id,
                    'title' => $reading->title,
                    'slug' => $reading->slug,
                    'content' => $reading->content,
                    'created_at' => $reading->created_at,
                ];
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'current_readingflow' => $currentReadingFlow,
                    'available_readingflows' => $formattedReadings
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeReadingFlowFromActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            
            // Find and delete the relation
            $relation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activityId)->first();
            
            if (!$relation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy Reading Flow được gán cho activity này'
                ], 404);
            }
            
            $relation->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa Reading Flow khỏi activity thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function changeReadingFlowForActivity(Request $request)
    {
        try {
            $activityId = $request->input('activity_id');
            $newReadingId = $request->input('reading_id');
            
            // Get reading from database
            $reading = LumosReading::find($newReadingId);
            if (!$reading) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy Reading với ID: ' . $newReadingId
                ], 404);
            }

            // Find existing relation
            $relation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activityId)->first();

            // Update Moodle activity
            $updateFields = [
                'name' => $reading->title,
                'lumos_reading_id' => $reading->id,
                'lumos_reading_slug' => $reading->slug,
            ];

            $updateResult = CommonMoodle::mod_readingflow_update_readingflow($activityId, $updateFields);
            
            if (isset($updateResult['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi khi cập nhật Moodle: ' . ($updateResult['message'] ?? 'Unknown error')
                ], 500);
            }

            if (!$relation) {
                MoodleEmsReadingFlowRelation::create([
                    'moodle_activity_id' => $activityId,
                    'lumos_reading_id' => $reading->id,
                    'lumos_reading_title' => $reading->title,
                    'lumos_reading_slug' => $reading->slug,
                    'lumos_reading_data' => $reading->toArray(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                // Update the relation
                $relation->update([
                    'lumos_reading_id' => $reading->id,
                    'lumos_reading_title' => $reading->title,
                    'lumos_reading_slug' => $reading->slug,
                    'lumos_reading_data' => $reading->toArray(),
                    'updated_at' => now(),
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Đã thay đổi Reading Flow thành công',
                'data' => [
                    'new_reading_id' => $reading->id,
                    'new_reading_title' => $reading->title,
                    'new_reading_slug' => $reading->slug
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a section from Moodle course
     */
    public function deleteSection(Request $request)
    {
        try {
            $request->validate([
                'course_id' => 'required|integer|min:1',
                'section_id' => 'required|integer|min:1'
            ]);

            $courseId = $request->input('course_id');
            $sectionId = $request->input('section_id');

            // Call Moodle API to delete section
            $response = CommonMoodle::core_course_delete_sections($courseId, $sectionId);

            if (isset($response['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi từ Moodle: ' . ($response['message'] ?? 'Không thể xóa section')
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Section đã được xóa thành công',
                'data' => $response
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete an activity/module from Moodle course
     */
    public function deleteActivity(Request $request)
    {
        try {
            $request->validate([
                'cmid' => 'required|integer|min:1'
            ]);

            $cmid = $request->input('cmid');

            // Get activity details to determine type
            $activityData = CommonMoodle::core_course_get_course_module($cmid);
            $activityType = null;
            
            if (isset($activityData['cm']['modname'])) {
                $activityType = $activityData['cm']['modname'];
            }

            // Start database transaction
            DB::beginTransaction();

            try {
                // Delete related data based on activity type
                $deletedRelations = [];
                
                if (in_array($activityType, ['quiz', 'stepbystep', 'checkmatepdf', 'hvp'])) {
                    // Delete MoodleEmsRelation for activities with exercises
                    $deletedCount = MoodleEmsRelation::where('moodle_id', $cmid)->count();
                    MoodleEmsRelation::where('moodle_id', $cmid)->delete();
                    if ($deletedCount > 0) {
                        $deletedRelations[] = "Exercise relations: {$deletedCount} records";
                    }
                } elseif ($activityType === 'testexam') {
                    // Delete MoodleEmsTestExamRelation for testexam activities
                    $deletedCount = MoodleEmsTestExamRelation::where('moodle_activity_id', $cmid)->count();
                    MoodleEmsTestExamRelation::where('moodle_activity_id', $cmid)->delete();
                    if ($deletedCount > 0) {
                        $deletedRelations[] = "Test exam relations: {$deletedCount} records";
                    }
                } elseif ($activityType === 'quickquiz') {
                    // Delete MoodleEmsQuickQuizRelation for quickquiz activities
                    $deletedCount = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $cmid)->count();
                    MoodleEmsQuickQuizRelation::where('moodle_activity_id', $cmid)->delete();
                    if ($deletedCount > 0) {
                        $deletedRelations[] = "Quick quiz relations: {$deletedCount} records";
                    }
                } elseif ($activityType === 'readingflow') {
                    // Delete MoodleEmsReadingFlowRelation for readingflow activities
                    $deletedCount = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $cmid)->count();
                    MoodleEmsReadingFlowRelation::where('moodle_activity_id', $cmid)->delete();
                    if ($deletedCount > 0) {
                        $deletedRelations[] = "Reading flow relations: {$deletedCount} records";
                    }
                }

                // Call Moodle API to delete module
                $response = CommonMoodle::core_course_delete_modules($cmid);

                if (isset($response['errorcode'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Lỗi từ Moodle: ' . ($response['message'] ?? 'Không thể xóa activity')
                    ], 500);
                }

                // Commit transaction
                DB::commit();

                $message = 'Activity đã được xóa thành công';
                if (!empty($deletedRelations)) {
                    $message .= '. Đã xóa: ' . implode(', ', $deletedRelations);
                }

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => [
                        'moodle_response' => $response,
                        'deleted_relations' => $deletedRelations,
                        'activity_type' => $activityType
                    ]
                ]);

            } catch (\Exception $e) {
                // Rollback transaction if any error occurs
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Refresh course data for frontend
     */
    public function refreshCourseData($courseId)
    {
        try {
            // Get course basic info
            $courseResponse = CommonMoodle::core_course_get_courses_by_field($courseId);
            if (isset($courseResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $courseResponse['message']
                ], 500);
            }
            
            $course = $courseResponse['courses'][0] ?? null;
            if (!$course) {
                return response()->json([
                    'success' => false,
                    'message' => 'Course not found'
                ], 404);
            }

            // Get course contents (sections and activities)
            $contentsResponse = CommonMoodle::core_course_get_contents($courseId);

            if (isset($contentsResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $contentsResponse['message']
                ], 500);
            }

            $sections = $contentsResponse ?? [];
            
            // Get section is_free status from database and merge into sections
            try {
                $sectionRecords = \App\Models\LmsSection::where('course_id', $courseId)->get();
                $sectionIsFreeMap = [];
                foreach ($sectionRecords as $sectionRecord) {
                    $sectionIsFreeMap[$sectionRecord->section_id] = $sectionRecord->is_free ?? 0;
                }
                
                // Merge is_free into sections
                foreach ($sections as &$section) {
                    $section['is_free'] = $sectionIsFreeMap[$section['id']] ?? 0;
                }
            } catch (\Exception $e) {
                Log::error('Error retrieving section is_free in refresh:', [
                    'courseId' => $courseId,
                    'error' => $e->getMessage()
                ]);
            }

            // Get course extension data (course types and allow_preview)
            try {
                $courseTypeIds = CourseExtension::getCourseTypeIds($courseId);
                
                // Get allow_preview from CourseExtension
                $courseExtension = CourseExtension::getByMoodleCourseId($courseId);
                $allowPreview = $courseExtension ? ($courseExtension->allow_preview ?? 0) : 0;
                
                Log::info('Refreshed course types for course:', [
                    'courseId' => $courseId,
                    'courseTypeIds' => $courseTypeIds,
                    'allow_preview' => $allowPreview
                ]);
                
                // Ensure we return an array of integers
                $course['type_course'] = is_array($courseTypeIds) 
                    ? array_map('intval', $courseTypeIds) 
                    : [];
                $course['allow_preview'] = $allowPreview;
                    
            } catch (\Exception $e) {
                Log::error('Error retrieving course types in refresh:', [
                    'courseId' => $courseId,
                    'error' => $e->getMessage()
                ]);
                
                $course['type_course'] = []; // Default empty array
                $course['allow_preview'] = 0; // Default to 0
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'course' => $course,
                    'sections' => $sections
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error refreshing course data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sync course to EMS and update lms_activity table
     */
    public function syncCourseToEms(Request $request, $courseId)
    {
        try {
            // Get course structure from Moodle
            $courseStructureResponse = CommonMoodle::local_custom_service_ai_get_course_content($courseId);
            
            if (isset($courseStructureResponse['errorcode'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error from Moodle API: ' . $courseStructureResponse['message']
                ], 500);
            }

            if (empty($courseStructureResponse)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No course data found'
                ], 404);
            }

            // Get the first course from response (since we're querying by courseId)
            $courseData = $courseStructureResponse[0] ?? null;
            
            if (!$courseData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Course not found'
                ], 404);
            }

            // Sync sections to lms_section table first
            \App\Models\LmsActivity::syncCourseSections($courseId, $courseData['listSection'] ?? []);
            
            // Sync activities to lms_activity table
            \App\Models\LmsActivity::syncCourseActivities($courseId, $courseData['listSection'] ?? []);
            
            // Sync to EMS
            $response = CommonEms::syncCourseToEms($courseId);
            
            // Sau khi sync lms_activity, tạo suggestions cho các activity của course
            $suggestionSummary = null;
            try {
                $suggestionRequest = new Request(['course_id' => $courseId]);
                $suggestionResponse = app(ActivitySuggestionController::class)
                    ->processActivitySuggestions($suggestionRequest);
                
                if (method_exists($suggestionResponse, 'getData')) {
                    $suggestionSummary = $suggestionResponse->getData(true);
                }
            } catch (\Exception $e) {
                Log::error('Error generating suggestions for course ' . $courseId . ': ' . $e->getMessage());
            }
            
            if ($response === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Course activities synced but failed to sync to EMS'
                ], 500);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Course synced successfully to EMS, lms_section and lms_activity tables',
                'data' => [
                    'ems_response' => $response,
                    'sections_synced' => true,
                    'activities_synced' => true,
                    'suggestions' => $suggestionSummary
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing course: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get course types for dropdown
     */
    public function getCourseTypes()
    {
        try {
            $courseTypes = CourseType::getForSelect();
            
            return response()->json([
                'success' => true,
                'data' => $courseTypes,
                'message' => 'Course types loaded successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching course types: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading course types'
            ], 500);
        }
    }

    /**
     * Get section details including is_free status
     */
    public function getSectionDetails($sectionId)
    {
        try {
            $section = \App\Models\LmsSection::where('section_id', $sectionId)->first();
            
            if (!$section) {
                // Create default section record if it doesn't exist
                $courseId = request()->input('course_id');
                if ($courseId) {
                    $section = \App\Models\LmsSection::create([
                        'course_id' => $courseId,
                        'section_id' => $sectionId,
                        'is_free' => 0
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Section not found and course_id is required'
                    ], 404);
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'section_id' => $section->section_id,
                    'course_id' => $section->course_id,
                    'is_free' => $section->is_free ?? 0
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting section details: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error getting section details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update section is_free status
     */
    public function updateSectionIsFree(Request $request, $sectionId)
    {
        try {
            $request->validate([
                'is_free' => 'required|integer|in:0,1'
            ]);

            $isFree = $request->input('is_free');
            
            // Get course_id from request or find from section
            $courseId = $request->input('course_id');
            if (!$courseId) {
                // Try to get course_id from existing section record
                $existingSection = \App\Models\LmsSection::where('section_id', $sectionId)->first();
                if ($existingSection) {
                    $courseId = $existingSection->course_id;
                } else {
                    // Try to get from Moodle API
                    $sectionData = $this->getSectionById($sectionId, null);
                    // Note: This might need course_id, so we'll require it
                    return response()->json([
                        'success' => false,
                        'message' => 'course_id is required'
                    ], 400);
                }
            }
            
            // Update or create section record
            $section = \App\Models\LmsSection::updateOrCreate(
                [
                    'course_id' => $courseId,
                    'section_id' => $sectionId
                ],
                [
                    'is_free' => $isFree
                ]
            );
            
            Log::info('Section is_free updated:', [
                'section_id' => $sectionId,
                'course_id' => $courseId,
                'is_free' => $isFree
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Section is_free status updated successfully',
                'data' => [
                    'section_id' => $section->section_id,
                    'course_id' => $section->course_id,
                    'is_free' => $section->is_free
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating section is_free: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating section is_free: ' . $e->getMessage()
            ], 500);
        }
    }
}