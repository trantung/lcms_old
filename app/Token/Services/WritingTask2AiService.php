<?php

namespace App\Token\Services;

use App\Token\Models\WritingTask2AiLog;
use App\Token\Prompts\WritingTask2Prompt;
use OpenAI;
use Throwable;

class WritingTask2AiService
{
    /**
     * Evaluate IELTS Writing Task 2 essay and persist request/response to DB.
     *
     * @return array{log: WritingTask2AiLog, content: string, raw: array|null}
     */
    public function evaluate(
        string $questionText,
        string $essayText,
        string $lang = 'en',
        ?string $userId = null,
        ?string $model = null
    ): array {
        $lang = in_array($lang, ['en', 'vi'], true) ? $lang : 'en';
        $model ??= (string) (getenv('OPENAI_API_MODEL') ?: 'gpt-4o-mini');

        $systemPrompt = WritingTask2Prompt::build($questionText, $lang);

        $log = WritingTask2AiLog::query()->create([
            'user_id' => $userId,
            'lang' => $lang,
            'question_text' => $questionText,
            'essay_text' => $essayText,
            'model' => $model,
            'prompt_version' => WritingTask2Prompt::VERSION,
            'system_prompt' => $systemPrompt,
            'status' => 'success',
        ]);

        try {
            $apiKey = getenv('OPENAI_API_KEY');
            $client = OpenAI::client($apiKey);

            $chat = $client->chat()->create([
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    [
                        'role' => 'user',
                        'content' => "IELTS Writing Task 2 prompt:\n{$questionText}\n\nStudent essay:\n{$essayText}",
                    ],
                ],
                'temperature' => 0.2,
            ]);

            $content = $chat['choices'][0]['message']['content'] ?? '';
            $usage = $chat['usage'] ?? null;

            $log->update([
                'openai_response' => $content,
                'openai_raw' => $chat,
                'input_tokens' => is_array($usage) ? ($usage['prompt_tokens'] ?? null) : null,
                'output_tokens' => is_array($usage) ? ($usage['completion_tokens'] ?? null) : null,
                'status' => 'success',
            ]);

            return [
                'log' => $log->fresh(),
                'content' => $content,
                'raw' => $chat,
            ];
        } catch (Throwable $e) {
            $log->update([
                'status' => 'error',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}


