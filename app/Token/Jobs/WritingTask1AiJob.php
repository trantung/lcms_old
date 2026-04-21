<?php

namespace App\Token\Jobs;

use App\Models\IeltsTask1PromptBuilder;
use App\Token\Models\WritingTask1AiLog;
use App\Token\Services\WritingTask1AiService;
use Gemini\Laravel\Facades\Gemini;
use Gemini\Data\Blob;
use Gemini\Data\GenerationConfig;
use Gemini\Data\Schema; // Class mới cần dùng
use Gemini\Enums\MimeType;
use Gemini\Enums\ResponseMimeType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class WritingTask1AiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $logId) {}

    public function handle(): void
    {
        /** @var WritingTask1AiLog|null $log */
        $log = WritingTask1AiLog::query()->find($this->logId);
        if (!$log) {
            return;
        }

        // Build system prompt (store for reproducibility)
        $systemPrompt = IeltsTask1PromptBuilder::build(
            essay: $log->essay_text,
            question: $log->question_text,
            lang: $log->lang
        );

        $imageBase64 = null;
        if ($log->task_image_path && Storage::exists($log->task_image_path)) {
            $imageBase64 = base64_encode(Storage::get($log->task_image_path));
        }

        $log->update([
            'system_prompt' => $systemPrompt,
            'status' => 'pending',
            'progress_status' => 'analyzing', // Đang phân tích nội dung
            'error_message' => null,
        ]);

        try {
            // Provider: 'openai' (mặc định) hoặc bất cứ giá trị khác (google/gemini) => dùng Gemini
            $provider = strtolower((string) config('ai.writing_task1_provider', 'openai'));

            if ($provider !== 'openai') {
                // Use Gemini, but keep the same prompt as existing Task 1 (IeltsTask1PromptBuilder)
                $essay = $log->essay_text;
                $taskPrompt = $log->question_text;

                $prompt = IeltsTask1PromptBuilder::build(
                    essay: $essay,
                    question: $taskPrompt,
                    lang: $log->lang
                );

                $parts = [$prompt];
                if ($imageBase64) {
                    $parts[] = new Blob(
                        mimeType: MimeType::IMAGE_PNG,
                        data: $imageBase64
                    );
                }

                $config = new GenerationConfig(
                    responseMimeType: ResponseMimeType::APPLICATION_JSON,
                );

                // Update progress: đang tạo nhận xét chi tiết (khi bắt đầu gọi AI để nhận response)
                $log->update([
                    'progress_status' => 'generating', // Tạo nhận xét chi tiết
                ]);

                $result = Gemini::generativeModel(model: 'gemini-2.0-flash-001')
                    ->withGenerationConfig($config)
                    ->generateContent($parts);

                $text = $result->text();
                $decoded = json_decode($text, true);

                $log->update([
                    'openai_response' => json_encode(is_array($decoded) ? $decoded : ['raw' => $text], JSON_UNESCAPED_UNICODE),
                    'openai_raw' => null, // optional: could map Gemini raw structure here
                    'input_tokens' => null,
                    'output_tokens' => null,
                    'status' => 'success',
                    'progress_status' => 'completed', // Hoàn thành đánh giá
                ]);
            } else {
                // Default: OpenAI (existing behavior)
                $service = new WritingTask1AiService();

                // Update progress: đang tạo nhận xét chi tiết (khi bắt đầu gọi AI để nhận response)
                $log->update([
                    'progress_status' => 'generating', // Tạo nhận xét chi tiết
                ]);

                $result = $service->grade(
                    essay: $log->essay_text,
                    question: $log->question_text,
                    lang: $log->lang,
                    imageBase64: $imageBase64,
                    model: $log->model ?: 'gpt-5-mini'
                );

                $raw = $result['raw'] ?? null;
                $usage = is_array($raw) ? ($raw['usage'] ?? null) : null;

                // Persist the JSON + raw + token usage
                $log->update([
                    'openai_response' => json_encode(($result['decoded'] ?? $result), JSON_UNESCAPED_UNICODE),
                    'openai_raw' => $raw,
                    'input_tokens' => is_array($usage) ? ($usage['prompt_tokens'] ?? null) : null,
                    'output_tokens' => is_array($usage) ? ($usage['completion_tokens'] ?? null) : null,
                    'status' => 'success',
                    'progress_status' => 'completed', // Hoàn thành đánh giá
                ]);
            }
        } catch (Throwable $e) {
            $log->update([
                'status' => 'error',
                'progress_status' => 'error',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}


