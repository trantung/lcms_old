<?php

namespace App\Token\Http\Controllers;

use App\Http\Controllers\BaseApiController;
use App\Models\Student;
use App\Token\Jobs\WritingTask1AiJob;
use App\Token\Models\TokenTransaction;
use App\Token\Models\WritingTask1AiLog;
use App\Token\Services\TokenService;
use App\Token\Services\TokenRuleResolver;
use App\Token\Services\WritingTask1AiService;
use App\Token\Support\TokenUtilities;
use App\Token\Support\TokenDailyTasks;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use Gemini\Laravel\Facades\Gemini;
use Gemini\Data\Blob;
use Gemini\Data\GenerationConfig;
use Gemini\Data\Schema; // Class mới cần dùng
use Gemini\Enums\MimeType;
use Gemini\Enums\ResponseMimeType;

class TokenController extends BaseApiController
{
    public function __construct(
        private readonly TokenService $tokenService = new TokenService(),
    ) {}

    /**
     * GET /api/token/wallet?user_id=EMS_ID
     */
    public function wallet(Request $request)
    {
        $userId = (string) $request->query('user_id', '');
        if ($userId === '') {
            return $this->responseError(400, 'user_id is required');
        }

        $wallet = $this->tokenService->getOrCreateWallet($userId);

        return $this->responseSuccess(200, [
            'user_id' => $wallet->user_id,
            'balance' => $wallet->balance,
            'lifetime_earned' => $wallet->lifetime_earned,
            'lifetime_spent' => $wallet->lifetime_spent,
        ]);
    }

    /**
     * GET /api/token/transactions?user_id=EMS_ID&page=1&per_page=20
     */
    public function transactions(Request $request)
    {
        $userId = (string) $request->query('user_id', '');
        if ($userId === '') {
            return $this->responseError(400, 'user_id is required');
        }

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $paginator = TokenTransaction::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate($perPage);

        return $this->responseSuccess(200, [
            'items' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/token/daily-login
     * Body: { "user_id": "EMS_ID" }
     */
    public function dailyLogin(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        if ($userId === '') {
            return $this->responseError(400, 'user_id is required');
        }

        $this->tokenService->ensureWallet($userId);
        $result = $this->tokenService->rewardDailyLogin($userId, [
            'ip' => $request->ip(),
            'ua' => (string) $request->userAgent(),
        ]);

        return $this->responseSuccess(200, [
            'created' => (bool) ($result['created'] ?? false),
            'wallet' => [
                'user_id' => $result['wallet']->user_id,
                'balance' => $result['wallet']->balance,
            ],
            'transaction' => $result['transaction'],
        ]);
    }

    /**
     * POST /api/token/earn/share
     * Body: { "user_id": "EMS_ID", "share_event_id": "UUID" }
     */
    public function earnShare(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        $shareEventId = (string) ($data['share_event_id'] ?? '');

        if ($userId === '' || $shareEventId === '') {
            return $this->responseError(400, 'user_id and share_event_id are required');
        }

        $this->tokenService->ensureWallet($userId);
        $result = $this->tokenService->rewardShare($userId, $shareEventId, $data['meta'] ?? null);

        return $this->responseSuccess(200, [
            'created' => (bool) ($result['created'] ?? false),
            'wallet' => [
                'user_id' => $result['wallet']->user_id,
                'balance' => $result['wallet']->balance,
            ],
            'transaction' => $result['transaction'],
        ]);
    }

    /**
     * POST /api/token/earn/open-lesson
     * Body: { "user_id": "EMS_ID", "lesson_id": "LESSON_ID" }
     */
    public function earnOpenLesson(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        $lessonId = (string) ($data['lesson_id'] ?? '');

        if ($userId === '' || $lessonId === '') {
            return $this->responseError(400, 'user_id and lesson_id are required');
        }

        $this->tokenService->ensureWallet($userId);
        $result = $this->tokenService->rewardOpenLesson($userId, $lessonId, $data['meta'] ?? null);

        return $this->responseSuccess(200, [
            'created' => (bool) ($result['created'] ?? false),
            'wallet' => [
                'user_id' => $result['wallet']->user_id,
                'balance' => $result['wallet']->balance,
            ],
            'transaction' => $result['transaction'],
        ]);
    }

    /**
     * POST /api/token/spend/context-customer-chat
     * Body: { "user_id": "EMS_ID", "message_id": "UUID" }
     */
    public function spendContextCustomerChat(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        $messageId = (string) ($data['message_id'] ?? '');

        if ($userId === '' || $messageId === '') {
            return $this->responseError(400, 'user_id and message_id are required');
        }

        $this->tokenService->ensureWallet($userId);
        $result = $this->tokenService->spendContextCustomerChat($userId, $messageId, $data['meta'] ?? null);

        return $this->responseSuccess(200, [
            'allowed' => (bool) ($result['allowed'] ?? false),
            'created' => (bool) ($result['created'] ?? false),
            'required' => $result['required'] ?? null,
            'missing' => $result['missing'] ?? null,
            'wallet' => [
                'user_id' => $result['wallet']->user_id,
                'balance' => $result['wallet']->balance,
            ],
            'transaction' => $result['transaction'] ?? null,
        ]);
    }

    /**
     * POST /api/token/spend/ai-grading
     * Body: { "user_id": "EMS_ID", "grading_request_id": "UUID" }
     */
    public function spendAiGrading(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        $gradingRequestId = (string) ($data['grading_request_id'] ?? '');

        if ($userId === '' || $gradingRequestId === '') {
            return $this->responseError(400, 'user_id and grading_request_id are required');
        }

        $this->tokenService->ensureWallet($userId);
        $result = $this->tokenService->spendAiGrading($userId, $gradingRequestId, $data['meta'] ?? null);

        return $this->responseSuccess(200, [
            'allowed' => (bool) ($result['allowed'] ?? false),
            'created' => (bool) ($result['created'] ?? false),
            'required' => $result['required'] ?? null,
            'missing' => $result['missing'] ?? null,
            'wallet' => [
                'user_id' => $result['wallet']->user_id,
                'balance' => $result['wallet']->balance,
            ],
            'transaction' => $result['transaction'] ?? null,
        ]);
    }

    /**
     * GET /api/token/utilities?user_id=EMS_ID
     *
     * Response:
     * {
     *   "data": [ {id,name,description,token_required,status}, ... ],
     *   "data_user": [ {tien_ich_id,status}, ... ]
     * }
     */
    public function utilities(Request $request)
    {
        $userId = (string) $request->query('user_id', '');
        if ($userId === '') {
            return $this->responseError(400, 'user_id is required');
        }

        $wallet = $this->tokenService->getOrCreateWallet($userId);
        $balance = (int) $wallet->balance;

        $data = TokenUtilities::getUtilityList();

        $dataUser = array_map(function (array $utility) use ($balance) {
            $globalStatus = (int) ($utility['status'] ?? 0);
            $required = (int) ($utility['token_required'] ?? 0);
            $userStatus = ($globalStatus === 1 && $balance >= $required) ? 1 : 0;

            return [
                'tien_ich_id' => (int) ($utility['id'] ?? 0),
                'status' => $userStatus,
            ];
        }, $data);

        return $this->responseSuccess(200, [
            'data' => $data,
            'data_user' => $dataUser,
        ]);
    }

    /**
     * POST /api/token/daily-tasks
     * Body: { "idStudent": "ba44a7cc-05b8-4e26-ae0a-935aa0a7897c" }
     *
     * Response:
     * {
     *   "data": [
     *     {
     *       "code": "login",
     *       "name": "đăng nhập hàng ngày",
     *       "description": "đăng nhập hệ thống để nhận quà",
     *       "token": 10,
     *       "status": 1
     *     },
     *     {
     *       "code": "topic_talk",
     *       "name": "hoàn thành các nhiệm vụ của 1 bài topic talk",
     *       "description": "hoàn thành tất cả các nhiệm vụ của 1 bài topic talk",
     *       "token": 30,
     *       "status": 0
     *     }
     *   ]
     * }
     */
    public function dailyTasks(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $idStudent = (string) ($data['idStudent'] ?? '');
        
        if ($idStudent === '') {
            return $this->responseError(400, 'idStudent is required');
        }

        // Lấy timezone và tính toán start/end của ngày hiện tại (UTC+7)
        $timezone = $this->tokenService->timezone();
        $todayStart = Carbon::now($timezone)->startOfDay();
        $todayEnd = Carbon::now($timezone)->endOfDay();

        // Lấy danh sách nhiệm vụ
        $tasks = TokenDailyTasks::getDailyTasksList();

        // Kiểm tra trạng thái hoàn thành cho mỗi nhiệm vụ
        $tasksWithStatus = array_map(function (array $task) use ($idStudent, $todayStart, $todayEnd) {
            $reasonCode = '';
            
            // Map code nhiệm vụ sang reason_code trong token_transactions
            if ($task['code'] === 'login') {
                $reasonCode = 'daily_login';
            } elseif ($task['code'] === 'topic_talk') {
                $reasonCode = 'context_finish';
            }

            // Kiểm tra xem đã có transaction trong ngày chưa
            $status = 0;
            if ($reasonCode !== '') {
                $exists = TokenTransaction::query()
                    ->where('user_id', $idStudent)
                    ->where('reason_code', $reasonCode)
                    ->whereBetween('created_at', [
                        $todayStart->copy()->setTimezone('UTC'),
                        $todayEnd->copy()->setTimezone('UTC')
                    ])
                    ->exists();
                
                $status = $exists ? 1 : 0;
            }

            return array_merge($task, ['status' => $status]);
        }, $tasks);

        return $this->responseSuccess(200, [
            'data' => $tasksWithStatus,
        ]);
    }

    public function gradeGemini(Request $request)
    {
        // 1. Lấy dữ liệu từ request
        $essay = $request->input('essay');
        $task_prompt = $request->input('question');
        $imageFile = $request->file('task_image');

        // 2. Chuyển đổi ảnh sang định dạng Gemini hiểu được (Base64 Blob)
        $imageBlob = new Blob(
            mimeType: MimeType::IMAGE_PNG, // Hoặc IMAGE_JPEG tùy file
            data: base64_encode(file_get_contents($imageFile->getRealPath()))
        );

        // 3. Xây dựng Prompt yêu cầu JSON
        $prompt = "Bạn là giám khảo IELTS chuyên nghiệp. Hãy chấm bài Writing Task 1 sau.
        Dữ liệu cung cấp: 
        - Đề bài: $task_prompt
        - Bài viết: $essay
        - Hình ảnh: (đã đính kèm)

        Yêu cầu trả về duy nhất một đối tượng JSON có cấu trúc:
        {
            'overall_score': float,
            'breakdown': {
                'task_achievement': {'score': float, 'comment': string},
                'coherence_cohesion': {'score': float, 'comment': string},
                'lexical_resource': {'score': float, 'comment': string},
                'grammar_accuracy': {'score': float, 'comment': string}
            },
            'corrections': [{'error': string, 'fix': string}],
            'sample_rewrite': string
        }";

        $schemaArray = [
            'type' => 'object',
            'properties' => [
                'overall_score' => ['type' => 'number'],
                'task_achievement' => ['type' => 'string'],
                'coherence_cohesion' => ['type' => 'string'],
                'lexical_resource' => ['type' => 'string'],
                'grammar_accuracy' => ['type' => 'string'],
                'grammar_errors' => [
                    'type' => 'array',
                    'items' => ['type' => 'string']
                ],
                'sample_rewrite' => ['type' => 'string']
            ],
            'required' => ['overall_score', 'task_achievement', 'grammar_errors']
        ];
        
        
        // 3. Thiết lập cấu hình
        $config = new GenerationConfig(
            responseMimeType: ResponseMimeType::APPLICATION_JSON,
        );
        $models = Gemini::models()->list();

        // foreach ($models->models as $model) {
        //     dump($model->name); // Xem danh sách tên model trả về
        // }
        // 4. Gọi API với chế độ JSON
        $result = Gemini::generativeModel(model: 'gemini-2.0-flash-001')
            ->withGenerationConfig($config)
            ->generateContent([$prompt, $imageBlob]);

        // 5. Giải mã kết quả và trả về cho Frontend
        $data = json_decode($result->text(), true);
        
        return response()->json($data);
    }

    /**
     * POST /api/token/writing/task1/grade
     * Content-Type: multipart/form-data
     *
     * Fields:
     * - essay (required)
     * - task_image (optional file)
     * - question (optional)
     * - lang (optional: en|vi)
     * - model (optional, default gpt-5)
     */
    public function writingTask1Grade(Request $request)
    {
        $request->validate([
            'essay' => 'required|string',
            'task_image' => 'nullable|image',
            'question' => 'nullable|string',
            'lang' => 'nullable|in:en,vi',
            'model' => 'nullable|string',
        ]);
        
        $imageBase64 = null;
        if ($request->hasFile('task_image')) {
            $imageBase64 = base64_encode(
                file_get_contents($request->file('task_image')->getRealPath())
            );
        }

        $service = new WritingTask1AiService();
        $result = $service->grade(
            essay: (string) $request->input('essay'),
            question: $request->input('question'),
            lang: (string) ($request->input('lang') ?? 'en'),
            imageBase64: $imageBase64,
            model: (string) ($request->input('model') ?? 'gpt-5'),
        );

        return response()->json($result['decoded'] ?? $result);
    }

    /**
     * Async submit (returns quickly with log_id)
     *
     * POST /api/token/writing/task1/submit
     * Content-Type: multipart/form-data
     *
     * Fields:
     * - essay (required)
     * - task_image (optional file)
     * - question (optional)
     * - lang (optional: en|vi)
     * - model (optional, default gpt-5-mini)
     * - user_id (optional: EMS student id)
     */
    public function writingTask1Submit(Request $request)
    {
        $request->validate([
            'essay' => 'required|string',
            'task_image' => 'nullable|image',
            'question' => 'nullable|string',
            'lang' => 'nullable|in:en,vi',
            'model' => 'nullable|string',
            'user_id' => 'required|string',
            'request_id' => 'nullable|string',
        ]);

        $userId = (string) $request->input('user_id');
        $requestId = (string) ($request->input('request_id') ?: (string) Str::uuid());

        // Charge token BEFORE creating log/job (avoid timeout + avoid free calls)
        $this->tokenService->ensureWallet($userId);

        $ruleResolver = new TokenRuleResolver();
        $cost = $ruleResolver->getAmount('writing_task1');

        $charge = $this->tokenService->debit(
            userId: $userId,
            cost: $cost,
            reasonCode: 'writing_task1',
            refType: 'wt1_submit',
            refId: $requestId,
            meta: ['ip' => $request->ip(), 'ua' => (string) $request->userAgent()],
            type: 'spend'
        );

        if (!($charge['allowed'] ?? false)) {
            return $this->responseSuccess(200, [
                'allowed' => false,
                'required' => $charge['required'] ?? null,
                'missing' => $charge['missing'] ?? null,
                'wallet' => [
                    'user_id' => $charge['wallet']->user_id,
                    'balance' => $charge['wallet']->balance,
                ],
            ]);
        }

        $imagePath = null;
        if ($request->hasFile('task_image')) {
            $imagePath = $request->file('task_image')->store('writing_task1/task_images');
        }

        $provider = config('ai.writing_task1_provider', 'openai');
        // Chọn model mặc định theo provider, có thể override từ request chỉ khi dùng OpenAI
        $defaultModel = $provider === 'gemini'
            ? 'gemini-2.0-flash-001'
            : 'gpt-5-mini';
        $model = $provider === 'openai'
            ? (string) ($request->input('model') ?: $defaultModel)
            : $defaultModel;

        $log = WritingTask1AiLog::query()->create([
            'request_id' => $requestId,
            'user_id' => $userId,
            'lang' => (string) ($request->input('lang') ?? 'en'),
            'question_text' => $request->input('question'),
            'essay_text' => (string) $request->input('essay'),
            'task_image_path' => $imagePath,
            'model' => $model,
            'prompt_version' => 'v1',
            'status' => 'pending',
            'progress_status' => 'submitted', // Đã nhận bài viết
        ]);

        WritingTask1AiJob::dispatch($log->id);

        return $this->responseSuccess(200, [
            'allowed' => true,
            'log_id' => $log->id,
            'request_id' => $requestId,
            'status' => $log->status,
            'progress_status' => $log->progress_status ?? 'submitted',
            'wallet' => [
                'user_id' => $charge['wallet']->user_id,
                'balance' => $charge['wallet']->balance,
            ],
            'transaction' => $charge['transaction'] ?? null,
        ]);
    }

    /**
     * Async result polling
     *
     * GET /api/token/writing/task1/result?log_id=123
     */
    public function writingTask1Result(Request $request)
    {
        $logId = (int) $request->query('log_id', 0);
        if ($logId <= 0) {
            return $this->responseError(400, 'log_id is required');
        }

        $log = WritingTask1AiLog::query()->find($logId);
        if (!$log) {
            return $this->responseError(404, 'log not found');
        }

        return $this->responseSuccess(200, [
            'log_id' => $log->id,
            'status' => $log->status,
            'progress_status' => $log->progress_status ?? 'submitted',
            'error_message' => $log->error_message,
            'openai_response' => $log->openai_response ? json_decode($log->openai_response, true) : null,
        ]);
    }

    /**
     * POST /api/token/writing/task1/histories
     * Body:
     * {
     *   "user_id": "EMS_ID"
     * }
     *
     * Response:
     * {
     *   "items": [
     *     {
     *       "id": 123,
     *       "question_text": "...",
     *       "essay_text": "...",
     *       "openai_response": { ... },
     *       "lang": "en",
     *       "created_at": "2026-01-06T10:00:00+07:00"
     *     },
     *     ...
     *   ]
     * }
     */
    public function writingTask1Histories(Request $request)
    {
        $data = $this->getDataFromRequest($request);
        $userId = (string) ($data['user_id'] ?? '');
        $page = (int) ($data['page'] ?? 1);
        $perPage = (int) ($data['per_page'] ?? 20);

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        if ($userId === '') {
            return $this->responseError(400, 'user_id is required');
        }

        $paginator = WritingTask1AiLog::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate(
                perPage: $perPage,
                columns: ['id', 'question_text', 'essay_text', 'openai_response', 'lang', 'created_at'],
                pageName: 'page',
                page: $page
            );

        $items = collect($paginator->items())->map(function (WritingTask1AiLog $log) {
            return [
                'id' => $log->id,
                'question_text' => $log->question_text,
                'essay_text' => $log->essay_text,
                'openai_response' => $log->openai_response ? json_decode($log->openai_response, true) : null,
                'lang' => $log->lang,
                'created_at' => $log->created_at ? $log->created_at->toIso8601String() : null,
            ];
        })->values()->all();

        return $this->responseSuccess(200, [
            'items' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Show form to set tokens for a user (Web View)
     * GET /admin/token/set
     */
    public function showSetTokenForm()
    {
        $students = Student::query()
            ->orderBy('name')
            ->orderBy('ems_student_id')
            ->get(['id', 'ems_student_id', 'name', 'code', 'email']);

        return view('token.set-token', compact('students'));
    }

    /**
     * Handle form submission to set tokens for a user (Web View)
     * POST /admin/token/set
     */
    public function setTokenWeb(Request $request)
    {
        $request->validate([
            'user_id' => 'required|string',
            'amount' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:60',
            'type' => 'nullable|in:grant,earn,adjust',
        ]);

        $userId = (string) $request->input('user_id');
        $amount = (int) $request->input('amount');
        $reasonCode = (string) ($request->input('reason') ?: 'manual_set');
        $type = (string) ($request->input('type') ?: 'grant');

        // Generate unique ref_id for idempotency
        $refId = (string) Str::uuid();

        // Credit tokens to user
        $result = $this->tokenService->credit(
            userId: $userId,
            amount: $amount,
            reasonCode: $reasonCode,
            refType: 'admin_set',
            refId: $refId,
            meta: [
                'source' => 'web_form',
                'admin_user_id' => auth()->id(),
                'admin_user_name' => auth()->user()->name ?? 'Unknown',
                'executed_at' => now()->toIso8601String(),
            ],
            type: $type
        );

        if ($result['created'] ?? false) {
            $wallet = $result['wallet'];
            $transaction = $result['transaction'];

            return redirect()->route('token.set-form')
                ->with('success', "Đã set {$amount} tokens cho user {$userId} thành công!")
                ->with('wallet_info', [
                    'user_id' => $wallet->user_id,
                    'balance' => $wallet->balance,
                    'lifetime_earned' => $wallet->lifetime_earned,
                    'transaction_id' => $transaction->id ?? null,
                ]);
        } else {
            return redirect()->route('token.set-form')
                ->with('warning', 'Transaction không được tạo (có thể đã tồn tại hoặc bị bỏ qua)')
                ->with('wallet_info', [
                    'user_id' => $result['wallet']->user_id,
                    'balance' => $result['wallet']->balance,
                ]);
        }
    }
}


