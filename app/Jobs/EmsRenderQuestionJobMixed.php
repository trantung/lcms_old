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

class EmsRenderQuestionJobMixed implements ShouldQueue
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
                Log::warning('EmsRenderQuestionJobMixed: Invalid vocabulary IDs');
                return;
            }

            $totalCount = count($vocabularyIds);
            
            // If only 1 vocabulary, create as Short Answer
            if ($totalCount == 1) {
                Log::info('EmsRenderQuestionJobMixed: Only 1 vocab, creating as Short Answer');
                dispatch(new EmsRenderQuestionJobShortAnswer($this->moodleVocabularyIds));
                return;
            }

            // Random shuffle array
            shuffle($vocabularyIds);
            
            // Calculate split: 40% Single Choice, 60% Short Answer
            $singleChoiceCount = max(1, (int)floor($totalCount * 0.4));
            
            // Split array
            $singleChoiceIds = array_slice($vocabularyIds, 0, $singleChoiceCount);
            $shortAnswerIds = array_slice($vocabularyIds, $singleChoiceCount);

            Log::info("EmsRenderQuestionJobMixed: Processing {$totalCount} vocabularies - {$singleChoiceCount} Single Choice, " . count($shortAnswerIds) . " Short Answer");

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';

            // Array to collect all created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null;

            // Process Single Choice questions
            foreach ($singleChoiceIds as $vocabId) {
                $result = $this->createSingleChoiceQuestion($vocabId, $client, $model);
                if ($result['success'] && $result['ems_question_id'] > 0) {
                    $createdQuestionIds[] = $result['ems_question_id'];
                    if ($dataImportSample === null && isset($result['data_import'])) {
                        $dataImportSample = $result['data_import'];
                    }
                }
            }

            // Process Short Answer questions
            foreach ($shortAnswerIds as $vocabId) {
                $result = $this->createShortAnswerQuestion($vocabId, $client, $model);
                if ($result['success'] && $result['ems_question_id'] > 0) {
                    $createdQuestionIds[] = $result['ems_question_id'];
                    if ($dataImportSample === null && isset($result['data_import'])) {
                        $dataImportSample = $result['data_import'];
                    }
                }
            }

            // After creating all questions, create ONE exam with randomized question order
            Log::info("EmsRenderQuestionJobMixed: Checking conditions for exam creation - createdQuestionIds count: " . count($createdQuestionIds));
            $topicName = null;
            $vocabularyIdFirst = $vocabularyIds[0];
            $vocabularyFirstData = MoodleVocabulary::find($vocabularyIdFirst);
            $moodleTopicId = $vocabularyFirstData->moodle_topic_id;
            $moodleTopic = MoodleTopic::find($moodleTopicId);
            if($moodleTopic) {
                $topicName = $moodleTopic->name;
            }
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                Log::info("EmsRenderQuestionJobMixed: Creating mixed exam with " . count($createdQuestionIds) . " questions");
                $this->createEmsExam($createdQuestionIds, $dataImportSample, $topicName);
            } else {
                Log::warning("EmsRenderQuestionJobMixed: Skipping exam creation - createdQuestionIds: " . json_encode($createdQuestionIds));
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobMixed: ' . $e->getMessage());
        }
    }

    /**
     * Create Single Choice question
     */
    private function createSingleChoiceQuestion($vocabId, $client, $model)
    {
        DB::beginTransaction();
        try {
            $vocabulary = MoodleVocabulary::find($vocabId);
            
            if (!$vocabulary) {
                Log::warning("EmsRenderQuestionJobMixed: Vocabulary ID {$vocabId} not found");
                DB::rollBack();
                return ['success' => false, 'ems_question_id' => 0];
            }

            // Create prompt for Single Choice
            $prompt = $this->createSingleChoicePrompt($vocabulary);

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

            if (!$questionData || !isset($questionData['question_en']) || !isset($questionData['answers']) || !isset($questionData['answer_full_en']) || !isset($questionData['answer_full_vi'])) {
                Log::error("EmsRenderQuestionJobMixed: Invalid Single Choice response for vocab ID {$vocabId}");
                DB::rollBack();
                return ['success' => false, 'ems_question_id' => 0];
            }

            // Format data
            $dataImport = $this->formatSingleChoiceData($vocabulary, $questionData);

            // Save to database
            $emsQuestionPrepare = EmsQuestionPrepare::create([
                'moodle_vocabulary_id' => $vocabId,
                'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                'status' => 0,
                'ems_question_id' => 0,
                'openai_response' => $responseContent
            ]);

            DB::commit();
            Log::info("EmsRenderQuestionJobMixed: Successfully created Single Choice question for vocabulary ID {$vocabId}");

            // Import to EMS
            $importSuccess = $this->importToEms($emsQuestionPrepare);
            
            return [
                'success' => $importSuccess,
                'ems_question_id' => $emsQuestionPrepare->ems_question_id,
                'data_import' => $dataImport
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("EmsRenderQuestionJobMixed: Error creating Single Choice for vocab ID {$vocabId}: " . $e->getMessage());
            return ['success' => false, 'ems_question_id' => 0];
        }
    }

    /**
     * Create Short Answer question
     */
    private function createShortAnswerQuestion($vocabId, $client, $model)
    {
        DB::beginTransaction();
        try {
            $vocabulary = MoodleVocabulary::find($vocabId);
            
            if (!$vocabulary) {
                Log::warning("EmsRenderQuestionJobMixed: Vocabulary ID {$vocabId} not found");
                DB::rollBack();
                return ['success' => false, 'ems_question_id' => 0];
            }

            // Create prompt for Short Answer
            $prompt = $this->createShortAnswerPrompt($vocabulary);

            // Call OpenAI API
            $response = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    ["role" => "system", "content" => "You are a professional English teacher creating fill-in-the-blank questions. Always respond with valid JSON only."],
                    ["role" => "user", "content" => $prompt]
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000,
                'response_format' => ['type' => 'json_object'],
            ]);

            $responseContent = $response->choices[0]->message->content;
            $questionData = json_decode($responseContent, true);

            if (!$questionData || !isset($questionData['question_en']) || !isset($questionData['answer']) || !isset($questionData['answer_full_en']) || !isset($questionData['answer_full_vi'])) {
                Log::error("EmsRenderQuestionJobMixed: Invalid Short Answer response for vocab ID {$vocabId}");
                DB::rollBack();
                return ['success' => false, 'ems_question_id' => 0];
            }

            // Validate blank format
            if (strpos($questionData['question_en'], ' ___ ') === false) {
                Log::error("EmsRenderQuestionJobMixed: Question does not contain ' ___ ' for vocab ID {$vocabId}");
                DB::rollBack();
                return ['success' => false, 'ems_question_id' => 0];
            }

            // Format data
            $dataImport = $this->formatShortAnswerData($vocabulary, $questionData);

            // Save to database
            $emsQuestionPrepare = EmsQuestionPrepare::create([
                'moodle_vocabulary_id' => $vocabId,
                'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                'status' => 0,
                'ems_question_id' => 0,
                'openai_response' => $responseContent
            ]);

            DB::commit();
            Log::info("EmsRenderQuestionJobMixed: Successfully created Short Answer question for vocabulary ID {$vocabId}");

            // Import to EMS
            $importSuccess = $this->importToEms($emsQuestionPrepare);
            
            return [
                'success' => $importSuccess,
                'ems_question_id' => $emsQuestionPrepare->ems_question_id,
                'data_import' => $dataImport
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("EmsRenderQuestionJobMixed: Error creating Short Answer for vocab ID {$vocabId}: " . $e->getMessage());
            return ['success' => false, 'ems_question_id' => 0];
        }
    }

    /**
     * Create prompt for Single Choice question
     */
    private function createSingleChoicePrompt($vocabulary)
    {
        $term = $vocabulary->name;
        $definitionEn = $vocabulary->definition_en;
        $exampleEn = $vocabulary->example_en;
        $transcription = $vocabulary->transcription;

        return "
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
- answer_full_en: Complete sentence explaining the answer in English
- answer_full_vi: Vietnamese translation of answer_full_en

Output format (JSON only):
{
    \"question_en\": \"What does '{$term}' mean?\",
    \"answers\": [
        {\"content\": \"Incorrect distractor 1\", \"isTrue\": false},
        {\"content\": \"Correct answer\", \"isTrue\": true},
        {\"content\": \"Incorrect distractor 2\", \"isTrue\": false}
    ],
    \"answer_full_en\": \"Complete English explanation sentence\",
    \"answer_full_vi\": \"Câu giải thích đầy đủ bằng tiếng Việt\"
}

Return ONLY valid JSON, NO markdown, NO extra explanation.
";
    }

    /**
     * Create prompt for Short Answer question
     */
    private function createShortAnswerPrompt($vocabulary)
    {
        $term = $vocabulary->name;
        $definitionEn = $vocabulary->definition_en;
        $exampleEn = $vocabulary->example_en;
        $transcription = $vocabulary->transcription;

        return "
Create a fill-in-the-blank question to test the English vocabulary word/phrase: \"{$term}\"

Vocabulary Information:
- Term: {$term}
- Transcription: {$transcription}
- English Definition: {$definitionEn}
- English Example: {$exampleEn}

Requirements:
1. Create ONE ENGLISH sentence with a blank where the vocabulary word/phrase should go
2. The blank MUST be represented by \" ___ \" (space underscore space) - exactly this format
3. The sentence should provide enough context for someone to guess the word/phrase
4. Create the FULL ANSWER sentence in English (with \"{$term}\" filled in)
5. Translate ONLY the FULL ANSWER sentence to Vietnamese

CRITICAL RULES:
- question_en MUST be in ENGLISH ONLY
- question_en MUST contain \" ___ \" (space underscore space)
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

Return ONLY valid JSON, NO markdown, NO extra explanation.
";
    }

    /**
     * Format Single Choice data
     */
    private function formatSingleChoiceData($vocabulary, $questionData)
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
        $content = isset($questionData['question_en']) ? $questionData['question_en'] : $questionData['question'];
        
        // Build solution (answer_full_en + <p>Dịch<br/> answer_full_vi)
        $solution = '';
        if (isset($questionData['answer_full_en']) && isset($questionData['answer_full_vi'])) {
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
        } else {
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
                Log::error("EmsRenderQuestionJobMixed: Failed to generate definition_vi for Single Choice: " . $e->getMessage());
                $description = '';
            }
        }

        return [
            "name" => "Câu hỏi trắc nghiệm: " . $vocabulary->name,
            "description" => $description,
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
     * Format Short Answer data
     */
    private function formatShortAnswerData($vocabulary, $questionData)
    {
        $listKeyword = [$questionData['answer']];
        
        if (strtolower($vocabulary->name) !== strtolower($questionData['answer'])) {
            $listKeyword[] = $vocabulary->name;
        }

        $listKeyword = array_values(array_unique(array_filter($listKeyword)));

        // Build content (ONLY English question)
        $content = '';
        if (isset($questionData['question_en'])) {
            $content = $questionData['question_en'];
        } elseif (isset($questionData['question'])) {
            $content = $questionData['question'];
        }

        // Build solution (answer_full_en + <p>Dịch<br/> answer_full_vi)
        $solution = '';
        if (isset($questionData['answer_full_en']) && isset($questionData['answer_full_vi'])) {
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
        } elseif (isset($questionData['explanation']) && !empty($questionData['explanation'])) {
            $solution = $questionData['explanation'];
        } else {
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
                Log::error("EmsRenderQuestionJobMixed: Failed to generate definition_vi for Short Answer: " . $e->getMessage());
                $description = '';
            }
        }

        return [
            "name" => "Câu hỏi điền từ: " . $vocabulary->name,
            "format" => 1,
            "awareness_level" => 0,
            "level" => 0,
            "quizType" => 4,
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
            "properties" => new \stdClass(),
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
            // Login to EMS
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
                Log::error("EmsRenderQuestionJobMixed: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobMixed: No access token in login response");
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Import question to EMS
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
                Log::error("EmsRenderQuestionJobMixed: Import failed with HTTP code {$httpCode}");
                return false;
            }

            $resultData = json_decode($response, true);

            if (isset($resultData['data']['idQuestion'])) {
                $questionId = $resultData['data']['idQuestion'];
                $emsQuestionPrepare->update([
                    'ems_question_id' => $questionId,
                    'status' => 2
                ]);
                Log::info("EmsRenderQuestionJobMixed: Successfully imported question ID {$questionId} for vocabulary ID {$emsQuestionPrepare->moodle_vocabulary_id}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobMixed: No idQuestion in response");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobMixed: Import to EMS failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create EMS exam with randomized question order (mixed Single Choice + Short Answer)
     */
    private function createEmsExam($questionIds, $dataImportSample, $topicNameDefault = null)
    {
        $emsImportExam = null;
        
        try {
            // Randomize question order
            shuffle($questionIds);
            
            // Build listIdQuestion array
            $listIdQuestion = [];
            foreach ($questionIds as $qid) {
                $listIdQuestion[] = [
                    "idQuestion" => $qid,
                    "mark" => 1,
                    "listChildQuestion" => []
                ];
            }

            // Prepare exam data
            $topicName = $topicNameDefault ? $topicNameDefault : "Đề thi Mixed (Single Choice + Short Answer) - " . date('Y-m-d H:i:s');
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

            // Save to ems_import_exams before calling API
            $emsImportExam = EmsImportExam::create([
                'topic_name' => $topicName,
                'ems_question_ids' => implode(',', $questionIds),
                'data_import' => json_encode($examData, JSON_UNESCAPED_UNICODE),
                'status' => 0
            ]);

            // Login to EMS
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
                Log::error("EmsRenderQuestionJobMixed: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobMixed: Exam creation - No access token in login response");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Create exam via API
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

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Update response data
            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobMixed: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $resultData = json_decode($response, true);
            $emsImportExam->update(['status' => 1]);
            
            Log::info("EmsRenderQuestionJobMixed: Successfully created mixed exam with " . count($questionIds) . " questions (randomized order). EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobMixed: Exam creation failed: " . $e->getMessage());
            if ($emsImportExam) {
                $emsImportExam->update(['status' => 2]);
            }
            return false;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception)
    {
        Log::error('EmsRenderQuestionJobMixed failed: ' . $exception->getMessage());
    }
}
