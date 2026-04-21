<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\ImportQuestion;
use \OpenAI;

class ReRenderQuestionJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $timeout = 300; // 5 minutes per question

    protected $questionId;

    /**
     * Create a new job instance.
     */
    public function __construct($questionId)
    {
        $this->questionId = $questionId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("ReRenderQuestionJob started for ImportQuestion ID: {$this->questionId}");
        
        try {
            $question = ImportQuestion::find($this->questionId);
            
            if (!$question || $question->ems_question_id <= 0) {
                Log::error("ReRenderQuestionJob: Invalid question ID {$this->questionId}");
                return;
            }

            // Parse data_import
            $dataImport = json_decode($question->data_import, true);
            if (!$dataImport || !isset($dataImport['description'])) {
                Log::error("ReRenderQuestionJob: Invalid data_import for question ID {$this->questionId}");
                return;
            }

            // Extract folder name from description
            $description = $dataImport['description'];
            if (!preg_match('/Question extracted from:\s*([^\/]+)\/([^<]+)/', $description, $matches)) {
                Log::error("ReRenderQuestionJob: Cannot extract folder name from description for question ID {$this->questionId}");
                return;
            }

            $folderName = trim($matches[1]);
            $fileName = trim($matches[2]);

            Log::info("ReRenderQuestionJob: Processing question ID {$this->questionId}, EMS ID {$question->ems_question_id}, Folder: {$folderName}, File: {$fileName}");

            // Determine question type based on folder name
            $isGrammar = stripos($folderName, 'Grammar') !== false;
            $isIELTS = stripos($folderName, 'IELTS-Academic-Reading-sec18') !== false;

            if (!$isGrammar && !$isIELTS) {
                Log::warning("ReRenderQuestionJob: Unknown question type for folder {$folderName}, skipping");
                return;
            }

            // Check if image file exists
            $disk = Storage::disk('local');
            $folder = 'image_render/' . $folderName;
            $imagePath = $folder . '/' . $fileName;

            if (!$disk->exists($imagePath)) {
                Log::error("ReRenderQuestionJob: Image file does not exist: {$imagePath}");
                return;
            }

            // Read and encode image
            $absolutePath = storage_path('app/' . $imagePath);
            $imageContent = file_get_contents($absolutePath);
            if ($imageContent === false) {
                Log::error("ReRenderQuestionJob: Failed to read image file: {$absolutePath}");
                return;
            }

            $imageData = base64_encode($imageContent);
            $mimeType = mime_content_type($absolutePath) ?: 'image/png';

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = 'gpt-4o';

            // Create prompt based on question type
            if ($isGrammar) {
                $prompt = $this->createPromptSingleChoiceNoTranslate();
            } else {
                $prompt = $this->createPromptShortAnswerNoTranslate();
            }

            // Call OpenAI Vision API
            Log::info("ReRenderQuestionJob: Calling OpenAI API for question ID {$this->questionId}");
            $response = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    [
                        "role" => "system", 
                        "content" => "You are a professional teacher analyzing question images. IMPORTANT: Extract the text EXACTLY as it appears in the image without any translation. Keep the original language. Always respond with valid JSON only."
                    ],
                    [
                        "role" => "user",
                        "content" => [
                            [
                                "type" => "text",
                                "text" => $prompt
                            ],
                            [
                                "type" => "image_url",
                                "image_url" => [
                                    "url" => "data:{$mimeType};base64,{$imageData}"
                                ]
                            ]
                        ]
                    ]
                ],
                'temperature' => 0.3,
                'max_tokens' => 2000,
                'response_format' => ['type' => 'json_object'],
            ]);

            $responseContent = $response->choices[0]->message->content;
            $questionData = json_decode($responseContent, true);

            if (!$questionData) {
                Log::error("ReRenderQuestionJob: Invalid JSON response for question ID {$this->questionId}");
                return;
            }

            // Update data_import based on question type
            if ($isGrammar) {
                // Validate single choice response
                if (!isset($questionData['question']) || !isset($questionData['options']) || !isset($questionData['correct_answer'])) {
                    Log::error("ReRenderQuestionJob: Invalid single choice response for question ID {$this->questionId}");
                    return;
                }

                // Update content and solution
                $dataImport['content'] = "<p>" . trim($questionData['question']) . "</p>";
                $dataImport['solution'] = "<p>" . (isset($questionData['explanation']) ? trim($questionData['explanation']) : '') . "</p>";

                // Update listSelectOption
                $listSelectOption = [];
                $correctAnswer = trim($questionData['correct_answer']);
                foreach ($questionData['options'] as $option) {
                    $optionText = trim($option);
                    $isTrue = (strtolower($optionText) === strtolower($correctAnswer)) || 
                              (stripos($optionText, $correctAnswer) !== false) ||
                              (stripos($correctAnswer, $optionText) !== false);
                    
                    $listSelectOption[] = [
                        "answerContent" => "<p>" . $optionText . "</p>",
                        "answerImage" => "",
                        "answerAudio" => null,
                        "answerVideo" => null,
                        "isTrue" => $isTrue,
                        "idCheck" => null
                    ];
                }
                $dataImport['listSelectOption'] = $listSelectOption;

            } else { // IELTS - Short Answer
                // Validate short answer response
                if (!isset($questionData['question']) || !isset($questionData['correct_answer'])) {
                    Log::error("ReRenderQuestionJob: Invalid short answer response for question ID {$this->questionId}");
                    return;
                }

                // Update content and solution
                $question_text = trim($questionData['question']);
                // Ensure blank format
                if (strpos($question_text, '___') === false) {
                    $correctAnswer = trim($questionData['correct_answer']);
                    $question_text = str_ireplace($correctAnswer, ' ___ ', $question_text);
                }
                $question_text = preg_replace('/\s*___+\s*/', ' ___ ', $question_text);

                // Build content: passage + question
                $contentParts = [];
                
                // Add passage if present
                if (isset($questionData['passage']) && !empty(trim($questionData['passage']))) {
                    $passage = trim($questionData['passage']);
                    $contentParts[] = "<p>" . $passage . "</p>";
                    Log::info("ReRenderQuestionJob: Extracted passage with length: " . strlen($passage));
                }
                
                // Add question
                $contentParts[] = "<p>" . $question_text . "</p>";
                
                $dataImport['content'] = implode("\n", $contentParts);
                $dataImport['solution'] = "<p>" . (isset($questionData['explanation']) ? trim($questionData['explanation']) : '') . "</p>";

                // Update listShortAnswer
                $correctAnswer = trim($questionData['correct_answer']);
                $listKeyword = [$correctAnswer];
                if (strtolower($correctAnswer) !== $correctAnswer) {
                    $listKeyword[] = strtolower($correctAnswer);
                }
                $listKeyword = array_values(array_unique(array_filter($listKeyword)));

                $dataImport['listShortAnswer'] = [
                    "listKeyword" => $listKeyword,
                    "isCapital" => false,
                    "isExact" => false
                ];
            }

            // Update ImportQuestion record with new data
            $question->update([
                'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                'openai_response' => $responseContent
            ]);

            Log::info("ReRenderQuestionJob: Updated ImportQuestion ID {$this->questionId}");

            // Update question in EMS
            $updateSuccess = $this->updateQuestionInEms($question->ems_question_id, $dataImport);

            if ($updateSuccess) {
                // Update status = 3 (success)
                $question->update(['status' => 3]);
                Log::info("ReRenderQuestionJob: Successfully updated EMS question ID {$question->ems_question_id}, status set to 3");
            } else {
                // Update status = 4 (failed)
                $question->update(['status' => 4]);
                Log::error("ReRenderQuestionJob: Failed to update EMS question ID {$question->ems_question_id}, status set to 4");
            }

        } catch (\Exception $e) {
            Log::error("ReRenderQuestionJob: Error processing question ID {$this->questionId}: " . $e->getMessage());
            
            // Update status = 4 (failed) on exception
            try {
                $question = ImportQuestion::find($this->questionId);
                if ($question) {
                    $question->update(['status' => 4]);
                    Log::info("ReRenderQuestionJob: Set status to 4 due to exception for question ID {$this->questionId}");
                }
            } catch (\Exception $updateException) {
                Log::error("ReRenderQuestionJob: Failed to update status: " . $updateException->getMessage());
            }
            
            throw $e; // Re-throw to mark job as failed
        }
    }

    /**
     * Create prompt for OpenAI Vision API (Single Choice - No Translation)
     */
    private function createPromptSingleChoiceNoTranslate()
    {
        return "
            Analyze this image which contains a multiple-choice question with answers.

            CRITICAL RULES:
            - Extract text EXACTLY as it appears in the image
            - DO NOT translate or change the language
            - Keep ALL text in its original language (Vietnamese, English, etc.)
            - Preserve all accents, special characters, and punctuation
            - The correct answer is usually marked with a checkmark or highlighted in GREEN
            - Incorrect answers may be marked in RED or with an X

            Your task:
            1. Extract the QUESTION text exactly as shown (preserve original language)
            2. Extract ALL answer options exactly as shown (preserve original language)
            3. Identify which option is the CORRECT ANSWER (marked with checkmark or GREEN color)
            4. Create an explanation in the SAME LANGUAGE as the question

            Output format (JSON only):
            {
                \"question\": \"The complete question text in original language\",
                \"options\": [
                    \"Option 1 text in original language\",
                    \"Option 2 text in original language\"
                ],
                \"correct_answer\": \"The correct option text (must match exactly one from options array)\",
                \"explanation\": \"Detailed explanation in the SAME LANGUAGE as the question\"
            }

            CRITICAL:
            - Return ONLY valid JSON
            - NO markdown, NO code blocks, NO extra explanation
            - All 4 fields are REQUIRED
            - DO NOT translate anything
            - Keep the original language
            ";
    }

    /**
     * Create prompt for OpenAI Vision API (Short Answer - No Translation)
     */
    private function createPromptShortAnswerNoTranslate()
    {
        return "
            Analyze this image which contains a reading comprehension or fill-in-the-blank question.

            CRITICAL RULES:
            - Extract text EXACTLY as it appears in the image
            - DO NOT translate or change the language
            - Keep ALL text in its original language (Vietnamese, English, etc.)
            - Preserve all accents, special characters, and punctuation
            - The correct answer is usually marked with a checkmark or highlighted in GREEN
            - Incorrect answers may be marked in RED or with an X

            IMPORTANT - For Reading Comprehension Questions:
            - If there is a READING PASSAGE (long text above the question), extract it COMPLETELY
            - Common labels: \"Đoạn văn\", \"Reading Passage\", \"Passage\", \"Text\", etc.
            - The passage is the MAIN CONTENT and must be included

            Your task:
            1. Check if there is a READING PASSAGE at the top - if YES, extract it COMPLETELY and EXACTLY
            2. Extract the QUESTION text exactly as shown (preserve original language)
            3. If the question has a blank, preserve it as \" ___ \"
            4. If no blank exists, identify where the blank should be and mark it with \" ___ \"
            5. Identify the CORRECT ANSWER (text in GREEN or with checkmark)
            6. Extract the EXPLANATION if visible

            Output format (JSON only):
            {
                \"passage\": \"The complete reading passage if present, otherwise empty string\",
                \"question\": \"The complete question text with ___ for the blank in original language\",
                \"correct_answer\": \"The correct answer from GREEN text or checkmark\",
                \"explanation\": \"Detailed explanation in the SAME LANGUAGE as the question\"
            }

            Example with passage:
            {
                \"passage\": \"The Wright brothers, Orville and Wilbur, were two American brothers...\",
                \"question\": \"The brothers had previous experience with a wide variety of machinery, but it was their work with ___ that had the greatest influence on their ideas.\",
                \"correct_answer\": \"bicycles\",
                \"explanation\": \"Từ khóa trong đoạn văn: Their work with bicycles in particular influenced their belief...\"
            }

            Example without passage:
            {
                \"passage\": \"\",
                \"question\": \"She ___ to the market yesterday.\",
                \"correct_answer\": \"went\",
                \"explanation\": \"Past tense of 'go' is 'went'.\"
            }

            CRITICAL:
            - Return ONLY valid JSON
            - NO markdown, NO code blocks, NO extra explanation
            - All 4 fields are REQUIRED (passage can be empty string)
            - DO NOT translate anything
            - Keep the original language
            - Extract the FULL passage if present - do not truncate
            - Ensure question contains \" ___ \"
            ";
    }

    /**
     * Update question in EMS system
     */
    private function updateQuestionInEms($emsQuestionId, $dataImport)
    {
        try {
            // Step 1: Login to EMS
            $loginUrl = 'https://apiems.ieltscheckmate.edu.vn/admin/admin/login';
            $loginPayload = [
                'userName' => 'tungtt',
                'password' => '123456'
            ];
            
            $chLogin = curl_init();
            curl_setopt($chLogin, CURLOPT_URL, $loginUrl);
            curl_setopt($chLogin, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chLogin, CURLOPT_POST, true);
            curl_setopt($chLogin, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]);
            curl_setopt($chLogin, CURLOPT_POSTFIELDS, json_encode($loginPayload));

            $loginResponse = curl_exec($chLogin);
            $loginHttpCode = curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
            curl_close($chLogin);

            if ($loginHttpCode !== 200) {
                Log::error("ReRenderQuestionJob: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("ReRenderQuestionJob: No access token in login response");
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 2: Update question in EMS using PATCH method
            $dataEms = json_encode($dataImport, JSON_UNESCAPED_UNICODE);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://apiems.ieltscheckmate.edu.vn/admin/question/{$emsQuestionId}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $bearerToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $dataEms);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $resultData = json_decode($response, true);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("ReRenderQuestionJob: Update failed with HTTP code {$httpCode}. Response: {$response}");
                return false;
            }

            if (!isset($resultData['data']['idQuestion'])) {
                Log::error("ReRenderQuestionJob: No idQuestion in response. Response: {$response}");
                return false;
            }

            Log::info("ReRenderQuestionJob: Successfully updated question in EMS. Question ID: {$resultData['data']['idQuestion']}");
            return true;

        } catch (\Exception $e) {
            Log::error("ReRenderQuestionJob: Update to EMS failed: " . $e->getMessage());
            return false;
        }
    }
}
