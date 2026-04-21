<?php

namespace App\Token\Http\Controllers;

use App\Http\Controllers\BaseApiController;
use App\Token\Jobs\WritingTask2AiJob;
use App\Token\Models\WritingTask2AiLog;
use App\Token\Services\TokenService;
use App\Token\Services\TokenRuleResolver;
use App\Token\Services\WritingTask2AiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class WritingTask2AiController extends BaseApiController
{
    public function __construct(
        private readonly WritingTask2AiService $service = new WritingTask2AiService(),
    ) {}

    /**
     * POST /api/token/writing/task2/evaluate
     * Body:
     * {
     *   "user_id": "EMS_ID (optional)",
     *   "lang": "en|vi (optional, default en)",
     *   "question_text": "...",
     *   "essay_text": "...",
     *   "model": "optional"
     * }
     */
    public function evaluate(Request $request)
    {
        $data = $this->getDataFromRequest($request);

        $questionText = (string) ($data['question_text'] ?? '');
        $essayText = (string) ($data['essay_text'] ?? '');
        $lang = (string) ($data['lang'] ?? 'en');
        $userId = isset($data['user_id']) ? (string) $data['user_id'] : null;
        $model = isset($data['model']) ? (string) $data['model'] : null;

        if ($questionText === '' || $essayText === '') {
            return $this->responseError(400, 'question_text and essay_text are required');
        }

        try {
            $result = $this->service->evaluate(
                questionText: $questionText,
                essayText: $essayText,
                lang: $lang,
                userId: $userId,
                model: $model
            );

            return $this->responseSuccess(200, [
                'log_id' => $result['log']->id,
                'model' => $result['log']->model,
                'prompt_version' => $result['log']->prompt_version,
                'openai_response' => $result['content'],
            ]);
        } catch (Throwable $e) {
            return $this->responseError(500, $e->getMessage());
        }
    }

    /**
     * Async submit (charge tokens, create log pending, dispatch job)
     *
     * POST /api/token/writing/task2/submit
     * Body (JSON):
     * {
     *   "user_id": "EMS_ID (required)",
     *   "request_id": "UUID (optional)",
     *   "lang": "en|vi (optional, default en)",
     *   "question_text": "...",
     *   "essay_text": "...",
     *   "model": "optional"
     * }
     */
    public function submit(Request $request)
    {
        $data = $this->getDataFromRequest($request);

        $userId = (string) ($data['user_id'] ?? '');
        $requestId = (string) (($data['request_id'] ?? '') ?: (string) Str::uuid());
        $questionText = (string) ($data['question_text'] ?? '');
        $essayText = (string) ($data['essay_text'] ?? '');
        $lang = (string) ($data['lang'] ?? 'en');
        $model = isset($data['model']) ? (string) $data['model'] : null;

        if ($userId === '' || $questionText === '' || $essayText === '') {
            return $this->responseError(400, 'user_id, question_text and essay_text are required');
        }

        // Charge token BEFORE creating log/job
        $tokenService = new TokenService();
        $tokenService->ensureWallet($userId);

        $ruleResolver = new TokenRuleResolver();
        $cost = $ruleResolver->getAmount('writing_task2');

        $charge = $tokenService->debit(
            userId: $userId,
            cost: $cost,
            reasonCode: 'writing_task2',
            refType: 'wt2_submit',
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

        // Idempotency: if FE retries with same request_id, reuse existing log
        $existingLog = WritingTask2AiLog::query()->where('request_id', $requestId)->first();
        if ($existingLog) {
            return $this->responseSuccess(200, [
                'allowed' => true,
                'log_id' => $existingLog->id,
                'request_id' => $requestId,
                'status' => $existingLog->status,
                'progress_status' => $existingLog->progress_status ?? 'submitted',
                'wallet' => [
                    'user_id' => $charge['wallet']->user_id,
                    'balance' => $charge['wallet']->balance,
                ],
                'transaction' => $charge['transaction'] ?? null,
            ]);
        }

        $log = WritingTask2AiLog::query()->create([
            'request_id' => $requestId,
            'user_id' => $userId,
            'lang' => $lang,
            'question_text' => $questionText,
            'essay_text' => $essayText,
            // Chọn model theo provider, chỉ dùng model FE gửi khi provider=openai
            'model' => config('ai.writing_task2_provider', 'openai') === 'openai'
                ? $model
                : 'gemini-2.0-flash',
            'status' => 'pending',
            'progress_status' => 'submitted', // Đã nhận bài viết
            'prompt_version' => 'v1',
        ]);

        WritingTask2AiJob::dispatch($log->id);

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
     * GET /api/token/writing/task2/result?log_id=123
     */
    public function result(Request $request)
    {
        $logId = (int) $request->query('log_id', 0);
        if ($logId <= 0) {
            return $this->responseError(400, 'log_id is required');
        }

        $log = WritingTask2AiLog::query()->find($logId);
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
     * POST /api/token/writing/task2/histories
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
    public function histories(Request $request)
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

        $paginator = WritingTask2AiLog::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate(
                perPage: $perPage,
                columns: ['id', 'question_text', 'essay_text', 'openai_response', 'lang', 'created_at'],
                pageName: 'page',
                page: $page
            );

        $items = collect($paginator->items())->map(function (WritingTask2AiLog $log) {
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
}


