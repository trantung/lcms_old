<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\EmsQuestionPrepare;
use App\Models\EmsImportExam;
use \OpenAI;

class EmsRenderQuestionJobSingleChoiceFromText implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $textContentData;

    /**
     * Create a new job instance.
     */
    public function __construct($textContentData)
    {
        $this->textContentData = $textContentData;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            // Parse JSON string to array
            $data = json_decode($this->textContentData, true);
            
            if (!is_array($data) || empty($data['combined_text'])) {
                Log::warning('EmsRenderQuestionJobSingleChoiceFromText: Invalid text content data');
                return;
            }

            $combinedText = $data['combined_text'];
            $topic = $data['topic'] ?? 'Unknown Topic';
            $topicId = $data['topic_id'] ?? 0;
            $count = $data['count'] ?? 5;
            $level = $data['level'] ?? 1;

            // Split count: 50% comprehension, 50% application
            $comprehensionCount = ceil($count / 2);
            $applicationCount = floor($count / 2);

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';

            // Array to collect all created ems_question_ids
            $createdQuestionIds = [];
            $dataImportSample = null;
            $allQuestionsData = [];

            // Step 1: Generate COMPREHENSION questions (test understanding of the passage)
            $comprehensionPrompt = $this->createComprehensionPrompt($combinedText, $comprehensionCount, $topic);

            $comprehensionResponse = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    ["role" => "system", "content" => "You are a professional English teacher creating single choice comprehension questions based on text passages. Always respond with valid JSON only."],
                    ["role" => "user", "content" => $comprehensionPrompt]
                ],
                'temperature' => 0.7,
                'max_tokens' => 3000,
                'response_format' => ['type' => 'json_object'],
            ]);

            $comprehensionContent = $comprehensionResponse->choices[0]->message->content;
            $comprehensionQuestionsData = json_decode($comprehensionContent, true);

            if ($comprehensionQuestionsData && isset($comprehensionQuestionsData['questions']) && is_array($comprehensionQuestionsData['questions'])) {
                $allQuestionsData = array_merge($allQuestionsData, $comprehensionQuestionsData['questions']);
            }

            // Step 2: Generate APPLICATION questions (apply knowledge to real situations)
            if ($applicationCount > 0) {
                $applicationPrompt = $this->createApplicationPrompt($combinedText, $applicationCount, $topic);

                $applicationResponse = $client->chat()->create([
                    'model' => $model,
                    'messages' => [
                        ["role" => "system", "content" => "You are a professional English teacher creating practical application questions based on concepts from text passages. Always respond with valid JSON only."],
                        ["role" => "user", "content" => $applicationPrompt]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 3000,
                    'response_format' => ['type' => 'json_object'],
                ]);

                $applicationContent = $applicationResponse->choices[0]->message->content;
                $applicationQuestionsData = json_decode($applicationContent, true);

                if ($applicationQuestionsData && isset($applicationQuestionsData['questions']) && is_array($applicationQuestionsData['questions'])) {
                    $allQuestionsData = array_merge($allQuestionsData, $applicationQuestionsData['questions']);
                }
            }

            // Validate combined response
            if (empty($allQuestionsData)) {
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: No valid questions generated");
                return;
            }

            // Process each question
            foreach ($allQuestionsData as $index => $questionData) {
                DB::beginTransaction();
                try {
                    // Validate required fields
                    if (!isset($questionData['question']) || !isset($questionData['answers'])) {
                        Log::error("EmsRenderQuestionJobSingleChoiceFromText: Invalid question data at index {$index}");
                        DB::rollBack();
                        continue;
                    }

                    // Format data according to EmsQuestionPrepare structure
                    $dataImport = $this->formatDataImport($questionData, $topic, $index + 1);
                    
                    // Store sample dataImport for later use
                    if ($dataImportSample === null) {
                        $dataImportSample = $dataImport;
                    }

                    // Save to database (moodle_vocabulary_id is null for text-based questions)
                    $emsQuestionPrepare = EmsQuestionPrepare::create([
                        'moodle_vocabulary_id' => null,
                        'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                        'status' => 0,
                        'ems_question_id' => 0,
                        'openai_response' => json_encode($questionData)
                    ]);

                    DB::commit();
                    Log::info("EmsRenderQuestionJobSingleChoiceFromText: Successfully created question #{$index}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($emsQuestionPrepare);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                        $createdQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("EmsRenderQuestionJobSingleChoiceFromText: Error processing question #{$index}: " . $e->getMessage());
                }
            }

            // After creating all questions, create exam with randomized question order
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                Log::info("EmsRenderQuestionJobSingleChoiceFromText: Creating exam with " . count($createdQuestionIds) . " questions");
                $this->createEmsExam($createdQuestionIds, $dataImportSample, $topic);
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobSingleChoiceFromText: ' . $e->getMessage());
        }
    }

    /**
     * Create prompt for COMPREHENSION questions (test understanding of the passage)
     */
    private function createComprehensionPrompt($text, $count, $topic)
    {
        $prompt = "
            Based on the following text passage about \"{$topic}\", create exactly {$count} single choice COMPREHENSION questions that test understanding of the passage.

            TEXT PASSAGE:
            {$text}

            Requirements for each question:
            1. Create ONE clear question that tests comprehension of the passage
            2. Provide exactly ONE correct answer (isTrue: true)
            3. Provide 3 INCORRECT distractor answers (isTrue: false)
            4. Total answers: 4 (1 correct + 3 distractors)
            5. Make the incorrect answers plausible but clearly wrong based on the passage
            6. Questions should test: main ideas, details, inference, or vocabulary in context
            7. Create a full explanation sentence in English why the answer is correct
            8. Translate ONLY the explanation to Vietnamese

            LANGUAGE REQUIREMENTS:
            - Questions should be in VIETNAMESE but MUST include important English keywords from the passage
            - Answer options can be in Vietnamese but MUST contain key English terms/vocabulary
            - Keep important technical terms, concepts, and vocabulary in ENGLISH within Vietnamese sentences
            - Example: 'Theo bài học, renewable energy là gì?' or 'Solar panels có ưu điểm gì?'
            - answer_explanation_en: Complete sentence explaining why the answer is correct
            - answer_explanation_vi: Vietnamese translation of answer_explanation_en
            - Each question should have exactly 4 answers (1 correct + 3 distractors)

            SELF-CONTAINED QUESTION REQUIREMENTS (CRITICAL):
            - Each question MUST be completely self-contained and include ALL necessary context from the passage
            - The reader should be able to answer the question WITHOUT reading the original text passage
            - Include relevant details, facts, numbers, examples directly IN THE QUESTION itself
            - Question length is UNLIMITED - make it as long as needed to include all context
            - If the passage contains images, charts, tables, audio, or other media, DESCRIBE the content within the question itself
            - Questions MUST NOT include phrases like 'according to the chart', 'see the diagram', 'in the image above', 'listen to the audio', 'theo bài học', 'dựa vào đoạn văn', etc.
            - Think of the question as a mini-summary that includes enough information to be answered independently
            - Example: Instead of 'Renewable energy có lợi ích gì?', write 'Trong một nghiên cứu về năng lượng sạch, các nhà khoa học phát hiện renewable energy như solar panels và wind turbines có thể giảm 70% carbon emissions so với fossil fuels. Lợi ích chính của renewable energy là gì?'

            Output format (JSON only):
            {
                \"questions\": [
                    {
                        \"question\": \"Một báo cáo của Tổ chức Năng lượng Quốc tế năm 2023 cho thấy renewable energy sources như solar power và wind energy đã phát triển mạnh mẽ với tốc độ tăng trưởng 25% mỗi năm. Các công nghệ này giúp giảm 60% carbon emissions so với coal power plants truyền thống. Chi phí lắp đặt solar panels đã giảm 80% trong 10 năm qua, khiến renewable energy trở nên accessible hơn cho nhiều quốc gia. Lợi ích chính của renewable energy là gì?\",
                        \"answers\": [
                            {\"content\": \"Renewable energy rất đắt và chỉ phù hợp với các nước giàu\", \"isTrue\": false},
                            {\"content\": \"Giảm carbon emissions đáng kể và ngày càng affordable do chi phí giảm\", \"isTrue\": true},
                            {\"content\": \"Solar panels chỉ hoạt động hiệu quả vào ban đêm\", \"isTrue\": false},
                            {\"content\": \"Wind turbines gây ô nhiễm tiếng ồn và không thực sự sạch\", \"isTrue\": false}
                        ],
                        \"answer_explanation_en\": \"According to the report, renewable energy reduces carbon emissions by 60% compared to traditional coal power plants and has become more affordable with an 80% cost reduction in solar panel installation over the past decade.\",
                        \"answer_explanation_vi\": \"Theo báo cáo, năng lượng tái tạo giảm lượng khí thải carbon 60% so với các nhà máy điện than truyền thống và đã trở nên phải chăng hơn với chi phí lắp đặt tấm pin mặt trời giảm 80% trong thập kỷ qua.\"
                    }
                ]
            }

            Return ONLY valid JSON with exactly {$count} questions, NO markdown, NO code blocks, NO extra explanation.
        ";

        return $prompt;
    }

    /**
     * Create prompt for APPLICATION questions (apply knowledge to real-world situations)
     */
    private function createApplicationPrompt($text, $count, $topic)
    {
        $prompt = "
Based on the concepts and knowledge presented in the following text passage about \"{$topic}\", create exactly {$count} single choice APPLICATION questions that require learners to APPLY the knowledge to real-world practical situations.

TEXT PASSAGE:
{$text}

CRITICAL - APPLICATION QUESTION REQUIREMENTS:
1. DO NOT ask questions that merely test understanding of the passage content
2. CREATE questions that require learners to APPLY the concepts/rules/knowledge to NEW practical situations
3. If the passage explains a grammar rule (e.g., Present Simple), create questions with NEW example sentences where learners must apply that rule
4. If the passage explains a concept, create questions where learners must identify/use that concept in a NEW context
5. The question scenarios should be DIFFERENT from examples in the passage
6. Test practical application, not memorization

Requirements for each question:
1. Create ONE clear question that requires applying knowledge from the passage to a NEW situation
2. Provide exactly ONE correct answer (isTrue: true)
3. Provide 3 INCORRECT distractor answers (isTrue: false)
4. Total answers: 4 (1 correct + 3 distractors)
5. Make the incorrect answers plausible but clearly wrong based on the concept
6. Create a full explanation sentence in English why the answer is correct
7. Translate ONLY the explanation to Vietnamese

LANGUAGE REQUIREMENTS:
- Questions should be in VIETNAMESE but MUST include important English keywords
- Answer options can be in Vietnamese but MUST contain key English terms
- Keep important technical terms, concepts, and vocabulary in ENGLISH within Vietnamese sentences

EXAMPLES OF APPLICATION QUESTIONS:

Example 1 - Grammar Application:
If passage teaches: \"Present Simple is used for habits and routines\"
APPLICATION question: \"Trong các câu sau, câu nào sử dụng ĐÚNG Present Simple tense theo quy tắc về habits/routines?\"
Answers:
- \"She is going to school every day\" (isTrue: false)
- \"He goes to gym three times a week\" (isTrue: true)  
- \"They went shopping yesterday\" (isTrue: false)
- \"I will eat breakfast tomorrow\" (isTrue: false)

Example 2 - Concept Application:
If passage teaches: \"Renewable energy sources include solar, wind, and hydro power\"
APPLICATION question: \"Một công ty muốn xây dựng renewable energy project ở vùng núi cao có nhiều gió mạnh và dòng sông chảy xiết. Họ nên ưu tiên công nghệ nào?\"
Answers:
- \"Solar panels vì vùng núi có nhiều nắng\" (isTrue: false)
- \"Wind turbines và hydro power vì phù hợp với điều kiện địa hình\" (isTrue: true)
- \"Nuclear power vì hiệu quả nhất\" (isTrue: false)
- \"Fossil fuels vì dễ lắp đặt\" (isTrue: false)

Output format (JSON only):
{
    \"questions\": [
        {
            \"question\": \"[Vietnamese question with English keywords asking to apply knowledge to NEW situation]\",
            \"answers\": [
                {\"content\": \"[Answer option 1]\", \"isTrue\": false},
                {\"content\": \"[Answer option 2 - CORRECT]\", \"isTrue\": true},
                {\"content\": \"[Answer option 3]\", \"isTrue\": false},
                {\"content\": \"[Answer option 4]\", \"isTrue\": false}
            ],
            \"answer_explanation_en\": \"[English explanation why this answer correctly applies the concept]\",
            \"answer_explanation_vi\": \"[Vietnamese translation of explanation]\"
        }
    ]
}

Return ONLY valid JSON with exactly {$count} APPLICATION questions, NO markdown, NO code blocks, NO extra explanation.
";

        return $prompt;
    }

    /**
     * Format data according to EmsQuestionPrepare structure
     */
    private function formatDataImport($questionData, $topic, $questionNumber)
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

        // Build content
        $content = $questionData['question'];

        // Build solution
        $solution = '';
        if (isset($questionData['answer_explanation_en']) && isset($questionData['answer_explanation_vi'])) {
            $solution = $questionData['answer_explanation_en'] . "</p><p>Dịch: " . $questionData['answer_explanation_vi'];
        }

        return [
            "name" => "Câu hỏi trắc nghiệm về {$topic} - #{$questionNumber}",
            "description" => "",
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
            "listTag" => [],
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
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: No access token in login response");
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
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: Import failed with HTTP code {$httpCode}. Response: {$response}");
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
                Log::info("EmsRenderQuestionJobSingleChoiceFromText: Successfully imported question ID {$questionId}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobSingleChoiceFromText: Import to EMS failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create EMS exam with randomized question order
     */
    private function createEmsExam($questionIds, $dataImportSample, $topic)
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
            $topicName = "Đề thi Single Choice - {$topic} - " . date('Y-m-d H:i:s');
            $examData = [
                "name" => $topicName,
                "guide" => "<p>Hãy làm hết các câu hỏi dựa trên nội dung bài đọc</p>",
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
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: Exam creation - No access token in login response");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $bearerToken = $loginData['accessToken'];

            // Step 6: Create exam via API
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

            // Step 7: Update response data
            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobSingleChoiceFromText: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $emsImportExam->update(['status' => 1]);
            Log::info("EmsRenderQuestionJobSingleChoiceFromText: Successfully created exam with " . count($questionIds) . " questions. EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobSingleChoiceFromText: Exam creation failed: " . $e->getMessage());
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
        Log::error('EmsRenderQuestionJobSingleChoiceFromText failed: ' . $exception->getMessage());
    }
}

