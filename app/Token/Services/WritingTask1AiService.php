<?php

namespace App\Token\Services;

use App\Models\IeltsTask1PromptBuilder;
use OpenAI;
use Gemini\Laravel\Facades\Gemini;
use Gemini\Types\Blob;
use Gemini\Enums\MimeType;

class WritingTask1AiService
{
    

    /**
     * Grade IELTS Writing Task 1.
     *
     * @return array{decoded: array, raw: array|null, content: string}
     */
    public function grade(
        string $essay,
        ?string $question = null,
        string $lang = 'en',
        ?string $imageBase64 = null,
        string $model = 'gpt-5'
    ): array {
        $lang = in_array($lang, ['en', 'vi'], true) ? $lang : 'en';

        $prompt = IeltsTask1PromptBuilder::build(
            essay: $essay,
            question: $question,
            lang: $lang
        );
        $open_ai_key = env('API_KEY_NEW');
        $client = OpenAI::client($open_ai_key);
        $response = $client->chat()->create([
            'model' => $model,
            'messages' => $this->buildMessages($prompt, $imageBase64),
            'response_format' => ['type' => 'json_object'],
        ]);

        $content = $response->choices[0]->message->content ?? '{}';
        $decoded = json_decode($content, true);

        $raw = null;
        if (method_exists($response, 'toArray')) {
            $raw = $response->toArray();
        }

        return [
            'decoded' => is_array($decoded) ? $decoded : ['raw' => $content],
            'raw' => $raw,
            'content' => $content,
        ];
    }

    private function buildMessages(string $prompt, ?string $imageBase64): array
    {
        if (!$imageBase64) {
            return [['role' => 'system', 'content' => $prompt]];
        }

        return [[
            'role' => 'system',
            'content' => [
                ['type' => 'text', 'text' => $prompt],
                [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => 'data:image/png;base64,' . $imageBase64,
                    ],
                ],
            ],
        ]];
    }
}


