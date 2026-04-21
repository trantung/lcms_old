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

class EmsRenderQuestionJobSingleChoice implements ShouldQueue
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
                Log::warning('EmsRenderQuestionJobSingleChoice: Invalid vocabulary IDs');
                return;
            }

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';
            $topicName = null;
            // Array to collect all created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null; // To get listClass and listSubject

            // Loop through each vocabulary ID
            foreach ($vocabularyIds as $vocabId) {
                DB::beginTransaction();
                try {
                    // Get vocabulary details
                    $vocabulary = MoodleVocabulary::find($vocabId);
                    $moodleTopicId = $vocabulary->moodle_topic_id;
                    
                    if (!$vocabulary) {
                        Log::warning("EmsRenderQuestionJobSingleChoice: Vocabulary ID {$vocabId} not found");
                        continue;
                    }

                    // Create prompt for OpenAI
                    $prompt = $this->createPrompt($vocabulary);

                    // Call OpenAI API
                    $response = $client->chat()->create([
                        'model' => $model,
                        'messages' => [
                            ["role" => "system", "content" => "You are a professional English teacher creating single choice questions with only ONE correct answer. Always respond with valid JSON only."],
                            ["role" => "user", "content" => $prompt]
                        ],
                        'temperature' => 0.7,
                        'max_tokens' => 1000,
                        'response_format' => ['type' => 'json_object'],
                    ]);

                    $responseContent = $response->choices[0]->message->content;
                    $questionData = json_decode($responseContent, true);

                    // Validate required fields - support both new format (question_en) and old format (question)
                    $hasQuestion = isset($questionData['question_en']) || isset($questionData['question']);
                    if (!$questionData || !$hasQuestion || !isset($questionData['answers'])) {
                        Log::error("EmsRenderQuestionJobSingleChoice: Invalid response from OpenAI for vocab ID {$vocabId}");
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
                    Log::info("EmsRenderQuestionJobSingleChoice: Successfully created question for vocabulary ID {$vocabId}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($emsQuestionPrepare);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                        $createdQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("EmsRenderQuestionJobSingleChoice: Error processing vocabulary ID {$vocabId}: " . $e->getMessage());
                }
            }

            // After creating all questions, create exam with randomized question order
            Log::info("EmsRenderQuestionJobSingleChoice: Checking conditions for exam creation - createdQuestionIds count: " . count($createdQuestionIds) . ", dataImportSample is null: " . ($dataImportSample === null ? 'true' : 'false'));
            $vocabularyIdFirst = $vocabularyIds[0];
            $vocabularyFirstData = MoodleVocabulary::find($vocabularyIdFirst);
            $moodleTopicId = $vocabularyFirstData->moodle_topic_id;
            $moodleTopic = MoodleTopic::find($moodleTopicId);
            if($moodleTopic) {
                $topicName = $moodleTopic->name;
            } else {
                $topicName = null;
            }
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                Log::info("EmsRenderQuestionJobSingleChoice: Creating exam with " . count($createdQuestionIds) . " questions");
                $this->createEmsExam($createdQuestionIds, $dataImportSample, $topicName);
            } else {
                Log::warning("EmsRenderQuestionJobSingleChoice: Skipping exam creation - createdQuestionIds: " . json_encode($createdQuestionIds) . ", dataImportSample null: " . ($dataImportSample === null ? 'true' : 'false'));
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobSingleChoice: ' . $e->getMessage());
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
            Create a single choice question to test understanding of the English vocabulary word/phrase: \"{$term}\"

            Vocabulary Information:
            - Term: {$term}
            - Transcription: {$transcription}
            - English Definition: {$definitionEn}
            - English Example: {$exampleEn}

            Requirements:
            1. Create ONE clear question IN ENGLISH that tests understanding of this word/phrase
            2. Provide exactly ONE correct answer (isTrue: true)
            3. Provide between 3 to 5 INCORRECT distractor answers (isTrue: false)
            4. Total answers: 4 to 6 (1 correct + 3-5 distractors)
            5. Make the incorrect answers plausible but clearly wrong
            6. The question can test: meaning, usage, synonym, or context
            7. Create a full explanation sentence in English why the answer is correct
            8. Translate ONLY the explanation to Vietnamese

            CRITICAL RULES:
            - question_en MUST be in ENGLISH ONLY
            - All answer options should be in English (or Vietnamese for meaning questions)
            - answer_full_en: Complete sentence explaining the answer in English
            - answer_full_vi: Vietnamese translation of answer_full_en

            IMPORTANT: This is a SINGLE CHOICE question - exactly ONE correct answer + 3-5 distractors.

            Output format (JSON only):
            {
                \"question_en\": \"What does '{$term}' mean?\",
                \"answers\": [
                    {\"content\": \"Incorrect distractor 1\", \"isTrue\": false},
                    {\"content\": \"Incorrect distractor 2\", \"isTrue\": false},
                    {\"content\": \"Correct answer\", \"isTrue\": true},
                    {\"content\": \"Incorrect distractor 3\", \"isTrue\": false}
                ],
                \"answer_full_en\": \"Complete English explanation sentence\",
                \"answer_full_vi\": \"Câu giải thích đầy đủ bằng tiếng Việt\"
            }

            Example for \"concerned\":
            {
                \"question_en\": \"What does 'concerned' mean in the sentence: 'I am very concerned about the exam results'?\",
                \"answers\": [
                    {\"content\": \"excited\", \"isTrue\": false},
                    {\"content\": \"worried or anxious\", \"isTrue\": true},
                    {\"content\": \"happy\", \"isTrue\": false},
                    {\"content\": \"confused\", \"isTrue\": false}
                ],
                \"answer_full_en\": \"'Concerned' in this context means worried or anxious about something. The sentence talks about being worried about exam results.\",
                \"answer_full_vi\": \"'Concerned' trong ngữ cảnh này có nghĩa là lo lắng, quan tâm về việc gì đó. Câu nói về việc lo lắng về kết quả thi.\"
            }

            Return ONLY valid JSON, NO markdown, NO code blocks, NO extra explanation.
            ";

        return $prompt;
    }

    /**
     * Format data according to EmsQuestionPrepare structure
     */
    private function formatDataImport($vocabulary, $questionData)
    {
        $listSelectOption = [];
        
        foreach ($questionData['answers'] as $answer) {
            $listSelectOption[] = [
                "answerContent" => $answer['content'],
                "answerImage" => "",
                "answerAudio" => null,
                "answerVideo" => null,
                "isTrue" => $answer['isTrue'],
                "idCheck" => null
            ];
        }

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
            // New format: Full English explanation + Vietnamese translation
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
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
                Log::error("EmsRenderQuestionJobSingleChoice: Failed to generate definition_vi: " . $e->getMessage());
                $description = '';
            }
        }

        return [
            "name" => "Câu hỏi trắc nghiệm: " . $vocabulary->name,
            "description" => $description,
            "descriptionImage" => "",
            "descriptionAudio" => "",
            "descriptionVideo" => "",
            "content" => $content,
            "image" => "",
            "audio" => "",
            "video" => "",
            "quizType" => 1,
            "answerType" => 0,
            "listSelectOption" => $listSelectOption,
            "listShortAnswer" => null,
            "listPairOption" => null,
            "listChildQuestion" => [],
            "listSortOption" => null,
            "speakElsa" => null,
            "listCheckOption" => null,
            "listAnswerDecoy" => [],
            "listAnswerDrag" => [],
            "speakLCAT" => null,
            "contextImage" => null,
            "image_id" => null,
            "solution" => $solution,
            "solutionImage" => "",
            "solutionAudio" => "",
            "solutionVideo" => "",
            "listClass" => [12],
            "listSubject" => [3],
            "listTag" => [486],
            "level" => 0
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
                Log::error("EmsRenderQuestionJobSingleChoice: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobSingleChoice: No access token in login response");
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
                Log::error("EmsRenderQuestionJobSingleChoice: Import failed with HTTP code {$httpCode}. Response: {$response}");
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
                Log::info("EmsRenderQuestionJobSingleChoice: Successfully imported question ID {$questionId} for vocabulary ID {$emsQuestionPrepare->moodle_vocabulary_id}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobSingleChoice: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobSingleChoice: Import to EMS failed: " . $e->getMessage());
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
            $topicName = $topicNameDefault ? $topicNameDefault : "Đề thi Single Choice - " . date('Y-m-d H:i:s');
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
                Log::error("EmsRenderQuestionJobSingleChoice: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobSingleChoice: Exam creation - No access token in login response");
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
            
            Log::info("EmsRenderQuestionJobSingleChoice: Calling API with data: " . json_encode($examData));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Step 7: Update response data
            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobSingleChoice: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]); // Failed
                return false;
            }

            $resultData = json_decode($response, true);
            $emsImportExam->update(['status' => 1]); // Success
            
            Log::info("EmsRenderQuestionJobSingleChoice: Successfully created exam with " . count($questionIds) . " questions (randomized order). EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobSingleChoice: Exam creation failed: " . $e->getMessage());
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
        Log::error('EmsRenderQuestionJobSingleChoice failed: ' . $exception->getMessage());
    }
}

