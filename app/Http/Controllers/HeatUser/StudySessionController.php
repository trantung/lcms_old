<?php

namespace App\Http\Controllers\HeatUser;

use App\Http\Controllers\Controller;
use App\Services\HeatUser\StudySessionService;
use App\ApiService\FeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class StudySessionController extends Controller
{
    protected $studySessionService;
    protected $apiService;

    public function __construct(StudySessionService $studySessionService, FeService $apiService)
    {
        $this->studySessionService = $studySessionService;
        $this->apiService = $apiService;
    }

    /**
     * Get student information and tenant connection from bearerToken
     * 
     * @param Request $request
     * @return array|JsonResponse Returns array with 'student_id' and 'tenant_connection' on success, or JsonResponse on error
     */
    protected function getStudentAndTenantFromBearerToken(Request $request): array|JsonResponse
    {
        // Get bearerToken and extract student information
        $access_token = $request->bearerToken();
        if (!$access_token) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid access_token.',
                'data' => []
            ], 401);
        }

        $tenantCode = $request->header('x-tenant-code');
        if (!$tenantCode) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid x-tenant-code.',
                'data' => []
            ], 401);
        }

        $tenantConnection = getTenantConnectionByRequest();

        $request['access_token'] = $access_token;
        $userInfo = $this->apiService->getDataUserInfo($request, false);
        
        if ($userInfo && isset($userInfo['error'])) {
            return response()->json($userInfo);
        }
        
        if (!$userInfo || !isset($userInfo['id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to get user information from token.',
                'data' => []
            ], 401);
        }
        
        return [
            'student_id' => $userInfo['id'],
            'tenant_connection' => $tenantConnection
        ];
    }

    /**
     * Start a new study session
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function start(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_history_contest' => 'required',
            'id_bai_kiem_tra' => 'required',
            'id_history' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->startSession(
                $studentId,
                $request->input('id_history_contest'),
                $request->input('id_bai_kiem_tra'),
                $request->input('id_history'),
                $tenantConnection
            );

            $statusCode = $result['success'] ? 200 : 400;

            return response()->json($result, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Continue an existing session
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function continue(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->continueSession(
                $studentId,
                $request->input('session_id'),
                $tenantConnection
            );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Heartbeat - keep session alive
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function heartbeat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->heartbeat(
                $request->input('session_id'),
                $studentId,
                $tenantConnection
            );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit/End session
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function submit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->submitSession(
                $request->input('session_id'),
                $studentId,
                $tenantConnection
            );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Stop session - user actively stops
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function stop(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->stopSession(
                $request->input('session_id'),
                $studentId,
                $tenantConnection
            );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get student statistics
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'student_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentId = $request->input('student_id') ?? (auth()->user()->id ?? null);

            if (!$studentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student ID is required'
                ], 400);
            }

            $result = $this->studySessionService->getStudentStatistics(
                $studentId,
                $request->input('from_date'),
                $request->input('to_date')
            );

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if student has existing session that can be continued
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkExistingSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_history' => 'nullable|integer',
            'id_history_contest' => 'nullable|integer',
            'student_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Must provide either id_history or id_history_contest
        if (!$request->has('id_history') && !$request->has('id_history_contest')) {
            return response()->json([
                'success' => false,
                'message' => 'Either id_history or id_history_contest is required'
            ], 400);
        }

        try {
            $studentData = $this->getStudentAndTenantFromBearerToken($request);
            
            // If it's a JsonResponse (error), return it directly
            if ($studentData instanceof JsonResponse) {
                return $studentData;
            }
            
            $studentId = $studentData['student_id'];
            $tenantConnection = $studentData['tenant_connection'];

            $result = $this->studySessionService->checkExistingSession(
                $studentId,
                $request->input('id_history'),
                $request->input('id_history_contest'),
                $tenantConnection
            );

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get active session info
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getActiveSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_history' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentId = auth()->user()->id ?? $request->input('student_id');

            $session = $this->studySessionService->getActiveSession(
                $studentId,
                $request->input('id_history')
            );

            if (!$session) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'No active session found'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'session_id' => $session->id,
                    'status' => $session->status,
                    'started_at' => $session->session_start_at,
                    'last_heartbeat_at' => $session->last_heartbeat_at,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get history study time (by id_history)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHistoryStudyTime(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_history' => 'required|integer',
            'student_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentId = $request->input('student_id') ?? (auth()->user()->id ?? null);

            $historyTime = \App\Models\HeatUser\StudentHistoryStudyTime::where('student_id', $studentId)
                ->where('id_history', $request->input('id_history'))
                ->first();

            if (!$historyTime) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'No data found'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'student_id' => $historyTime->student_id,
                    'id_history' => $historyTime->id_history,
                    'total_minutes' => $historyTime->total_minutes,
                    'formatted_time' => $historyTime->formatted_time,
                    'session_count' => $historyTime->session_count,
                    'status' => $historyTime->status,
                    'first_started_at' => $historyTime->first_started_at,
                    'completed_at' => $historyTime->completed_at,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get contest study time (by id_history_contest)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getContestStudyTime(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_history_contest' => 'required|integer',
            'student_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentId = $request->input('student_id') ?? (auth()->user()->id ?? null);

            $contestTime = \App\Models\HeatUser\StudentContestStudyTime::where('student_id', $studentId)
                ->where('id_history_contest', $request->input('id_history_contest'))
                ->first();

            if (!$contestTime) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'No data found'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'student_id' => $contestTime->student_id,
                    'id_history_contest' => $contestTime->id_history_contest,
                    'contest_type' => $contestTime->contest_type,
                    'total_minutes' => $contestTime->total_minutes,
                    'formatted_time' => $contestTime->formatted_time,
                    'total_sessions' => $contestTime->total_sessions,
                    'parts_completed' => $contestTime->parts_completed,
                    'total_parts' => $contestTime->total_parts,
                    'completion_percentage' => $contestTime->completion_percentage,
                    'status' => $contestTime->status,
                    'first_started_at' => $contestTime->first_started_at,
                    'completed_at' => $contestTime->completed_at,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get heatmap data for last 12 months
     * Returns daily study time data for heatmap calendar visualization
     * 
     * GET /api/heat-user/study-session/heatmap
     * 
     * Input (Query params):
     * - student_id (optional): ID học sinh (default: from bearer token)
     * 
     * Example:
     * GET /api/heat-user/study-session/heatmap
     * 
     * Response:
     * {
     *   "success": true,
     *   "data": {
     *     "student_id": 123,
     *     "from_date": "2024-11-01",
     *     "to_date": "2025-11-30",
     *     "daily_data": [
     *       {
     *         "date": "2024-11-01",
     *         "total_seconds": 3600,
     *         "total_minutes": 60
     *       },
     *       {
     *         "date": "2024-11-02",
     *         "total_seconds": 0,
     *         "total_minutes": 0
     *       }
     *     ]
     *   }
     * }
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHeatmapData(Request $request)
    {
        try {
            // Try to get student from bearer token first
            $studentData = $this->getStudentAndTenantFromBearerToken($request);

            $studentId = null;
            $tenantConnection = null;
            
            // If bearer token method returns error, try alternative
            if ($studentData instanceof JsonResponse) {
                // Fallback: try to get from request or auth
                $studentId = $request->input('student_id') ?? (auth()->user()->id ?? null);
                
                if (!$studentId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Student ID is required. Please provide student_id or valid bearer token.'
                    ], 400);
                }
                
                // Try to get tenant connection
                $tenantCode = $request->header('x-tenant-code');
                if ($tenantCode) {
                    $tenantConnection = getTenantConnectionByRequest();
                }
            } else {
                $studentId = $studentData['student_id'];
                $tenantConnection = $studentData['tenant_connection'];
            }

            $result = $this->studySessionService->getHeatmapData($studentId, $tenantConnection);

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Debug method: Get raw data for heatmap calculation
     * 
     * GET /api/heat-user/study-session/heatmap-debug?student_id=22&start_date=2025-12-06&end_date=2025-12-07
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDebugHeatmapData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $studentId = $request->input('student_id');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            // Try to get tenant connection
            $tenantCode = $request->header('x-tenant-code');
            $tenantConnection = null;
            if ($tenantCode) {
                $tenantConnection = getTenantConnectionByRequest();
            }

            $result = $this->studySessionService->getDebugHeatmapData(
                $studentId,
                $startDate,
                $endDate,
                $tenantConnection
            );

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    /**
     * Auto-end inactive sessions manually (admin/utility endpoint)
     * This endpoint triggers the auto-end process for inactive sessions
     * 
     * POST /api/heat-user/study-session/auto-end-inactive
     * 
     * Headers:
     * - x-tenant-code: {tenant_code} (optional, if not provided will process all tenants)
     * 
     * Example:
     * POST /api/heat-user/study-session/auto-end-inactive
     * Headers:
     *   x-tenant-code: tenant1
     * 
     * Response:
     * {
     *   "success": true,
     *   "message": "Auto-ended 5 inactive sessions",
     *   "count": 5,
     *   "tenant_connection": "tenant1"
     * }
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function autoEndInactiveSessions(Request $request)
    {
        try {
            // Try to get tenant connection from header
            $tenantCode = $request->header('x-tenant-code');
            $tenantConnection = null;
            
            if ($tenantCode) {
                $tenantConnection = getTenantConnectionByRequest();
            }

            // Call service method
            $count = $this->studySessionService->autoEndInactiveSessions($tenantConnection);

            return response()->json([
                'success' => true,
                'message' => "Auto-ended {$count} inactive session(s)",
                'count' => $count,
                'tenant_connection' => $tenantConnection ?? 'all'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error auto-ending inactive sessions: ' . $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }
}

