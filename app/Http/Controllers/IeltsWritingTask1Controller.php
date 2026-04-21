<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use OpenAI;
use App\Models\IeltsTask1PromptBuilder;
use Illuminate\Support\Facades\Log;

class IeltsWritingTask1Controller extends Controller
{
    public function grade(Request $request)
    {
        $request->validate([
            'essay' => 'required|string',
            'task_image' => 'nullable|image',
            'question' => 'nullable|string',
            'lang' => 'in:en,vi'
        ]);

        $imageBase64 = null;

        if ($request->hasFile('task_image')) {
            $imageBase64 = base64_encode(
                file_get_contents($request->file('task_image')->getRealPath())
            );
        }

        $prompt = IeltsTask1PromptBuilder::build(
            essay: $request->essay,
            question: $request->question,
            lang: $request->lang ?? 'en'
        );

        $response = OpenAI::chat()->create([
            'model' => 'gpt-5-mini',
            'messages' => $this->buildMessages($prompt, $imageBase64),
            'response_format' => ['type' => 'json_object']
        ]);

        return response()->json(
            json_decode($response->choices[0]->message->content, true)
        );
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
                        'url' => 'data:image/png;base64,' . $imageBase64
                    ]
                ]
            ]
        ]];
    }
}
