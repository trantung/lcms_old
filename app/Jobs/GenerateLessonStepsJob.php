<?php

namespace App\Jobs;

use App\Models\LessonStep;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use OpenAI;

class GenerateLessonStepsJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $courseId;
    public $courseTitle;
    public $sectionId;
    public $sectionTitle;
    public $sectionOrder;
    public $lessonId;
    public $lessonTitle;
    public $minSteps;
    public $maxSteps;

    /**
     * Create a new job instance.
     */
    public function __construct($courseId, $courseTitle, $sectionId, $sectionTitle, $sectionOrder, $lessonId, $lessonTitle, $minSteps = 3, $maxSteps = 6)
    {
        $this->courseId = $courseId;
        $this->courseTitle = $courseTitle;
        $this->sectionId = $sectionId;
        $this->sectionTitle = $sectionTitle;
        $this->sectionOrder = $sectionOrder;
        $this->lessonId = $lessonId;
        $this->lessonTitle = $lessonTitle;
        $this->minSteps = $minSteps;
        $this->maxSteps = $maxSteps;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Find or create lesson step record
            $lessonStep = LessonStep::findOrCreateForLesson(
                $this->courseId,
                $this->courseTitle,
                $this->sectionId,
                $this->sectionTitle,
                $this->sectionOrder,
                $this->lessonId,
                $this->lessonTitle
            );

            // Update status to processing
            $jobId = method_exists($this->job, 'getJobId') ? $this->job->getJobId() : null;
            $lessonStep->update([
                'status' => 'processing',
                'job_id' => $jobId
            ]);

            // Build prompt
            $prompt = $this->buildLessonStepsPrompt(
                $this->courseTitle,
                $this->sectionTitle,
                $this->lessonTitle,
                $this->minSteps,
                $this->maxSteps
            );

            // Initialize OpenAI client
            $yourApiKey = getenv('API_KEY_NEW');
            if (empty($yourApiKey)) {
                throw new \Exception('OpenAI API key is not configured');
            }

            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';

            // Call OpenAI API
            $response = $client->chat()->create([
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 4000
            ]);

            // Extract response content
            if (!isset($response->choices[0]->message->content)) {
                throw new \Exception('Failed to generate steps from OpenAI');
            }

            $rawContent = trim($response->choices[0]->message->content);
            
            // Save raw OpenAI response before processing
            $lessonStep->update([
                'openai_response' => $rawContent
            ]);

            // Try to extract JSON from response (in case there's extra text)
            // Remove markdown code blocks if present
            $content = preg_replace('/```json\s*/', '', $rawContent);
            $content = preg_replace('/```\s*/', '', $content);
            $content = trim($content);

            // Parse JSON
            $stepsData = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Failed to parse OpenAI response as JSON: ' . json_last_error_msg());
            }

            // Validate structure
            $steps = [];
            if (!empty($stepsData['steps']) && is_array($stepsData['steps'])) {
                $steps = $stepsData['steps'];
            }

            // Update lesson step with results
            $lessonStep->update([
                'steps' => $steps,
                'status' => 'completed',
                'error_message' => null
            ]);

            Log::info("Successfully generated steps for lesson: {$this->lessonTitle} (ID: {$this->lessonId})");

        } catch (\Exception $e) {
            Log::error('Error generating lesson steps in job: ' . $e->getMessage());
            
            // Update lesson step with error
            if (isset($lessonStep)) {
                $lessonStep->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage()
                ]);
            }
            
            throw $e;
        }
    }

    /**
     * Build prompt for generating lesson steps
     */
    private function buildLessonStepsPrompt(
        string $courseTitle,
        string $sectionTitle,
        string $lessonTitle,
        int $minSteps = 3,
        int $maxSteps = 6
    ): string {
        return <<<PROMPT
You are an IELTS Writing instructor and an instructional designer.

Course:
{$courseTitle}

Section:
{$sectionTitle}

Lesson:
{$lessonTitle}

Your task:

Generate step-by-step instructional content for the lesson above.

Content rules (VERY IMPORTANT):

- Each step has a "title" and a "content"

- The "content" field MUST be plain text with optional inline semantic tags

- Allowed inline tags:
  [bold]...[/bold]
  [highlight]...[/highlight]
  [warning]...[/warning]
  [note]...[/note]
  [example]...[/example]

Inline tag rules:

- Use [highlight] ONLY for the most important idea (max 1 per step)

- Use [bold] for key terms

- Use [warning] for common mistakes

- Do NOT use HTML

- Do NOT use Markdown

- Do NOT invent new tags

- Tags MUST be properly opened and closed

Pedagogical constraints:

- This lesson is for understanding only

- Do NOT ask learners to write a full essay

- Do NOT provide full model essays

- Each step must focus on ONE clear idea

- Language suitable for IELTS Writing Task 2 (band 6.5–7.5)

Output requirements:

- Return ONLY valid JSON

- Output must be a JSON object with a "steps" array property

- The JSON object must have the following exact structure:

{
  "steps": [
    {
      "step_order": 1,
      "title": "string",
      "content": "string"
    }
  ]
}

- Each array item in "steps" represents ONE step

- Each step MUST include:
  - "step_order": number (starting from 1)
  - "title": string
  - "content": string (with inline tags as defined above)

- Number of steps: random between {$minSteps} and {$maxSteps}

- Do NOT include any text outside the JSON

Generate the steps now.
PROMPT;
    }
}
