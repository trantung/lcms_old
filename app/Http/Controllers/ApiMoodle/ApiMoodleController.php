<?php

namespace App\Http\Controllers\ApiMoodle;

use Illuminate\Http\Request;
use App\Models\OpenAiContext;
use App\Models\Category;
use App\Models\MoodleTopic;
use App\Models\MoodleVocabulary;
use App\Http\Controllers\BaseApiController;
use App\Jobs\EmsRenderQuestionJobSingleChoice;
use App\Jobs\EmsRenderQuestionJobShortAnswer;
use App\Jobs\EmsRenderQuestionJobMixed;
use \OpenAI;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiMoodleController extends BaseApiController
{
    public function moodleGenerateVocalbulary(Request $request)
    {
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $count = request()->input('count') ?? 1;
        $mixed = request()->input('mixed') ?? 0;
        $level = request()->input('level') ?? 1; // 1: Vocabulary, 2: Collocations
        // Nhận topic_id (có thể là "1" hoặc "1,2,3,4") hoặc topic name
        $topicId = request()->input('topic_id') ?? null;
        // Nếu topic_id là chuỗi rỗng, set về null
        if (empty($topicId)) {
            $topicId = null;
        }
        $topicName = request()->input('topic') ?? '';
        
        // Xác định topic chính để lưu vocabulary mới
        $mainTopicId = null;
        
        $checkTopicExist = MoodleTopic::where('code', Str::slug($topicName))->first();
        if($checkTopicExist) {
            $moodleTopic = $checkTopicExist;
        } else {
            $moodleTopic = MoodleTopic::create(['name' => $topicName, 'code' => Str::slug($topicName)]);
        }
        // Generate prompt với topicId và level để tránh trùng lặp
        // topicId có thể là "1,2,3,4" để tránh trùng với nhiều topics
        // level: 1 = Vocabulary, 2 = Collocations
        $initialPrompt = MoodleVocabulary::generatePrompt($topicId, $count, $level, $topicName);
        
        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ["role" => "system", "content" => "You are a JSON generator that always outputs valid JSON only."],
                ["role" => "user", "content" => $initialPrompt]
            ],
            'temperature' => 0,
            'max_tokens' => 2500,
            'response_format' => ['type' => 'json_object'],
        ]);

        $data = json_decode($response->choices[0]->message->content, true);
        
        // Khởi tạo mảng để lưu vocabulary IDs
        $moodleVocabularyIds = [];
        
        // Chuẩn hóa dữ liệu response
        $res = [];
        if(!isset($data['vocabulary'])) {
            $res['vocabulary'][] = $data;
        } else {
            $res = $data;
        }
        
        // Lưu vocabulary vào database nếu có
        if(isset($res['vocabulary']) && is_array($res['vocabulary'])) {
            foreach($res['vocabulary'] as $item) {
                // Kiểm tra xem item có đầy đủ thông tin cần thiết không
                if(isset($item['Term'])) {
                    $moodleVocabulary = MoodleVocabulary::updateOrCreate(
                        ['name' => $item['Term'], 'moodle_topic_id' => $moodleTopic->id],
                        [
                            'definition_vi' => $item['definition_vi'] ?? '', 
                            'definition_en' => $item['definition_en'] ?? '', 
                            'example_vi' => $item['Example_vi'] ?? '', 
                            'example_en' => $item['Example_en'] ?? '', 
                            'transcription' => $item['transcription'] ?? ''
                        ]
                    );
                    $moodleVocabularyIds[] = $moodleVocabulary->id;
                }
            }
        }
        //save topic
        $emsRenderQuestion = request()->input('ems_render_question') ?? 1;
        $this->runJobEmsquestion($emsRenderQuestion, json_encode($moodleVocabularyIds));
        
        // If mixed=1, also generate questions from text content in steps_content
        if ($mixed == 1) {
            $stepsContent = request()->input('steps_content') ?? [];
            
            if (!empty($stepsContent) && is_array($stepsContent)) {
                // Filter and combine text content from type="text" items
                $textContents = [];
                foreach ($stepsContent as $step) {
                    if (isset($step['type']) && $step['type'] === 'text' && !empty($step['content_paragraphs'])) {
                        $textContents[] = strip_tags($step['content_paragraphs']);
                    }
                }
                
                // Only proceed if we have text content
                if (!empty($textContents)) {
                    // Combine all text content into one
                    $combinedText = implode("\n\n", $textContents);
                    
                    // Prepare data for job
                    $textContentData = [
                        'combined_text' => $combinedText,
                        'topic' => $topicName,
                        'topic_id' => $moodleTopic->id,
                        'count' => $count,
                        'level' => $level
                    ];
                    
                    // Dispatch job for text-based questions with the same ems_render_question type
                    $this->runJobEmsQuestionFromText($emsRenderQuestion, json_encode($textContentData));
                    
                    // Add info to response
                    $res['text_questions_queued'] = true;
                    $res['text_length'] = strlen($combinedText);
                }
            }
        }
        
        return $this->responseSuccess(200, $res);
    }

    public function runJobEmsquestion($emsRenderQuestion, $moodleVocabularyIds)
    {
        if($emsRenderQuestion == 2) {
            dispatch(new EmsRenderQuestionJobSingleChoice($moodleVocabularyIds));
        }
        if($emsRenderQuestion == 3) {
            dispatch(new EmsRenderQuestionJobShortAnswer($moodleVocabularyIds));
        }
        if($emsRenderQuestion == 4) {
            // Dispatch Mixed job - creates both Single Choice and Short Answer questions
            // Then combines them into ONE exam with randomized order
            dispatch(new EmsRenderQuestionJobMixed($moodleVocabularyIds));
        }
        return true;
    }

    /**
     * Generate questions from text content in steps_content
     * Filters type="text" items, combines their content_paragraphs, and creates questions
     */
    public function moodleGenerateQuestionFromText(Request $request)
    {
        try {
            // Get request data
            $count = $request->input('count') ?? 10;
            $topic = $request->input('topic') ?? '';
            $topicId = $request->input('topic_id') ?? '';
            $level = $request->input('level') ?? 1;
            $stepsContent = $request->input('steps_content') ?? [];
            $emsRenderQuestion = $request->input('ems_render_question') ?? 1;
            
            // Validate steps_content
            if (empty($stepsContent) || !is_array($stepsContent)) {
                return $this->responseError(400, 'steps_content is required and must be an array');
            }
            
            // Filter and combine text content from type="text" items
            $textContents = [];
            foreach ($stepsContent as $step) {
                if (isset($step['type']) && $step['type'] === 'text' && !empty($step['content_paragraphs'])) {
                    $textContents[] = strip_tags($step['content_paragraphs']);
                }
            }
            
            if (empty($textContents)) {
                return $this->responseError(400, 'No text content found in steps_content with type="text"');
            }
            
            // Combine all text content into one
            $combinedText = implode("\n\n", $textContents);
            
            // Create or find topic
            $checkTopicExist = MoodleTopic::where('code', Str::slug($topic))->first();
            if($checkTopicExist) {
                $moodleTopic = $checkTopicExist;
            } else {
                $moodleTopic = MoodleTopic::create(['name' => $topic, 'code' => Str::slug($topic)]);
            }
            
            // Prepare data for job
            $textContentData = [
                'combined_text' => $combinedText,
                'topic' => $topic,
                'topic_id' => $moodleTopic->id,
                'count' => $count,
                'level' => $level
            ];
            
            // Dispatch job based on ems_render_question type
            $this->runJobEmsQuestionFromText($emsRenderQuestion, json_encode($textContentData));
            
            return $this->responseSuccess(200, [
                'message' => 'Questions generation from text content has been queued',
                'topic' => $topic,
                'topic_id' => $moodleTopic->id,
                'text_length' => strlen($combinedText),
                'question_type' => $emsRenderQuestion
            ]);
            
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Run job to generate EMS questions from text content
     */
    public function runJobEmsQuestionFromText($emsRenderQuestion, $textContentData)
    {
        if($emsRenderQuestion == 2) {
            dispatch(new \App\Jobs\EmsRenderQuestionJobSingleChoiceFromText($textContentData));
        }
        if($emsRenderQuestion == 3) {
            dispatch(new \App\Jobs\EmsRenderQuestionJobShortAnswerFromText($textContentData));
        }
        if($emsRenderQuestion == 4) {
            dispatch(new \App\Jobs\EmsRenderQuestionJobMixedFromText($textContentData));
        }
        return true;
    }

    public function moodleGenerateVocalbularyMongoDB(Request $request)
    {
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $count = request()->input('count') ?? 1;
        $topic = request()->input('topic') ?? '';
        $initialPrompt = "
            You are a helpful assistant for generating English vocabulary lessons.  

            Task: Generate exactly {$count} vocabulary terms about the topic: \"{$topic}\".  

            Output format: Strict JSON array only. No explanation, no markdown, no extra text.  

            Each item must include the following fields:
            - Term: the English word
            - definition_vi: definition in Vietnamese
            - definition_en: definition in English
            - Example_vi: one Vietnamese example sentence
            - Example_en: one English example sentence
            - transcription: phonetic transcription (IPA)

            Return exactly {$count} items in JSON array.
            ";

        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ["role" => "system", "content" => "You are a JSON generator that always outputs valid JSON only."],
                ["role" => "user", "content" => $initialPrompt]
            ],
            'temperature' => 0,
            'max_tokens' => 2000,
            'response_format' => ['type' => 'json_object'],
        ]);
        $data = json_decode($response->choices[0]->message->content, true);
        $res = [];
        if(!isset($data['vocabulary'])) {
            $res['vocabulary'][] = $data;
        } else {
            $res = $data;
        }

        // Save to MongoDB - Update if exists, create if not
        if (isset($res['vocabulary']) && is_array($res['vocabulary'])) {
            foreach ($res['vocabulary'] as $vocabulary) {
                MoodleVocabulary::updateOrCreate(
                    [
                        'name' => $topic,
                        'term' => $vocabulary['Term'] ?? ''
                    ],
                    [
                        'definition_vi' => $vocabulary['definition_vi'] ?? '',
                        'definition_en' => $vocabulary['definition_en'] ?? '',
                        'example_vi' => $vocabulary['Example_vi'] ?? '',
                        'example_en' => $vocabulary['Example_en'] ?? '',
                        'transcription' => $vocabulary['transcription'] ?? ''
                    ]
                );
            }
        }

        return $this->responseSuccess(200, $res);
    }

    public function listMoodleVocabulary(Request $request)
    {
        $query = MoodleVocabulary::query();
        // Filter by topic name if provided
        if ($request->has('topic') && !empty($request->input('topic'))) {
            $topic = $request->input('topic');
            $query->where('name', 'like', '%' . $topic . '%');
        }
        
        // Filter by term if provided
        if ($request->has('term') && !empty($request->input('term'))) {
            $term = $request->input('term');
            $query->where('term', 'like', '%' . $term . '%');
        }
        
        // Pagination
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        
        // Sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // Get paginated results
        $vocabularies = $query->paginate($perPage, ['*'], 'page', $page);
        
        // Transform the data for response
        $data = [
            'vocabularies' => $vocabularies->items(),
            'pagination' => [
                'current_page' => $vocabularies->currentPage(),
                'per_page' => $vocabularies->perPage(),
                'total' => $vocabularies->total(),
                'last_page' => $vocabularies->lastPage(),
                'from' => $vocabularies->firstItem(),
                'to' => $vocabularies->lastItem(),
            ]
        ];
        
        return $this->responseSuccess(200, $data);
    }

    public function getMoodleVocabularyById($id)
    {
        try {
            $vocabulary = MoodleVocabulary::find($id);
            
            if (!$vocabulary) {
                return $this->responseError(404, 'Vocabulary not found');
            }
            
            return $this->responseSuccess(200, $vocabulary);
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error retrieving vocabulary: ' . $e->getMessage());
        }
    }

    public function deleteMoodleVocabulary($id)
    {
        try {
            $vocabulary = MoodleVocabulary::find($id);
            
            if (!$vocabulary) {
                return $this->responseError(404, 'Vocabulary not found');
            }
            
            $vocabulary->delete();
            
            return $this->responseSuccess(200, ['message' => 'Vocabulary deleted successfully']);
        } catch (\Exception $e) {
            return $this->responseError(500, 'Error deleting vocabulary: ' . $e->getMessage());
        }
    }

    public function topic(Request $request)
    {
        $topics = MoodleTopic::all();
        return $this->responseSuccess(200, $topics);
    }

    public function importEmsQuestion(Request $request)
    {
        $resultFinal = [];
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
        curl_close($chLogin);

        $loginData = json_decode($loginResponse, true);

        $bearerToken = $loginData['accessToken'];
        $datas = EmsQuestionPrepare::where('status',0)->get();
        foreach($datas as $data) {
            $dataEms = $data->data_import;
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
            curl_setopt($ch, CURLOPT_POSTFIELDS, $dataEms);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $resultData = json_decode($response, true);
            if(!isset($resultData['data']['idQuestion'])) {
                echo $data->id;
            } else {
                $questionId = $resultData['data']['idQuestion'];
                $data->update(['ems_question_id' => $questionId, 'status' => 2]);
                $resultFinal[] = $data->id;
            }
            
        }
        return response()->json([
            'success' => true,
            'data' => $resultFinal,
        ]); 
    }
    
    /**
     * Fix EMS Question Data - Convert Vietnamese content to English
     * Update data_import for ems_question_id range 3219-3274
     */
    public function fixEmsQuestionData(Request $request)
    {
        try {
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4o-mini';
            
            // Get start and end IDs from request or use default
            $startId = $request->input('start_id', 3219);
            $endId = $request->input('end_id', 3274);
            
            // Get records to update
            $records = \App\Models\EmsQuestionPrepare::whereBetween('ems_question_id', [$startId, $endId])
                ->where('ems_question_id', '>', 0)
                ->get();
            
            if ($records->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No records found in the specified range',
                ], 404);
            }
            
            $updated = [];
            $errors = [];
            
            foreach ($records as $record) {
                try {
                    $dataImport = json_decode($record->data_import, true);
                    
                    if (!$dataImport || !isset($dataImport['content'])) {
                        $errors[] = [
                            'id' => $record->id,
                            'ems_question_id' => $record->ems_question_id,
                            'error' => 'Invalid data_import format'
                        ];
                        continue;
                    }
                    
                    // Strip HTML tags to get plain text
                    $contentVi = strip_tags($dataImport['content']);
                    $solutionVi = isset($dataImport['solution']) ? strip_tags($dataImport['solution']) : '';
                    
                    // Get vocabulary info
                    $vocabulary = \App\Models\MoodleVocabulary::find($record->moodle_vocabulary_id);
                    
                    // Get term from data_import['name'] and remove "Câu hỏi điền từ: " prefix
                    $term = 'unknown';
                    if (isset($dataImport['name']) && !empty($dataImport['name'])) {
                        $term = $dataImport['name'];
                        $prefix = 'Câu hỏi điền từ: ';
                        if (strpos($term, $prefix) === 0) {
                            $term = substr($term, strlen($prefix));
                        }
                        $term = trim($term);
                    }
                    
                    // Create prompt for OpenAI to translate and create proper format
                    $prompt = $this->createFixDataPrompt($contentVi, $solutionVi, $term, $vocabulary);
                    
                    // Call OpenAI API
                    $response = $client->chat()->create([
                        'model' => $model,
                        'messages' => [
                            ["role" => "system", "content" => "You are a professional translator and English teacher. Always respond with valid JSON only."],
                            ["role" => "user", "content" => $prompt]
                        ],
                        'temperature' => 0.3,
                        'max_tokens' => 1000,
                        'response_format' => ['type' => 'json_object'],
                    ]);
                    
                    $aiResponse = json_decode($response->choices[0]->message->content, true);
                    
                    if (!$aiResponse || !isset($aiResponse['content_en']) || !isset($aiResponse['answer_full_en']) || !isset($aiResponse['answer_full_vi'])) {
                        $errors[] = [
                            'id' => $record->id,
                            'ems_question_id' => $record->ems_question_id,
                            'error' => 'Invalid AI response - missing required fields',
                            'response' => $aiResponse
                        ];
                        continue;
                    }
                    
                    // Update data_import with new format
                    $dataImport['content'] = "<p>" . $aiResponse['content_en'] . "</p>";
                    
                    // solution = Full English answer + <p>Dịch<br/> Full Vietnamese answer
                    $answerFullEn = $aiResponse['answer_full_en'];
                    $answerFullVi = $aiResponse['answer_full_vi'];
                    $dataImport['solution'] = "<p>" . $answerFullEn . "</p><p>Dịch: " . $answerFullVi . "</p>";
                    
                    // description = definition_vi from vocabulary
                    if ($vocabulary && !empty($vocabulary->definition_vi)) {
                        $dataImport['description'] = "<p>" . $vocabulary->definition_vi . "</p>";
                    } else {
                        // If no definition_vi, use OpenAI to generate it
                        $definitionPrompt = "
Provide a clear, concise Vietnamese definition for the English term: \"{$term}\"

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
                        
                        try {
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
                                $newDefinitionVi = $defAiResponse['definition_vi'];
                                
                                // Update vocabulary with new definition_vi if vocabulary exists
                                if ($vocabulary) {
                                    $vocabulary->update([
                                        'definition_vi' => $newDefinitionVi
                                    ]);
                                }
                                
                                $dataImport['description'] = "<p>" . $newDefinitionVi . "</p>";
                            } else {
                                $dataImport['description'] = "";
                            }
                        } catch (\Exception $e) {
                            // If OpenAI fails, leave description empty
                            $dataImport['description'] = "";
                        }
                    }
                    
                    // Update record
                    $record->update([
                        'data_import' => json_encode($dataImport, JSON_UNESCAPED_UNICODE)
                    ]);
                    
                    $updated[] = [
                        'id' => $record->id,
                        'ems_question_id' => $record->ems_question_id,
                        'moodle_vocabulary_id' => $record->moodle_vocabulary_id,
                        'vocabulary_term' => $vocabulary ? $vocabulary->name : 'N/A',
                        'definition_vi' => $vocabulary ? $vocabulary->definition_vi : 'N/A',
                        'status' => 'updated'
                    ];
                    
                    // Add small delay to avoid rate limiting
                    usleep(200000); // 0.2 seconds
                    
                } catch (\Exception $e) {
                    $errors[] = [
                        'id' => $record->id,
                        'ems_question_id' => $record->ems_question_id,
                        'error' => $e->getMessage()
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Data fix completed',
                'updated_count' => count($updated),
                'error_count' => count($errors),
                'updated' => $updated,
                'errors' => $errors,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Create prompt for fixing data
     */
    private function createFixDataPrompt($contentVi, $solutionVi, $term, $vocabulary)
    {
        $definitionEn = $vocabulary ? $vocabulary->definition_en : '';
        $definitionVi = $vocabulary ? $vocabulary->definition_vi : '';
        $exampleEn = $vocabulary ? $vocabulary->example_en : '';
        
        $prompt = "
Translate a Vietnamese fill-in-the-blank question to English.

Vocabulary Term: \"{$term}\"
Vietnamese Question: {$contentVi}

Task:
1. Translate the Vietnamese question to natural, clear English (with \" ___ \" blank)
2. Create the FULL ANSWER in English by replacing ___ with \"{$term}\"
3. Translate the FULL ANSWER to Vietnamese (complete sentence with the term filled in)

CRITICAL:
- content_en: English question with \" ___ \" (space underscore space)
- answer_full_en: Complete English sentence with \"{$term}\" filled in (NO ___ blank)
- answer_full_vi: Complete Vietnamese sentence with the term filled in (NO ___ blank)

Output format (JSON only):
{
    \"content_en\": \"English sentence with ___ in the middle.\",
    \"answer_full_en\": \"English sentence with {$term} filled in.\",
    \"answer_full_vi\": \"Câu tiếng Việt đã điền từ vào.\"
}

Example:
Vietnamese input: \"Nhiều người cho rằng cách tốt nhất để hiểu một kỹ năng mới là ___ thay vì chỉ đọc sách.\"
Term: \"learn by doing\"
Output:
{
    \"content_en\": \"Many people believe the best way to master a new skill is to ___ rather than just reading books.\",
    \"answer_full_en\": \"Many people believe the best way to master a new skill is to learn by doing rather than just reading books.\",
    \"answer_full_vi\": \"Nhiều người tin rằng cách tốt nhất để thành thạo một kỹ năng mới là học qua thực hành thay vì chỉ đọc sách.\"
}

Return only valid JSON, no markdown, no extra text.
";
        
        return $prompt;
    }
    
    /**
     * Update fixed data to EMS system
     * Update questions to EMS API with ems_question_id range
     */
    public function updateFixedDataToEms(Request $request)
    {
        try {
            // Get start and end IDs from request or use default
            $startId = $request->input('start_id', 3219);
            $endId = $request->input('end_id', 3274);
            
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
                return response()->json([
                    'success' => false,
                    'message' => "Login failed with HTTP code {$loginHttpCode}",
                ], 500);
            }

            $loginData = json_decode($loginResponse, true);

            if (!isset($loginData['accessToken'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No access token in login response',
                ], 500);
            }

            $bearerToken = $loginData['accessToken'];
            
            // Get records to update
            $records = \App\Models\EmsQuestionPrepare::whereBetween('ems_question_id', [$startId, $endId])
                ->where('ems_question_id', '>', 0)
                ->get();
            
            if ($records->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No records found in the specified range',
                ], 404);
            }
            
            $updated = [];
            $errors = [];
            
            // Step 2: Update each question to EMS
            foreach ($records as $record) {
                try {
                    $questionId = $record->ems_question_id;
                    $dataEms = $record->data_import;
                    
                    // Call EMS API to update question
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, 'https://apiems.ieltscheckmate.edu.vn/admin/question/' . $questionId);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH'); // Use PATCH for update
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
                        $errors[] = [
                            'id' => $record->id,
                            'ems_question_id' => $questionId,
                            'http_code' => $httpCode,
                            'error' => 'Update failed',
                            'response' => $resultData
                        ];
                        continue;
                    }
                    
                    if (!isset($resultData['data']['idQuestion'])) {
                        $errors[] = [
                            'id' => $record->id,
                            'ems_question_id' => $questionId,
                            'error' => 'No idQuestion in response',
                            'response' => $resultData
                        ];
                        continue;
                    }
                    
                    $updated[] = [
                        'id' => $record->id,
                        'ems_question_id' => $questionId,
                        'status' => 'updated successfully'
                    ];
                    
                    // Add small delay to avoid rate limiting
                    usleep(200000); // 0.2 seconds
                    
                } catch (\Exception $e) {
                    $errors[] = [
                        'id' => $record->id,
                        'ems_question_id' => $record->ems_question_id,
                        'error' => $e->getMessage()
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Update to EMS completed',
                'updated_count' => count($updated),
                'error_count' => count($errors),
                'updated' => $updated,
                'errors' => $errors,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    public function syncMoodle(Request $request)
    {
        $name = $request->input('name') ?? '';
        $moodleVocabulary = MoodleVocabulary::where('name', $name)->first();
        if($moodleVocabulary) {
            return $this->responseSuccess(200, $moodleVocabulary);
        } else {
            return $this->responseError(404, 'Vocabulary not found');
        }
    }

    /**
     * Sync phonetic for stepbystep content
     * Syncs phonetic transcription for terms in mdl_stepbystep_content table
     */
    public function syncPhonetic(Request $request)
    {
        try {
            // Get limit from request (optional, for batch processing)
            $limit = $request->input('limit', null);
            
            // Query rows that need phonetic update from Moodle database
            $query = DB::connection('moodle')->table('stepbystep_content')
                ->where(function($q) {
                    $q->whereNull('phonetic')
                      ->orWhere('phonetic', '');
                })
                ->where('type', '=', 'vocabulary')
                ->whereNotNull('term')
                ->where('term', '!=', '');
            
            if ($limit) {
                $query->limit((int)$limit);
            }
            
            $rows = $query->get();

            if ($rows->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No records found that need phonetic update',
                    'updated' => 0,
                    'failed' => 0,
                    'details' => []
                ], 200);
            }
            
            $updated = 0;
            $failed = 0;
            $details = [];
            
            foreach ($rows as $row) {
                try {
                    // Call external API to get phonetic
                    $response = Http::withHeaders([
                        'Content-Type' => 'application/json',
                        'Accept' => '*/*'
                    ])->timeout(30)->post(url('/api/moodle/sync'), [
                        'name' => $row->term
                    ]);
                    
                    if ($response->successful()) {
                        $json = $response->json();
                        
                        if (isset($json['code']) && $json['code'] == 200 && isset($json['data']['transcription'])) {
                            // Update the phonetic field in Moodle database
                            DB::connection('moodle')->table('stepbystep_content')
                                ->where('id', $row->id)
                                ->update([
                                    'phonetic' => $json['data']['transcription']
                                ]);
                            
                            $updated++;
                            $details[] = [
                                'id' => $row->id,
                                'term' => $row->term,
                                'phonetic' => $json['data']['transcription'],
                                'status' => 'success'
                            ];
                            
                            Log::info("SyncPhonetic: Updated {$row->term}: {$json['data']['transcription']}");
                        } else {
                            $failed++;
                            $details[] = [
                                'id' => $row->id,
                                'term' => $row->term,
                                'status' => 'failed',
                                'error' => 'Invalid response format or transcription not found'
                            ];
                            
                            Log::warning("SyncPhonetic: Invalid response for {$row->term}", ['response' => $json]);
                        }
                    } else {
                        $failed++;
                        $details[] = [
                            'id' => $row->id,
                            'term' => $row->term,
                            'status' => 'failed',
                            'error' => 'API request failed with status: ' . $response->status()
                        ];
                        
                        Log::error("SyncPhonetic: API request failed for {$row->term}", [
                            'status' => $response->status(),
                            'body' => $response->body()
                        ]);
                    }
                } catch (\Exception $e) {
                    $failed++;
                    $details[] = [
                        'id' => $row->id,
                        'term' => $row->term,
                        'status' => 'failed',
                        'error' => $e->getMessage()
                    ];
                    
                    Log::error("SyncPhonetic: Exception for {$row->term}: " . $e->getMessage());
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => "Sync completed. Updated: {$updated}, Failed: {$failed}",
                'updated' => $updated,
                'failed' => $failed,
                'total' => $rows->count(),
                'details' => $details
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('SyncPhonetic Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error syncing phonetic: ' . $e->getMessage()
            ], 500);
        }
    }
}
