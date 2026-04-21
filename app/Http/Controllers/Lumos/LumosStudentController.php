<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\Lumos\LumosClass;
use App\Models\Lumos\LumosActivityParticipant;
use App\Models\Lumos\LumosReading;
use App\Models\Lumos\LumosUser;
use App\Models\Lumos\LumosUserReading;
use App\Models\Student;
use App\Models\StudentMockContestAssignment;

class LumosStudentController extends Controller
{
    /**
     * Display a listing of students for the authenticated teacher.
     */
    public function index()
    {
        $user = Auth::guard('lumos')->user();
        
        if (!$user) {
            abort(403, 'Unauthorized');
        }
        
        if ($user->isAdmin()) {
            // Lumos admin sees all students
            $students = Student::with('courses')->paginate(15);
        } elseif ($user->isTeacher()) {
            // Teacher sees only students from their classes
            $classes = $user->classes()->with(['students'])->get();
            
            // Get all unique students from teacher's classes
            $allStudents = collect();
            foreach ($classes as $class) {
                $allStudents = $allStudents->merge($class->students);
            }
            $students = $allStudents->unique('id')->values();
            
            // Convert to paginated collection
            $page = request()->get('page', 1);
            $perPage = 15;
            $items = $students->slice(($page - 1) * $perPage, $perPage)->values();
            $students = new \Illuminate\Pagination\LengthAwarePaginator(
                $items,
                $students->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        } else {
            abort(403, 'Unauthorized');
        }
        
        return view('lumos.students.index', compact('students'));
    }
    
    /**
     * Assign activities to student
     */
    public function assignActivities(Request $request)
    {
        try {
            $request->validate([
                'student_id' => 'required|exists:students,id',
                'course_id' => 'required',
                'teacher_id' => 'required',
                'activities' => 'required|array',
                'activities.*.activity_id' => 'required|integer',
                'activities.*.deadline' => 'nullable|date'
            ]);
            
            $studentId = $request->student_id;
            $courseId = $request->course_id;
            $teacherId = $request->teacher_id;
            $activities = $request->activities; // Array of {activity_id, deadline}
            
            $user = Auth::guard('lumos')->user();
            
            // Check authorization
            if (!$user->isAdmin() && $user->id != $teacherId) {
                return response()->json([
                    'code' => 403,
                    'message' => 'Unauthorized',
                    'data' => null
                ], 403);
            }
            
            DB::beginTransaction();
            
            $createdCount = 0;
            $updatedCount = 0;
            $existingCount = 0;
            
            foreach ($activities as $activityData) {
                $activityId = $activityData['activity_id'] ?? null;
                $deadline = $activityData['deadline'] ?? null;
                
                if (!$activityId) {
                    continue;
                }
                
                // Parse deadline if provided
                $deadlineDateTime = null;
                if ($deadline) {
                    try {
                        $deadlineDateTime = \Carbon\Carbon::parse($deadline)->format('Y-m-d H:i:s');
                    } catch (\Exception $e) {
                        // If parsing fails, skip deadline
                    }
                }
                
                // Check if assignment already exists
                $existing = LumosActivityParticipant::where('activity_id', $activityId)
                    ->where('student_id', $studentId)
                    ->where('teacher_id', $teacherId)
                    ->first();
                
                if (!$existing) {
                    LumosActivityParticipant::create([
                        'activity_id' => $activityId,
                        'teacher_id' => $teacherId,
                        'student_id' => $studentId,
                        'deadline' => $deadlineDateTime
                    ]);
                    $createdCount++;
                } else {
                    // Update existing assignment with new deadline if provided
                    if ($deadlineDateTime) {
                        $existing->update(['deadline' => $deadlineDateTime]);
                        $updatedCount++;
                    } else {
                        $existingCount++;
                    }
                }
            }
            
            DB::commit();
            
            return response()->json([
                'code' => 200,
                'message' => 'Activities assigned successfully',
                'data' => [
                    'created' => $createdCount,
                    'updated' => $updatedCount,
                    'existing' => $existingCount,
                    'total' => count($activities)
                ]
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'code' => 500,
                'message' => 'Error assigning activities: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Get student courses from external API
     */
    public function getStudentCourses(Request $request)
    {
        try {
            $studentId = $request->input('student_id');
            
            if (empty($studentId)) {
                return response()->json([
                    'code' => 422,
                    'message' => 'student_id is required',
                    'data' => []
                ], 422);
            }
            
            // Get student by id to get ems_student_id
            $student = Student::find($studentId);
            
            if (!$student) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student not found',
                    'data' => []
                ], 404);
            }
            
            if (empty($student->ems_student_id)) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student ems_student_id not found',
                    'data' => []
                ], 404);
            }

            // Call external API
            $apiUrl = getenv('EMS_API_DOMAIN') . '/api_server/course';
            $apiKey = getenv('EMS_API_KEY');
            
            $response = Http::withHeaders([
                'x-api-key' => $apiKey
            ])->get($apiUrl, [
                'idStudent' => $student->ems_student_id
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['status']) && $data['status'] === true && isset($data['data'])) {
                    // Format the response to match frontend needs
                    $courses = [];
                    foreach ($data['data'] as $course) {
                        $courses[] = [
                            'id' => $course['idCourse'],
                            'name' => $course['coursedetail']['name'] ?? '',
                            'description' => $course['coursedetail']['description'] ?? '',
                            'thumbnail' => $course['coursedetail']['thumbnail'] ?? '',
                            'ems_course_id' => $course['idCourse'],
                            'timeStart' => $course['timeStart'] ?? null,
                            'timeFinish' => $course['timeFinish'] ?? null,
                            'typeCourse' => $course['coursedetail']['typeCourse'] ?? [],
                            'allow_preview' => $course['coursedetail']['allow_preview'] ?? 0,
                            'study_hours' => $course['coursedetail']['study_hours'] ?? null
                        ];
                    }
                    
                    return response()->json([
                        'code' => 200,
                        'message' => 'success',
                        'data' => $courses
                    ]);
                } else {
                    return response()->json([
                        'code' => 200,
                        'message' => 'success',
                        'data' => []
                    ]);
                }
            } else {
                return response()->json([
                    'code' => $response->status(),
                    'message' => 'Error fetching courses from external API',
                    'data' => []
                ], $response->status());
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting student courses: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get course activities for a student from external API
     */
    public function getCourseActivities(Request $request)
    {
        try {
            $studentId = $request->input('student_id');
            $courseId = $request->input('course_id');
            
            if (empty($studentId)) {
                return response()->json([
                    'code' => 422,
                    'message' => 'student_id is required',
                    'data' => []
                ], 422);
            }
            
            if (empty($courseId)) {
                return response()->json([
                    'code' => 422,
                    'message' => 'course_id is required',
                    'data' => []
                ], 422);
            }
            
            // Get student by id to get ems_student_id
            $student = Student::find($studentId);
            
            if (!$student) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student not found',
                    'data' => []
                ], 404);
            }
            
            if (empty($student->ems_student_id)) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student ems_student_id not found',
                    'data' => []
                ], 404);
            }
            
            // Call external API
            $apiUrl = getenv('EMS_API_DOMAIN') . '/api_server/course/info';
            $apiKey = getenv('EMS_API_KEY');
            
            $response = Http::withHeaders([
                'x-api-key' => $apiKey
            ])->get($apiUrl, [
                'idStudent' => $student->ems_student_id,
                'idCourse' => $courseId
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['status']) && $data['status'] === true && isset($data['data'])) {
                    $courseData = $data['data'];
                    $activities = [];
                    
                    // Get already assigned activities for this student with deadline
                    $assignedActivities = LumosActivityParticipant::where('student_id', $studentId)
                        ->get()
                        ->keyBy('activity_id');
                    
                    // Extract all activities from all sections
                    if (isset($courseData['listSection']) && is_array($courseData['listSection'])) {
                        foreach ($courseData['listSection'] as $section) {
                            if (isset($section['listActivities']) && is_array($section['listActivities'])) {
                                foreach ($section['listActivities'] as $activity) {
                                    $activityId = $activity['id'] ?? null;
                                    
                                    // Check if activity is assigned and get deadline
                                    $assignedActivity = $assignedActivities->get($activityId);
                                    $isAssigned = $assignedActivity !== null;
                                    $deadline = $assignedActivity && $assignedActivity->deadline 
                                        ? \Carbon\Carbon::parse($assignedActivity->deadline)->format('Y-m-d\TH:i') 
                                        : null;
                                    
                                    // Format activity data
                                    $activityData = [
                                        'id' => $activityId,
                                        'name' => $activity['name'] ?? '',
                                        'modname' => $activity['modname'] ?? '',
                                        'url' => $activity['url'] ?? '',
                                        'section_id' => $section['id'] ?? null,
                                        'section_name' => $section['name'] ?? '',
                                        'position' => $activity['position'] ?? 0,
                                        'visible' => $activity['visible'] ?? 1,
                                        'listTestExam' => $activity['listTestExam'] ?? null,
                                        'listExercise' => $activity['listExercise'] ?? [],
                                        'listQuickQuiz' => $activity['listQuickQuiz'] ?? null,
                                        'listReadingFlow' => $activity['listReadingFlow'] ?? null,
                                        'is_assigned' => $isAssigned,
                                        'deadline' => $deadline
                                    ];
                                    
                                    $activities[] = $activityData;
                                }
                            }
                        }
                    }
                    
                    return response()->json([
                        'code' => 200,
                        'message' => 'success',
                        'data' => [
                            'course_id' => $courseId,
                            'course_name' => $courseData['name'] ?? '',
                            'activities' => $activities
                        ]
                    ]);
                } else {
                    return response()->json([
                        'code' => 200,
                        'message' => 'success',
                        'data' => [
                            'course_id' => $courseId,
                            'course_name' => '',
                            'activities' => []
                        ]
                    ]);
                }
            } else {
                return response()->json([
                    'code' => $response->status(),
                    'message' => 'Error fetching course activities from external API',
                    'data' => []
                ], $response->status());
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting course activities: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get list of readings for assignment
     */
    public function getReadings(Request $request)
    {
        try {
            $readings = LumosReading::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'code' => 200,
                'message' => 'Success',
                'data' => $readings->map(function ($reading) {
                    return [
                        'id' => $reading->id,
                        'title' => $reading->title,
                        'created_at' => $reading->created_at ? $reading->created_at->format('d/m/Y H:i') : null,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting readings: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get list of mock contests from external API
     */
    public function getMockContests(Request $request)
    {
        try {
            $contestType = $request->input('contestType', '2,3');
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            
            $apiUrl = 'https://apiems.microgem.io.vn/api_server/mockcontest';
            $apiKey = '7da82f397ff0b130a424ef66cd32a01718c7deaedd0d6bb29824625820bd7a0b';
            
            $response = Http::withHeaders([
                'x-api-key' => $apiKey
            ])->get($apiUrl, [
                'contestType' => $contestType,
                'name' => 'IELTS',
                'limit' => $limit,
                'page' => $page
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['status']) && $data['status'] === true && isset($data['data'])) {
                    $contests = collect($data['data'])->map(function ($contest) {
                        return [
                            '_id' => $contest['_id'] ?? null,
                            'name' => $contest['name'] ?? '',
                            'contestType' => $contest['contestType'] ?? null,
                        ];
                    });
                    
                    return response()->json([
                        'code' => 200,
                        'message' => 'Success',
                        'data' => $contests,
                        'total' => $data['total'] ?? 0
                    ]);
                }
            }
            
            return response()->json([
                'code' => $response->status(),
                'message' => 'Error fetching mock contests from external API',
                'data' => []
            ], $response->status());
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting mock contests: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Assign reading to student
     */
    public function assignReading(Request $request)
    {
        try {
            $request->validate([
                'student_id' => 'required|integer',
                'reading_id' => 'required|integer',
                'deadline' => 'nullable|date'
            ]);
            
            $studentId = $request->student_id;
            $readingId = $request->reading_id;
            $deadline = $request->deadline ? \Carbon\Carbon::parse($request->deadline)->format('Y-m-d H:i:s') : null;
            
            // Determine status: 1 if deadline exists, 0 if not
            $status = $deadline ? 1 : 0;
            
            // Get student
            $student = Student::find($studentId);
            if (!$student) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student not found',
                    'data' => null
                ], 404);
            }
            
            // Find or create LumosUser based on student email
            $lumosUser = LumosUser::where('email', $student->email)->first();
            
            if (!$lumosUser) {
                // Create new LumosUser for this student (role 3 = student)
                $lumosUser = LumosUser::create([
                    'email' => $student->email,
                    'name' => $student->name,
                    'username' => $student->username ?? $student->email,
                    'lumos_role_id' => 3, // Student role
                    'password' => bcrypt('temp_password_' . time()) // Temporary password, should be changed
                ]);
            }
            
            // Check if assignment already exists
            $existing = LumosUserReading::where('user_id', $lumosUser->id)
                ->where('lumos_reading_id', $readingId)
                ->first();
            
            if ($existing) {
                // Update deadline and status if provided
                $existing->update([
                    'deadline' => $deadline,
                    'status' => $status,
                    'source' => 'lumos' // Ensure source is set
                ]);
                return response()->json([
                    'code' => 200,
                    'message' => 'Reading assignment updated',
                    'data' => $existing
                ]);
            } else {
                // Create new assignment
                $assignment = LumosUserReading::create([
                    'user_id' => $lumosUser->id,
                    'lumos_reading_id' => $readingId,
                    'deadline' => $deadline,
                    'status' => $status,
                    'source' => 'lumos'
                ]);
                
                return response()->json([
                    'code' => 200,
                    'message' => 'Reading assigned successfully',
                    'data' => $assignment
                ]);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error assigning reading: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Assign mock contest to student
     */
    public function assignMockContest(Request $request)
    {
        try {
            $request->validate([
                'student_id' => 'required|integer',
                'contest_id' => 'required|string',
                'contest_name' => 'required|string',
                'contest_type' => 'required|integer',
                'deadline' => 'nullable|date'
            ]);
            
            $studentId = $request->student_id;
            $contestId = $request->contest_id;
            $contestName = $request->contest_name;
            $contestType = $request->contest_type;
            $deadline = $request->deadline ? \Carbon\Carbon::parse($request->deadline)->format('Y-m-d H:i:s') : null;
            
            // Determine status: 1 if deadline exists, 0 if not
            $status = $deadline ? 1 : 0;
            
            // Get student
            $student = Student::find($studentId);
            if (!$student) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Student not found',
                    'data' => null
                ], 404);
            }
            
            // Check if assignment already exists
            $existing = StudentMockContestAssignment::where('student_id', $studentId)
                ->where('id_mock_contest', $contestId)
                ->first();
            
            if ($existing) {
                // Update existing assignment
                $existing->update([
                    'contest_name' => $contestName,
                    'contest_type' => $contestType,
                    'deadline' => $deadline,
                    'status' => $status
                ]);
                
                return response()->json([
                    'code' => 200,
                    'message' => 'Mock contest assignment updated',
                    'data' => $existing
                ]);
            } else {
                // Create new assignment
                $assignment = StudentMockContestAssignment::create([
                    'student_id' => $studentId,
                    'id_mock_contest' => $contestId,
                    'contest_name' => $contestName,
                    'contest_type' => $contestType,
                    'deadline' => $deadline,
                    'status' => $status
                ]);
                
                return response()->json([
                    'code' => 200,
                    'message' => 'Mock contest assigned successfully',
                    'data' => $assignment
                ]);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error assigning mock contest: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
}

