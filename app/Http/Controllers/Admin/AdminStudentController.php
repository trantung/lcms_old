<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Lumos\LumosActivityParticipant;
use App\Models\Lumos\LumosReading;
use App\Models\Lumos\LumosUserReading;
use App\Models\LmsActivity;
use App\Models\MoodleEmsTestExamRelation;
use App\Models\MoodleEmsRelation;
use App\Models\MoodleEmsQuickQuizRelation;
use App\Models\Student;
use App\Models\StudentMockContestAssignment;

class AdminStudentController extends Controller
{
    /**
     * Display a listing of students for admin.
     */
    public function index()
    {
        // Admin sees all students
        $students = Student::with('courses')->paginate(15);
        
        return view('admin.students.index', compact('students'));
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

            // Call external API using cURL
            $apiUrl = getenv('EMS_API_DOMAIN') . '/api_server/course';
            $apiKey = getenv('EMS_API_KEY');
            
            // Build query string
            $queryParams = http_build_query([
                'idStudent' => $student->ems_student_id
            ]);
            $fullUrl = $apiUrl . '?' . $queryParams;
            
            // Initialize cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $fullUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'x-api-key: ' . $apiKey,
                    'Content-Type: application/json'
                ],
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            
            $responseBody = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                throw new \Exception('cURL Error: ' . $curlError);
            }
            if ($httpCode >= 200 && $httpCode < 300) {
                $data = json_decode($responseBody, true);
                
                if (isset($data['status']) && $data['status'] === true && isset($data['data'])) {
                    // Format the response to match frontend needs
                    $courses = [];
                    foreach ($data['data'] as $course) {
                        $courses[] = [
                            'id' => $course['idCourse'] ?? null,
                            'name' => $course['coursedetail']['name'] ?? '',
                            'description' => $course['coursedetail']['description'] ?? '',
                            'thumbnail' => $course['coursedetail']['thumbnail'] ?? null,
                            'ems_course_id' => $course['idCourse'] ?? null,
                            'timeStart' => $course['timeStart'] ?? null,
                            'timeFinish' => $course['timeFinish'] ?? null,
                            'typeCourse' => $course['coursedetail']['typeCourse'] ?? [],
                            'allow_preview' => $course['coursedetail']['allow_preview'] ?? 0,
                            'study_hours' => $course['coursedetail']['study_hours'] ?? null
                        ];
                    }
                    
                    return response()->json([
                        'code' => 200,
                        'message' => 'Success',
                        'data' => $courses
                    ]);
                } else {
                    return response()->json([
                        'code' => 200,
                        'message' => 'Success',
                        'data' => []
                    ]);
                }
            }
            
            return response()->json([
                'code' => $httpCode,
                'message' => 'Error fetching student courses from external API',
                'data' => []
            ], $httpCode);
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting student courses: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Get course activities from external API
     */
    public function getCourseActivities(Request $request)
    {
        try {
            $studentId = $request->input('student_id');
            $courseId = $request->input('course_id');
            
            if (empty($studentId) || empty($courseId)) {
                return response()->json([
                    'code' => 422,
                    'message' => 'student_id and course_id are required',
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

            // Call external API using cURL
            $apiUrl = getenv('EMS_API_DOMAIN') . '/api_server/course/info';
            $apiKey = getenv('EMS_API_KEY');
            
            // Build query string
            $queryParams = http_build_query([
                'idStudent' => $student->ems_student_id,
                'idCourse' => $courseId
            ]);
            $fullUrl = $apiUrl . '?' . $queryParams;
            
            // Initialize cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $fullUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'x-api-key: ' . $apiKey,
                    'Content-Type: application/json'
                ],
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            
            $responseBody = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                throw new \Exception('cURL Error: ' . $curlError);
            }
            
            if ($httpCode >= 200 && $httpCode < 300) {
                $data = json_decode($responseBody, true);
                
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
                                    if (!$activityId) {
                                        continue;
                                    }
                                    
                                    // Check if activity is assigned and get deadline
                                    $assignedActivity = $assignedActivities->get($activityId);
                                    $isAssigned = $assignedActivity !== null;
                                    $deadline = $assignedActivity && $assignedActivity->deadline 
                                        ? \Carbon\Carbon::parse($assignedActivity->deadline)->format('Y-m-d\TH:i') 
                                        : null;
                                    
                                    $activities[] = [
                                        'id' => $activityId,
                                        'name' => $activity['name'] ?? 'N/A',
                                        'type' => $activity['modname'] ?? null,
                                        'modname' => $activity['modname'] ?? null,
                                        'isAssigned' => $isAssigned,
                                        'deadline' => $deadline
                                    ];
                                }
                            }
                        }
                    }
                    
                    return response()->json([
                        'code' => 200,
                        'message' => 'Success',
                        'data' => $activities
                    ]);
                } else {
                    return response()->json([
                        'code' => 200,
                        'message' => 'Success',
                        'data' => []
                    ]);
                }
            }
            
            return response()->json([
                'code' => $httpCode,
                'message' => 'Error fetching course activities from external API',
                'data' => []
            ], $httpCode);
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting course activities: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Assign activities to student
     */
    public function assignActivities(Request $request)
    {
        try {
            $request->validate([
                'course_id' => 'required',
                'teacher_id' => 'required',
                'activities' => 'required|array',
                'activities.*.activity_id' => 'required|integer',
                'activities.*.deadline' => 'nullable|date'
            ]);
            
            $studentId = $request->student_id;
            $courseId = $request->course_id;
            $teacherId = $request->teacher_id;
            $activities = $request->activities;
            
            $user = Auth::user();
            
            // Check authorization - admin can assign to any student
            if (!$user->isAdmin()) {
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
     * Get list of readings for assignment
     */
    public function getReadings(Request $request)
    {
        try {
            $studentId = $request->input('student_id');
            
            $readings = LumosReading::orderBy('created_at', 'desc')->get();
            
            // Get already assigned readings for this student (source = 'lms', user_id = student_id)
            $assignedReadings = [];
            if ($studentId) {
                $assignedReadings = LumosUserReading::where('user_id', $studentId)
                    ->where('source', 'lms')
                    ->get()
                    ->keyBy('lumos_reading_id');
            }
            
            return response()->json([
                'code' => 200,
                'message' => 'Success',
                'data' => $readings->map(function ($reading) use ($assignedReadings) {
                    $assigned = $assignedReadings->get($reading->id);
                    return [
                        'id' => $reading->id,
                        'title' => $reading->title,
                        'created_at' => $reading->created_at ? $reading->created_at->format('d/m/Y H:i') : null,
                        'isAssigned' => $assigned ? true : false,
                        'deadline' => $assigned && $assigned->deadline ? $assigned->deadline->format('Y-m-d') : null,
                        'status' => $assigned ? $assigned->status : 0,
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
            $studentId = $request->input('student_id');
            $contestType = $request->input('contestType', '2,3');
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            
            $apiUrl = getenv('EMS_API_DOMAIN') . '/api_server/mockcontest';
            $apiKey = getenv('EMS_API_KEY');
            
            // Build query string
            $queryParams = http_build_query([
                'contestType' => $contestType,
                'limit' => $limit,
                'page' => $page
            ]);
            $fullUrl = $apiUrl . '?' . $queryParams;
            
            // Initialize cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $fullUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'x-api-key: ' . $apiKey
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT => 30
            ]);
            
            $responseBody = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                throw new \Exception('cURL Error: ' . $curlError);
            }
            
            if ($httpCode >= 200 && $httpCode < 300) {
                $data = json_decode($responseBody, true);
                
                // Get already assigned mock contests for this student
                $assignedContests = collect();
                if ($studentId) {
                    $assignedContests = StudentMockContestAssignment::where('student_id', $studentId)
                        ->get()
                        ->keyBy('id_mock_contest');
                }
                
                if (isset($data['status']) && $data['status'] === true && isset($data['data'])) {
                    $contests = collect($data['data'])->map(function ($contest) use ($assignedContests) {
                        // Use idMockContest instead of _id to match database
                        $idMockContest = $contest['idMockContest'] ?? null;
                        $assigned = $idMockContest ? $assignedContests->get($idMockContest) : null;
                        return [
                            '_id' => $contest['_id'] ?? null,
                            'idMockContest' => $idMockContest,
                            'name' => $contest['name'] ?? '',
                            'contestType' => $contest['contestType'] ?? null,
                            'isAssigned' => $assigned ? true : false,
                            'deadline' => $assigned && $assigned->deadline ? $assigned->deadline->format('Y-m-d') : null,
                            'status' => $assigned ? $assigned->status : 0,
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
                'code' => $httpCode,
                'message' => 'Error fetching mock contests from external API',
                'data' => []
            ], $httpCode);
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Error getting mock contests: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }
    
    /**
     * Assign reading to student from Admin (source = 'lms', user_id = student_id)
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
            
            // Check if assignment already exists (user_id = student_id, source = 'lms')
            $existing = LumosUserReading::where('user_id', $studentId)
                ->where('lumos_reading_id', $readingId)
                ->where('source', 'lms')
                ->first();
            
            if ($existing) {
                // Update existing assignment
                $existing->update([
                    'deadline' => $deadline,
                    'status' => $status,
                    'source' => 'lms'
                ]);
                return response()->json([
                    'code' => 200,
                    'message' => 'Reading assignment updated',
                    'data' => $existing
                ]);
            } else {
                // Create new assignment with user_id = student_id and source = 'lms'
                $assignment = LumosUserReading::create([
                    'user_id' => $studentId,
                    'lumos_reading_id' => $readingId,
                    'deadline' => $deadline,
                    'status' => $status,
                    'source' => 'lms'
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
     * Assign mock contest to student from Admin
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
