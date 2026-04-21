<?php

namespace App\Http\Controllers\ApiFe;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseApiController;
use App\Models\Course;
use App\Models\Student;
use App\Models\StudentCourse;
use Illuminate\Support\Facades\DB;

class CourseController extends BaseApiController
{
    /**
     * Create or update courses and student_course relationships
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function syncCourses(Request $request)
    {
        try {
            $data = $request->input('data', []);
            $studentId = $request->input('student_id'); // Optional: ems_student_id for student_course
            
            if (empty($data) || !is_array($data)) {
                return $this->responseError(422, 'data array is required');
            }
            
            $createdCount = 0;
            $updatedCount = 0;
            $studentCourseCount = 0;
            $errors = [];
            $createdCourses = [];
            $updatedCourses = [];
            
            // Find student once if student_id is provided
            $student = null;
            if (!empty($studentId)) {
                $student = Student::where('ems_student_id', $studentId)->first();
                if (!$student) {
                    return $this->responseError(404, "Student with ems_student_id '{$studentId}' not found");
                }
            }
            
            DB::beginTransaction();
            
            try {
                foreach ($data as $index => $courseData) {
                    try {
                        $idCourse = $courseData['idCourse'] ?? null;
                        $courseDetail = $courseData['coursedetail'] ?? [];
                        
                        if (empty($idCourse)) {
                            $errors[] = "Item {$index}: idCourse is required";
                            continue;
                        }
                        
                        // Prepare course data
                        $courseInfo = [
                            'ems_course_id' => (string)$idCourse,
                            'name' => $courseDetail['name'] ?? null,
                            'thumbnail' => $courseDetail['thumbnail'] ?? null,
                        ];
                        
                        // Check if course exists
                        $existingCourse = Course::where('ems_course_id', $idCourse)->first();
                        
                        if ($existingCourse) {
                            // Update existing course
                            $existingCourse->update($courseInfo);
                            $course = $existingCourse->fresh(); // Refresh to get latest data
                            $updatedCount++;
                            $updatedCourses[] = $course;
                        } else {
                            // Create new course
                            $course = Course::create($courseInfo);
                            $course = $course->fresh(); // Refresh to get latest data
                            $createdCount++;
                            $createdCourses[] = $course;
                        }
                        
                        // Handle student_course relationship if student_id is provided
                        if ($student) {
                            try {
                                // Check if relationship already exists
                                $studentCourse = StudentCourse::where('student_id', $student->id)
                                    ->where('course_id', $course->id)
                                    ->first();
                                
                                if (!$studentCourse) {
                                    // Create new relationship
                                    StudentCourse::create([
                                        'student_id' => $student->id,
                                        'course_id' => $course->id
                                    ]);
                                    $studentCourseCount++;
                                }
                            } catch (\Exception $e) {
                                $errors[] = "Item {$index}: Failed to create student_course relationship - " . $e->getMessage();
                            }
                        }
                        
                    } catch (\Exception $e) {
                        $errors[] = "Item {$index}: " . $e->getMessage();
                        continue;
                    }
                }
                
                DB::commit();
                
                return $this->responseSuccess(200, [
                    'message' => 'Courses synced successfully',
                    'statistics' => [
                        'total' => count($data),
                        'created' => $createdCount,
                        'updated' => $updatedCount,
                        'student_course_relationships' => $studentCourseCount,
                        'errors' => count($errors)
                    ],
                    'created_courses' => $createdCourses,
                    'updated_courses' => $updatedCourses,
                    'errors' => $errors
                ]);
                
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error syncing courses: ' . $e->getMessage());
        }
    }
    
    /**
     * Create or update student-course relationships
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function syncStudentCourses(Request $request)
    {
        try {
            $studentId = $request->input('student_id');
            $courseIds = $request->input('course_ids', []); // Array of ems_course_id or course IDs
            
            if (empty($studentId)) {
                return $this->responseError(422, 'student_id is required');
            }
            
            if (empty($courseIds) || !is_array($courseIds)) {
                return $this->responseError(422, 'course_ids array is required');
            }
            
            // Find student by ems_student_id
            $student = Student::where('ems_student_id', $studentId)->first();
            
            if (!$student) {
                return $this->responseError(404, 'Student not found');
            }
            
            $syncedCount = 0;
            $errors = [];
            
            foreach ($courseIds as $courseId) {
                try {
                    // Find course by ems_course_id or id
                    $course = Course::where('ems_course_id', $courseId)
                        ->orWhere('id', $courseId)
                        ->first();
                    
                    if (!$course) {
                        $errors[] = "Course with ID {$courseId} not found";
                        continue;
                    }
                    
                    // Check if relationship already exists
                    $studentCourse = StudentCourse::where('student_id', $student->id)
                        ->where('course_id', $course->id)
                        ->first();
                    
                    if (!$studentCourse) {
                        StudentCourse::create([
                            'student_id' => $student->id,
                            'course_id' => $course->id
                        ]);
                        $syncedCount++;
                    }
                    
                } catch (\Exception $e) {
                    $errors[] = "Course ID {$courseId}: " . $e->getMessage();
                    continue;
                }
            }
            
            return $this->responseSuccess(200, [
                'message' => 'Student-course relationships synced successfully',
                'statistics' => [
                    'total' => count($courseIds),
                    'synced' => $syncedCount,
                    'errors' => count($errors)
                ],
                'errors' => $errors
            ]);
            
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error syncing student-courses: ' . $e->getMessage());
        }
    }
}

