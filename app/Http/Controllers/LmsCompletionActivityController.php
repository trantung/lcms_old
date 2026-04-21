<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\LmsCompletionActivity;
use App\Models\LmsCourse;
use App\Models\LmsSection;
use App\Models\LmsVideo;
use App\Models\LmsExercise;
use App\Models\LmsQuiz;
use App\Models\LmsUserVideo;
use App\Models\LmsUserQuiz;
use App\Models\LmsUserExercise;
use App\Models\LmsUserSection;
use App\Models\LmsActivity;
use DB;

class LmsCompletionActivityController extends Controller
{
    public function checkParam($jsonData)
    {
        if(empty($jsonData['user_id']) || empty($jsonData['username'])) {
            return false;
        }
        return true;
    }

    public function responseSuccess($statusCode, $message)
    {
        return response()->json(array(
            'code' => $statusCode,
            'data' => $message,
            'message' => 'Success'
        ), 200);
    }
    public function checkParamValid($jsonData)
    {
        $check = $this->checkParam($jsonData);
        if(!$check) {
            return false;
        }
        if(!isset($jsonData['course_id']) || empty($jsonData['course_id'])) {
           return false;
        }
        return true;
    }

    public function createActivityCompletion(Request $request)
    {
        $jsonData = $request->json()->all();
        // Find the existing record or create a new one
        $user_id = $username = '';
        if(isset($jsonData['username'])) {
            $username = $jsonData['username'];
        }
        if(isset($jsonData['user_id'])) {
            $user_id = $jsonData['user_id'];
        }
        $activity = LmsCompletionActivity::updateOrCreate(
            [
                'user_id' => $user_id,
                'username' => $username,
                'course_id' => $jsonData['course_id'],
                'section_id' => $jsonData['section_id'],
                'video_id' => $jsonData['video_id'],
            ],
            [
                'status' => $jsonData['status'],
            ]
        );

        // Return response
        return response()->json(['success' => true, 'activity' => $activity], 200);
    }
    
    public function detail(Request $request)
    {
        $jsonData = $request->json()->all();
        if(isset($jsonData['username'])) {
            $username = $jsonData['username'];
        }
        if(isset($jsonData['course_id'])) {
            $course_id = $jsonData['course_id'];
        }
        if(isset($jsonData['user_id'])) {
            $user_id = $jsonData['user_id'];
        }
        $section_id = $request->input('section_id'); // Optional parameter
        if ($section_id) {
            // Retrieve the activities for the given section
            $activities = LmsCompletionActivity::where('username', $username)
                ->where('course_id', $course_id)
                ->where('section_id', $section_id)
                ->get();

            $totalActivities = $activities->count();
            $completedActivities = $activities->where('status', 1)->count();

            $completionPercentage = $totalActivities > 0 ? round(($completedActivities / $totalActivities) * 100) : 0;

            return response()->json([
                'totalActivities' => $totalActivities,
                'completedActivities' => $completedActivities,
                'completionPercentage' => $completionPercentage,
            ], 200);
        } else {
            // Retrieve all activities for the given course
            $sections = LmsCompletionActivity::where('username', $username)
                ->where('course_id', $course_id)
                ->select('section_id')
                ->distinct()
                ->get();

            $totalActivities = 0;
            $totalCompletedActivities = 0;

            foreach ($sections as $section) {
                $sectionActivities = LmsCompletionActivity::where('username', $username)
                    ->where('course_id', $course_id)
                    ->where('section_id', $section->section_id)
                    ->get();

                $sectionTotal = $sectionActivities->count();
                $sectionCompleted = $sectionActivities->where('status', 1)->count();

                $totalActivities += $sectionTotal;
                $totalCompletedActivities += $sectionCompleted;
            }

            $completionPercentage = $totalActivities > 0 ? round(($totalCompletedActivities / $totalActivities) * 100) : 0;

            return response()->json([
                'totalActivities' => $totalActivities,
                'completedActivities' => $totalCompletedActivities,
                'completionPercentage' => $completionPercentage,
            ], 200);
        }
    }

    public function updateCourse(Request $request)
    {
        // $default = LmsCompletionActivity::getDefaultCourse();
        // return $this->responseSuccess(403, 'user_id or username or course_id is empty');
        // return response()->json(['success' => true, 'data' => $default], 200);
        // LmsCourse::truncate();
        // LmsSection::truncate();
        // LmsVideo::truncate();
        // LmsExercise::truncate();
        // LmsQuiz::truncate();
        // LmsUserVideo::truncate();
        // LmsUserQuiz::truncate();
        // LmsUserExercise::truncate();
        // LmsUserSection::truncate();
        // dd(11);

        $jsonData = $request->json()->all();
        $courseId = $jsonData['course_id'];
        //update lms_section table(update bai giang)
        $listSection = $jsonData['list_section'];
        foreach($listSection as $section)
        {
            $dataSection = [
                'course_id' => $courseId,
                'section_id' => $section['section_id']
            ];
            // dd(DB::getSchemaBuilder()->getColumnListing('lms_video'));
            $checkSection = LmsSection::where('course_id', $courseId)->where('section_id', $section['section_id'])->first();
            if(!$checkSection) {
                LmsSection::create($dataSection);
            }
            //update lms_video table
            $listVideo = $section['list_video'];
            foreach($listVideo as $video)
            {
                $dataVideo = [
                    'course_id' => $courseId,
                    'video_id' => $video['video_id'],
                    'section_id' => $section['section_id']
                ];
                $checkVideo = LmsVideo::where('course_id', $courseId)
                    ->where('section_id', $section['section_id'])
                    ->where('video_id', $video['video_id'])
                    ->first();
                if(!$checkVideo) {
                    LmsVideo::create($dataVideo);
                }
                //update lms_exercise table
                $listExercise = $video['list_exercise'];
                foreach($listExercise as $exercise) {
                    $dataExercise = [
                        'course_id' => $courseId,
                        'video_id' => $video['video_id'],
                        'exercise_id' => $exercise['exercise_id']
                    ];
                    $checkExercise = LmsExercise::where('course_id', $courseId)
                        ->where('exercise_id', $exercise['exercise_id'])
                        ->where('video_id', $video['video_id'])
                        ->first();
                    if(!$checkExercise) {
                        LmsExercise::create($dataExercise);
                    }
                }
            }
            //update lms_quiz table
            $quizList = $section['quiz_list'];
            foreach($quizList as $quiz)
            {
                $dataQuiz = [
                    'course_id' => $courseId,
                    'quiz_id' => $quiz['quiz_id'],
                    'section_id' => $section['section_id']
                ];
                $checkQuiz = LmsQuiz::where('course_id', $courseId)
                    ->where('quiz_id', $quiz['quiz_id'])
                    ->where('section_id', $section['section_id'])
                    ->first();
                if(!$checkQuiz) {
                    LmsQuiz::create($dataQuiz);
                }
            }
        }
        return $this->responseSuccess(200, 'update success');
    }

    public function updateVideo(Request $request)
    {
        $jsonData = $request->json()->all();
        //check validate param
        $check = $this->checkParamValid($jsonData);
        if(!$check) {
            return $this->responseSuccess(403, 'user_id or username or course_id is empty');
        }
        
        // Set default type to 'video' if not provided
        $type = isset($jsonData['type']) ? $jsonData['type'] : 'video';
        
        //Check course_id is exist
        $checkCourse = LmsCourse::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->first();
        if(!$checkCourse) {
            $user_course_id = LmsCourse::create([
                'user_id' => $jsonData['user_id'],
                'username' => $jsonData['username'],
                'course_id' => $jsonData['course_id'],
                'process' => 0,
            ])->id;
        }
        
        // For stepbystep type, we need to handle it differently
        if($type === 'stepbystep') {
            // Parse the JSON string containing array of stepbystep activities
            $stepbystepData = json_decode($jsonData['video_id'], true);

            if (!is_array($stepbystepData)) {
                return response()->json(['success' => false, 'error' => 'Invalid stepbystep data format'], 400);
            }
            
            $processedActivities = [];
            
            // Process each stepbystep activity
            foreach ($stepbystepData as $activity) {
                if (!isset($activity['id']) || !isset($activity['status'])) {
                    continue; // Skip invalid entries
                }

                $sectionId = isset($activity['section_id']) ? $activity['section_id'] : null;

                if (!$sectionId) {
                    continue;
                }

                $dataSection = [
                    'course_id' => $jsonData['course_id'],
                    'section_id' => $sectionId
                ];

                $checkSection = LmsSection::where('course_id', $jsonData['course_id'])->where('section_id', $sectionId)->first();
                if(!$checkSection) {
                    LmsSection::create($dataSection);
                }
                
                $activityId = $activity['id'];
                $activityStatus = $activity['status'];
                
                // Check if this stepbystep activity already exists in LmsCompletionActivity
                $lmsCompletionActivity = LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $activityId)
                    ->where('section_id', $sectionId)
                    ->where('type', 'stepbystep')
                    ->first();
                
                $shouldUpdate = true;
                $finalStatus = $activityStatus;
                
                if($lmsCompletionActivity) {
                    // If activity exists and current status is 1 (completed), don't downgrade to 0
                    if($lmsCompletionActivity->status == 1 && $activityStatus == 0) {
                        $shouldUpdate = false;
                        $finalStatus = $lmsCompletionActivity->status; // Keep the existing status
                    }
                }
                
                if($shouldUpdate) {
                    // Update or create in LmsCompletionActivity
                    if(!$lmsCompletionActivity) {
                        LmsCompletionActivity::create([
                            'user_id' => $jsonData['user_id'],
                            'username' => $jsonData['username'],
                            'video_id' => $activityId,
                            'course_id' => $jsonData['course_id'],
                            'section_id' => $sectionId,
                            'type' => 'stepbystep',
                            'status' => $activityStatus,
                        ]);
                    } else {
                        LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                            ->where('course_id', $jsonData['course_id'])
                            ->where('video_id', $activityId)
                            ->where('section_id', $sectionId)
                            ->where('type', 'stepbystep')
                            ->update(['status' => $activityStatus]);
                    }
                }
                
                // Also update LmsUserVideo for backward compatibility
                $lmsUserVideo = LmsUserVideo::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $activityId)
                    ->where('type', 'stepbystep')
                    ->first();
                
                if($shouldUpdate) {
                    if(!$lmsUserVideo) {
                        LmsUserVideo::create([
                            'user_id' => $jsonData['user_id'],
                            'video_id' => $activityId,
                            'course_id' => $jsonData['course_id'],
                            'type' => 'stepbystep',
                            'status' => $activityStatus,
                        ]);
                    } else {
                        LmsUserVideo::where('user_id', $jsonData['user_id'])
                            ->where('course_id', $jsonData['course_id'])
                            ->where('video_id', $activityId)
                            ->where('type', 'stepbystep')
                            ->update(['status' => $activityStatus]);
                    }
                }
                
                $processedActivities[] = [
                    'id' => $activityId,
                    'status' => $finalStatus,
                    'updated' => $shouldUpdate
                ];
            }
            
            // For stepbystep, we don't need to update lms_user_section as it's handled differently
            return response()->json([
                'success' => true, 
                'processed_activities' => $processedActivities, 
                'type' => 'stepbystep',
                'total_processed' => count($processedActivities)
            ], 200);
        } elseif($type === 'quickquiz') {
            // Handle quickquiz type - get information from LmsActivity table
            $quickquizId = $jsonData['video_id']; // Using video_id field for quickquiz ID
            
            // Find the quickquiz activity in LmsActivity table
            $quickquizActivity = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('activity_id', $quickquizId)
                ->where('activity_type', 'quickquiz')
                ->first();
            
            if (!$quickquizActivity) {
                return response()->json(['success' => false, 'error' => 'Quickquiz activity not found in LmsActivity table'], 400);
            }
            
            $sectionId = $quickquizActivity->section_id;
            
            // Ensure section exists
            $dataSection = [
                'course_id' => $jsonData['course_id'],
                'section_id' => $sectionId
            ];
            
            $checkSection = LmsSection::where('course_id', $jsonData['course_id'])->where('section_id', $sectionId)->first();
            if(!$checkSection) {
                LmsSection::create($dataSection);
            }
            
            // Update LmsUserQuiz for quickquiz
            $lmsUserQuiz = LmsUserQuiz::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('quiz_id', $quickquizId)
                ->first();
                
            if(!$lmsUserQuiz) {
                LmsUserQuiz::create([
                    'user_id' => $jsonData['user_id'],
                    'quiz_id' => $quickquizId,
                    'course_id' => $jsonData['course_id'],
                    'status' => $jsonData['status'],
                ]);
            } else {
                LmsUserQuiz::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('quiz_id', $quickquizId)
                    ->update(['status' => $jsonData['status']]);
            }
            
            // Update LmsCompletionActivity for quickquiz
            $lmsCompletionActivity = LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('video_id', $quickquizId)
                ->where('section_id', $sectionId)
                ->where('type', 'quickquiz')
                ->first();
            
            if(!$lmsCompletionActivity) {
                LmsCompletionActivity::create([
                    'user_id' => $jsonData['user_id'],
                    'username' => $jsonData['username'],
                    'video_id' => $quickquizId,
                    'course_id' => $jsonData['course_id'],
                    'section_id' => $sectionId,
                    'type' => 'quickquiz',
                    'status' => $jsonData['status'],
                ]);
            } else {
                LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $quickquizId)
                    ->where('section_id', $sectionId)
                    ->where('type', 'quickquiz')
                    ->update(['status' => $jsonData['status']]);
            }
            
            // Update LmsUserSection
            $checkUserSection = LmsUserSection::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->first();
            if(!$checkUserSection) {
                LmsUserSection::create([
                    'user_id' => $jsonData['user_id'],
                    'section_id' => $sectionId,
                    'course_id' => $jsonData['course_id'],
                ]);
            }
            
            return response()->json([
                'success' => true, 
                'quiz_id' => $quickquizId, 
                'type' => 'quickquiz',
                'section_id' => $sectionId,
                'activity_name' => $quickquizActivity->activity_name
            ], 200);
        } elseif($type === 'readingflow') {
            // Handle readingflow type - get information from LmsActivity table
            $readingflowId = $jsonData['video_id']; // Using video_id field for readingflow ID
            
            // Find the readingflow activity in LmsActivity table
            $readingflowActivity = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('activity_id', $readingflowId)
                ->where('activity_type', 'readingflow')
                ->first();
            
            if (!$readingflowActivity) {
                return response()->json(['success' => false, 'error' => 'Readingflow activity not found in LmsActivity table'], 400);
            }
            
            $sectionId = $readingflowActivity->section_id;
            
            // Ensure section exists
            $dataSection = [
                'course_id' => $jsonData['course_id'],
                'section_id' => $sectionId
            ];
            
            $checkSection = LmsSection::where('course_id', $jsonData['course_id'])->where('section_id', $sectionId)->first();
            if(!$checkSection) {
                LmsSection::create($dataSection);
            }
            
            // Update LmsUserVideo for readingflow (similar to stepbystep)
            $lmsUserVideo = LmsUserVideo::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('video_id', $readingflowId)
                ->where('type', 'readingflow')
                ->first();
                
            if(!$lmsUserVideo) {
                LmsUserVideo::create([
                    'user_id' => $jsonData['user_id'],
                    'video_id' => $readingflowId,
                    'course_id' => $jsonData['course_id'],
                    'type' => 'readingflow',
                    'status' => $jsonData['status'],
                ]);
            } else {
                LmsUserVideo::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $readingflowId)
                    ->where('type', 'readingflow')
                    ->update(['status' => $jsonData['status']]);
            }
            
            // Update LmsCompletionActivity for readingflow
            $lmsCompletionActivity = LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('video_id', $readingflowId)
                ->where('section_id', $sectionId)
                ->where('type', 'readingflow')
                ->first();
            
            if(!$lmsCompletionActivity) {
                LmsCompletionActivity::create([
                    'user_id' => $jsonData['user_id'],
                    'username' => $jsonData['username'],
                    'video_id' => $readingflowId,
                    'course_id' => $jsonData['course_id'],
                    'section_id' => $sectionId,
                    'type' => 'readingflow',
                    'status' => $jsonData['status'],
                ]);
            } else {
                LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $readingflowId)
                    ->where('section_id', $sectionId)
                    ->where('type', 'readingflow')
                    ->update(['status' => $jsonData['status']]);
            }
            
            // Update LmsUserSection
            $checkUserSection = LmsUserSection::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->first();
            if(!$checkUserSection) {
                LmsUserSection::create([
                    'user_id' => $jsonData['user_id'],
                    'section_id' => $sectionId,
                    'course_id' => $jsonData['course_id'],
                ]);
            }
            
            return response()->json([
                'success' => true, 
                'readingflow_id' => $readingflowId, 
                'type' => 'readingflow',
                'section_id' => $sectionId,
                'activity_name' => $readingflowActivity->activity_name
            ], 200);
        } else {
            // Original video logic
        $lmsUserVideo = LmsUserVideo::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->where('video_id', $jsonData['video_id'])
                ->where('type', 'video')
            ->first();
                
        if(!$lmsUserVideo) {
            LmsUserVideo::create([
                'user_id' => $jsonData['user_id'],
                'video_id' => $jsonData['video_id'],
                'course_id' => $jsonData['course_id'],
                    'type' => 'video',
                'status' => $jsonData['status'],
            ]);
        } else {
            LmsUserVideo::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('video_id', $jsonData['video_id'])
                    ->where('type', 'video')
                ->update(['status' => $jsonData['status']]);
        }
            
        //update lms_user_section table: get section_id by video_id from lms_video table
        $sectionIds = LmsVideo::where('video_id', $jsonData['video_id'])
            ->where('course_id', $jsonData['course_id'])
            ->pluck('section_id')->toArray();
        foreach($sectionIds as $sectionId)
        {
                $dataSection = [
                    'course_id' => $jsonData['course_id'],
                    'section_id' => $sectionId
                ];

                $checkSection = LmsSection::where('course_id', $jsonData['course_id'])->where('section_id', $sectionId)->first();
                if(!$checkSection) {
                    LmsSection::create($dataSection);
                }
                // Update LmsCompletionActivity for video
                $lmsCompletionActivity = LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                    ->where('course_id', $jsonData['course_id'])
                    ->where('video_id', $jsonData['video_id'])
                    ->where('section_id', $sectionId)
                    ->where('type', 'video')
                    ->first();
                
                if(!$lmsCompletionActivity) {
                    LmsCompletionActivity::create([
                        'user_id' => $jsonData['user_id'],
                        'username' => $jsonData['username'],
                        'video_id' => $jsonData['video_id'],
                        'course_id' => $jsonData['course_id'],
                        'section_id' => $sectionId,
                        'type' => 'video',
                        'status' => $jsonData['status'],
                    ]);
                } else {
                    LmsCompletionActivity::where('user_id', $jsonData['user_id'])
                        ->where('course_id', $jsonData['course_id'])
                        ->where('video_id', $jsonData['video_id'])
                        ->where('section_id', $sectionId)
                        ->where('type', 'video')
                        ->update(['status' => $jsonData['status']]);
                }
                
            $checkUserSection = LmsUserSection::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->first();
            if(!$checkUserSection) {
                LmsUserSection::create([
                    'user_id' => $jsonData['user_id'],
                    'section_id' => $sectionId,
                    'course_id' => $jsonData['course_id'],
                ]);
            }
        }
            return response()->json(['success' => true, 'video_id' => $jsonData['video_id'], 'type' => 'video'], 200);
        }
    }

    public function updateQuiz(Request $request)
    {
        $jsonData = $request->json()->all();
        //check validate param
        $check = $this->checkParamValid($jsonData);
        if(!$check) {
            return $this->responseSuccess(403, 'user_id or username or course_id is empty');
        }
        //Check course_id is exist
        $checkCourse = LmsCourse::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->first();
        if(!$checkCourse) {
            $user_course_id = LmsCourse::create([
                'user_id' => $jsonData['user_id'],
                'username' => $jsonData['username'],
                'course_id' => $jsonData['course_id'],
                'process' => 0,
            ])->id;
        }
        $lmsUserQuiz = LmsUserQuiz::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->where('quiz_id', $jsonData['quiz_id'])
            ->first();
        if(!$lmsUserQuiz) {
            LmsUserQuiz::create([
                'user_id' => $jsonData['user_id'],
                'quiz_id' => $jsonData['quiz_id'],
                'course_id' => $jsonData['course_id'],
                'status' => $jsonData['status'],
            ]);
        } else {
            LmsUserQuiz::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('quiz_id', $jsonData['quiz_id'])
                ->update(['status' => $jsonData['status']]);
        }
        //update lms_user_section table: get section_id by quiz_id from lms_quiz table
        $sectionIds = LmsQuiz::where('quiz_id', $jsonData['quiz_id'])
            ->where('course_id', $jsonData['course_id'])
            ->pluck('section_id')->toArray();
        foreach($sectionIds as $sectionId)
        {
            $checkUserSection = LmsUserSection::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->first();
            if(!$checkUserSection) {
                LmsUserSection::create([
                    'user_id' => $jsonData['user_id'],
                    'section_id' => $sectionId,
                    'course_id' => $jsonData['course_id'],
                ]);
            }
        }
        return response()->json(['success' => true, 'quiz_id' => $jsonData['quiz_id']], 200);
    }

    /**
     * Get course statistics and list for dashboard
     * Returns: statistics (total, not_started, in_progress, completed) and course list with progress
     */
    public function getCourseDashboard(Request $request)
    {
        $jsonData = $request->json()->all();
        $userId = $jsonData['user_id'] ?? null;
        $username = $jsonData['username'] ?? null;

        if (!$userId && !$username) {
            return response()->json([
                'success' => false,
                'message' => 'user_id or username is required'
            ], 400);
        }

        // Check if course_ids are provided in request
        $requestedCourseIds = null;
        if (isset($jsonData['course_ids']) || isset($jsonData['course_id'])) {
            $courseIdsInput = $jsonData['course_ids'] ?? $jsonData['course_id'];
            
            if (is_array($courseIdsInput)) {
                // If it's already an array, use it directly
                $requestedCourseIds = array_filter(array_map('trim', $courseIdsInput), function($id) {
                    return !empty($id);
                });
            } elseif (is_string($courseIdsInput)) {
                // If it's a string like "1,2,3" or "(1,2,3)", parse it
                $courseIdsInput = trim($courseIdsInput);
                // Remove parentheses if present
                $courseIdsInput = trim($courseIdsInput, '()');
                // Split by comma
                $requestedCourseIds = array_filter(array_map('trim', explode(',', $courseIdsInput)), function($id) {
                    return !empty($id);
                });
            } elseif (is_numeric($courseIdsInput)) {
                // If it's a single number, convert to array
                $requestedCourseIds = [(string)$courseIdsInput];
            }
            
            // Convert to strings for consistency
            if ($requestedCourseIds) {
                $requestedCourseIds = array_map('strval', array_values($requestedCourseIds));
            }
        }

        // Get all courses for this user from multiple sources
        $userCourses = [];
        
        // If course_ids are provided, use only those (after validation)
        if ($requestedCourseIds && !empty($requestedCourseIds)) {
            $userCourses = $requestedCourseIds;
        } else {
        
        // 1. From lms_course table
        $coursesFromLmsCourse = LmsCourse::where(function($query) use ($userId, $username) {
            if ($userId) {
                $query->where('user_id', $userId);
            }
            if ($username) {
                $query->orWhere('username', $username);
            }
        })->pluck('course_id')->unique()->toArray();
        $userCourses = array_merge($userCourses, $coursesFromLmsCourse);
        
        // 2. From LmsCompletionActivity (if user has any completion activity)
        $coursesFromCompletion = LmsCompletionActivity::where(function($query) use ($userId, $username) {
            if ($userId) {
                $query->where('user_id', $userId);
            }
            if ($username) {
                $query->orWhere('username', $username);
            }
        })->pluck('course_id')->unique()->toArray();
        $userCourses = array_merge($userCourses, $coursesFromCompletion);
        
        // 3. From LmsUserSection (if user has any section)
        $coursesFromSection = LmsUserSection::where(function($query) use ($userId, $username) {
            if ($userId) {
                $query->where('user_id', $userId);
            }
        })->pluck('course_id')->unique()->toArray();
        $userCourses = array_merge($userCourses, $coursesFromSection);
        
        // 4. From LmsUserVideo (if user has any video activity)
        $coursesFromVideo = LmsUserVideo::where(function($query) use ($userId) {
            if ($userId) {
                $query->where('user_id', $userId);
            }
        })->pluck('course_id')->unique()->toArray();
        $userCourses = array_merge($userCourses, $coursesFromVideo);
        
        // 5. From LmsUserQuiz (if user has any quiz activity)
        $coursesFromQuiz = LmsUserQuiz::where(function($query) use ($userId) {
            if ($userId) {
                $query->where('user_id', $userId);
            }
        })->pluck('course_id')->unique()->toArray();
        $userCourses = array_merge($userCourses, $coursesFromQuiz);
        
            // Remove duplicates and filter out null/empty values
            $userCourses = array_filter(array_unique($userCourses), function($courseId) {
                return !empty($courseId);
            });
            $userCourses = array_values($userCourses); // Re-index array
        }

        if (empty($userCourses)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'statistics' => [
                        'total_courses' => 0,
                        'not_started' => 0,
                        'in_progress' => 0,
                        'completed' => 0
                    ],
                    'courses' => []
                ]
            ], 200);
        }

        $statistics = [
            'total_courses' => count($userCourses),
            'not_started' => 0,
            'in_progress' => 0,
            'completed' => 0
        ];

        $coursesList = [];

        foreach ($userCourses as $courseId) {
            // Get all sections for this course
            $sectionIds = LmsSection::where('course_id', $courseId)
                ->pluck('section_id')
                ->unique()
                ->toArray();

            if (empty($sectionIds)) {
                // If no sections, course is not started
                $statistics['not_started']++;
                continue;
            }

            // Check if course has LmsActivity data
            $hasLmsActivityData = LmsActivity::where('course_id', $courseId)->exists();
            
            $completedSections = 0;
            $totalSections = count($sectionIds);
            $hasAnyCompletedActivity = false;
            $allSectionsCompleted = true;

            foreach ($sectionIds as $sectionId) {
                $sectionCompleted = true;
                $sectionHasCompletedActivity = false;
                $sectionTotalActivities = 0;
                $sectionCompletedActivities = 0;

                if ($hasLmsActivityData) {
                    // Use LmsActivity table
                    $activities = LmsActivity::where('course_id', $courseId)
                        ->where('section_id', $sectionId)
                        ->get();

                    if ($activities->isEmpty()) {
                        // Section has no activities, skip it or consider it incomplete
                        continue;
                    }

                    $sectionTotalActivities = $activities->count();

                    foreach ($activities as $activity) {
                        $completion = LmsCompletionActivity::where(function($query) use ($userId, $username) {
                            if ($userId) $query->where('user_id', $userId);
                            if ($username) $query->orWhere('username', $username);
                        })
                            ->where('course_id', $courseId)
                            ->where('section_id', $sectionId)
                            ->where('video_id', $activity->activity_id)
                            ->where('type', $activity->activity_type)
                            ->where('status', 1)
                            ->first();

                        if ($completion) {
                            $sectionCompletedActivities++;
                            $sectionHasCompletedActivity = true;
                            $hasAnyCompletedActivity = true;
                        }
                    }

                    // Section is completed only if ALL activities are completed
                    if ($sectionCompletedActivities < $sectionTotalActivities) {
                        $sectionCompleted = false;
                        $allSectionsCompleted = false;
                    }
                } else {
                    // Use old tables (LmsVideo, LmsQuiz, etc.)
                    // Collect all activities first
                    $allSectionActivities = [];
                    
                    // Check videos
                    $videoIds = LmsVideo::where('course_id', $courseId)
                        ->where('section_id', $sectionId)
                        ->pluck('video_id')
                        ->toArray();

                    foreach ($videoIds as $videoId) {
                        $allSectionActivities[] = ['id' => $videoId, 'type' => 'video'];
                    }

                    // Check quizzes
                    $quizIds = LmsQuiz::where('course_id', $courseId)
                        ->where('section_id', $sectionId)
                        ->pluck('quiz_id')
                        ->toArray();

                    foreach ($quizIds as $quizId) {
                        // Check if it's quiz, quickquiz, or testexam by checking LmsCompletionActivity
                        $quizTypes = LmsCompletionActivity::where('course_id', $courseId)
                            ->where('section_id', $sectionId)
                            ->where('video_id', $quizId)
                            ->whereIn('type', ['quiz', 'quickquiz', 'testexam'])
                            ->pluck('type')
                            ->unique()
                            ->toArray();
                        
                        if (!empty($quizTypes)) {
                            foreach ($quizTypes as $quizType) {
                                $allSectionActivities[] = ['id' => $quizId, 'type' => $quizType];
                            }
                        } else {
                            // Default to quiz if no type found
                            $allSectionActivities[] = ['id' => $quizId, 'type' => 'quiz'];
                        }
                    }

                    // Check stepbystep activities from LmsCompletionActivity
                    $stepbystepIds = LmsCompletionActivity::where('course_id', $courseId)
                        ->where('section_id', $sectionId)
                        ->where('type', 'stepbystep')
                        ->pluck('video_id')
                        ->unique()
                        ->toArray();

                    foreach ($stepbystepIds as $stepbystepId) {
                        $allSectionActivities[] = ['id' => $stepbystepId, 'type' => 'stepbystep'];
                    }

                    // Check readingflow activities from LmsActivity
                    $readingflowActivities = LmsActivity::where('course_id', $courseId)
                        ->where('section_id', $sectionId)
                        ->where('activity_type', 'readingflow')
                        ->get();

                    foreach ($readingflowActivities as $activity) {
                        $allSectionActivities[] = ['id' => $activity->activity_id, 'type' => 'readingflow'];
                    }

                    $sectionTotalActivities = count($allSectionActivities);

                    if ($sectionTotalActivities == 0) {
                        // Section has no activities, skip it
                        continue;
                    }

                    // Check completion for each activity
                    foreach ($allSectionActivities as $activity) {
                        $completion = LmsCompletionActivity::where(function($query) use ($userId, $username) {
                            if ($userId) $query->where('user_id', $userId);
                            if ($username) $query->orWhere('username', $username);
                        })
                            ->where('course_id', $courseId)
                            ->where('section_id', $sectionId)
                            ->where('video_id', $activity['id'])
                            ->where('type', $activity['type'])
                            ->where('status', 1)
                            ->first();

                        if ($completion) {
                            $sectionCompletedActivities++;
                            $sectionHasCompletedActivity = true;
                            $hasAnyCompletedActivity = true;
                        }
                    }

                    // Section is completed only if ALL activities are completed
                    if ($sectionCompletedActivities < $sectionTotalActivities) {
                        $sectionCompleted = false;
                        $allSectionsCompleted = false;
                    }
                }

                if ($sectionCompleted) {
                    $completedSections++;
                }
            }

            // Determine course status
            $courseStatus = 'not_started';
            if ($hasAnyCompletedActivity) {
                if ($allSectionsCompleted && $completedSections == $totalSections) {
                    $courseStatus = 'completed';
                    $statistics['completed']++;
                } else {
                    $courseStatus = 'in_progress';
                    $statistics['in_progress']++;
                }
            } else {
                $statistics['not_started']++;
            }

            // Get course name from Moodle or use course_id as fallback
            $courseName = "Course {$courseId}";
            try {
                $moodleCourse = \App\Models\CommonMoodle::core_course_get_courses_by_field($courseId);
                if (isset($moodleCourse['courses'][0]['fullname'])) {
                    $courseName = $moodleCourse['courses'][0]['fullname'];
                }
            } catch (\Exception $e) {
                // Use fallback name
            }

            // Calculate progress percentage based on sections
            $progressPercent = $totalSections > 0 ? round(($completedSections / $totalSections) * 100) : 0;

            // Get last activity completion time from LmsCompletionActivity
            $lastActivity = LmsCompletionActivity::where(function($query) use ($userId, $username) {
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                if ($username) {
                    $query->orWhere('username', $username);
                }
            })
                ->where('course_id', $courseId)
                ->where('status', 1) // Only completed activities
                ->orderBy('updated_at', 'desc')
                ->first();

            $lastActivityAt = $lastActivity ? $lastActivity->updated_at : null;

            $coursesList[] = [
                'course_id' => $courseId,
                'course_name' => $courseName,
                'progress_percent' => $progressPercent,
                'completed_sections' => $completedSections,
                'total_sections' => $totalSections,
                'status' => $courseStatus,
                'last_activity_at' => $lastActivityAt ? $lastActivityAt->format('Y-m-d H:i:s') : null,
                'last_activity_timestamp' => $lastActivityAt ? $lastActivityAt->timestamp : 0
            ];
        }

        // Sort courses by last activity time (most recent first)
        // Courses with activities will be sorted by last_activity_at desc
        // Courses without activities will be sorted to the end
        usort($coursesList, function($a, $b) {
            // First, prioritize courses with recent activities
            $timestampA = $a['last_activity_timestamp'] ?? 0;
            $timestampB = $b['last_activity_timestamp'] ?? 0;
            
            // If both have activities, sort by timestamp desc (most recent first)
            if ($timestampA > 0 && $timestampB > 0) {
                return $timestampB - $timestampA;
            }
            
            // If only one has activity, prioritize it
            if ($timestampA > 0 && $timestampB == 0) {
                return -1; // A comes first
            }
            if ($timestampA == 0 && $timestampB > 0) {
                return 1; // B comes first
            }
            
            // If neither has activity, sort by progress desc as fallback
            return $b['progress_percent'] - $a['progress_percent'];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'statistics' => $statistics,
                'courses' => $coursesList
            ]
        ], 200);
    }

    public function updateExercise(Request $request)
    {
        $jsonData = $request->json()->all();
        //check validate param
        $check = $this->checkParamValid($jsonData);
        if(!$check) {
            return $this->responseSuccess(403, 'user_id or username or course_id is empty');
        }
        //Check course_id is exist
        $checkCourse = LmsCourse::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->first();
        if(!$checkCourse) {
            $user_course_id = LmsCourse::create([
                'user_id' => $jsonData['user_id'],
                'username' => $jsonData['username'],
                'course_id' => $jsonData['course_id'],
                'process' => 0,
            ])->id;
        }
        $lmsUserExercise = LmsUserExercise::where('user_id', $jsonData['user_id'])
            ->where('course_id', $jsonData['course_id'])
            ->where('video_id', $jsonData['video_id'])
            ->where('exercise_id', $jsonData['exercise_id'])
            ->first();
        if(!$lmsUserExercise) {
            LmsUserExercise::create([
                'user_id' => $jsonData['user_id'],
                'video_id' => $jsonData['video_id'],
                'course_id' => $jsonData['course_id'],
                'exercise_id' => $jsonData['exercise_id'],
                'status' => $jsonData['status'],
            ]);
        } else {
            LmsUserExercise::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('video_id', $jsonData['video_id'])
                ->where('exercise_id', $jsonData['exercise_id'])
                ->update(['status' => $jsonData['status']]);
        }

        //update lms_user_section table: get section_id by video_id from lms_video table
        $sectionIds = LmsVideo::where('video_id', $jsonData['video_id'])
            ->where('course_id', $jsonData['course_id'])
            ->pluck('section_id')->toArray();
        foreach($sectionIds as $sectionId)
        {
            $checkUserSection = LmsUserSection::where('user_id', $jsonData['user_id'])
                ->where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->first();
            if(!$checkUserSection) {
                LmsUserSection::create([
                    'user_id' => $jsonData['user_id'],
                    'section_id' => $sectionId,
                    'course_id' => $jsonData['course_id'],
                ]);
            }
        }

        return response()->json(['success' => true, 'exercise_id' => $jsonData['exercise_id']], 200);
    }

    public function processSection($courseId, $sectionId, $userId)
    {
        $test = LmsUserVideo::all();
        
        $listVideoIds = LmsVideo::where('course_id', $courseId)
            ->where('section_id', $sectionId)
            ->pluck('video_id')->toArray();
        //get list video with percent complete
        $resVideoListDetail = $data = $resQuizListDetail = $resStepbystepListDetail = [];
        $numberVideoDone = 0;
        foreach($listVideoIds as $videoId)
        {
            $checkVideoDone = $this->processVideo($videoId, $userId, $courseId, 'video');
            if($checkVideoDone) {
                $numberVideoDone ++;
            }
            $resVideoListDetail[] = [
                'video_id' => $videoId,
                'status' => $checkVideoDone,
                'list_exercise' => $this->listUserExerciseVideo($courseId, $videoId, $userId)
            ];
        }
        $data['list_videos'] = $resVideoListDetail;
        
        //get list stepbystep activities for this section
        $numberStepbystepDone = 0;
        $listStepbystepIds = LmsUserVideo::where('course_id', $courseId)
            ->where('type', 'stepbystep')
            ->where('user_id', $userId)
            ->pluck('video_id')->toArray();
            
        foreach($listStepbystepIds as $stepbystepId)
        {
            $checkStepbystepDone = $this->processVideo($stepbystepId, $userId, $courseId, 'stepbystep');
            if($checkStepbystepDone) {
                $numberStepbystepDone ++;
            }
            $resStepbystepListDetail[] = [
                'stepbystep_id' => $stepbystepId,
                'status' => $checkStepbystepDone
            ];
        }
        $data['list_stepbystep'] = $resStepbystepListDetail;
        
        //get list quiz_id of section
        $numberQuizDone = 0;
        $listQuizIds = LmsQuiz::where('course_id', $courseId)
            ->where('section_id', $sectionId)
            ->pluck('quiz_id')->toArray();

        foreach($listQuizIds as $quizDetailId)
        {
            $checkQuizDone = $this->processQuiz($quizDetailId, $courseId, $userId);
            if($checkQuizDone) {
                $numberQuizDone ++;
            }
            $resQuizListDetail[] = [
                'quiz_id' => $quizDetailId,
                'status' => $checkQuizDone
            ];
        }
        $data['list_quizs'] = $resQuizListDetail;

        $userQuiz = LmsUserQuiz::where('course_id', $courseId)
            ->where('status', 1)
            ->where('user_id', $userId)
            ->whereIn('quiz_id', $listQuizIds)
            ->pluck('quiz_id')->toArray();

        //get list quiz with percent complete
        //% hoan thanh quiz = count(quiz_id with status = 1)/count(quiz_id)
        $numberDone = $numberVideoDone + count($userQuiz) + $numberStepbystepDone;
        $numberTotalSection = count($listVideoIds) + count($listQuizIds) + count($listStepbystepIds);
        $data['section_id'] = $sectionId;
        $data['percent'] = $numberTotalSection > 0 ? round(100 * $numberDone/$numberTotalSection) : 0;
        return $data;
    }

    public function processQuiz($quizId, $courseId, $userId)
    {
        $userQuiz = LmsUserQuiz::where('course_id', $courseId)
            ->where('user_id', $userId)
            ->where('quiz_id', $quizId)
            ->where('status', 1)
            ->first();
        if($userQuiz) {
            return true;
        }
        return false;
    }

    public function processCourse(Request $request)
    {
        $jsonData = $request->json()->all();
        $courseId = $jsonData['course_id'];
        $userId = $jsonData['user_id'];

        // Kiểm tra xem bảng LmsActivity có data cho course này không
        $hasLmsActivityData = LmsActivity::where('course_id', $courseId)->exists();
        
        // Nếu không có data trong LmsActivity, sử dụng logic cũ
        if (!$hasLmsActivityData) {
            return $this->processCourseOld($request);
        }

        $sectionIds = LmsSection::where('course_id', $jsonData['course_id'])->pluck('section_id')->toArray();

        if (empty($sectionIds)) {
            $res = [
                'course_id' => $courseId,
                'percent' => 0,
                'activities' => []
            ];
            return response()->json(['success' => true, 'data' => $res], 200);
        }

        $sectionsData = [];
        $allActivities = [];

        foreach ($sectionIds as $sectionId) {
            // if ($sectionId == 1) continue;

            // Lấy danh sách video và thêm vào allActivities
            $listVideoIds = LmsVideo::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->pluck('video_id')
                ->toArray();

            $numberVideoDone = 0;
            foreach ($listVideoIds as $videoId) {
                $isDone = $this->processVideo($videoId, $userId, $courseId, 'video');
                if ($isDone) {
                    $numberVideoDone++;
                }
                $allActivities[] = [ // Thêm trực tiếp vào allActivities
                    'activity_id' => $videoId,
                    'type' => 'video',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId // Thêm section_id để dễ lọc
                ];
            }

            // Lấy danh sách stepbystep activities từ LmsActivity (thay vì LmsCompletionActivity)
            $stepbystepActivities = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->where('activity_type', 'stepbystep')
                ->orderBy('position')
                ->get();

            $listStepbystepIds = [];
            $numberStepbystepDone = 0;
            
            foreach ($stepbystepActivities as $activity) {
                $stepbystepId = $activity->activity_id;
                $listStepbystepIds[] = $stepbystepId;
                
                $isDone = $this->processVideo($stepbystepId, $userId, $courseId, 'stepbystep');
                if ($isDone) {
                    $numberStepbystepDone++;
                }
                
                $allActivities[] = [
                    'activity_id' => $stepbystepId,
                    'type' => 'stepbystep',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId
                ];
            }
            
            // Lấy danh sách quickquiz activities từ LmsActivity
            $quickquizActivities = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->where('activity_type', 'quickquiz')
                ->orderBy('position')
                ->get();

            $listQuickquizIds = [];
            $numberQuickquizDone = 0;
            
            foreach ($quickquizActivities as $activity) {
                $quickquizId = $activity->activity_id;
                $listQuickquizIds[] = $quickquizId;
                
                // Check completion in LmsUserQuiz
                $isDone = LmsUserQuiz::where('course_id', $jsonData['course_id'])
                    ->where('user_id', $userId)
                    ->where('quiz_id', $quickquizId)
                    ->where('status', 1)
                    ->exists();
                
                if ($isDone) {
                    $numberQuickquizDone++;
                }
                
                $allActivities[] = [
                    'activity_id' => $quickquizId,
                    'type' => 'quickquiz',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId
                ];
            }
            
            // Lấy danh sách testexam activities từ LmsActivity
            $testexamActivities = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->where('activity_type', 'testexam')
                ->orderBy('position')
                ->get();

            $listTestexamIds = [];
            $numberTestexamDone = 0;
            
            foreach ($testexamActivities as $activity) {
                $testexamId = $activity->activity_id;
                $listTestexamIds[] = $testexamId;
                
                // Check completion in LmsUserQuiz
                $isDone = LmsUserQuiz::where('course_id', $jsonData['course_id'])
                    ->where('user_id', $userId)
                    ->where('quiz_id', $testexamId)
                    ->where('status', 1)
                    ->exists();
                
                if ($isDone) {
                    $numberTestexamDone++;
                }
                
                $allActivities[] = [
                    'activity_id' => $testexamId,
                    'type' => 'testexam',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId
                ];
            }
            
            // Lấy danh sách readingflow activities từ LmsActivity
            $readingflowActivities = LmsActivity::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->where('activity_type', 'readingflow')
                ->orderBy('position')
                ->get();

            $listReadingflowIds = [];
            $numberReadingflowDone = 0;
            
            foreach ($readingflowActivities as $activity) {
                $readingflowId = $activity->activity_id;
                $listReadingflowIds[] = $readingflowId;
                
                // Check completion in LmsUserVideo (similar to stepbystep)
                $isDone = LmsUserVideo::where('course_id', $jsonData['course_id'])
                    ->where('user_id', $userId)
                    ->where('video_id', $readingflowId)
                    ->where('type', 'readingflow')
                    ->where('status', 1)
                    ->exists();
                
                if ($isDone) {
                    $numberReadingflowDone++;
                }
                
                $allActivities[] = [
                    'activity_id' => $readingflowId,
                    'type' => 'readingflow',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId
                ];
            }

            // Lấy danh sách quiz và thêm vào allActivities
            $listQuizIds = LmsQuiz::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->pluck('quiz_id')
                ->toArray();

            $userCompletedQuizzes = LmsUserQuiz::where('course_id', $jsonData['course_id'])
                ->where('status', 1)
                ->where('user_id', $userId)
                ->whereIn('quiz_id', $listQuizIds)
                ->pluck('quiz_id')
                ->toArray();

            $numberQuizDone = count($userCompletedQuizzes);
            foreach ($listQuizIds as $quizId) {
                $isDone = in_array($quizId, $userCompletedQuizzes);
                $allActivities[] = [ // Thêm trực tiếp vào allActivities
                    'activity_id' => $quizId,
                    'type' => 'quiz',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId // Thêm section_id để dễ lọc
                ];
            }

            // Tính toán phần trăm hoàn thành cho section
            $numberDone = $numberVideoDone + $numberQuizDone + $numberStepbystepDone + $numberQuickquizDone + $numberTestexamDone + $numberReadingflowDone;
            $numberTotalSection = count($listVideoIds) + count($listQuizIds) + count($listStepbystepIds) + count($listQuickquizIds) + count($listTestexamIds) + count($listReadingflowIds);
            
            $percent = $numberTotalSection > 0 ? round(100 * $numberDone / $numberTotalSection) : 0;

            $sectionsData[] = [
                'section_id' => $sectionId,
                'percent' => $percent
            ];
        }

        $res = [];
        if (isset($jsonData['section_id'])) {
            $requestedSectionId = $jsonData['section_id']; // Đổi tên biến để tránh nhầm lẫn

            // Lọc các activity có section_id khớp với requestedSectionId
            $sectionActivities = array_filter($allActivities, function($activity) use ($requestedSectionId) {
                return $activity['section_id'] == $requestedSectionId;
            });
            $sectionActivities = array_values($sectionActivities);
            
            // Tính phần trăm dựa trên activities thực tế của section này
            $totalActivities = count($sectionActivities);
            $completedActivities = count(array_filter($sectionActivities, function($activity) {
                return $activity['is_completed'] == true;
            }));
            
            $percent = $totalActivities > 0 ? round(100 * $completedActivities / $totalActivities) : 0;
            
            $res = [
                'section_id' => $requestedSectionId,
                'percent' => $percent,
                'activities' => $sectionActivities
            ];
        } else {
            $res = [
                'course_id' => $courseId,
                'percent' => $this->getPercentCourse($sectionsData),
                'activities' => $allActivities
            ];
        }

        return response()->json(['success' => true, 'data' => $res], 200);
    }

    public function processCourseOld(Request $request)
    {
        $jsonData = $request->json()->all();
        $courseId = $jsonData['course_id'];
        $userId = $jsonData['user_id'];

        $sectionIds = LmsSection::where('course_id', $jsonData['course_id'])->pluck('section_id')->toArray();

        if (empty($sectionIds)) {
            $res = [
                'course_id' => $courseId,
                'percent' => 0,
                'activities' => []
            ];
            return response()->json(['success' => true, 'data' => $res], 200);
        }

        $sectionsData = [];
        $allActivities = [];

        foreach ($sectionIds as $sectionId) {
            // if ($sectionId == 1) continue;

            // Lấy danh sách video và thêm vào allActivities
            $listVideoIds = LmsVideo::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->pluck('video_id')
                ->toArray();

            $numberVideoDone = 0;
            foreach ($listVideoIds as $videoId) {
                $isDone = $this->processVideo($videoId, $userId, $courseId, 'video');
                if ($isDone) {
                    $numberVideoDone++;
                }
                $allActivities[] = [ // Thêm trực tiếp vào allActivities
                    'activity_id' => $videoId,
                    'type' => 'video',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId // Thêm section_id để dễ lọc
                ];
            }

            // Lấy danh sách stepbystep activities cho section hiện tại từ LmsCompletionActivity
            $stepbystepIdsForSection = LmsCompletionActivity::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->where('user_id', $userId)
                ->where('type', 'stepbystep')
                ->where('video_id', '!=', null)
                ->pluck('video_id')
                ->toArray();

            $listStepbystepIds = [];
            $numberStepbystepDone = 0;
            
            // Chỉ lấy stepbystep activities thuộc section hiện tại
            foreach ($stepbystepIdsForSection as $stepbystepId) {
                // Kiểm tra xem stepbystep activity có tồn tại trong LmsUserVideo không
                $userVideoActivity = LmsUserVideo::where('course_id', $jsonData['course_id'])
                    ->where('type', 'stepbystep')
                    ->where('user_id', $userId)
                    ->where('video_id', $stepbystepId)
                    ->first();
                
                // Nếu chưa có trong LmsUserVideo thì tạo mới với status = 0
                if (!$userVideoActivity) {
                    LmsUserVideo::create([
                        'user_id' => $userId,
                        'video_id' => $stepbystepId,
                        'course_id' => $jsonData['course_id'],
                        'type' => 'stepbystep',
                        'status' => 0,
                    ]);
                }
                
                $listStepbystepIds[] = $stepbystepId;
                $isDone = $this->processVideo($stepbystepId, $userId, $courseId, 'stepbystep');
                if ($isDone) {
                    $numberStepbystepDone++;
                }
                
                $allActivities[] = [ // Thêm trực tiếp vào allActivities
                    'activity_id' => $stepbystepId,
                    'type' => 'stepbystep',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId // Thêm section_id để dễ lọc
                ];
            }

            // Lấy danh sách quiz và thêm vào allActivities
            $listQuizIds = LmsQuiz::where('course_id', $jsonData['course_id'])
                ->where('section_id', $sectionId)
                ->pluck('quiz_id')
                ->toArray();

            $userCompletedQuizzes = LmsUserQuiz::where('course_id', $jsonData['course_id'])
                ->where('status', 1)
                ->where('user_id', $userId)
                ->whereIn('quiz_id', $listQuizIds)
                ->pluck('quiz_id')
                ->toArray();

            $numberQuizDone = count($userCompletedQuizzes);
            foreach ($listQuizIds as $quizId) {
                $isDone = in_array($quizId, $userCompletedQuizzes);
                $allActivities[] = [ // Thêm trực tiếp vào allActivities
                    'activity_id' => $quizId,
                    'type' => 'quiz',
                    'is_completed' => $isDone,
                    'section_id' => $sectionId // Thêm section_id để dễ lọc
                ];
            }

            // Tính toán phần trăm hoàn thành cho section
            $numberDone = $numberVideoDone + $numberQuizDone + $numberStepbystepDone;
            $numberTotalSection = count($listVideoIds) + count($listQuizIds) + count($listStepbystepIds);
            
            $percent = $numberTotalSection > 0 ? round(100 * $numberDone / $numberTotalSection) : 0;

            $sectionsData[] = [
                'section_id' => $sectionId,
                'percent' => $percent
            ];
        }

        $res = [];
        if (isset($jsonData['section_id'])) {
            $requestedSectionId = $jsonData['section_id']; // Đổi tên biến để tránh nhầm lẫn

                    // Lọc các activity có section_id khớp với requestedSectionId
                    $sectionActivities = array_filter($allActivities, function($activity) use ($requestedSectionId) {
                        return $activity['section_id'] == $requestedSectionId;
                    });
            $sectionActivities = array_values($sectionActivities);
            
            // Tính phần trăm dựa trên activities thực tế của section này
            $totalActivities = count($sectionActivities);
            $completedActivities = count(array_filter($sectionActivities, function($activity) {
                return $activity['is_completed'] == true;
            }));
            
            $percent = $totalActivities > 0 ? round(100 * $completedActivities / $totalActivities) : 0;
            
            $res = [
                'section_id' => $requestedSectionId,
                'percent' => $percent,
                'activities' => $sectionActivities
            ];
        } else {
            $res = [
                'course_id' => $courseId,
                'percent' => $this->getPercentCourse($sectionsData),
                'activities' => $allActivities
            ];
        }

        return response()->json(['success' => true, 'data' => $res], 200);
    }

    public function getPercentCourse($data)
    {
        if (empty($data)) {
            return 0; // Tránh chia cho 0, có thể đặt giá trị mặc định là 0
        }

        $percent = 0;
        foreach ($data as $value) {
            $percent += $value['percent'];
        }
        return $percent / count($data);
    }

    public function processExercise($courseId, $videoId, $exerciseId, $userId)
    {
        $userExercise = LmsUserExercise::where('user_id', $userId)
            ->where('video_id', $videoId)
            ->where('course_id', $courseId)
            ->where('exercise_id', $exerciseId)
            ->where('status', 1)
            ->first();
        if($userExercise) {
            return true;
        }
        return false;
    }

    public function listUserExerciseVideo($courseId, $videoId, $userId)
    {
        $userExercise = LmsUserExercise::where('user_id', $userId)
            ->where('video_id', $videoId)
            ->where('course_id', $courseId)
            ->where('status', 1)
            ->pluck('exercise_id')->toArray();
        $resExercise = [];
        $numberExerciseDone = 0;
        foreach($userExercise as $exerciseId)
        {
            $checkExerciseDone = $this->processExercise($courseId, $videoId, $exerciseId, $userId);
            if($checkExerciseDone) {
                $numberExerciseDone ++;
            }
            $resExercise[] = [
                'exercise_id' => $exerciseId,
                'status' => $checkExerciseDone
            ];
        }
        return $resExercise;
    }

    public function processVideo($videoId, $userId, $courseId, $type = 'video')
    {
        $checkUserVideo = LmsUserVideo::where('user_id', $userId)
            ->where('video_id', $videoId)
            ->where('course_id', $courseId)
            ->where('type', $type)
            ->where('status', 1)
            ->first();
        if($checkUserVideo) {
            return true; // Changed from false to true - if video is completed, return true
        }
        
        // For stepbystep type, we don't need to check exercises
        if($type === 'stepbystep') {
            return false;
        }
        
        //check exercise of video (only for video type)
        $exerciseIds = LmsExercise::where('video_id', $videoId)
            ->where('course_id', $courseId)
            ->pluck('exercise_id')->toArray();
        $userExercise = LmsUserExercise::where('user_id', $userId)
            ->where('video_id', $videoId)
            ->where('course_id', $courseId)
            ->where('status', 1)
            ->pluck('exercise_id')->toArray();
        if(count($exerciseIds) > count($userExercise)) {
            return false;
        }
        return true;
    }

    public function getStatusActivity(Request $request)
    {
        $jsonData = $request->json()->all();
        $check = $this->checkParamValid($jsonData);
        if(!$check) {
            return $this->responseSuccess(403, 'user_id or username or course_id is empty');
        }
        $userId = $jsonData['user_id'];
        $courseId = $jsonData['course_id'];
        if(!empty($jsonData['section_id'])) {
            $sectionId = $jsonData['section_id'];
            //check video
            if(!empty($jsonData['video_id'])) {
                $videoId = $jsonData['video_id'];
                $videoStatus = $this->processVideo($videoId, $userId, $courseId, 'video');
                if(!empty($jsonData['exercise_id'])) {
                    $exerciseId = $jsonData['exercise_id'];
                    $exerciseStatus = $this->processExercise($courseId, $videoId, $exerciseId, $userId);
                    return response()->json(['success' => true, 'data' => $exerciseStatus], 200);
                }
                $dataVideoResponse = [
                    'status' => $videoStatus,
                    'list_exercise' => $this->listUserExerciseVideo($courseId, $videoId, $userId)
                ];
                return response()->json(['success' => true, 'data' => $dataVideoResponse], 200);
            }
            //check quiz
            if(!empty($jsonData['quiz_id'])) {
                $quizId = $jsonData['quiz_id'];
                $quizStatus = $this->processQuiz($quizId, $courseId, $userId);
                return response()->json(['success' => true, 'data' => $quizStatus], 200);
            }
            $sectionStatus = $this->processSection($courseId, $sectionId, $userId);
            return response()->json(['success' => true, 'data' => $sectionStatus], 200);
        }
        return $this->processCourse($request);
    }
}
