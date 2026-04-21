<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\MoodleVocabulary;
use App\Models\EmsQuestionPrepare;
use App\Models\EmsImportExam;
use App\Models\MoodleTopic;
use \OpenAI;

class EmsRenderQuestionJobShortAnswer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $moodleVocabularyIds;

    /**
     * Create a new job instance.
     */
    public function __construct($moodleVocabularyIds)
    {
        $this->moodleVocabularyIds = $moodleVocabularyIds;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            // Parse JSON string to array
            $vocabularyIds = json_decode($this->moodleVocabularyIds, true);
            
            if (!is_array($vocabularyIds) || empty($vocabularyIds)) {
                Log::warning('EmsRenderQuestionJobShortAnswer: Invalid vocabulary IDs');
                return;
            }

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';

            // Array to collect all created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null; // To get listClass and listSubject

            // Loop through each vocabulary ID
            foreach ($vocabularyIds as $vocabId) {
                DB::beginTransaction();
                try {
                    // Get vocabulary details
                    $vocabulary = MoodleVocabulary::find($vocabId);
                    
                    if (!$vocabulary) {
                        Log::warning("EmsRenderQuestionJobShortAnswer: Vocabulary ID {$vocabId} not found");
                        continue;
                    }

                    // Create prompt for OpenAI
                    $prompt = $this->createPrompt($vocabulary);

                    // Call OpenAI API
                    $response = $client->chat()->create([
                        'model' => $model,
                        'messages' => [
                            ["role" => "system", "content" => "You are a professional English teacher creating fill-in-the-blank questions. You MUST include ' ___ ' (space underscore space) in the question_en field. Always respond with valid JSON only. The question_en field MUST contain ' ___ ' or your response will be rejected."],
                            ["role" => "user", "content" => $prompt]
                        ],
                        'temperature' => 0.7,
                        'max_tokens' => 1000,
                        'response_format' => ['type' => 'json_object'],
                    ]);

                    $responseContent = $response->choices[0]->message->content;
                    $questionData = json_decode($responseContent, true);

                    Log::info("EmsRenderQuestionJobShortAnswer: Response content for vocab ID {$vocabId}: " . $responseContent);

                    // Validate required fields
                    if (!$questionData || !isset($questionData['answer'])) {
                        Log::error("EmsRenderQuestionJobShortAnswer: Invalid response from OpenAI for vocab ID {$vocabId}");
                        DB::rollBack();
                        continue;
                    }

                    // Check if we have the new format (question_en) or old format (question)
                    if (isset($questionData['question_en'])) {
                        // New format - validate question_en contains " ___ "
                        if (strpos($questionData['question_en'], ' ___ ') === false) {
                            Log::error("EmsRenderQuestionJobShortAnswer: question_en does not contain ' ___ ' for vocab ID {$vocabId}");
                            DB::rollBack();
                            continue;
                        }
                    } elseif (isset($questionData['question'])) {
                        // Old format - validate single question contains " ___ "
                        if (strpos($questionData['question'], ' ___ ') === false) {
                            Log::error("EmsRenderQuestionJobShortAnswer: Question does not contain ' ___ ' for vocab ID {$vocabId}");
                            DB::rollBack();
                            continue;
                        }
                    } else {
                        Log::error("EmsRenderQuestionJobShortAnswer: No question field found for vocab ID {$vocabId}");
                        DB::rollBack();
                        continue;
                    }

                    // Format data according to EmsQuestionPrepare structure
                    $dataImport = $this->formatDataImport($vocabulary, $questionData);
                    
                    // Store sample dataImport for later use
                    if ($dataImportSample === null) {
                        $dataImportSample = $dataImport;
                    }

                    // Save to database
                    $emsQuestionPrepare = EmsQuestionPrepare::create([
                        'moodle_vocabulary_id' => $vocabId,
                        'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                        'status' => 0,
                        'ems_question_id' => 0,
                        'openai_response' => $responseContent
                    ]);

                    DB::commit();
                    Log::info("EmsRenderQuestionJobShortAnswer: Successfully created question for vocabulary ID {$vocabId}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($emsQuestionPrepare);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                        $createdQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("EmsRenderQuestionJobShortAnswer: Error processing vocabulary ID {$vocabId}: " . $e->getMessage());
                }
            }
            $topicName = null;
            $vocabularyIdFirst = $vocabularyIds[0];
            $vocabularyFirstData = MoodleVocabulary::find($vocabularyIdFirst);
            $moodleTopicId = $vocabularyFirstData->moodle_topic_id;
            $moodleTopic = MoodleTopic::find($moodleTopicId);
            if($moodleTopic) {
                $topicName = $moodleTopic->name;
            }
            // After creating all questions, create exam with randomized question order
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                $this->createEmsExam($createdQuestionIds, $dataImportSample, $topicName);
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobShortAnswer: ' . $e->getMessage());
        }
    }

    /**
     * Create prompt for OpenAI
     */
    private function createPrompt($vocabulary)
    {
        $term = $vocabulary->name;
        $definitionEn = $vocabulary->definition_en;
        $exampleEn = $vocabulary->example_en;
        $transcription = $vocabulary->transcription;

        $prompt = "
            ⚠️ MANDATORY REQUIREMENT: The question_en field MUST contain exactly \" ___ \" (space underscore space). This is non-negotiable. Your response will be rejected if question_en does not contain \" ___ \".

            Create a fill-in-the-blank question to test the English vocabulary word/phrase: \"{$term}\"

            Vocabulary Information:
            - Term: {$term}
            - Transcription: {$transcription}
            - English Definition: {$definitionEn}
            - English Example: {$exampleEn}

            ⚠️ CRITICAL REQUIREMENTS (MUST FOLLOW):
            1. Create ONE ENGLISH sentence with a blank where the vocabulary word/phrase should go
            2. The blank MUST be represented by \" ___ \" (space underscore space) - EXACTLY this format, no variations
            3. The sentence should provide enough context for someone to guess the word/phrase
            4. Create the FULL ANSWER sentence in English (with \"{$term}\" filled in)
            5. Translate ONLY the FULL ANSWER sentence to Vietnamese

            ⚠️ ABSOLUTE RULES - NO EXCEPTIONS:
            - question_en MUST be in ENGLISH ONLY
            - question_en MUST contain \" ___ \" (space underscore space) - this is MANDATORY
            - DO NOT use \"____\", \"__\", \"[blank]\", \"...\", or any other format
            - ONLY \" ___ \" (space underscore space) is acceptable
            - answer: The vocabulary term \"{$term}\"
            - answer_full_en: Complete English sentence with \"{$term}\" filled in (NO ___ blank)
            - answer_full_vi: Vietnamese translation of answer_full_en (complete sentence, NO ___ blank)

            Output format (JSON only):
            {
                \"question_en\": \"English sentence with ___ in the middle.\",
                \"answer\": \"the correct word or phrase\",
                \"answer_full_en\": \"Complete English sentence with the term filled in.\",
                \"answer_full_vi\": \"Câu tiếng Việt hoàn chỉnh đã điền từ vào.\"
            }

            Example 1 for \"learn by doing\":
            {
                \"question_en\": \"Many people believe the best way to master a new skill is to ___ rather than just reading books.\",
                \"answer\": \"learn by doing\",
                \"answer_full_en\": \"Many people believe the best way to master a new skill is to learn by doing rather than just reading books.\",
                \"answer_full_vi\": \"Nhiều người tin rằng cách tốt nhất để thành thạo một kỹ năng mới là học qua thực hành thay vì chỉ đọc sách.\"
            }

            Example 2 for \"breakthrough\":
            {
                \"question_en\": \"Scientists made a significant ___ in cancer research last year.\",
                \"answer\": \"breakthrough\",
                \"answer_full_en\": \"Scientists made a significant breakthrough in cancer research last year.\",
                \"answer_full_vi\": \"Các nhà khoa học đã đạt được bước đột phá quan trọng trong nghiên cứu ung thư năm ngoái.\"
            }

            Example 3 for \"take for granted\":
            {
                \"question_en\": \"We often ___ the clean water that flows from our taps.\",
                \"answer\": \"take for granted\",
                \"answer_full_en\": \"We often take for granted the clean water that flows from our taps.\",
                \"answer_full_vi\": \"Chúng ta thường coi nước sạch chảy từ vòi là điều hiển nhiên.\"
            }

            ⚠️ FINAL REMINDER:
            - Return ONLY valid JSON
            - NO markdown, NO code blocks, NO extra explanation
            - question_en MUST be ENGLISH
            - question_en MUST contain \" ___ \" (space underscore space) - MANDATORY
            - All 4 fields are REQUIRED
            - If question_en does not contain \" ___ \", your response is INVALID
            ";

        return $prompt;
    }

    /**
     * Format data according to EmsQuestionPrepare structure for Short Answer
     */
    private function formatDataImport($vocabulary, $questionData)
    {
        // Prepare listKeyword - can include the main answer and variations
        $listKeyword = [$questionData['answer']];
        
        // Optionally add the vocabulary term if different from answer
        if (strtolower($vocabulary->name) !== strtolower($questionData['answer'])) {
            $listKeyword[] = $vocabulary->name;
        }

        // Remove duplicates and filter empty values
        $listKeyword = array_values(array_unique(array_filter($listKeyword)));

        // Build content (ONLY English question)
        $content = '';
        if (isset($questionData['question_en'])) {
            // New format - only English question
            $content = $questionData['question_en'];
        } elseif (isset($questionData['question'])) {
            // Fallback to old format
            $content = $questionData['question'];
        }

        // Build solution (answer_full_en + <p>Dịch<br/> answer_full_vi)
        $solution = '';
        if (isset($questionData['answer_full_en']) && isset($questionData['answer_full_vi'])) {
            // New format: Full English answer + Vietnamese translation
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
        } elseif (isset($questionData['explanation']) && !empty($questionData['explanation'])) {
            // Old format with explanation
            $solution = $questionData['explanation'];
        } else {
            // Fallback to vocabulary definitions
            $solution = $vocabulary->definition_en . " - " . $vocabulary->definition_vi;
        }

        // Get description from vocabulary definition_vi
        $description = '';
        if ($vocabulary && !empty($vocabulary->definition_vi)) {
            $description = $vocabulary->definition_vi;
        } else {
            // If no definition_vi, generate it using OpenAI
            try {
                $yourApiKey = getenv('API_KEY_NEW');
                $client = OpenAI::client($yourApiKey);
                $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';
                
                $definitionPrompt = "
                    Provide a clear, concise Vietnamese definition for the English term: \"{$vocabulary->name}\"

                    Requirements:
                    - Definition should be in Vietnamese only
                    - Keep it brief and educational (1-2 sentences)
                    - Focus on the most common meaning
                    - Use simple, clear language

                    Return only valid JSON with this format:
                    {
                        \"definition_vi\": \"Định nghĩa tiếng Việt ngắn gọn và rõ ràng\"
                    }
                    ";
                
                $defResponse = $client->chat()->create([
                    'model' => $model,
                    'messages' => [
                        ["role" => "system", "content" => "You are a professional English-Vietnamese dictionary. Always respond with valid JSON only."],
                        ["role" => "user", "content" => $definitionPrompt]
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 200,
                    'response_format' => ['type' => 'json_object'],
                ]);
                
                $defAiResponse = json_decode($defResponse->choices[0]->message->content, true);
                
                if ($defAiResponse && isset($defAiResponse['definition_vi'])) {
                    $description = $defAiResponse['definition_vi'];
                    
                    // Update vocabulary with new definition_vi
                    if ($vocabulary) {
                        $vocabulary->update([
                            'definition_vi' => $description
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error("EmsRenderQuestionJobShortAnswer: Failed to generate definition_vi: " . $e->getMessage());
                $description = '';
            }
        }

        return [
            "name" => "Câu hỏi điền từ: " . $vocabulary->name,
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
            "content" => "<p>" . $content . "</p>",
            "solution" => "<p>" . $solution . "</p>",
            "description" => !empty($description) ? "<p>" . $description . "</p>" : "",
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
    private function importToEms($emsQuestionPrepare)
    {
        try {
            // Step 1: Login to EMS
            $loginUrl = getenv('EMS_API_DOMAIN') . '/admin/admin/login';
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
                Log::error("EmsRenderQuestionJobShortAnswer: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobShortAnswer: No access token in login response");
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 2: Import question to EMS
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, getenv('EMS_API_DOMAIN') . '/admin/question');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $bearerToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $emsQuestionPrepare->data_import);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobShortAnswer: Import failed with HTTP code {$httpCode}. Response: {$response}");
                return false;
            }

            $resultData = json_decode($response, true);

            // Step 3: Update EmsQuestionPrepare with question ID
            if (isset($resultData['data']['idQuestion'])) {
                $questionId = $resultData['data']['idQuestion'];
                $emsQuestionPrepare->update([
                    'ems_question_id' => $questionId,
                    'status' => 2
                ]);
                Log::info("EmsRenderQuestionJobShortAnswer: Successfully imported question ID {$questionId} for vocabulary ID {$emsQuestionPrepare->moodle_vocabulary_id}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobShortAnswer: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobShortAnswer: Import to EMS failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create EMS exam with randomized question order
     */
    private function createEmsExam($questionIds, $dataImportSample, $topicNameDefault = null)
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
            $topicName = $topicNameDefault ? $topicNameDefault : "Đề thi Short Answer - " . date('Y-m-d H:i:s');
            $examData = [
                "name" => $topicName,
                "guide" => "<p>Hãy làm hết các câu hỏi</p>",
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
                'topic_name' => $topicName,
                'ems_question_ids' => implode(',', $questionIds),
                'data_import' => json_encode($examData, JSON_UNESCAPED_UNICODE),
                'status' => 0
            ]);

            // Step 5: Login to EMS
            $loginUrl = getenv('EMS_API_DOMAIN') . '/admin/admin/login';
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
                Log::error("EmsRenderQuestionJobShortAnswer: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobShortAnswer: Exam creation - No access token in login response");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 6: Create exam via API /admin/baikiemtra (not /combine)
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, getenv('EMS_API_DOMAIN') . '/admin/baikiemtra');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $bearerToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($examData));
            
            Log::info("EmsRenderQuestionJobShortAnswer: Calling API with data: " . json_encode($examData));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Step 7: Update response data
            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobShortAnswer: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $resultData = json_decode($response, true);
            $emsImportExam->update(['status' => 1]); // Success
            
            Log::info("EmsRenderQuestionJobShortAnswer: Successfully created exam with " . count($questionIds) . " questions (randomized order). EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobShortAnswer: Exam creation failed: " . $e->getMessage());
            if ($emsImportExam) {
                $emsImportExam->update(['status' => 2]); // Failed
            }
            return false;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception)
    {
        Log::error('EmsRenderQuestionJobShortAnswer failed: ' . $exception->getMessage());
    }
}

