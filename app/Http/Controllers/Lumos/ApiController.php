<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use App\Models\Hint;
use App\Models\LmsQuestion;
use App\Models\LmsAnswer;
use App\Models\LmsStudentHistory;
use App\Models\Lumos\LumosAiRender;
use App\Models\Lumos\LumosReading;
use App\Models\Lumos\LumosRole;
use App\Models\Lumos\LumosHint;
use App\Models\Lumos\LumosReadingPassage;
use App\Models\Lumos\LumosReadingAttempt;
use App\Models\Lumos\LumosRequest;
use App\Models\Lumos\LumosUserHistory;
use App\Models\Lumos\LumosPrompt;
use App\Models\Lumos\LumosReadingStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Student;

class ApiController extends Controller
{
    /**
     * Response success helper
     */
    private function responseSuccess($data, $message = 'Success')
    {
        return response()->json([
            'code' => 200,
            'data' => $data,
            'message' => $message
        ], 200);
    }

    /**
     * Response error helper
     */
    private function responseError($message, $code = 400)
    {
        return response()->json([
            'code' => $code,
            'data' => null,
            'message' => $message
        ], 200);
    }

    /**
     * Validate step data based on step_id
     */
    private function validateStepData($stepId, $data)
    {
        if (empty($data)) {
            return false;
        }

        // Parse data if it's a string
        $dataArray = is_array($data) ? $data : json_decode($data, true);
        
        if (!is_array($dataArray)) {
            return false;
        }

        switch ($stepId) {
            case 2:
                return $this->validateStep2($dataArray);
            case 3:
                return $this->validateStep3($dataArray);
            case 4:
            case 5:
                return $this->validateStep4And5($dataArray);
            default:
                return false;
        }
    }

    /**
     * Validate step data with detailed error message
     */
    private function validateStepDataWithMessage($stepId, $data)
    {
        if (empty($data)) {
            return [
                'is_valid' => false,
                'message' => 'Data parameter is required'
            ];
        }

        // Parse data if it's a string
        $dataArray = is_array($data) ? $data : json_decode($data, true);
        
        if (!is_array($dataArray)) {
            return [
                'is_valid' => false,
                'message' => 'Data parameter must be a valid JSON object or array'
            ];
        }

        switch ($stepId) {
            case 2:
                return $this->validateStep2WithMessage($dataArray);
            case 3:
                return $this->validateStep3WithMessage($dataArray);
            case 4:
            case 5:
                return $this->validateStep4And5WithMessage($dataArray);
            default:
                return [
                    'is_valid' => false,
                    'message' => 'Invalid step_id. Must be 2, 3, 4, or 5'
                ];
        }
    }

    /**
     * Validate Step 2: Check if passage exists with matching id and role_id
     */
    private function validateStep2($dataArray)
    {
        if (!isset($dataArray['passage_id']) || !isset($dataArray['role_id'])) {
            return false;
        }

        $passageId = $dataArray['passage_id'];
        $roleId = $dataArray['role_id'];
        
        // Check if passage exists with matching id and role_id
        $passage = LumosReadingPassage::where('id', $passageId)
            ->where('role_id', $roleId)
            ->first();
        
        return $passage !== null;
    }

    /**
     * Validate Step 2 with detailed error message
     */
    private function validateStep2WithMessage($dataArray)
    {
        if (!isset($dataArray['passage_id'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: passage_id'
            ];
        }

        if (!isset($dataArray['role_id'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: role_id'
            ];
        }

        $passageId = $dataArray['passage_id'];
        $roleId = $dataArray['role_id'];
        
        // Check if passage exists with matching id and role_id
        $passage = LumosReadingPassage::where('id', $passageId)
            ->where('role_id', $roleId)
            ->first();
        
        if ($passage === null) {
            return [
                'is_valid' => false,
                'message' => 'Passage not found with the provided passage_id and role_id'
            ];
        }

        return [
            'is_valid' => true,
            'message' => 'Validation passed'
        ];
    }

    /**
     * Validate Step 3: Check if lumos_request exists with matching id and is_order
     */
    private function validateStep3($dataArray)
    {
        if (!isset($dataArray['lumos_request_id']) || !isset($dataArray['is_order'])) {
            return false;
        }
        
        $lumosRequestId = $dataArray['lumos_request_id'];
        $isOrder = $dataArray['is_order'];
        
        // Check if request exists with matching id and is_order
        $request = LumosRequest::where('id', $lumosRequestId)
            ->where('is_order', $isOrder)
            ->first();
        
        return $request !== null;
    }

    /**
     * Validate Step 3 with detailed error message
     */
    private function validateStep3WithMessage($dataArray)
    {
        if (!isset($dataArray['lumos_request_id'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: lumos_request_id'
            ];
        }

        if (!isset($dataArray['is_order'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: is_order'
            ];
        }
        
        $lumosRequestId = $dataArray['lumos_request_id'];
        $isOrder = $dataArray['is_order'];
        
        // Check if request exists with matching id and is_order
        $request = LumosRequest::where('id', $lumosRequestId)
            ->where('is_order', $isOrder)
            ->first();
        
        if ($request === null) {
            return [
                'is_valid' => false,
                'message' => 'Request not found with the provided lumos_request_id and is_order'
            ];
        }

        return [
            'is_valid' => true,
            'message' => 'Validation passed'
        ];
    }

    /**
     * Validate Step 4 and 5: Check if lumos_request exists with id and has answer
     */
    private function validateStep4And5($dataArray)
    {
        if (!isset($dataArray['lumos_request_id']) || !isset($dataArray['answer'])) {
            return false;
        }

        $lumosRequestId = $dataArray['lumos_request_id'];
        $answer = $dataArray['answer'];
        
        // Check if request exists with matching id and has answer (not null and not empty)
        $request = LumosRequest::where('id', $lumosRequestId)
            ->whereNotNull('answer')
            ->where('answer', '!=', '')
            ->first();
        
        return $request !== null;
    }

    /**
     * Validate Step 4 and 5 with detailed error message
     */
    private function validateStep4And5WithMessage($dataArray)
    {
        if (!isset($dataArray['lumos_request_id'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: lumos_request_id'
            ];
        }

        if (!isset($dataArray['answer'])) {
            return [
                'is_valid' => false,
                'message' => 'Missing required parameter: answer'
            ];
        }

        $lumosRequestId = $dataArray['lumos_request_id'];
        $answer = $dataArray['answer'];
        
        // Check if request exists with matching id and has answer (not null and not empty)
        $request = LumosRequest::where('id', $lumosRequestId)
            ->whereNotNull('answer')
            ->where('answer', '!=', '')
            ->first();
        
        if ($request === null) {
            return [
                'is_valid' => false,
                'message' => 'Request not found with the provided lumos_request_id or request does not have an answer'
            ];
        }

        return [
            'is_valid' => true,
            'message' => 'Validation passed'
        ];
    }

    /**
     * Import question from Elasticsearch
     * POST /api/lumos/import-es
     */
    public function importFromEs(Request $request)
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'ems_question_id' => 'required|string'
        ]);

        if ($validator->fails()) {
            return $this->responseError('Validation failed: ' . $validator->errors()->first(), 422);
        }

        $emsQuestionId = $request->input('ems_question_id');

        // TODO: Call Elasticsearch API to get question data
        // For now, mock the data
        $mockQuestionData = [
            'id' => $emsQuestionId,
            'content' => 'Mock question content from ES',
            'type' => 'multiple_choice',
            'reading_content' => 'Mock reading content from ES'
        ];

        // Mock: Generate hint (call service nội bộ)
        $mockHint = [
            'title' => 'Hint for question ' . $emsQuestionId,
            'content' => [
                'hints' => [
                    'Hint 1: This is a mock hint',
                    'Hint 2: Another mock hint'
                ]
            ]
        ];

        // Save hint
        $hint = Hint::create([
            'title' => $mockHint['title'],
            'content' => $mockHint['content']
        ]);

        // Save question
        $question = LmsQuestion::create([
            'ems_id' => $emsQuestionId,
            'content' => $mockQuestionData['content'],
            'type' => $mockQuestionData['type'],
            'parent_id' => null
        ]);

        // Mock: Save answers
        $mockAnswers = [
            ['content' => 'Answer A'],
            ['content' => 'Answer B'],
            ['content' => 'Answer C']
        ];

        foreach ($mockAnswers as $answerData) {
            LmsAnswer::create([
                'question_id' => $question->id,
                'content' => $answerData['content']
            ]);
        }

        // Mock: Save student history
        $studentHistory = LmsStudentHistory::create([
            'student_id' => 1, // Mock student_id
            'content' => [
                'action' => 'import_from_es',
                'ems_question_id' => $emsQuestionId,
                'question_id' => $question->id
            ],
            'feedback' => 'Question imported successfully from Elasticsearch'
        ]);

        return $this->responseSuccess([
            'hint' => $hint,
            'question' => $question,
            'answers' => $question->answers,
            'student_history' => $studentHistory
        ], 'Question imported successfully from Elasticsearch');
    }

    /**
     * Manual input question
     * POST /api/lumos/manual-input
     */
    public function manualInput(Request $request)
    {
        // Validate input - accept both old and new field names
        $validator = Validator::make($request->all(), [
            'title' => 'required_without:reading_title|string',
            'content' => 'required_without:reading_content|string',
            'reading_title' => 'required_without:title|string',
            'reading_content' => 'required_without:content|string'
        ]);

        if ($validator->fails()) {
            return $this->responseError('Validation failed: ' . $validator->errors()->first(), 422);
        }

        // Support both field name formats
        $readingTitle = $request->input('title') ?? $request->input('reading_title');
        $readingContent = $request->input('content') ?? $request->input('reading_content');
        $test = LumosAiRender::renderStep1($readingContent);
        $aiRawContentStep1 = $test->choices[0]->message->content ?? null;
        $data = json_decode($aiRawContentStep1, true);

        if (!isset($data['readings']) || !is_array($data['readings'])) {
            return $this->responseError('Invalid data format: readings not found', 422);
        }

        try {
            DB::beginTransaction();

            // Format questions data for Step 2 (lưu vào ai_response để dùng sau)
            $questionsDataForAI = [];
            if (isset($data['questions']) && is_array($data['questions'])) {
                $index = 0;
                foreach ($data['questions'] as $question) {
                    $questionText = is_array($question['question']) 
                        ? json_encode($question['question']) 
                        : ($question['question'] ?? '');
                    
                    $questionsDataForAI[] = [
                        'tag' => 'questions',
                        'id' => (string)($index + 1),
                        'request' => $question['request'] ?? '',
                        'question' => $questionText,
                        'index' => $index
                    ];
                    $index++;
                }
            }

            // Format questions data to JSON string for storage
            $aiResponseContent = !empty($questionsDataForAI) 
                ? json_encode($questionsDataForAI, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                : null;

            // 1. Lưu lumos_readings với title, content, ai_response (formatted questions data từ Step 1)
            //    và ai_response_step1 (raw OpenAI response cho Step 1)
            $lumosReading = LumosReading::create([
                'title' => $readingTitle,
                'content' => $readingContent,
                'ai_response' => $aiResponseContent,
                'ai_response_step1' => $aiRawContentStep1,
            ]);

            $readings = $data['readings'];
            $roleMap = []; // Map để tránh tạo duplicate roles
            $hintMap = []; // Map để tránh tạo duplicate hints

            // 2. Xử lý từng reading passage
            foreach ($readings as $reading) {
                // Lưu role nếu chưa tồn tại
                $roleId = null;
                if (isset($reading['role']) && !empty($reading['role'])) {
                    $roleKey = $reading['role'];
                    if (!isset($roleMap[$roleKey])) {
                        $role = LumosRole::firstOrCreate(
                            ['content' => $reading['role']]
                        );
                        $roleMap[$roleKey] = $role->id;
                    }
                    $roleId = $roleMap[$roleKey];
                }

                // Lưu hint nếu chưa tồn tại
                $hintId = null;
                if (isset($reading['r_hint']) && !empty($reading['r_hint'])) {
                    $hintKey = $reading['r_hint'];
                    if (!isset($hintMap[$hintKey])) {
                        $hint = LumosHint::firstOrCreate(
                            ['content' => $reading['r_hint']]
                        );
                        $hintMap[$hintKey] = $hint->id;
                    }
                    $hintId = $hintMap[$hintKey];
                }

                // Lưu reading passage
                LumosReadingPassage::create([
                    'lumos_reading_id' => $lumosReading->id,
                    'code' => $reading['id'] ?? '',
                    'content' => $reading['text'] ?? '',
                    'role_id' => $roleId,
                    'hint_id' => $hintId
                ]);
            }

            // 3. KHÔNG tạo lumos_requests ở đây - sẽ được tạo trong processReadingStep2

            DB::commit();

            return $this->responseSuccess([
                'reading' => $lumosReading,
                'passages_count' => count($readings),
                'roles_count' => count($roleMap),
                'hints_count' => count($hintMap)
            ], 'Data saved successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->responseError('Error saving data: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get list of lumos readings
     * GET /api/lumos/readings
     */
    public function listReadings(Request $request)
    {
        try {
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);
            $search = $request->input('search', '');

            $query = LumosReading::query();

            // Search by title
            if (!empty($search)) {
                $query->where('title', 'like', '%' . $search . '%');
            }

            // Order by created_at desc
            $query->orderBy('created_at', 'desc');

            // Get paginated results
            $readings = $query->paginate($perPage, ['*'], 'page', $page);

            return $this->responseSuccess([
                'readings' => $readings->items(),
                'pagination' => [
                    'current_page' => $readings->currentPage(),
                    'per_page' => $readings->perPage(),
                    'total' => $readings->total(),
                    'last_page' => $readings->lastPage(),
                    'from' => $readings->firstItem(),
                    'to' => $readings->lastItem()
                ]
            ], 'Readings retrieved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error retrieving readings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get detail of lumos reading by slug
     * GET /api/lumos/readings/{slug}
     */
    public function getReadingBySlug($slug)
    {
        try {
            $reading = LumosReading::where('slug', $slug)
                ->with(['passages.role', 'passages.hint'])
                ->first();

            if (!$reading) {
                return $this->responseError('Reading not found', 404);
            }

            // Format data with relationships
            $formattedReading = [
                'id' => $reading->id,
                'title' => $reading->title,
                'slug' => $reading->slug,
                'content' => $reading->content,
                'created_at' => $reading->created_at,
                'updated_at' => $reading->updated_at,
                'passages' => $reading->passages->map(function ($passage) {
                    return [
                        'id' => $passage->id,
                        'code' => $passage->code,
                        'content' => $passage->content,
                        'role' => $passage->role ? [
                            'id' => $passage->role->id,
                            'content' => $passage->role->content
                        ] : null,
                        'hint' => $passage->hint ? [
                            'id' => $passage->hint->id,
                            'content' => $passage->hint->content
                        ] : null,
                    ];
                })
            ];

            return $this->responseSuccess($formattedReading, 'Reading retrieved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error retrieving reading: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Save reading step data for user
     * POST /api/lumos/readings/step
     */
    public function postReadingStepByStepId(Request $request)
    {
        try {
            $idStudent = request()->input('idStudent');
            if (!$idStudent) {
                return $this->responseError('idStudent is required', 422);
            }
            $student = Student::where('ems_student_id', $idStudent)->first();
            if (!$student) {
                return $this->responseError('Unauthorized', 401);
            }
            $userId = $student->user_id;
            // Validate input
            $validator = Validator::make($request->all(), [
                'reading_id' => 'required|integer|exists:lumos_readings,id',
                'step_id' => 'sometimes|integer|min:1',
            ], [
                'reading_id.required' => 'Reading ID là bắt buộc',
                'reading_id.integer' => 'Reading ID phải là số nguyên',
                'reading_id.exists' => 'Reading ID không tồn tại',
                'step_id.integer' => 'Step ID phải là số nguyên',
                'step_id.min' => 'Step ID phải lớn hơn 0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get input data
            $stepId = $request->input('step_id') ?? 1;
            $readingId = $request->input('reading_id');
            $data = $request->input('data') ?? '';

            // Determine or create attempt for this user & reading
            $attemptId = null;
            // Optional: allow client to pass existing attempt_id
            $requestAttemptId = $request->input('attempt_id');

            if ($requestAttemptId) {
                // Use existing attempt if it belongs to this user & reading
                $attempt = LumosReadingAttempt::where('id', $requestAttemptId)
                    ->where('user_id', $userId)
                    ->where('lumos_reading_id', $readingId)
                    ->first();

                if ($attempt) {
                    $attemptId = $attempt->id;
                }
            }

            if (!$attemptId) {
                // Fallback: use latest attempt or create first attempt for this user & reading
                $latestAttempt = LumosReadingAttempt::where('user_id', $userId)
                    ->where('lumos_reading_id', $readingId)
                    ->orderByDesc('attempt_no')
                    ->first();

                if ($latestAttempt) {
                    $attemptId = $latestAttempt->id;
                } else {
                    $nextAttemptNo = 1;
                    $attempt = LumosReadingAttempt::create([
                        'lumos_reading_id' => $readingId,
                        'user_id' => $userId,
                        'attempt_no' => $nextAttemptNo,
                    ]);
                    $attemptId = $attempt->id;
                }
            }

            // Validate data based on step_id BEFORE saving to database
            $validationResult = $this->validateStepDataWithMessage($stepId, $data);

            // Convert data to JSON string for storage
            $dataForStorage = is_array($data) ? json_encode($data) : $data;

            // Status: 1 = correct/valid, 0 = incorrect/invalid
            $status = $validationResult['is_valid'] ? 1 : 0;

            // Always create history record so we can count retries
            $userHistory = LumosUserHistory::create([
                'user_id' => $userId,
                'step_id' => $stepId,
                'lumos_reading_id' => $readingId,
                'attempt_id' => $attemptId,
                'data' => $dataForStorage,
                'status' => $status,
            ]);

            if (!$validationResult['is_valid']) {
                return $this->responseSuccess([
                    'id' => $userHistory->id,
                    'user_id' => $userHistory->user_id,
                    'step_id' => $userHistory->step_id,
                    'lumos_reading_id' => $userHistory->lumos_reading_id,
                    'attempt_id' => $userHistory->attempt_id,
                    'status' => $userHistory->status,
                    'created_at' => $userHistory->created_at,
                    'is_valid' => false,
                ]);
            }

            return $this->responseSuccess([
                'id' => $userHistory->id,
                'user_id' => $userHistory->user_id,
                'step_id' => $userHistory->step_id,
                'lumos_reading_id' => $userHistory->lumos_reading_id,
                'attempt_id' => $userHistory->attempt_id,
                'status' => $userHistory->status,
                'created_at' => $userHistory->created_at,
                'is_valid' => true,
            ], 'Reading step saved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error saving reading step: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Save multiple reading step data for user in one request
     * POST /api/lumos/readings/steps
     */
    public function postReadingSteps(Request $request)
    {
        try {
            $idStudent = request()->input('idStudent');
            if (!$idStudent) {
                return $this->responseError('idStudent is required', 422);
            }
            $student = Student::where('ems_student_id', $idStudent)->first();
            if (!$student) {
                return $this->responseError('Unauthorized', 401);
            }
            $userId = $student->user_id;

            // Validate batch payload
            $validator = Validator::make($request->all(), [
                'reading_id' => 'required|integer|exists:lumos_readings,id',
                'steps' => 'required|array|min:1',
                'steps.*.step_id' => 'required|integer|min:1',
                'steps.*.data' => 'required'
            ], [
                'reading_id.required' => 'Reading ID là bắt buộc',
                'reading_id.integer' => 'Reading ID phải là số nguyên',
                'reading_id.exists' => 'Reading ID không tồn tại',
                'steps.required' => 'Danh sách steps là bắt buộc',
                'steps.array' => 'Steps phải là một mảng',
                'steps.min' => 'Phải cung cấp ít nhất một step',
                'steps.*.step_id.required' => 'Step ID là bắt buộc cho mỗi phần tử',
                'steps.*.step_id.integer' => 'Step ID phải là số nguyên',
                'steps.*.step_id.min' => 'Step ID phải lớn hơn 0',
                'steps.*.data.required' => 'Data là bắt buộc cho mỗi step',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $readingId = $request->input('reading_id');
            $steps = $request->input('steps', []);
            $results = [];

            foreach ($steps as $stepPayload) {
                $stepId = $stepPayload['step_id'] ?? 1;
                $data = $stepPayload['data'] ?? '';

                // Validate data based on step
                $validationResult = $this->validateStepDataWithMessage($stepId, $data);

                // Convert data to JSON string for storage
                $dataForStorage = is_array($data) ? json_encode($data) : $data;

                $userHistory = LumosUserHistory::create([
                    'user_id' => $userId,
                    'step_id' => $stepId,
                    'lumos_reading_id' => $readingId,
                    'data' => $dataForStorage,
                    'status' => 1,
                ]);

                $results[] = [
                    'history_id' => $userHistory->id,
                    'user_id' => $userHistory->user_id,
                    'step_id' => $stepId,
                    'lumos_reading_id' => $readingId,
                    'status' => $userHistory->status,
                    'is_valid' => $validationResult['is_valid'] ?? false,
                    'message' => $validationResult['message'] ?? null,
                ];
            }

            return $this->responseSuccess([
                'reading_id' => $readingId,
                'results' => $results
            ], 'Reading steps saved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error saving reading steps: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Save multiple data items for the same step in one request
     * POST /api/lumos/readings/step-multiple
     */
    public function postReadingStepMultiple(Request $request)
    {
        try {
            $idStudent = request()->input('idStudent');
            if (!$idStudent) {
                return $this->responseError('idStudent is required', 422);
            }
            $student = Student::where('ems_student_id', $idStudent)->first();
            if (!$student) {
                return $this->responseError('Unauthorized', 401);
            }
            $userId = $student->user_id;

            // Validate payload
            $validator = Validator::make($request->all(), [
                'reading_id' => 'required|integer|exists:lumos_readings,id',
                'step_id' => 'required|integer|min:1',
                'data_list' => 'required|array|min:1',
                'data_list.*' => 'required'
            ], [
                'reading_id.required' => 'Reading ID là bắt buộc',
                'reading_id.integer' => 'Reading ID phải là số nguyên',
                'reading_id.exists' => 'Reading ID không tồn tại',
                'step_id.required' => 'Step ID là bắt buộc',
                'step_id.integer' => 'Step ID phải là số nguyên',
                'step_id.min' => 'Step ID phải lớn hơn 0',
                'data_list.required' => 'Danh sách dữ liệu là bắt buộc',
                'data_list.array' => 'data_list phải là một mảng',
                'data_list.min' => 'Phải cung cấp ít nhất một mục trong data_list',
                'data_list.*.required' => 'Mỗi phần tử trong data_list là bắt buộc',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $readingId = $request->input('reading_id');
            $stepId = $request->input('step_id');
            $dataList = $request->input('data_list', []);

            $results = [];

            foreach ($dataList as $dataItem) {
                $validationResult = $this->validateStepDataWithMessage($stepId, $dataItem);

                $dataForStorage = is_array($dataItem) ? json_encode($dataItem) : $dataItem;

                $userHistory = LumosUserHistory::create([
                    'user_id' => $userId,
                    'step_id' => $stepId,
                    'lumos_reading_id' => $readingId,
                    'data' => $dataForStorage,
                    'status' => 1,
                ]);

                $results[] = [
                    'history_id' => $userHistory->id,
                    'user_id' => $userHistory->user_id,
                    'step_id' => $stepId,
                    'lumos_reading_id' => $readingId,
                    'status' => $userHistory->status,
                    'is_valid' => $validationResult['is_valid'] ?? false,
                    'message' => $validationResult['message'] ?? null,
                ];
            }

            return $this->responseSuccess([
                'reading_id' => $readingId,
                'step_id' => $stepId,
                'results' => $results
            ], 'Reading step items saved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error saving reading step items: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Process reading questions with Step 2 prompt
     * POST /api/lumos/backend/readings/step2
     */
    public function processReadingStep2(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'reading_id' => 'required|integer|exists:lumos_readings,id',
            ], [
                'reading_id.required' => 'Reading ID là bắt buộc',
                'reading_id.integer' => 'Reading ID phải là số nguyên',
                'reading_id.exists' => 'Reading ID không tồn tại',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $readingId = $request->input('reading_id');

            // Get reading to get ai_response (formatted questions data từ Step 1)
            $reading = LumosReading::find($readingId);
            if (!$reading) {
                return $this->responseError('Reading not found', 404);
            }

            // Get ai_response from lumos_reading (formatted questions data từ Step 1)
            $contentForAI = $reading->ai_response;
            
            if (empty($contentForAI)) {
                return $this->responseError('No questions data found for this reading. Please run Step 1 first.', 404);
            }

            // Get prompt from LumosPrompt::getPromptStep2()
            // (LumosAiRender::renderStep2() sẽ tự động lấy prompt từ LumosPrompt::getPromptStep2())

            // Call OpenAI with Step 2 prompt
            $aiResponse = LumosAiRender::renderStep2($contentForAI);
            $aiRawContentStep2 = $aiResponse->choices[0]->message->content ?? null;
            // Lưu raw OpenAI response cho Step 2
            $reading->update([
                'ai_response_step2' => $aiRawContentStep2,
            ]);
            $result = json_decode($aiRawContentStep2, true);

            if (!isset($result['questions']) || !is_array($result['questions'])) {
                return $this->responseError('Invalid AI response format', 422);
            }

            // Parse original questions data để lấy question text
            $originalQuestionsData = json_decode($contentForAI, true);
            $originalQuestionsMap = [];
            if (is_array($originalQuestionsData)) {
                foreach ($originalQuestionsData as $origQ) {
                    $requestKey = $origQ['request'] ?? '';
                    if (!empty($requestKey)) {
                        $originalQuestionsMap[$requestKey] = $origQ['question'] ?? '';
                    }
                }
            }

            // Create new lumos_requests với ai_response, type, is_order
            DB::beginTransaction();
            try {
                $createdRequests = [];
                foreach ($result['questions'] as $question) {
                    $requestText = $question['request'] ?? '';
                    // $questionText = $originalQuestionsMap[$requestText] ?? ($question['text'] ?? '');
                    $questionText = $question['text'] ?? '';
                    $lumosRequest = LumosRequest::create([
                        'lumos_reading_id' => $readingId,
                        'request' => $requestText,
                        'questions' => $questionText,
                        'ai_response' => json_encode($question),
                        'type' => $question['type'] ?? null,
                        'is_order' => isset($question['order']) && strtolower($question['order']) === 'ordered' ? 1 : 0
                    ]);

                    // Add id to question object
                    $question['lumos_request_id'] = $lumosRequest->id;
                    $createdRequests[] = $question;
                }
                
                // Save reading status with prompt_step_id = 2
                LumosReadingStatus::create([
                    'lumos_reading_id' => $readingId,
                    'prompt_step_id' => 2
                ]);
                
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

            return $this->responseSuccess([
                'reading_id' => $readingId,
                'input_questions' => $originalQuestionsData ?? [],
                'ai_response' => [
                    'questions' => $createdRequests
                ],
            ], 'Questions processed successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error processing questions: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Process Reading Step 3: Generate answers and hints for each request
     * POST /api/lumos/backend/readings/step3
     */
    public function processReadingStep3(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'reading_id' => 'required|integer|exists:lumos_readings,id',
            ], [
                'reading_id.required' => 'Reading ID là bắt buộc',
                'reading_id.integer' => 'Reading ID phải là số nguyên',
                'reading_id.exists' => 'Reading ID không tồn tại',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $readingId = $request->input('reading_id');

            // Get reading to get the full content
            $reading = LumosReading::find($readingId);
            if (!$reading) {
                return $this->responseError('Reading not found', 404);
            }

            // Get all requests for this reading
            $requests = LumosRequest::where('lumos_reading_id', $readingId)->get();
            
            if ($requests->isEmpty()) {
                return $this->responseError('No requests found for this reading. Please run Step 2 first.', 404);
            }

            // Format requests data for AI: convert to format similar to Step 1 but with lumos_requests.id
            // Include reading content and questions
            $contentForAI = [
                'reading_content' => $reading->content, // Include reading content for AI to find answers
                'questions' => []
            ];
            
            foreach ($requests as $requestItem) {
                $contentForAI['questions'][] = [
                    'tag' => 'questions',
                    'id' => $requestItem->id, // Use lumos_requests.id instead of sequential number
                    'request' => $requestItem->request,
                    'question' => $requestItem->questions,
                ];
            }
            // Convert to JSON string for AI
            $contentForAIJson = json_encode($contentForAI);

            // Call OpenAI with Step 3 prompt
            $aiResponse = LumosAiRender::renderStep3($contentForAIJson);
            $aiRawContentStep3 = $aiResponse->choices[0]->message->content ?? null;
            // Lưu raw OpenAI response cho Step 3
            $reading->update([
                'ai_response_step3' => $aiRawContentStep3,
            ]);
            $result = json_decode($aiRawContentStep3, true);
            if (!isset($result['answers']) || !is_array($result['answers'])) {
                return $this->responseError('Invalid AI response format', 422);
            }

            // Update lumos_requests with answers and hints
            DB::beginTransaction();
            try {
                $updatedRequests = [];
                foreach ($result['answers'] as $question) {
                    $requestId = $question['id'] ?? null;
                    
                    if (!$requestId) {
                        continue;
                    }

                    // Find the request by id (which is lumos_requests.id)
                    $lumosRequest = LumosRequest::find($requestId);
                    
                    if (!$lumosRequest || $lumosRequest->lumos_reading_id != $readingId) {
                        continue;
                    }

                    // Update request with answer and hints
                    $lumosRequest->update([
                        'answer' => $question['answer'] ?? null,
                        'a_hint_01' => $question['hint01'] ?? null,
                        'a_hint_02' => $question['hint02'] ?? null,
                        'a_hint_03' => $question['hint03'] ?? null,
                    ]);

                    $updatedRequests[] = [
                        'id' => $lumosRequest->id,
                        'request' => $lumosRequest->request,
                        'question' => $lumosRequest->questions,
                        'answer' => $lumosRequest->answer,
                        'a_hint_01' => $lumosRequest->a_hint_01,
                        'a_hint_02' => $lumosRequest->a_hint_02,
                        'a_hint_03' => $lumosRequest->a_hint_03,
                    ];
                }
                
                // Save reading status with prompt_step_id = 3
                LumosReadingStatus::create([
                    'lumos_reading_id' => $readingId,
                    'prompt_step_id' => 3
                ]);
                
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

            return $this->responseSuccess([
                'reading_id' => $readingId,
                'updated_requests' => $updatedRequests,
                'ai_response' => $result,
            ], 'Answers and hints processed successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error processing answers and hints: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get reading step detail by step_id and reading_id
     * GET /api/lumos/readings/{reading_id}/step/{step_id}
     */
    public function getReadingStepDetail($readingId, $stepId)
    {
        try {
            // Validate step_id
            if (!in_array($stepId, [2, 3, 4, 5])) {
                return $this->responseError('Invalid step_id. Must be 2, 3, 4, or 5', 422);
            }

            // Get reading
            $reading = LumosReading::find($readingId);
            if (!$reading) {
                return $this->responseError('Reading not found', 404);
            }

            $data = null;

            switch ($stepId) {
                case 2:
                    // Get passages with role and hint
                    $data = $reading->passages()
                        ->with(['role', 'hint'])
                        ->get()
                        ->map(function ($passage) {
                            return [
                                'id' => $passage->id,
                                'code' => $passage->code,
                                'content' => $passage->content,
                                'role' => $passage->role ? [
                                    'id' => $passage->role->id,
                                    'content' => $passage->role->content
                                ] : null,
                                'hint' => $passage->hint ? [
                                    'id' => $passage->hint->id,
                                    'content' => $passage->hint->content
                                ] : null,
                            ];
                        });
                    break;

                case 3:
                    // Get all lumos_requests with reading_id
                    $data = LumosRequest::where('lumos_reading_id', $readingId)
                        ->get()
                        ->map(function ($request) {
                            return [
                                'id' => $request->id,
                                'lumos_reading_id' => $request->lumos_reading_id,
                                'request' => $request->request,
                                'questions' => $request->questions,
                                'type' => $request->type,
                                'is_order' => $request->is_order,
                                'answer' => $request->answer,
                                'a_hint_01' => $request->a_hint_01,
                                'a_hint_02' => $request->a_hint_02,
                                'a_hint_03' => $request->a_hint_03,
                                'ai_response' => $request->ai_response ? json_decode($request->ai_response, true) : null,
                                'created_at' => $request->created_at,
                                'updated_at' => $request->updated_at,
                            ];
                        });
                    break;

                case 4:
                case 5:
                    // Get all lumos_requests with reading_id, separate by is_order
                    $allRequests = LumosRequest::where('lumos_reading_id', $readingId)
                        ->get();
                    
                    // Helper function to map request to response format
                    $mapRequest = function ($request) {
                        $aiResponse = $request->ai_response ? json_decode($request->ai_response, true) : null;
                        
                        return [
                            'id' => $request->id,
                            'lumos_reading_id' => $request->lumos_reading_id,
                            'request' => $request->request,
                            'questions' => $request->questions,
                            'type' => $request->type,
                            'is_order' => $request->is_order,
                            'answer' => $request->answer,
                            'a_hint_01' => $request->a_hint_01,
                            'a_hint_02' => $request->a_hint_02,
                            'a_hint_03' => $request->a_hint_03,
                            'ai_response' => $aiResponse,
                            'created_at' => $request->created_at,
                            'updated_at' => $request->updated_at,
                        ];
                    };
                    
                    // Separate ordered (is_order=1) and unordered (is_order=0)
                    $ordered = $allRequests
                        ->where('is_order', 1)
                        ->map($mapRequest)
                        ->values()
                        ->toArray();
                    
                    $unordered = $allRequests
                        ->where('is_order', 0)
                        ->map($mapRequest)
                        ->values()
                        ->toArray();
                    
                    $data = [
                        'ordered' => $ordered,
                        'unordered' => $unordered
                    ];
                    break;
            }

            // Format response based on step_id
            if ($stepId == 4 || $stepId == 5) {
                // For step 4 and 5, return merged format with ordered and unordered
                return $this->responseSuccess([
                    'reading_id' => (string)$readingId,
                    'step_id' => (string)$stepId,
                    'ordered' => $data['ordered'] ?? [],
                    'unordered' => $data['unordered'] ?? []
                ], 'Step detail retrieved successfully');
            } else {
                // For step 2 and 3, return original format
                return $this->responseSuccess([
                    'reading_id' => (string)$readingId,
                    'step_id' => (string)$stepId,
                    'data' => $data
                ], 'Step detail retrieved successfully');
            }

        } catch (\Exception $e) {
            return $this->responseError('Error retrieving step detail: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get user reading history grouped by step_id
     * GET /api/lumos/readings/{reading_id}/user-history
     */
    public function getUserReadingHistory(Request $request, $readingId)
    {
        try {
            // Get authenticated user from bearer token
            $idStudent = request()->input('idStudent');
            if (!$idStudent) {
                return $this->responseError('idStudent is required', 422);
            }
            $student = Student::where('ems_student_id', $idStudent)->first();
            if (!$student) {
                return $this->responseError('Unauthorized', 401);
            }
            $userId = $student->user_id;
            
            // Validate reading_id
            $reading = LumosReading::find($readingId);
            if (!$reading) {
                return $this->responseError('Reading not found', 404);
            }

            // Get all user histories for this reading, ordered by created_at DESC
            // Then group by step_id and get the latest record for each step_id
            $histories = LumosUserHistory::where('user_id', $userId)
                ->where('lumos_reading_id', $readingId)
                ->orderBy('step_id')
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('step_id')
                ->map(function ($group) {
                    // Get the latest record (first one after ordering by created_at DESC)
                    $latest = $group->first();
                    // Parse data if it's a JSON string
                    $data = $latest->data;
                    if (is_string($data)) {
                        $decoded = json_decode($data, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $data = $decoded;
                        }
                    }
                    return $data;
                });

        return $this->responseSuccess([
                'reading_id' => $readingId,
                'user_id' => $userId,
                'data' => $histories
            ], 'User reading history retrieved successfully');

        } catch (\Exception $e) {
            return $this->responseError('Error retrieving user reading history: ' . $e->getMessage(), 500);
        }
    }
}

