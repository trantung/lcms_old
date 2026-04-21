<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\ImportQuestion;
use App\Models\EmsImportExam;
use \OpenAI;

class ImageRenderController extends Controller
{
    /**
     * Process images from a folder and create short answer questions
     */
    public function renderFromImages(Request $request)
    {
        try {
            $folderName = $request->input('folder_name');
            
            if (!$folderName) {
                return response()->json([
                    'success' => false,
                    'message' => 'folder_name is required'
                ], 400);
            }

            // Setup Storage disk
            $disk = Storage::disk('local');
            $folder = 'image_render/' . $folderName;
            
            // Check if folder exists
            if (!$disk->exists($folder)) {
                return response()->json([
                    'success' => false,
                    'message' => "Folder not found: storage/app/{$folder}"
                ], 404);
            }

            // Get all files from the folder
            $files = Storage::files($folder);
            
            if (empty($files)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No files found in the folder'
                ], 404);
            }

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = 'gpt-4o';

            // Array to collect created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null;

            // Process each image file
            foreach ($files as $index => $relativeFilePath) {
                try {
                    Log::info("ImageRenderController: Processing file " . ($index + 1) . "/" . count($files) . ": {$relativeFilePath}");
                    
                    // Get absolute path
                    $absolutePath = storage_path('app/' . $relativeFilePath);
                    
                    if (!file_exists($absolutePath)) {
                        Log::error("ImageRenderController: File does not exist: {$absolutePath}");
                        continue;
                    }
                    
                    // Get filename only
                    $fileName = basename($relativeFilePath);
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    // Only process image files
                    if (!in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        Log::info("ImageRenderController: Skipping non-image file: {$fileName}");
                        continue;
                    }

                    Log::info("ImageRenderController: Processing image: {$fileName}");

                    // Read and encode image to base64
                    $imageContent = file_get_contents($absolutePath);
                    if ($imageContent === false) {
                        Log::error("ImageRenderController: Failed to read file content: {$absolutePath}");
                        continue;
                    }
                    
                    $imageData = base64_encode($imageContent);
                    $mimeType = mime_content_type($absolutePath) ?: 'image/png';

                    // Create prompt for OpenAI Vision API
                    $prompt = $this->createPrompt();

                    // Call OpenAI Vision API
                    $response = $client->chat()->create([
                        'model' => $model,
                        'messages' => [
                            [
                                "role" => "system", 
                                "content" => "You are a professional English teacher analyzing question images. Always respond with valid JSON only."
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
                        'temperature' => 0.7,
                        'max_tokens' => 2000,
                        'response_format' => ['type' => 'json_object'],
                    ]);

                    $responseContent = $response->choices[0]->message->content;
                    $questionData = json_decode($responseContent, true);

                    // Validate response
                    if (!$questionData || !isset($questionData['question']) || !isset($questionData['correct_answer'])) {
                        Log::error("ImageRenderController: Invalid response from OpenAI for image {$fileName}");
                        continue;
                    }

                    // Format data according to EMS structure
                    $dataImport = $this->formatDataImport($questionData, $fileName, $folderName);
                    
                    // Store sample for later use
                    if ($dataImportSample === null) {
                        $dataImportSample = $dataImport;
                    }

                    // Save to ImportQuestion table
                    $importQuestion = ImportQuestion::create([
                        'question_id' => $fileName,
                        'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                        'status' => 0,
                        'ems_question_id' => 0,
                        'openai_response' => $responseContent
                    ]);

                    Log::info("ImageRenderController: Created ImportQuestion for {$fileName}, ID: {$importQuestion->id}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($importQuestion);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $importQuestion->ems_question_id > 0) {
                        $createdQuestionIds[] = $importQuestion->ems_question_id;
                    }

                } catch (\Exception $e) {
                    Log::error("ImageRenderController: Error processing image {$fileName}: " . $e->getMessage());
                    continue;
                }
            }

            // Create exam with all questions
            $examCreated = false;
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                $examCreated = $this->createEmsExam($createdQuestionIds, $dataImportSample, $folderName);
            }

            return response()->json([
                'success' => true,
                'message' => 'Image processing completed',
                'data' => [
                    'total_files' => count($files),
                    'questions_created' => count($createdQuestionIds),
                    'ems_question_ids' => $createdQuestionIds,
                    'exam_created' => $examCreated
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('ImageRenderController: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error processing images: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create prompt for OpenAI Vision API
     */
    private function createPrompt()
    {
        return "
            Analyze this image which contains a question with answers (correct answers in GREEN color, incorrect answers in RED color).

            Your task:
            1. Extract the QUESTION text from the image
            2. Identify the CORRECT ANSWER (text in GREEN color) - this will be the answer for the short answer question
            3. Create an explanation that includes both correct and incorrect answers

            IMPORTANT RULES:
            - The question should be a fill-in-the-blank format with \" ___ \" (space underscore space)
            - If the question doesn't have a blank, create one by replacing the correct answer with \" ___ \"
            - Extract the correct answer from the GREEN colored text
            - In the explanation, mention why the correct answer is right and why others are wrong

            Output format (JSON only):
            {
                \"question\": \"The complete question text with ___ for the blank\",
                \"correct_answer\": \"The correct answer from GREEN text\",
                \"explanation\": \"Detailed explanation mentioning the correct answer and why others are incorrect\"
            }

            Example output:
            {
                \"question\": \"The cat is ___ on the mat.\",
                \"correct_answer\": \"sitting\",
                \"explanation\": \"The correct answer is 'sitting' because it describes the cat's position. Common incorrect answers might include 'stand', 'run', or 'jump' which don't properly describe a resting position.\"
            }

            CRITICAL:
            - Return ONLY valid JSON
            - NO markdown, NO code blocks, NO extra explanation
            - All 3 fields are REQUIRED
            - Ensure question contains \" ___ \"
            ";
    }

    /**
     * Format data according to ImportQuestion structure for Short Answer
     */
    private function formatDataImport($questionData, $fileName, $folderName)
    {
        // Prepare listKeyword - the correct answer
        $correctAnswer = trim($questionData['correct_answer']);
        $listKeyword = [$correctAnswer];
        
        // Also add lowercase version if different
        if (strtolower($correctAnswer) !== $correctAnswer) {
            $listKeyword[] = strtolower($correctAnswer);
        }

        // Remove duplicates
        $listKeyword = array_values(array_unique(array_filter($listKeyword)));

        // Ensure question has the blank
        $question = $questionData['question'];
        if (strpos($question, ' ___ ') === false && strpos($question, '___') === false) {
            // Try to replace the correct answer with ___
            $question = str_ireplace($correctAnswer, ' ___ ', $question);
        }
        // Normalize the blank format
        $question = preg_replace('/\s*___+\s*/', ' ___ ', $question);

        // Get explanation
        $explanation = $questionData['explanation'] ?? '';

        return [
            "name" => "Question from image: " . pathinfo($fileName, PATHINFO_FILENAME),
            "format" => 1,
            "awareness_level" => 0,
            "level" => 0,
            "quizType" => 4, // Short answer type
            "listClass" => [12],
            "listSubject" => [3],
            "type" => 0,
            "thinking_level" => 0,
            "part" => 1,
            "listTag" => [],
            "content" => "<p>" . $question . "</p>",
            "solution" => "<p>" . $explanation . "</p>",
            "description" => "<p>Question extracted from: {$folderName}/{$fileName}</p>",
            "solutionImage" => "",
            "solutionVideo" => "",
            "solutionAudio" => "",
            "video" => "",
            "audio" => "",
            "image" => "",
            "descriptionAudio" => "",
            "descriptionImage" => "",
            "descriptionVideo" => "",
            "properties" => new \stdClass(), // Empty object
            "listShortAnswer" => [
                "listKeyword" => $listKeyword,
                "isCapital" => false,
                "isExact" => false
            ]
        ];
    }

    /**
     * Import question to EMS system
     */
    private function importToEms($importQuestion)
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
                Log::error("ImageRenderController: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("ImageRenderController: No access token in login response");
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 2: Import question to EMS
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://apiems.ieltscheckmate.edu.vn/admin/question');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $bearerToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $importQuestion->data_import);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("ImageRenderController: Import failed with HTTP code {$httpCode}. Response: {$response}");
                return false;
            }

            $resultData = json_decode($response, true);

            // Step 3: Update ImportQuestion with question ID
            if (isset($resultData['data']['idQuestion'])) {
                $questionId = $resultData['data']['idQuestion'];
                $importQuestion->update([
                    'ems_question_id' => $questionId,
                    'status' => 2
                ]);
                Log::info("ImageRenderController: Successfully imported question ID {$questionId} for {$importQuestion->question_id}");
                return true;
            } else {
                Log::error("ImageRenderController: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("ImageRenderController: Import to EMS failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create EMS exam with randomized question order
     */
    private function createEmsExam($questionIds, $dataImportSample, $folderName)
    {
        $emsImportExam = null;
        
        try {
            // Step 1: Randomize question order
            shuffle($questionIds);
            
            // Step 2: Build listIdQuestion array with randomized order
            $listIdQuestion = [];
            foreach ($questionIds as $qid) {
                $listIdQuestion[] = [
                    "idQuestion" => $qid,
                    "mark" => 1,
                    "listChildQuestion" => []
                ];
            }

            // Step 3: Prepare exam data
            $examName = "Exam: {$folderName} - " . date('Y-m-d H:i:s');
            $examData = [
                "name" => $examName,
                "guide" => "<p>Complete all questions</p>",
                "listIdQuestion" => $listIdQuestion,
                "listCondition" => [],
                "numTest" => 0,
                "bktType" => 0,
                "timeAllow" => 0,
                "timeStart" => date('Y-m-d') . "T00:00:00.000Z",
                "timeEnd" => "2030-12-31T00:00:00.000Z",
                "timeSubmit" => null,
                "resultReturnType" => 3,
                "questionReturnType" => 0,
                "speakingExaminerAiType" => 0,
                "writingExaminerAiType" => 0,
                "listClass" => $dataImportSample['listClass'] ?? [12],
                "listSubject" => $dataImportSample['listSubject'] ?? [3],
                "listTag" => []
            ];

            // Step 4: Save to ems_import_exams before calling API
            $emsImportExam = EmsImportExam::create([
                'topic_name' => $examName,
                'ems_question_ids' => implode(',', $questionIds),
                'data_import' => json_encode($examData, JSON_UNESCAPED_UNICODE),
                'status' => 0
            ]);

            // Step 5: Login to EMS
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
                Log::error("ImageRenderController: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("ImageRenderController: Exam creation - No access token in login response");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 6: Create exam via API
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://apiems.ieltscheckmate.edu.vn/admin/baikiemtra');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $bearerToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($examData));
            
            Log::info("ImageRenderController: Creating exam with data: " . json_encode($examData));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Step 7: Update response data
            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("ImageRenderController: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $resultData = json_decode($response, true);
            $emsImportExam->update(['status' => 1]); // Success
            
            Log::info("ImageRenderController: Successfully created exam with " . count($questionIds) . " questions. EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("ImageRenderController: Exam creation failed: " . $e->getMessage());
            if ($emsImportExam) {
                $emsImportExam->update(['status' => 2]); // Failed
            }
            return false;
        }
    }

    /**
     * Process images from a folder and create single-choice questions
     */
    public function renderFromImagesSingleChoice(Request $request)
    {
        try {
            $folderName = $request->input('folder_name');
            
            if (!$folderName) {
                return response()->json([
                    'success' => false,
                    'message' => 'folder_name is required'
                ], 400);
            }

            // Setup Storage disk
            $disk = Storage::disk('local');
            $folder = 'image_render/' . $folderName;
            
            // Check if folder exists
            if (!$disk->exists($folder)) {
                return response()->json([
                    'success' => false,
                    'message' => "Folder not found: storage/app/{$folder}"
                ], 404);
            }

            // Get all files from the folder
            $files = Storage::files($folder);
            
            if (empty($files)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No files found in the folder'
                ], 404);
            }

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = 'gpt-4o';

            // Array to collect created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null;

            // Process each image file
            foreach ($files as $index => $relativeFilePath) {
                try {
                    Log::info("ImageRenderController [SingleChoice]: Processing file " . ($index + 1) . "/" . count($files) . ": {$relativeFilePath}");
                    
                    // Get absolute path
                    $absolutePath = storage_path('app/' . $relativeFilePath);
                    
                    if (!file_exists($absolutePath)) {
                        Log::error("ImageRenderController [SingleChoice]: File does not exist: {$absolutePath}");
                        continue;
                    }
                    
                    // Get filename only
                    $fileName = basename($relativeFilePath);
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    // Only process image files
                    if (!in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        Log::info("ImageRenderController [SingleChoice]: Skipping non-image file: {$fileName}");
                        continue;
                    }

                    Log::info("ImageRenderController [SingleChoice]: Processing image: {$fileName}");

                    // Read and encode image to base64
                    $imageContent = file_get_contents($absolutePath);
                    if ($imageContent === false) {
                        Log::error("ImageRenderController [SingleChoice]: Failed to read file content: {$absolutePath}");
                        continue;
                    }
                    
                    $imageData = base64_encode($imageContent);
                    $mimeType = mime_content_type($absolutePath) ?: 'image/png';

                    // Create prompt for OpenAI Vision API
                    $prompt = $this->createPromptSingleChoice();

                    // Call OpenAI Vision API
                    $response = $client->chat()->create([
                        'model' => $model,
                        'messages' => [
                            [
                                "role" => "system", 
                                "content" => "You are a professional English teacher analyzing question images. Always respond with valid JSON only."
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
                        'temperature' => 0.7,
                        'max_tokens' => 2000,
                        'response_format' => ['type' => 'json_object'],
                    ]);

                    $responseContent = $response->choices[0]->message->content;
                    $questionData = json_decode($responseContent, true);

                    // Validate response
                    if (!$questionData || !isset($questionData['question']) || !isset($questionData['options']) || !isset($questionData['correct_answer'])) {
                        Log::error("ImageRenderController [SingleChoice]: Invalid response from OpenAI for image {$fileName}");
                        continue;
                    }

                    // Validate that options is an array with at least 2 items
                    if (!is_array($questionData['options']) || count($questionData['options']) < 2) {
                        Log::error("ImageRenderController [SingleChoice]: Invalid options array for image {$fileName}");
                        continue;
                    }

                    // Format data according to EMS structure
                    $dataImport = $this->formatDataImportSingleChoice($questionData, $fileName, $folderName);
                    
                    // Store sample for later use
                    if ($dataImportSample === null) {
                        $dataImportSample = $dataImport;
                    }

                    // Save to ImportQuestion table
                    $importQuestion = ImportQuestion::create([
                        'question_id' => $fileName,
                        'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                        'status' => 0,
                        'ems_question_id' => 0,
                        'openai_response' => $responseContent
                    ]);

                    Log::info("ImageRenderController [SingleChoice]: Created ImportQuestion for {$fileName}, ID: {$importQuestion->id}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($importQuestion);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $importQuestion->ems_question_id > 0) {
                        $createdQuestionIds[] = $importQuestion->ems_question_id;
                    }

                } catch (\Exception $e) {
                    Log::error("ImageRenderController [SingleChoice]: Error processing image {$fileName}: " . $e->getMessage());
                    continue;
                }
            }

            // Create exam with all questions
            $examCreated = false;
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                $examCreated = $this->createEmsExam($createdQuestionIds, $dataImportSample, $folderName);
            }

            return response()->json([
                'success' => true,
                'message' => 'Image processing completed (Single Choice)',
                'data' => [
                    'total_files' => count($files),
                    'questions_created' => count($createdQuestionIds),
                    'ems_question_ids' => $createdQuestionIds,
                    'exam_created' => $examCreated
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('ImageRenderController [SingleChoice]: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error processing images: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create prompt for OpenAI Vision API (Single Choice)
     */
    private function createPromptSingleChoice()
    {
        return "
            Analyze this image which contains a multiple-choice question with answers (correct answer in GREEN color, incorrect answers in RED color).

            Your task:
            1. Extract the QUESTION text from the image
            2. Extract ALL answer options from the image (usually labeled as A, B, C, D, etc.)
            3. Identify which option is the CORRECT ANSWER (marked in GREEN color)
            4. Create an explanation that explains why the correct answer is right and why others are wrong

            IMPORTANT RULES:
            - Extract the complete question text
            - Extract ALL options exactly as they appear in the image
            - Identify the correct answer from GREEN colored text
            - The correct_answer should match exactly one of the options
            - Provide a clear explanation

            Output format (JSON only):
            {
                \"question\": \"The complete question text\",
                \"options\": [
                    \"Option A text\",
                    \"Option B text\",
                    \"Option C text\",
                    \"Option D text\"
                ],
                \"correct_answer\": \"Option X text (must match exactly one from options array)\",
                \"explanation\": \"Detailed explanation of why the correct answer is right and why others are incorrect\"
            }

            Example output:
            {
                \"question\": \"What is the capital of France?\",
                \"options\": [
                    \"London\",
                    \"Paris\",
                    \"Berlin\",
                    \"Madrid\"
                ],
                \"correct_answer\": \"Paris\",
                \"explanation\": \"Paris is the correct answer because it is the capital and largest city of France. London is the capital of the UK, Berlin is the capital of Germany, and Madrid is the capital of Spain.\"
            }

            CRITICAL:
            - Return ONLY valid JSON
            - NO markdown, NO code blocks, NO extra explanation
            - All 4 fields are REQUIRED
            - options must be an array with at least 2 items
            - correct_answer must exactly match one option from the options array
            ";
    }

    /**
     * Format data according to ImportQuestion structure for Single Choice
     */
    private function formatDataImportSingleChoice($questionData, $fileName, $folderName)
    {
        $question = trim($questionData['question']);
        $options = $questionData['options'];
        $correctAnswer = trim($questionData['correct_answer']);
        $explanation = $questionData['explanation'] ?? '';

        // Build listSelectOption
        $listSelectOption = [];
        foreach ($options as $option) {
            $optionText = trim($option);
            
            // Check if this option is the correct answer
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

        // Verify at least one option is marked as true
        $hasCorrectAnswer = false;
        foreach ($listSelectOption as $opt) {
            if ($opt['isTrue']) {
                $hasCorrectAnswer = true;
                break;
            }
        }

        // If no correct answer found, try to mark the first option that contains part of correct answer
        if (!$hasCorrectAnswer && !empty($listSelectOption)) {
            foreach ($listSelectOption as &$opt) {
                $optContent = strip_tags($opt['answerContent']);
                if (stripos($optContent, $correctAnswer) !== false || stripos($correctAnswer, $optContent) !== false) {
                    $opt['isTrue'] = true;
                    break;
                }
            }
        }

        return [
            "name" => "Question from image: " . pathinfo($fileName, PATHINFO_FILENAME),
            "format" => 1,
            "awareness_level" => 0,
            "level" => 0,
            "quizType" => 1, // Single/Multiple choice type
            "answerType" => 0, // 0 = single choice, 1 = multiple choice
            "listClass" => [12],
            "listSubject" => [3],
            "type" => 0,
            "thinking_level" => 0,
            "part" => 1,
            "listTag" => [],
            "content" => "<p>" . $question . "</p>",
            "solution" => "<p>" . $explanation . "</p>",
            "description" => "<p>Question extracted from: {$folderName}/{$fileName}</p>",
            "solutionImage" => "",
            "solutionVideo" => "",
            "solutionAudio" => "",
            "video" => "",
            "audio" => "",
            "image" => "",
            "descriptionAudio" => "",
            "descriptionImage" => "",
            "descriptionVideo" => "",
            "properties" => new \stdClass(),
            "listSelectOption" => $listSelectOption,
            "listShortAnswer" => null,
            "listPairOption" => null,
            "listSortOption" => null,
            "speakElsa" => null,
            "listCheckOption" => null,
            "listAnswerDecoy" => [],
            "listAnswerDrag" => [],
            "speakLCAT" => null
        ];
    }

    /**
     * Re-render questions from images based on existing ImportQuestion records
     * Dispatch jobs to queue for background processing
     */
    public function reRenderQuestions(Request $request)
    {
        try {
            $startId = $request->input('start_id');
            $endId = $request->input('end_id');

            if (!$startId || !$endId) {
                return response()->json([
                    'success' => false,
                    'message' => 'start_id and end_id are required'
                ], 400);
            }

            // Get all ImportQuestion records in the range
            $questions = ImportQuestion::whereBetween('ems_question_id', [$startId, $endId])
                ->where('ems_question_id', '>', 0)
                ->get();
            if ($questions->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No questions found in the specified range'
                ], 404);
            }

            Log::info("ReRenderQuestions: Found " . count($questions) . " questions to re-render. Dispatching jobs...");

            $dispatchedCount = 0;

            // Dispatch a job for each question
            foreach ($questions as $question) {
                try {
                    // Dispatch job to queue
                    dispatch(new \App\Jobs\ReRenderQuestionJob($question->id));
                    $dispatchedCount++;
                    
                    Log::info("ReRenderQuestions: Dispatched job for ImportQuestion ID {$question->id}, EMS ID {$question->ems_question_id}");
                    
                } catch (\Exception $e) {
                    Log::error("ReRenderQuestions: Failed to dispatch job for question ID {$question->id}: " . $e->getMessage());
                }
            }

            Log::info("ReRenderQuestions: Successfully dispatched {$dispatchedCount} jobs out of " . count($questions) . " questions");

            return response()->json([
                'success' => true,
                'message' => 'Re-rendering jobs have been queued successfully',
                'data' => [
                    'total_questions' => count($questions),
                    'jobs_dispatched' => $dispatchedCount,
                    'note' => 'Jobs are processing in the background. Check logs for progress.'
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('ReRenderQuestions: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error re-rendering questions: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateBaikiemtra(Request $request)
    {
        $date = '2025-11-04'; // ngày bạn chỉ định
        $records = EmsImportExam::whereDate('created_at', $date)->orderBy('id', 'desc')->get();
        dd($records->toArray());
        foreach($records as $record) {
            $dataImport = json_decode($record->data_import, true);
            $emsQuestionId = $dataImport['ems_question_id'];
        }
    }

}

