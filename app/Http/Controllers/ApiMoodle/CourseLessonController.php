<?php

namespace App\Http\Controllers\ApiMoodle;

use Illuminate\Http\Request;
use App\Http\Controllers\BaseApiController;
use Illuminate\Support\Facades\Log;
use App\Jobs\GenerateLessonStepsJob;
use App\Models\LessonStep;
use OpenAI;

class CourseLessonController extends BaseApiController
{
    /**
     * Generate lessons for a course using OpenAI
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateCourseLessons(Request $request)
    {
        try {
            $jsonData = $this->getDataFromRequest($request);
            
            // Validate required fields
            if (empty($jsonData['course']) || !is_array($jsonData['course'])) {
                return $this->responseError(400, 'Course data is required');
            }
            
            $course = $jsonData['course'];
            
            if (empty($course['title'])) {
                return $this->responseError(400, 'Course title is required');
            }
            
            if (empty($course['sections']) || !is_array($course['sections'])) {
                return $this->responseError(400, 'Course sections are required');
            }
            
            // Extract course data
            $courseTitle = $course['title'];
            $courseId = $course['id'] ?? null;
            
            // Build sections data with lessons for prompt
            $sectionsData = [];
            foreach ($course['sections'] as $section) {
                $sectionData = [
                    'id' => $section['id'] ?? null,
                    'order' => $section['order'] ?? null,
                    'title' => $section['title'],
                    'lessons' => []
                ];
                
                if (!empty($section['lessons']) && is_array($section['lessons'])) {
                    foreach ($section['lessons'] as $lesson) {
                        $sectionData['lessons'][] = [
                            'id' => $lesson['id'] ?? null,
                            'title' => $lesson['title'] ?? ''
                        ];
                    }
                }
                
                $sectionsData[] = $sectionData;
            }
            
            // Build prompt text with sections and their lessons
            $sectionsText = '';
            foreach ($sectionsData as $section) {
                $sectionsText .= "\nSection: {$section['title']}\n";
                if (!empty($section['lessons'])) {
                    $sectionsText .= "Lessons in this section:\n";
                    foreach ($section['lessons'] as $lesson) {
                        $sectionsText .= "- {$lesson['title']}\n";
                    }
                }
            }
            
            // Build prompt
            $prompt = <<<PROMPT
You are an IELTS Writing instructor and an instructional designer.

Course:
{$courseTitle}

The course contains the following sections with their lessons:
{$sectionsText}

Your task:

For EACH lesson listed above, generate instructional content that matches the lesson title and the pedagogical purpose of its section.

Pedagogical constraints:

- This lesson is for reading and understanding only

- Do NOT ask learners to write a full essay

- Do NOT provide full model essays

- Each lesson must focus on ONE clear idea as indicated by its title

- Lessons should gradually build understanding within each section

- Use clear, instructional language (not conversational)

Output requirements:

- Return ONLY valid JSON

- Output must be a JSON object with a "sections" array property

- The JSON object must have the following exact structure:

{
  "sections": [
    {
      "section_title": "string",
      "lessons": [
        {
          "title": "string",
          "content": "string"
        }
      ]
    }
  ]
}

Rules for lesson content generation:

- Generate content for ALL lessons listed above, in the exact same order as provided

- Each lesson MUST include:
  - "title": use the EXACT title from the input (do not change it)
  - "content": 1–2 short explanatory paragraphs that explain the lesson topic

- The number of lessons per section must match exactly with the input

- Lesson titles must match EXACTLY with the input titles

- Ensure all lessons are directly relevant to their lesson title and section topic

- Do NOT include any explanations outside the JSON

Generate the lesson content now.
PROMPT;
            
            // Initialize OpenAI client
            $yourApiKey = getenv('API_KEY_NEW');
            if (empty($yourApiKey)) {
                return $this->responseError(500, 'OpenAI API key is not configured');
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
                return $this->responseError(500, 'Failed to generate lessons from OpenAI');
            }
            
            $content = trim($response->choices[0]->message->content);
            
            // Try to extract JSON from response (in case there's extra text)
            // Remove markdown code blocks if present
            $content = preg_replace('/```json\s*/', '', $content);
            $content = preg_replace('/```\s*/', '', $content);
            $content = trim($content);
            
            // Parse JSON
            $lessonsData = json_decode($content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Failed to parse OpenAI response as JSON: ' . json_last_error_msg());
                Log::error('Response content: ' . $content);
                return $this->responseError(500, 'Failed to parse lessons data. Response: ' . substr($content, 0, 200));
            }
            
            // Validate structure
            if (empty($lessonsData['sections']) || !is_array($lessonsData['sections'])) {
                return $this->responseError(500, 'Invalid lessons structure returned from OpenAI');
            }
            
            // Merge OpenAI response with input data to preserve id, order
            $result = [
                'course' => [
                    'id' => $courseId,
                    'title' => $courseTitle
                ],
                'sections' => []
            ];
            
            foreach ($course['sections'] as $inputSection) {
                $sectionId = $inputSection['id'] ?? null;
                $sectionOrder = $inputSection['order'] ?? null;
                $sectionTitle = $inputSection['title'];
                
                // Find matching section in OpenAI response
                $aiSection = null;
                foreach ($lessonsData['sections'] as $aiSec) {
                    if ($aiSec['section_title'] === $sectionTitle) {
                        $aiSection = $aiSec;
                        break;
                    }
                }
                
                $sectionResult = [
                    'id' => $sectionId,
                    'order' => $sectionOrder,
                    'title' => $sectionTitle,
                    'lessons' => []
                ];
                
                // Merge lessons from input with content from OpenAI
                if (!empty($inputSection['lessons']) && is_array($inputSection['lessons'])) {
                    foreach ($inputSection['lessons'] as $inputLesson) {
                        $lessonId = $inputLesson['id'] ?? null;
                        $lessonTitle = $inputLesson['title'] ?? '';
                        
                        // Find matching lesson in OpenAI response
                        $lessonContent = '';
                        if ($aiSection && !empty($aiSection['lessons'])) {
                            foreach ($aiSection['lessons'] as $aiLesson) {
                                if ($aiLesson['title'] === $lessonTitle) {
                                    $lessonContent = $aiLesson['content'] ?? '';
                                    break;
                                }
                            }
                        }
                        
                        $sectionResult['lessons'][] = [
                            'id' => $lessonId,
                            'title' => $lessonTitle,
                            'content' => $lessonContent
                        ];
                    }
                }
                
                $result['sections'][] = $sectionResult;
            }
            
            return $this->responseSuccess(200, $result);
            
        } catch (\Exception $e) {
            Log::error('Error generating course lessons: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return $this->responseError(500, 'Error generating lessons: ' . $e->getMessage());
        }
    }

    /**
     * Build prompt for generating lesson steps
     * 
     * @param string $courseTitle
     * @param string $sectionTitle
     * @param string $lessonTitle
     * @param int $minSteps
     * @param int $maxSteps
     * @return string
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

    /**
     * Generate lesson steps for a specific lesson using OpenAI
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateLessonSteps(Request $request)
    {
        try {
            $jsonData = $this->getDataFromRequest($request);
            
            // Validate required fields
            if (empty($jsonData['course']) || !is_array($jsonData['course'])) {
                return $this->responseError(400, 'Course data is required');
            }
            
            $course = $jsonData['course'];
            
            if (empty($course['title'])) {
                return $this->responseError(400, 'Course title is required');
            }
            
            if (empty($course['sections']) || !is_array($course['sections'])) {
                return $this->responseError(400, 'Course sections are required');
            }
            
            // Extract course data
            $courseTitle = $course['title'];
            $originalCourseId = $course['id'] ?? null;
            
            if (empty($originalCourseId)) {
                return $this->responseError(400, 'Course ID is required');
            }
            
            // Check if course_id already exists and generate new one if needed
            $courseId = $originalCourseId;
            $counter = 1;
            
            while (LessonStep::where('course_id', $courseId)->exists()) {
                $courseId = $originalCourseId . '-' . $counter;
                $counter++;
            }
            
            // If course_id was changed, log it
            if ($courseId !== $originalCourseId) {
                Log::info("Course ID '{$originalCourseId}' already exists. Using new course ID: '{$courseId}'");
            }
            
            // Get min/max steps from request or use defaults
            $minSteps = $jsonData['min_steps'] ?? 3;
            $maxSteps = $jsonData['max_steps'] ?? 6;
            
            // Dispatch jobs for each lesson
            $totalLessons = 0;
            $dispatchedJobs = [];
            
            foreach ($course['sections'] as $section) {
                $sectionId = $section['id'] ?? null;
                $sectionOrder = $section['order'] ?? null;
                $sectionTitle = $section['title'];
                
                if (!empty($section['lessons']) && is_array($section['lessons'])) {
                    foreach ($section['lessons'] as $lesson) {
                        $lessonId = $lesson['id'] ?? null;
                        $lessonTitle = $lesson['title'] ?? '';
                        
                        if (empty($lessonTitle)) {
                            continue;
                        }
                        
                        // Dispatch job for this lesson
                        GenerateLessonStepsJob::dispatch(
                            $courseId,
                            $courseTitle,
                            $sectionId,
                            $sectionTitle,
                            $sectionOrder,
                            $lessonId,
                            $lessonTitle,
                            $minSteps,
                            $maxSteps
                        );
                        
                        $dispatchedJobs[] = [
                            'lesson_id' => $lessonId,
                            'lesson_title' => $lessonTitle
                        ];
                        
                        $totalLessons++;
                    }
                }
            }
            
            $responseData = [
                'message' => "Dispatched {$totalLessons} job(s) to generate lesson steps",
                'course_id' => $courseId,
                'total_lessons' => $totalLessons,
                'jobs' => $dispatchedJobs
            ];
            
            // Add warning if course_id was changed
            if ($courseId !== $originalCourseId) {
                $responseData['warning'] = "Original course ID '{$originalCourseId}' already exists. Using new course ID: '{$courseId}'";
                $responseData['original_course_id'] = $originalCourseId;
            }
            
            return $this->responseSuccess(200, $responseData);
            
        } catch (\Exception $e) {
            Log::error('Error generating lesson steps: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return $this->responseError(500, 'Error generating lesson steps: ' . $e->getMessage());
        }
    }

    /**
     * Get lesson steps from database
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLessonSteps(Request $request)
    {
        try {
            $jsonData = $this->getDataFromRequest($request);
            
            // Validate required fields
            if (empty($jsonData['course_id'])) {
                return $this->responseError(400, 'Course ID is required');
            }
            
            $courseId = $jsonData['course_id'];
            
            // Get lesson steps from database
            $lessonSteps = LessonStep::where('course_id', $courseId)
                ->orderBy('section_order')
                ->orderBy('lesson_id')
                ->get();
            
            // Group by sections
            $result = [
                'course_id' => $courseId,
                'sections' => []
            ];
            
            $currentSection = null;
            $sectionIndex = -1;
            
            foreach ($lessonSteps as $lessonStep) {
                // New section
                if ($currentSection === null || $currentSection['id'] !== $lessonStep->section_id) {
                    $sectionIndex++;
                    $result['sections'][] = [
                        'id' => $lessonStep->section_id,
                        'order' => $lessonStep->section_order,
                        'title' => $lessonStep->section_title,
                        'lessons' => []
                    ];
                    $currentSection = &$result['sections'][$sectionIndex];
                }
                
                // Add lesson
                $currentSection['lessons'][] = [
                    'id' => $lessonStep->lesson_id,
                    'title' => $lessonStep->lesson_title,
                    'steps' => $lessonStep->steps ?? [],
                    'status' => $lessonStep->status,
                    'error_message' => $lessonStep->error_message
                ];
            }
            
            return $this->responseSuccess(200, $result);
            
        } catch (\Exception $e) {
            Log::error('Error getting lesson steps: ' . $e->getMessage());
            return $this->responseError(500, 'Error getting lesson steps: ' . $e->getMessage());
        }
    }
}

