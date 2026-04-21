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

class EmsRenderQuestionJobShortAnswerFromText implements ShouldQueue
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
                Log::warning('EmsRenderQuestionJobShortAnswerFromText: Invalid text content data');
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
                    ["role" => "system", "content" => "You are a professional English teacher creating fill-in-the-blank comprehension questions based on text passages. Always respond with valid JSON only."],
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
                Log::error("EmsRenderQuestionJobShortAnswerFromText: No valid questions generated");
                return;
            }

            Log::info("EmsRenderQuestionJobShortAnswerFromText: All questions data: " . json_encode($allQuestionsData));

            // Process each question
            foreach ($allQuestionsData as $index => $questionData) {
                DB::beginTransaction();
                try {
                    // Validate required fields
                    if (!isset($questionData['question']) || !isset($questionData['answer'])) {
                        Log::error("EmsRenderQuestionJobShortAnswerFromText: Invalid question data at index {$index}");
                        DB::rollBack();
                        continue;
                    }

                    // Validate that question contains " ___ "
                    if (strpos($questionData['question'], ' ___ ') === false) {
                        Log::error("EmsRenderQuestionJobShortAnswerFromText: Question does not contain ' ___ ' at index {$index}");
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
                    Log::info("EmsRenderQuestionJobShortAnswerFromText: Successfully created question #{$index}");

                    // Import to EMS immediately
                    $importSuccess = $this->importToEms($emsQuestionPrepare);
                    
                    // Collect the ems_question_id if import was successful
                    if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                        $createdQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("EmsRenderQuestionJobShortAnswerFromText: Error processing question #{$index}: " . $e->getMessage());
                }
            }

            // After creating all questions, create exam with randomized question order
            if (!empty($createdQuestionIds) && $dataImportSample !== null) {
                Log::info("EmsRenderQuestionJobShortAnswerFromText: Creating exam with " . count($createdQuestionIds) . " questions");
                $this->createEmsExam($createdQuestionIds, $dataImportSample, $topic);
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobShortAnswerFromText: ' . $e->getMessage());
        }
    }

    /**
     * Create prompt for COMPREHENSION questions (test understanding of the passage)
     */
    private function createComprehensionPrompt($text, $count, $topic)
    {
        $prompt = "
Based on the following text passage about \"{$topic}\", create exactly {$count} fill-in-the-blank COMPREHENSION questions that test understanding of the passage.

TEXT PASSAGE:
{$text}

Requirements for each question:
1. Create ONE sentence with a blank where a key English word/phrase from the passage should go
2. The blank MUST be represented by \" ___ \" (space underscore space) - exactly this format
3. The sentence should provide enough context based on the passage
4. The answer should be an ENGLISH word or short phrase directly from or related to the passage
5. Create the FULL ANSWER sentence in English (with the answer filled in)
6. Translate ONLY the FULL ANSWER sentence to Vietnamese
7. Provide multiple acceptable answer variations if applicable

LANGUAGE REQUIREMENTS:
- Questions should be in VIETNAMESE but the ANSWER (the blank) MUST be an ENGLISH keyword/term
- The blank ___ should be filled with an important English vocabulary word from the passage
- Keep the question in Vietnamese to test vocabulary understanding
- Example: 'Năng lượng từ mặt trời được gọi là ___' (Answer: 'solar energy')
- answer: The correct ENGLISH word or phrase
- answer_variations: Array of acceptable ENGLISH answer variations (if any)
- answer_full_en: Complete English sentence with answer filled in (NO ___ blank)
- answer_full_vi: Vietnamese translation of answer_full_en (complete sentence, NO ___ blank)

SELF-CONTAINED QUESTION REQUIREMENTS (CRITICAL):
- Each question MUST be completely self-contained and include ALL necessary context from the passage
- The reader should be able to answer the question WITHOUT reading the original text passage
- Include relevant details, facts, numbers, examples directly IN THE QUESTION itself
- Question length is UNLIMITED - make it as long as needed to include all context
- If the passage contains images, charts, tables, audio, or other media, DESCRIBE the content within the question itself
- Questions MUST NOT include phrases like 'according to the chart', 'see the diagram', 'in the image above', 'listen to the audio', 'theo bài học', 'dựa vào đoạn văn', etc.
- Think of the question as a mini-summary that includes enough information to be answered independently
- Example: Instead of 'Năng lượng từ mặt trời được gọi là ___', write 'Một nghiên cứu về các nguồn năng lượng sạch cho thấy công nghệ chuyển đổi ánh sáng mặt trời thành điện năng thông qua photovoltaic cells được gọi là ___'

Output format (JSON only):
{
    \"questions\": [
        {
            \"question\": \"English sentence with ___ in the middle.\",
            \"answer\": \"the correct word or phrase\",
            \"answer_variations\": [\"variation1\", \"variation2\"],
            \"answer_full_en\": \"Complete English sentence with the answer filled in.\",
            \"answer_full_vi\": \"Câu tiếng Việt hoàn chỉnh đã điền từ vào.\"
        }
    ]
}

Example:
{
    \"questions\": [
        {
            \"question\": \"Ở một vùng quê thuộc miền Bắc Việt Nam, người dân chủ yếu sống bằng nghề trồng lúa nước và chăn nuôi gia súc. Đây là ngành kinh tế chiếm 80% thu nhập của dân cư địa phương trong hơn 200 năm qua. Ngành công nghiệp chính của vùng này được gọi là ___ .\",
            \"answer\": \"agriculture\",
            \"answer_variations\": [\"farming\", \"agricultural production\"],
            \"answer_full_en\": \"The main industry of this region is agriculture.\",
            \"answer_full_vi\": \"Ngành công nghiệp chính của vùng này là nông nghiệp.\"
        },
        {
            \"question\": \"Một dự án năng lượng tái tạo tại Bạc Liêu đã lắp đặt hơn 60 thiết bị cao 80 mét với cánh quạt lớn để khai thác sức gió từ biển Đông. Mỗi thiết bị có thể tạo ra 2.5 MW điện năng. Các thiết bị này được gọi là ___ .\",
            \"answer\": \"wind turbines\",
            \"answer_variations\": [\"windmills\", \"wind generators\", \"wind power generators\"],
            \"answer_full_en\": \"These devices are called wind turbines.\",
            \"answer_full_vi\": \"Các thiết bị này được gọi là tuabin gió.\"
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
Based on the concepts and knowledge presented in the following text passage about \"{$topic}\", create exactly {$count} fill-in-the-blank APPLICATION questions that require learners to APPLY the knowledge to real-world practical situations.

TEXT PASSAGE:
{$text}

CRITICAL - APPLICATION QUESTION REQUIREMENTS:
1. DO NOT ask questions that merely test understanding of the passage content
2. CREATE questions that require learners to APPLY the concepts/rules/knowledge to NEW practical situations
3. If the passage explains a grammar rule (e.g., Present Simple), create questions with NEW example sentences where learners must apply that rule by filling in the correct form
4. If the passage explains a concept, create questions where learners must identify/use that concept in a NEW context
5. The question scenarios should be DIFFERENT from examples in the passage
6. Test practical application, not memorization
7. The blank MUST be represented by \" ___ \" (space underscore space) - exactly this format
8. The answer should be an ENGLISH word or phrase that applies the concept

Requirements for each question:
1. Create ONE sentence with a blank \" ___ \" where learners must apply knowledge
2. The blank requires APPLYING a concept/rule from the passage to a NEW situation
3. The answer should be an ENGLISH word or short phrase
4. Create the FULL ANSWER sentence in English (with the answer filled in)
5. Translate ONLY the FULL ANSWER sentence to Vietnamese
6. Provide multiple acceptable answer variations if applicable

LANGUAGE REQUIREMENTS:
- Questions should be in VIETNAMESE but the ANSWER (the blank) MUST be an ENGLISH keyword/term
- The blank ___ should be filled by APPLYING knowledge from the passage
- Keep the question in Vietnamese to test application understanding
- Example: 'Trong câu \"She ___ to work by bus every morning\", điền dạng đúng của động từ \"go\" theo Present Simple tense' (Answer: 'goes')

EXAMPLES OF APPLICATION QUESTIONS:

Example 1 - Grammar Application:
If passage teaches: \"Present Simple uses base verb + s/es for he/she/it\"
APPLICATION question: \"John ___ breakfast at 7 AM every day. Điền dạng đúng của động từ 'eat' theo quy tắc Present Simple.\"
Answer: \"eats\"
Answer variations: []
Answer full EN: \"John eats breakfast at 7 AM every day.\"
Answer full VI: \"John ăn sáng lúc 7 giờ sáng mỗi ngày.\"

Example 2 - Concept Application:
If passage teaches: \"Photosynthesis is the process plants use sunlight to make food\"
APPLICATION question: \"Cây xanh trong vườn sử dụng ánh sáng mặt trời để tạo ra năng lượng thông qua quá trình ___ . Điền thuật ngữ khoa học.\"
Answer: \"photosynthesis\"
Answer variations: []
Answer full EN: \"Green plants in the garden use sunlight to create energy through the process of photosynthesis.\"
Answer full VI: \"Cây xanh trong vườn sử dụng ánh sáng mặt trời để tạo ra năng lượng thông qua quá trình quang hợp.\"

Example 3 - Rule Application:
If passage teaches: \"Comparative adjectives: add -er for short adjectives, 'more' for long adjectives\"
APPLICATION question: \"This book is ___ than that one. Điền dạng so sánh đúng của tính từ 'interesting'.\"
Answer: \"more interesting\"
Answer variations: []
Answer full EN: \"This book is more interesting than that one.\"
Answer full VI: \"Cuốn sách này thú vị hơn cuốn kia.\"

Output format (JSON only):
{
    \"questions\": [
        {
            \"question\": \"[Vietnamese sentence with ___ requiring knowledge application]\",
            \"answer\": \"the correct word or phrase applying the concept\",
            \"answer_variations\": [\"variation1\", \"variation2\"],
            \"answer_full_en\": \"Complete English sentence with the answer filled in.\",
            \"answer_full_vi\": \"Câu tiếng Việt hoàn chỉnh đã điền từ vào.\"
        }
    ]
}

Return ONLY valid JSON with exactly {$count} APPLICATION questions, NO markdown, NO code blocks, NO extra explanation.
";

        return $prompt;
    }

    /**
     * Format data according to EmsQuestionPrepare structure for Short Answer
     */
    private function formatDataImport($questionData, $topic, $questionNumber)
    {
        // Prepare listKeyword
        $listKeyword = [$questionData['answer']];
        
        // Add variations if provided
        if (isset($questionData['answer_variations']) && is_array($questionData['answer_variations'])) {
            $listKeyword = array_merge($listKeyword, $questionData['answer_variations']);
        }

        // Remove duplicates and filter empty values
        $listKeyword = array_values(array_unique(array_filter($listKeyword)));

        // Build content
        $content = $questionData['question'];

        // Build solution
        $solution = '';
        if (isset($questionData['answer_full_en']) && isset($questionData['answer_full_vi'])) {
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
        }

        return [
            "name" => "Câu hỏi điền từ về {$topic} - #{$questionNumber}",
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
            "description" => "",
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
                Log::error("EmsRenderQuestionJobShortAnswerFromText: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobShortAnswerFromText: No access token in login response");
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
                Log::error("EmsRenderQuestionJobShortAnswerFromText: Import failed with HTTP code {$httpCode}. Response: {$response}");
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
                Log::info("EmsRenderQuestionJobShortAnswerFromText: Successfully imported question ID {$questionId}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobShortAnswerFromText: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobShortAnswerFromText: Import to EMS failed: " . $e->getMessage());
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
            $topicName = "Đề thi Short Answer - {$topic} - " . date('Y-m-d H:i:s');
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
                Log::error("EmsRenderQuestionJobShortAnswerFromText: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobShortAnswerFromText: Exam creation - No access token in login response");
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
                Log::error("EmsRenderQuestionJobShortAnswerFromText: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $emsImportExam->update(['status' => 1]);
            Log::info("EmsRenderQuestionJobShortAnswerFromText: Successfully created exam with " . count($questionIds) . " questions. EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobShortAnswerFromText: Exam creation failed: " . $e->getMessage());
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
        Log::error('EmsRenderQuestionJobShortAnswerFromText failed: ' . $exception->getMessage());
    }
}

