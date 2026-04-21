<?php

namespace App\Token\Jobs;

use App\Token\Models\WritingTask2AiLog;
use App\Token\Prompts\WritingTask2Prompt;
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
use OpenAI;
use Throwable;
use Illuminate\Support\Facades\Log;

class WritingTask2AiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $logId) {}

    public function handle(): void
    {
        /** @var WritingTask2AiLog|null $log */
        $log = WritingTask2AiLog::query()->find($this->logId);
        if (!$log) {
            return;
        }

        $systemPrompt = WritingTask2Prompt::build($log->question_text, $log->lang);

        $log->update([
            'system_prompt' => $systemPrompt,
            'prompt_version' => WritingTask2Prompt::VERSION,
            'status' => 'pending',
            'progress_status' => 'analyzing', // Đang phân tích nội dung
            'error_message' => null,
        ]);

        try {
            // Provider: 'openai' (mặc định) hoặc bất cứ giá trị khác (google/gemini) => dùng Gemini
            $provider = strtolower((string) config('ai.writing_task2_provider', 'gemini'));

            if ($provider == 'gemini') {
                Log::info('gemini 123');
                // Gemini: giữ nguyên logic chấm (prompt) nhưng đổi model
                $prompt = $systemPrompt
                    . "\n\nBelow is the IELTS Writing Task 2 question and the student's full essay. "
                    . "Your job is to evaluate the essay strictly using the four IELTS criteria and return ONLY the JSON structure defined above.\n\n"
                    . "[QUESTION]\n\n{$log->question_text}\n\n[ESSAY]\n\n{$log->essay_text}\n";

                $parts = [$prompt];
                $config = new GenerationConfig(
                    responseMimeType: ResponseMimeType::APPLICATION_JSON,
                );

                // Update progress: đang tạo nhận xét chi tiết (khi bắt đầu gọi AI để nhận response)
                $log->update([
                    'progress_status' => 'generating', // Tạo nhận xét chi tiết
                ]);

                // $result = Gemini::generativeModel(model: 'gemini-2.0-flash-001')
                //     ->withGenerationConfig($config)
                //     ->generateContent($prompt);

                $result = Gemini::generativeModel(model: 'gemini-2.0-flash-001')
                    ->withGenerationConfig($config)
                    ->generateContent($parts);
                
                $text = $result->text();
                $decoded = json_decode($text, true);

                $log->update([
                    'model' => 'gemini-2.0-flash-001',
                    'openai_response' => json_encode(is_array($decoded) ? $decoded : ['raw' => $text], JSON_UNESCAPED_UNICODE),
                    'openai_raw' => null,
                    'input_tokens' => null,
                    'output_tokens' => null,
                    'status' => 'success',
                    'progress_status' => 'completed', // Hoàn thành đánh giá
                ]);
            } else {
                // OpenAI (mặc định)
                $apiKey = getenv('API_KEY_NEW');
                $client = OpenAI::client($apiKey);
                $model = $log->model ?: 'gpt-5-mini';

                $payload = [
                    'model' => $model,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        [
                            'role' => 'user',
                            'content' => "Below is the IELTS Writing Task 2 question and the student's full essay. Your job is to evaluate the essay strictly using the four IELTS criteria and return ONLY the JSON structure defined in the system message.\n\n\n\n[QUESTION]\n\n{$log->question_text}\n\n[ESSAY]\n\n{$log->essay_text}\n",
                        ],
                    ],
                ];

                // gpt-5* models do not accept temperature in this SDK usage
                if (!str_starts_with($model, 'gpt-5')) {
                    $payload['temperature'] = 0.2;
                }

                // Update progress: đang tạo nhận xét chi tiết (khi bắt đầu gọi AI để nhận response)
                $log->update([
                    'progress_status' => 'generating', // Tạo nhận xét chi tiết
                ]);

                $response = $client->chat()->create($payload);

                $raw = method_exists($response, 'toArray') ? $response->toArray() : (is_array($response) ? $response : null);
                $usage = is_array($raw) ? ($raw['usage'] ?? null) : null;

                $content = is_array($raw) ? ($raw['choices'][0]['message']['content'] ?? '') : '';
                $decoded = json_decode($content, true);

                $log->update([
                    'model' => $model,
                    'openai_response' => json_encode(is_array($decoded) ? $decoded : ['raw' => $content], JSON_UNESCAPED_UNICODE),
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


