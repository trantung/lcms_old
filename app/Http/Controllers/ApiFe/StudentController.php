<?php

namespace App\Http\Controllers\ApiFe;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseApiController;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use App\Models\Lumos\LumosUser;
use Illuminate\Support\Facades\Hash;
use App\Models\Lumos\LumosActivityParticipant;
use App\Models\LmsActivity;
use App\Models\MoodleEmsTestExamRelation;
use App\Models\MoodleEmsRelation;
use App\Models\MoodleEmsQuickQuizRelation;
use App\Models\MoodleEmsReadingFlowRelation;
use App\Models\StudentMockContestAssignment;
use App\Models\LmsCompletionActivity;
use App\Models\Lumos\LumosUserReading;
use App\Models\Lumos\LumosReading;
use App\Models\LmsUserVideo;
use App\Models\LmsUserQuiz;
use App\Models\LmsUserExercise;
use App\Models\LmsExercise;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\MoodleCategoryController;
use App\Token\Services\TokenService;

class StudentController extends BaseApiController
{
    protected TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }
    /**
     * Create a new student
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createStudent(Request $request)
    {
        try {
            // Get data from request
            $idStudent = $request->input('idStudent');
            $idStudentCode = $request->input('idStudentCode');
            $firstName = $request->input('firstName');
            $lastName = $request->input('lastName');
            $userName = $request->input('userName');
            $phone = $request->input('phone');
            $email = $request->input('email');
            $avatar = $request->input('avatar');
            $birthday = $request->input('birthday');
            $gender = $request->input('gender');
            
            // Validate required fields
            if (empty($idStudent)) {
                return $this->responseError(422, 'idStudent is required');
            }
            
            // Prepare student data
            $studentData = [
                'ems_student_id' => $idStudent,
            ];
            
            // Map code - use idStudentCode if provided, otherwise use idStudent
            $studentData['code'] = $idStudentCode ?? $idStudent;
            
            // Combine firstName and lastName for name
            $nameParts = array_filter([trim($firstName ?? ''), trim($lastName ?? '')]);
            if (!empty($nameParts)) {
                $studentData['name'] = implode(' ', $nameParts);
            }
            
            // Map other fields
            if (!empty($userName)) {
                $studentData['username'] = $userName;
            }
            
            if (!empty($phone)) {
                $studentData['phone'] = $phone;
            }
            
            if (!empty($email)) {
                $studentData['email'] = $email;
            }
            
            if (!empty($avatar)) {
                $studentData['avatar'] = $avatar;
            }
            
            // Parse birthday from ISO string
            if (!empty($birthday)) {
                try {
                    // Handle ISO 8601 format: "1992-06-30T00:00:00.000Z"
                    $birthdayDate = Carbon::parse($birthday)->format('Y-m-d');
                    $studentData['birthday'] = $birthdayDate;
                } catch (\Exception $e) {
                    // If parsing fails, try to extract date part
                    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $birthday, $matches)) {
                        $studentData['birthday'] = $matches[1];
                    }
                }
            }
            
            // Map gender (0 = male, 1 = female, 2 = other, or null)
            // Handle both string and integer values
            if ($gender !== null && $gender !== '') {
                $genderValue = is_numeric($gender) ? (int)$gender : $gender;
                $genderMap = [
                    0 => 'male',
                    1 => 'female',
                    2 => 'other',
                    '0' => 'male',
                    '1' => 'female',
                    '2' => 'other'
                ];
                $studentData['gender'] = $genderMap[$genderValue] ?? null;
            }
            
            // Check if student with ems_student_id already exists
            $existingStudent = Student::where('ems_student_id', $idStudent)->first();
            
            if ($existingStudent) {
                // Update existing student with all provided data
                $existingStudent->update($studentData);
                
                // Refresh to get updated data
                $existingStudent->refresh();
                
                // Reward daily login token for existing student (login flow)
                try {
                    $this->tokenService->ensureWallet($idStudent);
                    $this->tokenService->rewardDailyLogin($idStudent);
                } catch (\Exception $e) {
                    // Log error but don't fail student update
                    \Log::warning('Failed to reward daily login token for student', [
                        'ems_student_id' => $idStudent,
                        'error' => $e->getMessage()
                    ]);
                }
                
                return $this->responseSuccess(200, [
                    'message' => 'Student updated successfully',
                    'student' => $existingStudent
                ]);
            }
            
            // Create or update related LumosUser, User and Student

            // 1. Ensure LumosUser by email (if email provided)
            if (!empty($email)) {
                $lumosUser = LumosUser::where('email', $email)->first();

                if (!$lumosUser) {
                    $lumosUserData = [
                        'email' => $email,
                        'username' => $userName ?? $email,
                        'password' => Hash::make('123456'),
                        'lumos_role_id' => 2,
                    ];

                    // Optional name/avatar if available
                    if (!empty($studentData['name'] ?? null)) {
                        $lumosUserData['name'] = $studentData['name'];
                    }

                    if (!empty($avatar)) {
                        $lumosUserData['avatar'] = $avatar;
                    }

                    $lumosUser = LumosUser::create($lumosUserData);
                }
            }

            // 2. Ensure core User by email
            $user = null;
            if (!empty($email)) {
                $user = User::where('email', $email)->first();
            }

            if (!$user) {
                $userNameForUser = $studentData['name'] ?? $userName ?? $email ?? 'Student';

                $user = User::create([
                    'name' => $userNameForUser,
                    'email' => $email,
                    'password' => Hash::make('123456'),
                ]);
            }

            $userId = $user->id;

            // 3. Create or update Student by user_id
            $studentData['user_id'] = $userId;

            $student = Student::where('user_id', $userId)->first();
            if ($student) {
                $student->update($studentData);
                $student->refresh();
            } else {
                $student = Student::create($studentData);
            }
            
            // Reward daily login token for new student (using ems_student_id as user_id for token system)
            try {
                $this->tokenService->ensureWallet($idStudent);
                $this->tokenService->rewardDailyLogin($idStudent);
            } catch (\Exception $e) {
                // Log error but don't fail student creation
                \Log::warning('Failed to reward daily login token for student', [
                    'ems_student_id' => $idStudent,
                    'error' => $e->getMessage()
                ]);
            }
            
            return $this->responseSuccess(200, [
                'message' => 'Student created successfully',
                'student' => $student
            ]);
            
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error creating student: ' . $e->getMessage());
        }
    }
    
    /**
     * Get assignments for a student
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStudentAssignments(Request $request)
    {
        try {
            $idStudent = $request->input('idStudent');
            
            // Validate required fields
            if (empty($idStudent)) {
                return response()->json([
                    'message' => 'idStudent is required',
                    'status' => 422,
                    'data' => []
                ], 422);
            }
            
            // Find student by ems_student_id
            $student = Student::where('ems_student_id', $idStudent)->first();
            
            if (!$student) {
                return response()->json([
                    'message' => 'Student not found',
                    'status' => 404,
                    'data' => []
                ], 404);
            }
            
            // Prepare array for all assignments (lms_activity + lumos_reading + mock_contest)
            $assignments = [];
            
            // 1. LMS Activities (từ lumos_activity_participants)
            $participantActivities = LumosActivityParticipant::where('student_id', $student->id)->get();
            
            foreach ($participantActivities as $participant) {
                // Get activity details from lms_activity table
                $activity = LmsActivity::where('activity_id', $participant->activity_id)->first();
                
                if (!$activity) {
                    continue;
                }
                
                // Prepare activity data
                $activityData = [
                    'type' => 'lms_activity',
                    'course_id' => $activity->course_id,
                    'section_id' => $activity->section_id,
                    'activity_id' => $activity->activity_id,
                    'activity_name' => $activity->activity_name,
                    'activity_type' => $activity->activity_type,
                    'created_at' => $activity->created_at ? Carbon::parse($activity->created_at)->format('Y-m-d H:i:s') : null,
                ];
                
                // Get listTestExam data
                $testExamRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activity->activity_id)->first();
                $activityData['listTestExam'] = $testExamRelation ? [
                    'idTestExam' => $testExamRelation->ems_test_exam_id
                ] : null;
                
                // Get listExercise data
                $exercises = MoodleEmsRelation::where('moodle_id', $activity->activity_id)
                    ->orderBy('order')
                    ->get();
                
                $activityData['listExercise'] = [];
                foreach ($exercises as $exercise) {
                    $activityData['listExercise'][] = [
                        'idExercise' => $exercise->ems_exercise_id
                    ];
                }
                
                // Get listQuickQuiz data
                $quickQuizRelation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activity->activity_id)->first();
                $activityData['listQuickQuiz'] = $quickQuizRelation ? [
                    'idQuickQuiz' => $quickQuizRelation->ems_quickquiz_id
                ] : null;
                
                // Get listReadingFlow data
                $readingFlowRelation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activity->activity_id)->first();
                $activityData['listReadingFlow'] = $readingFlowRelation ? [
                    'lumos_reading_id' => $readingFlowRelation->lumos_reading_id,
                    'lumos_reading_slug' => $readingFlowRelation->lumos_reading_slug
                ] : null;
                
                $assignments[] = $activityData;
            }

            // 2. Lumos Reading assignments
            // Lấy từ cả 2 trường hợp: user_id = lumos_user_id (từ lumos) và user_id = student_id (từ admin)
            $lumosUser = LumosUser::where('email', $student->email)->first();
            $lumosUserId = $lumosUser ? $lumosUser->id : null;
            
            // Query lumos_reading với user_id = lumos_user_id hoặc user_id = student_id
            $lumosReadingsQuery = LumosUserReading::query();
            
            if ($lumosUserId) {
                $lumosReadingsQuery->where(function($query) use ($student, $lumosUserId) {
                    $query->where('user_id', $lumosUserId) // Từ lumos
                          ->orWhere('user_id', $student->id); // Từ admin (lms)
                });
            } else {
                $lumosReadingsQuery->where('user_id', $student->id); // Chỉ từ admin (lms)
            }
            
            $lumosReadings = $lumosReadingsQuery->with('reading')->get();
            
            foreach ($lumosReadings as $userReading) {
                if (!$userReading->reading) {
                    continue;
                }
                
                $assignments[] = [
                    'type' => 'lumos_reading',
                    'lumos_reading_id' => $userReading->lumos_reading_id,
                    'reading_title' => $userReading->reading->title,
                    'reading_slug' => $userReading->reading->slug,
                    'deadline' => $userReading->deadline ? $userReading->deadline->format('Y-m-d H:i:s') : null,
                    'status' => $userReading->status,
                    'source' => $userReading->source ?? 'lumos',
                    'created_at' => $userReading->created_at ? $userReading->created_at->format('Y-m-d H:i:s') : null,
                ];
            }

            // 3. Mock contests (phòng luyện) assigned to this student
            $mockAssignments = StudentMockContestAssignment::where('student_id', $student->id)->get();

            foreach ($mockAssignments as $mock) {
                $assignments[] = [
                    'type' => 'mock_contest',
                    'id_mock_contest' => $mock->id_mock_contest,
                    'contest_name' => $mock->contest_name,
                    'contest_type' => $mock->contest_type,
                    'deadline' => $mock->deadline ? $mock->deadline->format('Y-m-d H:i:s') : null,
                    'status' => $mock->status,
                    'created_at' => $mock->created_at ? $mock->created_at->format('Y-m-d H:i:s') : null,
                ];
            }
            
            return response()->json([
                'message' => 'success',
                'status' => 200,
                'data' => $assignments
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error getting student assignments: ' . $e->getMessage(),
                'status' => 500,
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get extended assignments for a student with all details
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStudentAssignmentsExtended(Request $request)
    {
        try {
            $idStudent = $request->input('idStudent');
            
            // Validate required fields
            if (empty($idStudent)) {
                return response()->json([
                    'message' => 'idStudent is required',
                    'status' => 422,
                    'data' => []
                ], 422);
            }
            
            // Get pagination parameters
            $page = (int) $request->input('page', 1);
            $perPage = (int) $request->input('per_page', 15);
            $perPage = max(1, min($perPage, 100)); // Limit between 1 and 100
            
            // Get search parameters (separate for activity and teacher)
            $searchActivity = trim($request->input('search_activity', ''));
            $searchTeacher = trim($request->input('search_teacher', ''));
            
            // Find student by ems_student_id
            $student = Student::where('ems_student_id', $idStudent)->first();
            
            if (!$student) {
                return response()->json([
                    'message' => 'Student not found',
                    'status' => 404,
                    'data' => []
                ], 404);
            }

            // Map activity types to display names
            $activityTypeNames = [
                // 'video' => 'Video',
                'quickquiz' => 'Quick Quiz',
                // 'testexam' => 'Test Exam',
                // 'quiz' => 'Quiz',
                'stepbystep' => 'Step by Step',
                'readingflow' => 'Reading Flow',
                'mock_contest' => 'Mock Contest',
                // 'hvp' => 'HVP',
                // 'checkmatepdf' => 'PDF'
            ];
            
            // Get all activities assigned to this student from lumos_activity_participants
            $participantActivities = LumosActivityParticipant::where('student_id', $student->id)
                ->with('teacher')
                ->get();
            
            // Get mock contests assigned to this student
            $mockAssignments = StudentMockContestAssignment::where('student_id', $student->id)->get();
            
            // Check if both are empty
            if ($participantActivities->isEmpty() && $mockAssignments->isEmpty()) {
                return response()->json([
                    'message' => 'success',
                    'status' => 200,
                    'data' => [
                        'data' => [],
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => $perPage,
                            'total' => 0,
                            'last_page' => 1
                        ],
                        'filters' => [
                            'activity_types' => $activityTypeNames
                        ]
                    ]
                ]);
            }
            
            $assignments = [];
            
            foreach ($participantActivities as $participant) {
                // Get activity details from lms_activity table
                $activity = LmsActivity::where('activity_id', $participant->activity_id)->first();
                
                if (!$activity) {
                    continue;
                }
                
                // Get teacher name early to check search filter
                $teacherName = $this->getTeacherName($participant->teacher_id);
                
                // Apply search filters BEFORE creating full activity data
                // Both filters must match if both are provided (AND logic)
                $activityMatch = true;
                $teacherMatch = true;
                
                // Check activity name filter
                if (!empty($searchActivity)) {
                    $activityName = strtolower($activity->activity_name ?? '');
                    $searchActivityLower = strtolower($searchActivity);
                    $activityMatch = strpos($activityName, $searchActivityLower) !== false;
                }
                
                // Check teacher name filter
                if (!empty($searchTeacher)) {
                    $teacherNameLower = strtolower($teacherName ?? '');
                    $searchTeacherLower = strtolower($searchTeacher);
                    $teacherMatch = strpos($teacherNameLower, $searchTeacherLower) !== false;
                }
                
                // Skip this assignment if it doesn't match search criteria
                // Both conditions must be true if both filters are provided
                if (!$activityMatch || !$teacherMatch) {
                    continue;
                }
                
                // Get course structure to get listTestExam, listExercise, listQuickQuiz, listReadingFlow
                $courseStructure = $this->getCourseStructureData($activity->course_id, $activity->activity_id);
                
                // Format dueDate from deadline
                $dueDate = $participant->deadline 
                    ? Carbon::parse($participant->deadline)->format('Y-m-d H:i:s') 
                    : null;
                // Get estimated time based on dueDate
                // Use participant->created_at (when student was assigned) instead of activity->created_at
                $estimatedTime = $this->getEstimatedTime(
                    $activity->activity_type,
                    $participant->created_at,
                    $participant->deadline
                );
                
                // Get progress (temporary hardcoded to 100)
                $progress = $this->getProgress($student->id, $activity->activity_id);
                
                // Get status (temporary hardcoded to "todo")
                $status = $this->getStatus($participant->deadline, $progress);
                
                // Prepare activity data
                $activityData = [
                    'course_id' => $activity->course_id,
                    'section_id' => $activity->section_id,
                    'activity_id' => $activity->activity_id,
                    'activity_name' => $activity->activity_name,
                    'activity_type' => $activity->activity_type,
                    'created_at' => $activity->created_at ? Carbon::parse($activity->created_at)->format('Y-m-d H:i:s') : null,
                    'listTestExam' => $courseStructure['listTestExam'] ?? null,
                    'listExercise' => $courseStructure['listExercise'] ?? [],
                    'listQuickQuiz' => $courseStructure['listQuickQuiz'] ?? null,
                    'listReadingFlow' => $courseStructure['listReadingFlow'] ?? null,
                    'teacherName' => $teacherName,
                    'estimatedTime' => $estimatedTime,
                    'assignedAt' => $participant->created_at ? Carbon::parse($participant->created_at)->format('Y-m-d H:i:s') : null,
                    'dueDate' => $dueDate,
                    'progress' => $progress,
                    'status' => $status
                ];
                
                $assignments[] = $activityData;
            }
            
            // 3. Mock contests (phòng luyện) assigned to this student
            foreach ($mockAssignments as $mock) {
                // Apply search filter for contest name (if search_activity is provided)
                $contestMatch = true;
                if (!empty($searchActivity)) {
                    $contestName = strtolower($mock->contest_name ?? '');
                    $searchActivityLower = strtolower($searchActivity);
                    $contestMatch = strpos($contestName, $searchActivityLower) !== false;
                }
                
                // Skip if doesn't match search (teacher filter doesn't apply to mock contests)
                if (!$contestMatch) {
                    continue;
                }
                
                // Format dueDate from deadline
                $dueDate = $mock->deadline 
                    ? Carbon::parse($mock->deadline)->format('Y-m-d H:i:s') 
                    : null;
                
                // Get status based on deadline and progress (mock contests don't have progress tracking yet)
                $status = $this->getStatus($mock->deadline, 0); // Progress = 0 for mock contests
                
                // Prepare mock contest data
                $mockData = [
                    'type' => 'mock_contest',
                    'id_mock_contest' => $mock->id_mock_contest,
                    'contest_name' => $mock->contest_name,
                    'contest_type' => $mock->contest_type,
                    'activity_name' => $mock->contest_name, // For consistency with activities
                    'activity_type' => 'mock_contest', // For consistency
                    'created_at' => $mock->created_at ? Carbon::parse($mock->created_at)->format('Y-m-d H:i:s') : null,
                    'teacherName' => null, // Mock contests don't have teachers
                    'estimatedTime' => null, // Mock contests don't have estimated time
                    'assignedAt' => $mock->created_at ? Carbon::parse($mock->created_at)->format('Y-m-d H:i:s') : null,
                    'dueDate' => $dueDate,
                    'progress' => 0, // Mock contests don't have progress tracking
                    'status' => $status,
                    'deadline' => $dueDate,
                    'status_flag' => $mock->status
                ];
                
                $assignments[] = $mockData;
            }
            
            // Apply pagination
            $total = count($assignments);
            $lastPage = (int) ceil($total / $perPage);
            $offset = ($page - 1) * $perPage;
            $paginatedAssignments = array_slice($assignments, $offset, $perPage);
            
            return response()->json([
                'status' => 200,
                'data' => [
                    'data' => $paginatedAssignments,
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $perPage,
                        'total' => $total,
                        'last_page' => $lastPage
                    ],
                    'filters' => [
                        'activity_types' => $activityTypeNames
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error getting student assignments: ' . $e->getMessage(),
                'status' => 500,
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get course structure data for a specific activity
     * 
     * @param int $courseId
     * @param int $activityId
     * @return array
     */
    private function getCourseStructureData($courseId, $activityId)
    {
        try {
            // Call getCourseStructure method directly
            $moodleController = new MoodleCategoryController();
            $request = new \Illuminate\Http\Request(['course_id' => $courseId]);
            $response = $moodleController->getCourseStructure($request);
            $responseData = json_decode($response->getContent(), true);
            
            if (isset($responseData['success']) && $responseData['success'] && isset($responseData['data'])) {
                $courseData = $responseData['data'];
                
                // Find the activity in the course structure
                if (isset($courseData['listSection']) && is_array($courseData['listSection'])) {
                    foreach ($courseData['listSection'] as $section) {
                        if (isset($section['listActivities']) && is_array($section['listActivities'])) {
                            foreach ($section['listActivities'] as $activity) {
                                if (isset($activity['id']) && $activity['id'] == $activityId) {
                                    return [
                                        'listTestExam' => $activity['listTestExam'] ?? null,
                                        'listExercise' => $activity['listExercise'] ?? [],
                                        'listQuickQuiz' => $activity['listQuickQuiz'] ?? null,
                                        'listReadingFlow' => $activity['listReadingFlow'] ?? null
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // If API call fails, try to get from database
            return $this->getActivityRelationsFromDatabase($activityId);
        }
        
        // Fallback to database if API fails
        return $this->getActivityRelationsFromDatabase($activityId);
    }
    
    /**
     * Get activity relations from database as fallback
     * 
     * @param int $activityId
     * @return array
     */
    private function getActivityRelationsFromDatabase($activityId)
    {
        // Get listTestExam data
        $testExamRelation = MoodleEmsTestExamRelation::where('moodle_activity_id', $activityId)->first();
        $listTestExam = $testExamRelation ? [
            'idTestExam' => $testExamRelation->ems_test_exam_id
        ] : null;
        
        // Get listExercise data
        $exercises = MoodleEmsRelation::where('moodle_id', $activityId)
            ->orderBy('order')
            ->get();
        
        $listExercise = [];
        foreach ($exercises as $exercise) {
            $listExercise[] = [
                'idExercise' => $exercise->ems_exercise_id
            ];
        }
        
        // Get listQuickQuiz data
        $quickQuizRelation = MoodleEmsQuickQuizRelation::where('moodle_activity_id', $activityId)->first();
        $listQuickQuiz = $quickQuizRelation ? [
            'idQuickQuiz' => $quickQuizRelation->ems_quickquiz_id
        ] : null;
        
        // Get listReadingFlow data
        $readingFlowRelation = MoodleEmsReadingFlowRelation::where('moodle_activity_id', $activityId)->first();
        $listReadingFlow = $readingFlowRelation ? [
            'lumos_reading_id' => $readingFlowRelation->lumos_reading_id,
            'lumos_reading_slug' => $readingFlowRelation->lumos_reading_slug
        ] : null;
        
        return [
            'listTestExam' => $listTestExam,
            'listExercise' => $listExercise,
            'listQuickQuiz' => $listQuickQuiz,
            'listReadingFlow' => $listReadingFlow
        ];
    }
    
    /**
     * Get teacher name by teacher_id
     * 
     * @param int|null $teacherId
     * @return string
     */
    private function getTeacherName($teacherId)
    {
        if (!$teacherId) {
            return 'Unknown Teacher';
        }
        
        $teacher = LumosUser::where('id', $teacherId)
            ->where('lumos_role_id', 2)
            ->first();
        return $teacher ? ($teacher->name ?? 'Unknown Teacher') : 'Unknown Teacher';
    }
    
    /**
     * Get estimated time based on dueDate or activity type
     * 
     * @param string $activityType
     * @param string|null $createdAt When the student was assigned (participant->created_at)
     * @param string|null $deadline When the assignment is due
     * @return int Estimated time in minutes
     */
    private function getEstimatedTime($activityType, $createdAt = null, $deadline = null)
    {
        // If both created_at and deadline are available, calculate estimated time
        if ($createdAt && $deadline) {
            try {
                $createdDate = Carbon::parse($createdAt);
                $deadlineDate = Carbon::parse($deadline);
                
                // If deadline is equal to or before created_at, return 0 (overdue - status will be handled by getStatus)
                if ($deadlineDate->lte($createdDate)) {
                    return 0;
                }
                
                // Calculate difference in minutes
                $diffInMinutes = $createdDate->diffInMinutes($deadlineDate);
                
                // Only return calculated time if it's reasonable (between 1 minute and 30 days)
                // 30 days = 43200 minutes
                if ($diffInMinutes > 0 && $diffInMinutes <= 43200) {
                    return (int) $diffInMinutes;
                }
            } catch (\Exception $e) {
                // If parsing fails, fallback to default values
            }
        }
        
        // If no deadline or created_at, use current time as start point
        if ($deadline && !$createdAt) {
            try {
                $deadlineDate = Carbon::parse($deadline);
                $now = Carbon::now();
                
                // If deadline is equal to or before now, return 0 (overdue)
                if ($deadlineDate->lte($now)) {
                    return 0;
                }
                
                // Calculate from now to deadline
                $diffInMinutes = $now->diffInMinutes($deadlineDate);
                
                // Only return if reasonable (between 1 minute and 30 days)
                if ($diffInMinutes > 0 && $diffInMinutes <= 43200) {
                    return (int) $diffInMinutes;
                }
            } catch (\Exception $e) {
                // If parsing fails, fallback to default values
            }
        }
        
        // Fallback to default values
        return $this->getDefaultEstimatedTime($activityType);
    }
    
    /**
     * Get default estimated time based on activity type
     * 
     * @param string $activityType
     * @return int Estimated time in minutes
     */
    private function getDefaultEstimatedTime($activityType)
    {
        $estimatedTimes = [
            'stepbystep' => 30,
            'quickquiz' => 15,
            'testexam' => 60,
            'hvp' => 45,
            'checkmatepdf' => 20,
            'readingflow' => 30,
            'quiz' => 30,
            'video' => 45
        ];
        
        return $estimatedTimes[$activityType] ?? 30; // Default 30 minutes
    }
    
    /**
     * Get progress percentage based on activity completion status
     * 
     * @param int $studentId
     * @param int $activityId
     * @return int Progress percentage (0-100)
     */
    private function getProgress($studentId, $activityId)
    {
        // Get activity information from LmsActivity
        $activity = LmsActivity::where('activity_id', $activityId)->first();
        
        if (!$activity) {
            // If activity not found in LmsActivity, return 0
            return 0;
        }
        
        $activityType = $activity->activity_type;
        $courseId = $activity->course_id;
        $sectionId = $activity->section_id;
        
        // Get student information
        $student = Student::find($studentId);
        if (!$student) {
            return 0;
        }
        
        $userId = $student->ems_student_id;

        if(!$userId){
            return 0;
        }
        
        // Check completion based on activity type
        switch ($activityType) {
            case 'video':
                // For video, check LmsCompletionActivity first
                $completion = LmsCompletionActivity::where('user_id', $userId)
                    ->where('course_id', $courseId)
                    ->where('section_id', $sectionId)
                    ->where('video_id', $activityId)
                    ->where('type', 'video')
                    ->where('status', 1)
                    ->first();
                
                if ($completion) {
                    // Check if all exercises are completed
                    $exerciseIds = LmsExercise::where('video_id', $activityId)
                        ->where('course_id', $courseId)
                        ->pluck('exercise_id')
                        ->toArray();
                    
                    if (empty($exerciseIds)) {
                        // No exercises, video completion is enough
                        return 100;
                    }
                    
                    $completedExercises = LmsUserExercise::where('user_id', $userId)
                        ->where('video_id', $activityId)
                        ->where('course_id', $courseId)
                        ->where('status', 1)
                        ->count();
                    
                    if ($completedExercises >= count($exerciseIds)) {
                        return 100;
                    } else {
                        // Calculate progress based on exercises
                        return round(($completedExercises / count($exerciseIds)) * 100);
                    }
                }
                
                // Fallback: check LmsUserVideo
                $userVideo = LmsUserVideo::where('user_id', $userId)
                    ->where('video_id', $activityId)
                    ->where('course_id', $courseId)
                    ->where('type', 'video')
                    ->where('status', 1)
                    ->first();
                
                if ($userVideo) {
                    // Check exercises
                    $exerciseIds = LmsExercise::where('video_id', $activityId)
                        ->where('course_id', $courseId)
                        ->pluck('exercise_id')
                        ->toArray();
                    
                    if (empty($exerciseIds)) {
                        return 100;
                    }
                    
                    $completedExercises = LmsUserExercise::where('user_id', $userId)
                        ->where('video_id', $activityId)
                        ->where('course_id', $courseId)
                        ->where('status', 1)
                        ->count();
                    
                    if ($completedExercises >= count($exerciseIds)) {
                        return 100;
                    } else {
                        return round(($completedExercises / count($exerciseIds)) * 100);
                    }
                }
                
                return 0;
                
            case 'stepbystep':
            case 'readingflow':
                // Check LmsCompletionActivity
                $completion = LmsCompletionActivity::where('user_id', $userId)
                    ->where('course_id', $courseId)
                    ->where('section_id', $sectionId)
                    ->where('video_id', $activityId)
                    ->where('type', $activityType)
                    ->where('status', 1)
                    ->first();
                
                if ($completion) {
                    return 100;
                }
                
                // Fallback: check LmsUserVideo
                $userVideo = LmsUserVideo::where('user_id', $userId)
                    ->where('video_id', $activityId)
                    ->where('course_id', $courseId)
                    ->where('type', $activityType)
                    ->where('status', 1)
                    ->first();
                
                return $userVideo ? 100 : 0;
                
            case 'quickquiz':
            case 'testexam':
            case 'quiz':
                // Check LmsCompletionActivity
                $completion = LmsCompletionActivity::where('user_id', $userId)
                    ->where('course_id', $courseId)
                    ->where('section_id', $sectionId)
                    ->where('video_id', $activityId)
                    ->where('type', $activityType)
                    ->where('status', 1)
                    ->first();
                
                if ($completion) {
        return 100;
                }
                
                // Fallback: check LmsUserQuiz
                $userQuiz = LmsUserQuiz::where('user_id', $userId)
                    ->where('quiz_id', $activityId)
                    ->where('course_id', $courseId)
                    ->where('status', 1)
                    ->first();
                
                return $userQuiz ? 100 : 0;
                
            default:
                // For unknown types, check LmsCompletionActivity
                $completion = LmsCompletionActivity::where('user_id', $userId)
                    ->where('course_id', $courseId)
                    ->where('section_id', $sectionId)
                    ->where('video_id', $activityId)
                    ->where('type', $activityType)
                    ->where('status', 1)
                    ->first();
                
                return $completion ? 100 : 0;
        }
    }
    
    /**
     * Get status based on deadline and progress
     * Only 3 statuses: todo (cần làm), completed (đã làm), overdue (quá hạn)
     * 
     * @param string|null $deadline
     * @param int $progress
     * @return string
     */
    private function getStatus($deadline, $progress)
    {
        // If progress is 100%, status is completed
        if ($progress >= 100) {
            return "completed";
        }
        
        // If deadline exists and is past, and progress < 100, status is overdue
        if ($deadline) {
            try {
                $deadlineDate = Carbon::parse($deadline);
                $now = Carbon::now();
                
                if ($deadlineDate->isPast() && $progress < 100) {
                    return "overdue";
                }
            } catch (\Exception $e) {
                // If parsing fails, continue with other checks
            }
        }
        
        // Otherwise, status is todo (cần làm)
        return "todo";
    }
}

