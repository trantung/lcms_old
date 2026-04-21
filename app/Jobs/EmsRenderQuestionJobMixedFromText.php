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

class EmsRenderQuestionJobMixedFromText implements ShouldQueue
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
                Log::warning('EmsRenderQuestionJobMixedFromText: Invalid text content data');
                return;
            }

            $combinedText = $data['combined_text'];
            $topic = $data['topic'] ?? 'Unknown Topic';
            $topicId = $data['topic_id'] ?? 0;
            $count = $data['count'] ?? 10;
            $level = $data['level'] ?? 1;

            // Split count between single choice and short answer (roughly 50-50)
            $singleChoiceCount = ceil($count / 2);
            $shortAnswerCount = floor($count / 2);

            // Further split each type: 50% comprehension, 50% application
            $scComprehensionCount = ceil($singleChoiceCount / 2);
            $scApplicationCount = floor($singleChoiceCount / 2);
            $saComprehensionCount = ceil($shortAnswerCount / 2);
            $saApplicationCount = floor($shortAnswerCount / 2);

            // OpenAI client setup
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';

            // Array to collect all created ems_question_ids
            $allQuestionIds = [];
            $dataImportSample = null;

            // Step 1A: Generate Single Choice COMPREHENSION questions
            $scComprehensionPrompt = $this->createSingleChoiceComprehensionPrompt($combinedText, $scComprehensionCount, $topic);
            
            $scComprehensionResponse = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    ["role" => "system", "content" => "You are a professional English teacher creating single choice comprehension questions based on text passages. Always respond with valid JSON only."],
                    ["role" => "user", "content" => $scComprehensionPrompt]
                ],
                'temperature' => 0.7,
                'max_tokens' => 3000,
                'response_format' => ['type' => 'json_object'],
            ]);

            $scComprehensionContent = $scComprehensionResponse->choices[0]->message->content;
            $scComprehensionQuestionsData = json_decode($scComprehensionContent, true);

            // Process Single Choice COMPREHENSION questions
            if ($scComprehensionQuestionsData && isset($scComprehensionQuestionsData['questions']) && is_array($scComprehensionQuestionsData['questions'])) {
                foreach ($scComprehensionQuestionsData['questions'] as $index => $questionData) {
                    DB::beginTransaction();
                    try {
                        if (!isset($questionData['question']) || !isset($questionData['answers'])) {
                            Log::error("EmsRenderQuestionJobMixedFromText: Invalid SC question data at index {$index}");
                            DB::rollBack();
                            continue;
                        }

                        $dataImport = $this->formatSingleChoiceDataImport($questionData, $topic, $index + 1);
                        
                        if ($dataImportSample === null) {
                            $dataImportSample = $dataImport;
                        }

                        $emsQuestionPrepare = EmsQuestionPrepare::create([
                            'moodle_vocabulary_id' => null,
                            'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                            'status' => 0,
                            'ems_question_id' => 0,
                            'openai_response' => json_encode($questionData)
                        ]);

                        DB::commit();
                        Log::info("EmsRenderQuestionJobMixedFromText: Successfully created SC question #{$index}");

                        $importSuccess = $this->importToEms($emsQuestionPrepare);
                        
                        if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                            $allQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                        }

                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error("EmsRenderQuestionJobMixedFromText: Error processing SC comprehension question #{$index}: " . $e->getMessage());
                    }
                }
            }

            // Step 1B: Generate Single Choice APPLICATION questions
            if ($scApplicationCount > 0) {
                $scApplicationPrompt = $this->createSingleChoiceApplicationPrompt($combinedText, $scApplicationCount, $topic);
                
                $scApplicationResponse = $client->chat()->create([
                    'model' => $model,
                    'messages' => [
                        ["role" => "system", "content" => "You are a professional English teacher creating practical application questions based on concepts from text passages. Always respond with valid JSON only."],
                        ["role" => "user", "content" => $scApplicationPrompt]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 3000,
                    'response_format' => ['type' => 'json_object'],
                ]);

                $scApplicationContent = $scApplicationResponse->choices[0]->message->content;
                $scApplicationQuestionsData = json_decode($scApplicationContent, true);

                // Process Single Choice APPLICATION questions
                if ($scApplicationQuestionsData && isset($scApplicationQuestionsData['questions']) && is_array($scApplicationQuestionsData['questions'])) {
                    foreach ($scApplicationQuestionsData['questions'] as $index => $questionData) {
                        DB::beginTransaction();
                        try {
                            if (!isset($questionData['question']) || !isset($questionData['answers'])) {
                                Log::error("EmsRenderQuestionJobMixedFromText: Invalid SC application question data at index {$index}");
                                DB::rollBack();
                                continue;
                            }

                            $dataImport = $this->formatSingleChoiceDataImport($questionData, $topic, $scComprehensionCount + $index + 1);
                            
                            if ($dataImportSample === null) {
                                $dataImportSample = $dataImport;
                            }

                            $emsQuestionPrepare = EmsQuestionPrepare::create([
                                'moodle_vocabulary_id' => null,
                                'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                                'status' => 0,
                                'ems_question_id' => 0,
                                'openai_response' => json_encode($questionData)
                            ]);

                            DB::commit();
                            Log::info("EmsRenderQuestionJobMixedFromText: Successfully created SC application question #{$index}");

                            $importSuccess = $this->importToEms($emsQuestionPrepare);
                            
                            if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                                $allQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                            }

                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error("EmsRenderQuestionJobMixedFromText: Error processing SC application question #{$index}: " . $e->getMessage());
                        }
                    }
                }
            }

            // Step 2A: Generate Short Answer COMPREHENSION questions
            $saComprehensionPrompt = $this->createShortAnswerComprehensionPrompt($combinedText, $saComprehensionCount, $topic);
            
            $saComprehensionResponse = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    ["role" => "system", "content" => "You are a professional English teacher creating fill-in-the-blank comprehension questions based on text passages. Always respond with valid JSON only."],
                    ["role" => "user", "content" => $saComprehensionPrompt]
                ],
                'temperature' => 0.7,
                'max_tokens' => 3000,
                'response_format' => ['type' => 'json_object'],
            ]);

            $saComprehensionContent = $saComprehensionResponse->choices[0]->message->content;
            $saComprehensionQuestionsData = json_decode($saComprehensionContent, true);

            // Process Short Answer COMPREHENSION questions
            if ($saComprehensionQuestionsData && isset($saComprehensionQuestionsData['questions']) && is_array($saComprehensionQuestionsData['questions'])) {
                foreach ($saComprehensionQuestionsData['questions'] as $index => $questionData) {
                    DB::beginTransaction();
                    try {
                        if (!isset($questionData['question']) || !isset($questionData['answer'])) {
                            Log::error("EmsRenderQuestionJobMixedFromText: Invalid SA question data at index {$index}");
                            DB::rollBack();
                            continue;
                        }

                        if (strpos($questionData['question'], ' ___ ') === false) {
                            Log::error("EmsRenderQuestionJobMixedFromText: SA question does not contain ' ___ ' at index {$index}");
                            DB::rollBack();
                            continue;
                        }

                        $dataImport = $this->formatShortAnswerDataImport($questionData, $topic, $singleChoiceCount + $index + 1);
                        
                        if ($dataImportSample === null) {
                            $dataImportSample = $dataImport;
                        }

                        $emsQuestionPrepare = EmsQuestionPrepare::create([
                            'moodle_vocabulary_id' => null,
                            'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                            'status' => 0,
                            'ems_question_id' => 0,
                            'openai_response' => json_encode($questionData)
                        ]);

                        DB::commit();
                        Log::info("EmsRenderQuestionJobMixedFromText: Successfully created SA question #{$index}");

                        $importSuccess = $this->importToEms($emsQuestionPrepare);
                        
                        if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                            $allQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                        }

                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error("EmsRenderQuestionJobMixedFromText: Error processing SA comprehension question #{$index}: " . $e->getMessage());
                    }
                }
            }

            // Step 2B: Generate Short Answer APPLICATION questions
            if ($saApplicationCount > 0) {
                $saApplicationPrompt = $this->createShortAnswerApplicationPrompt($combinedText, $saApplicationCount, $topic);
                
                $saApplicationResponse = $client->chat()->create([
                    'model' => $model,
                    'messages' => [
                        ["role" => "system", "content" => "You are a professional English teacher creating practical application questions based on concepts from text passages. Always respond with valid JSON only."],
                        ["role" => "user", "content" => $saApplicationPrompt]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 3000,
                    'response_format' => ['type' => 'json_object'],
                ]);

                $saApplicationContent = $saApplicationResponse->choices[0]->message->content;
                $saApplicationQuestionsData = json_decode($saApplicationContent, true);

                // Process Short Answer APPLICATION questions
                if ($saApplicationQuestionsData && isset($saApplicationQuestionsData['questions']) && is_array($saApplicationQuestionsData['questions'])) {
                    foreach ($saApplicationQuestionsData['questions'] as $index => $questionData) {
                        DB::beginTransaction();
                        try {
                            if (!isset($questionData['question']) || !isset($questionData['answer'])) {
                                Log::error("EmsRenderQuestionJobMixedFromText: Invalid SA application question data at index {$index}");
                                DB::rollBack();
                                continue;
                            }

                            if (strpos($questionData['question'], ' ___ ') === false) {
                                Log::error("EmsRenderQuestionJobMixedFromText: SA application question does not contain ' ___ ' at index {$index}");
                                DB::rollBack();
                                continue;
                            }

                            $dataImport = $this->formatShortAnswerDataImport($questionData, $topic, $singleChoiceCount + $saComprehensionCount + $index + 1);
                            
                            if ($dataImportSample === null) {
                                $dataImportSample = $dataImport;
                            }

                            $emsQuestionPrepare = EmsQuestionPrepare::create([
                                'moodle_vocabulary_id' => null,
                                'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE),
                                'status' => 0,
                                'ems_question_id' => 0,
                                'openai_response' => json_encode($questionData)
                            ]);

                            DB::commit();
                            Log::info("EmsRenderQuestionJobMixedFromText: Successfully created SA application question #{$index}");

                            $importSuccess = $this->importToEms($emsQuestionPrepare);
                            
                            if ($importSuccess && $emsQuestionPrepare->ems_question_id > 0) {
                                $allQuestionIds[] = $emsQuestionPrepare->ems_question_id;
                            }

                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error("EmsRenderQuestionJobMixedFromText: Error processing SA application question #{$index}: " . $e->getMessage());
                        }
                    }
                }
            }

            // Step 3: Create ONE exam with ALL questions (randomized)
            if (!empty($allQuestionIds) && $dataImportSample !== null) {
                Log::info("EmsRenderQuestionJobMixedFromText: Creating mixed exam with " . count($allQuestionIds) . " questions");
                $this->createEmsExam($allQuestionIds, $dataImportSample, $topic);
            }

        } catch (\Exception $e) {
            Log::error('EmsRenderQuestionJobMixedFromText: ' . $e->getMessage());
        }
    }

    /**
     * Create prompt for Single Choice COMPREHENSION questions
     */
    private function createSingleChoiceComprehensionPrompt($text, $count, $topic)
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

SELF-CONTAINED QUESTION REQUIREMENTS (CRITICAL):
- Each question MUST be completely self-contained and include ALL necessary context from the passage
- The reader should be able to answer the question WITHOUT reading the original text passage
- Include relevant details, facts, numbers, examples directly IN THE QUESTION itself
- Question length is UNLIMITED - make it as long as needed to include all context
- If the passage contains images, charts, tables, audio, or other media, DESCRIBE the content within the question itself
- Questions MUST NOT include phrases like 'according to the chart', 'see the diagram', 'in the image above', 'listen to the audio', 'theo bài học', 'dựa vào đoạn văn', etc.
- Think of the question as a mini-summary that includes enough information to be answered independently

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

Return ONLY valid JSON with exactly {$count} questions.
";

        return $prompt;
    }

    /**
     * Create prompt for Single Choice APPLICATION questions
     */
    private function createSingleChoiceApplicationPrompt($text, $count, $topic)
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

Return ONLY valid JSON with exactly {$count} APPLICATION questions.
";

        return $prompt;
    }

    /**
     * Create prompt for Short Answer COMPREHENSION questions
     */
    private function createShortAnswerComprehensionPrompt($text, $count, $topic)
    {
        $prompt = "
Based on the following text passage about \"{$topic}\", create exactly {$count} fill-in-the-blank COMPREHENSION questions that test understanding of the passage.

TEXT PASSAGE:
{$text}

Requirements for each question:
1. Create ONE sentence with a blank where a key English word/phrase from the passage should go
2. The blank MUST be represented by \" ___ \" (space underscore space)
3. The answer should be an ENGLISH word or short phrase directly from or related to the passage
4. Create the FULL ANSWER sentence in English (with the answer filled in)
5. Translate ONLY the FULL ANSWER sentence to Vietnamese

LANGUAGE REQUIREMENTS:
- Questions should be in VIETNAMESE but the ANSWER (the blank) MUST be an ENGLISH keyword/term
- The blank ___ should be filled with an important English vocabulary word from the passage
- Keep the question in Vietnamese to test vocabulary understanding
- Example: 'Năng lượng từ mặt trời được gọi là ___' (Answer: 'solar energy')

SELF-CONTAINED QUESTION REQUIREMENTS (CRITICAL):
- Each question MUST be completely self-contained and include ALL necessary context from the passage
- The reader should be able to answer the question WITHOUT reading the original text passage
- Include relevant details, facts, numbers, examples directly IN THE QUESTION itself
- Question length is UNLIMITED - make it as long as needed to include all context
- If the passage contains images, charts, tables, audio, or other media, DESCRIBE the content within the question itself
- Questions MUST NOT include phrases like 'according to the chart', 'see the diagram', 'in the image above', 'listen to the audio', 'theo bài học', 'dựa vào đoạn văn', etc.
- Think of the question as a mini-summary that includes enough information to be answered independently

Output format (JSON only):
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

Return ONLY valid JSON with exactly {$count} questions.
";

        return $prompt;
    }

    /**
     * Create prompt for Short Answer APPLICATION questions
     */
    private function createShortAnswerApplicationPrompt($text, $count, $topic)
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

Return ONLY valid JSON with exactly {$count} APPLICATION questions.
";

        return $prompt;
    }

    /**
     * Format data for Single Choice questions
     */
    private function formatSingleChoiceDataImport($questionData, $topic, $questionNumber)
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

        $content = $questionData['question'];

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
     * Format data for Short Answer questions
     */
    private function formatShortAnswerDataImport($questionData, $topic, $questionNumber)
    {
        $listKeyword = [$questionData['answer']];
        
        if (isset($questionData['answer_variations']) && is_array($questionData['answer_variations'])) {
            $listKeyword = array_merge($listKeyword, $questionData['answer_variations']);
        }

        $listKeyword = array_values(array_unique(array_filter($listKeyword)));

        $content = $questionData['question'];

        $solution = '';
        if (isset($questionData['answer_full_en']) && isset($questionData['answer_full_vi'])) {
            $solution = $questionData['answer_full_en'] . "</p><p>Dịch: " . $questionData['answer_full_vi'];
        }

        return [
            "name" => "Câu hỏi điền từ về {$topic} - #{$questionNumber}",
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
                Log::error("EmsRenderQuestionJobMixedFromText: Login failed with HTTP code {$loginHttpCode}");
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobMixedFromText: No access token in login response");
                return false;
            }

            $bearerToken = $loginData['accessToken'];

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
                Log::error("EmsRenderQuestionJobMixedFromText: Import failed with HTTP code {$httpCode}. Response: {$response}");
                return false;
            }

            $resultData = json_decode($response, true);

            if (isset($resultData['data']['idQuestion'])) {
                $questionId = $resultData['data']['idQuestion'];
                $emsQuestionPrepare->update([
                    'ems_question_id' => $questionId,
                    'status' => 2
                ]);
                Log::info("EmsRenderQuestionJobMixedFromText: Successfully imported question ID {$questionId}");
                return true;
            } else {
                Log::error("EmsRenderQuestionJobMixedFromText: No idQuestion in response. Response: {$response}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobMixedFromText: Import to EMS failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create EMS exam with randomized question order (Mixed: Single Choice + Short Answer)
     */
    private function createEmsExam($questionIds, $dataImportSample, $topic)
    {
        $emsImportExam = null;
        
        try {
            // Randomize question order
            shuffle($questionIds);
            
            $listIdQuestion = [];
            foreach ($questionIds as $qid) {
                $listIdQuestion[] = [
                    "idQuestion" => $qid,
                    "mark" => 1,
                    "listChildQuestion" => []
                ];
            }

            $topicName = "Đề thi Mixed (SC + SA) - {$topic} - " . date('Y-m-d H:i:s');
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

            $emsImportExam = EmsImportExam::create([
                'topic_name' => $topicName,
                'ems_question_ids' => implode(',', $questionIds),
                'data_import' => json_encode($examData, JSON_UNESCAPED_UNICODE),
                'status' => 0
            ]);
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
                Log::error("EmsRenderQuestionJobMixedFromText: Exam creation - Login failed with HTTP code {$loginHttpCode}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                Log::error("EmsRenderQuestionJobMixedFromText: Exam creation - No access token in login response");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $bearerToken = $loginData['accessToken'];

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

            $emsImportExam->update([
                'data_response' => $response
            ]);

            if ($httpCode !== 200 && $httpCode !== 201) {
                Log::error("EmsRenderQuestionJobMixedFromText: Exam creation failed with HTTP code {$httpCode}. Response: {$response}");
                $emsImportExam->update(['status' => 2]);
                return false;
            }

            $emsImportExam->update(['status' => 1]);
            Log::info("EmsRenderQuestionJobMixedFromText: Successfully created mixed exam with " . count($questionIds) . " questions. EmsImportExam ID: {$emsImportExam->id}");
            
            return true;

        } catch (\Exception $e) {
            Log::error("EmsRenderQuestionJobMixedFromText: Exam creation failed: " . $e->getMessage());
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
        Log::error('EmsRenderQuestionJobMixedFromText failed: ' . $exception->getMessage());
    }
}

