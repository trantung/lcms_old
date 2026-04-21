<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\LcatCustomerLog;
use App\Models\CommonContext;
use App\Http\Controllers\BaseApiController;
use \OpenAI;
use App\Jobs\ImageRenderJob;
use App\Models\ImportQuestion;
use Illuminate\Support\Facades\Log;
use Gemini\Laravel\Facades\Gemini;
use Gemini as GeminiClient;
use Gemini\Data\Blob;
use Gemini\Data\GenerationConfig;
use Gemini\Data\Schema;
use Gemini\Enums\DataType;
use Gemini\Enums\MimeType;
use Gemini\Enums\ResponseMimeType;

class SpeechController extends Controller
{
    public function transcribe(Request $request)
    {
        if (!$request->hasFile('audio')) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy file audio.'
            ], Response::HTTP_BAD_REQUEST);
        }
        $audio = $request->file('audio');
        if (!$audio) {
            return response()->json(['error' => 'No audio file uploaded'], 400);
        }

        $userId = Auth::id() ?? $request->input('user_id', 'guest');
        $context_customer_id = Auth::id() ?? $request->input('context_customer_id', 1);

        // 🧩 Lấy MIME và extension thực tế
        $mimeType = $audio->getMimeType(); // ví dụ: audio/webm, audio/mp4, audio/mpeg
        $extension = $audio->getClientOriginalExtension() ?: 'webm';

        Log::info('Original MIME: ' . $mimeType . ' | EXT: ' . $extension);

        // 🧠 Safari thường là AAC hoặc MP4 → đổi extension
        if (str_contains($mimeType, 'mp4') || str_contains($mimeType, 'aac')) {
            $extension = 'm4a';
        }

        $filename = Str::uuid() . '.' . $extension;
        $storagePath = "voice/{$userId}/{$filename}";

        // 🗂️ Lưu file gốc vào storage (local)
        Storage::put($storagePath, file_get_contents($audio));

        // 🧩 Lấy đường dẫn vật lý (chỉ áp dụng khi dùng disk local)
        $fullPath = storage_path('app/' . $storagePath);
        $convertedPath = null;

        // 🔧 Nếu Safari (AAC/MP4), convert sang WebM/Opus
        if (str_contains($mimeType, 'mp4') || str_contains($mimeType, 'aac')) {
            $convertedFilename = Str::uuid() . '.webm';
            $convertedPath = storage_path('app/voice/' . $userId . '/' . $convertedFilename);

            // Kiểm tra ffmpeg có sẵn không
            $ffmpegExists = shell_exec("which ffmpeg");
            if (!$ffmpegExists) {
                Log::error('❌ FFmpeg not installed.');
            } else {
                $cmd = "ffmpeg -y -i " . escapeshellarg($fullPath) . " -acodec libopus " . escapeshellarg($convertedPath) . " 2>&1";
                $output = shell_exec($cmd);

                Log::info('🎬 FFmpeg convert executed', [
                    'command' => $cmd,
                    'output' => $output,
                ]);

                if (file_exists($convertedPath)) {
                    $fullPath = $convertedPath;
                    $extension = 'webm';
                    $mimeType = 'audio/webm';
                }
            }
        }

        // 🧠 Đọc file sau cùng
        $audioContent = file_get_contents($fullPath);
        $mimeForBase64 = $mimeType ?? 'audio/webm';

        // 🧩 Encode Base64
        $audio_base64 = base64_encode($audioContent);

        // 🧹 Nếu có file convert tạm → xóa bản gốc (để tránh trùng)
        if ($convertedPath && file_exists($convertedPath)) {
            @unlink(storage_path('app/' . $storagePath));
        }
        $data = [
            'audio_base64' => $audio_base64,
            'audio_format' => $extension,
        ];

        $data_string = json_encode($data);
        $curl = curl_init('https://apis.languageconfidence.ai/speech-assessment/unscripted/us');
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);  
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            // 'api-key: P950LqE9SfejPhIVdzRpyLRWeCmJULk5',
            'api-key: xQJGqvrxgHAwLqnpCYeyBmQxf440AQJa',
            'x-user-id: tunglaso1',
            'Content-Length: ' . strlen($data_string))
        );

        $result = curl_exec($curl);
        curl_close($curl);
        $resultDecode = json_decode($result, true);
        //lưu vào db LcatCustomerLog với file_path = storagePath và lcat_response = resultDecode lcat_format = format
        $lcatFormat = CommonContext::formatLcat($resultDecode);
        if(!$lcatFormat) {
            return response()->json([
                'success' => false,
                'message' => 'Lcat không trả về giá trị cho link file audio: ' . $storagePath
            ], Response::HTTP_BAD_REQUEST);
        }
        $dataLcat = [
            'context_customer_id' => $context_customer_id,
            'user_id' => $userId,
            'file_path' => $storagePath,
            'lcat_response' => $result,
            'lcat_format' => json_encode($lcatFormat)
        ];
        $lcatLogId = LcatCustomerLog::create($dataLcat)->id;
        $word = $resultDecode['pronunciation'];
        $text = $word['expected_text'];
        // dd($word['expected_text']);
        return response()->json([
            'success' => true,
            'path' => Storage::url($storagePath),
            'stored_as' => $storagePath,
            'lcat_log_id' => $lcatLogId,
            // 'base64' => $base64Audio,
            'text' => $text
        ]);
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

        $datas = ImportQuestion::where('status',1)->get();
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

    public function updateEmsQuestion(Request $request)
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

        $datas = ImportQuestion::where('status',3)->get();
        foreach($datas as $data) {
            $dataEms = $data->data_import;
            $questionId = $data->ems_question_id;
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://apiems.ieltscheckmate.edu.vn/admin/question/' . $questionId);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH'); // 👈 Dùng PATCH thay vì POST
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
                dd($resultData);
                echo $data->id;
            } else {
                $questionId = $resultData['data']['idQuestion'];
                $data->update(['ems_question_id' => $questionId, 'status' => 4]);
                $resultFinal[] = $data->id;
            }
            
        }
        return response()->json([
            'success' => true,
            'data' => $resultFinal,
        ]); 

    }

    public function importEmsExam(Request $request)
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
        $datas = ImportQuestion::where('status',2)->where('id', '>=', 36)->get();
        $result = [];

        foreach ($datas as $row) {
            $dataImport = json_decode($row->data_import, true);
            $qid = $row->question_id;

            if (!isset($result[$qid])) {
                $result[$qid] = [
                    "bktType" => 0,
                    "name" => $qid,
                    "guide" => "hướng dẫn",
                    "numTest" => 0,
                    "listCondition" => [],
                    "timeAllow" => 0,
                    "timeStart" => "2025-09-02",
                    "timeEnd" => "2030-12-31",
                    "timeSubmit" => null,
                    "resultReturnType" => 3,
                    "questionReturnType" => 0,
                    "speakingExaminerAiType" => 1,
                    "writingExaminerAiType" => 1,
                    "listGradingType" => [
                        ["quizType" => 2, "gradingType" => 1],
                        ["quizType" => 5, "gradingType" => 1],
                        ["quizType" => 7, "gradingType" => 1],
                        ["quizType" => 10, "gradingType" => 1],
                        ["quizType" => 11, "gradingType" => 1],
                        ["quizType" => 12, "gradingType" => 1],
                        ["quizType" => 14, "gradingType" => 1],
                    ],
                    "listIdQuestion" => [],
                    "listClass"   => $dataImport['listClass']   ?? [],
                    "listSubject" => $dataImport['listSubject'] ?? [],
                ];
            }

            $result[$qid]['listIdQuestion'][] = [
                "idQuestion" => $row->ems_question_id,
                "mark" => 1
            ];
        }

        foreach($result as $value)
        {
            // dd($value);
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
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($value));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $resultData = json_decode($response, true);
            // dd($resultData);
        }
        dd(array_keys($result), $result);

    }

    public function analyzeImageWithOpenAI(Request $request)
    {
        // $questions = ImportQuestion::where('status',1)->get();
        // foreach($questions as $value) {
        //     $dataValue = json_decode($value->openai_response,true);
        //     // dd($dataValue);
        //     // $question = $dataValue['question'];
        //     // $options = $dataValue['options'];
        //     // $correctAnswer = $dataValue['correct_answer'];
        //     // $explanation = $dataValue['explanation'];
        //     // $title = $value->question_id;
        //     $dataUpdate = [
        //         'data_import' => ImportQuestion::formatQuestionShortAnswer($dataValue),
        //         // 'status' => 2
        //     ];
        //     $value->update($dataUpdate);
        // }
        // dd($questions->toArray());
        $folderName = request()->input('folderName');
        for ($i = 1; $i < 21; $i++) {
            // IELTS-Academic-Reading-sec13-quiz1
            $folderNameFinal = $folderName.$i;
            dispatch(new ImageRenderJob($folderNameFinal));
        }
        // dd($folderName);
        $data = ImportQuestion::where('status', 3)->get()->toArray();
        dd($data);
        $language = 'vi';
        $yourApiKey = getenv('API_KEY_NEW');
        $prompt = $this->getQuizAnalysisPrompt($language);
        $client = OpenAI::client($yourApiKey);

        $disk = Storage::disk('local');
        $baseDir = 'image_render';

        $folders = $disk->directories($baseDir);

        $results = [];
        $folder = 'image_render/' . $folderName;
        $files = Storage::files($folder);
        foreach ($files as $relativeFilePath) {
            $absolutePath = storage_path('app/' . $relativeFilePath);
            $imageContent = file_get_contents($absolutePath);
            $mimeType = mime_content_type($absolutePath) ?: 'image/png';
            $base64Image = base64_encode($imageContent);
            $response = $client->chat()->create([
                'model' => 'gpt-4o',
                'response_format'=>["type"=>"json_object"],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $prompt
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => 'data:' . $mimeType . ';base64,' . $base64Image
                                ]
                            ]
                        ]
                    ],
                ],
                'max_tokens' => 5000
            ]);

            $data = $response->choices[0]->message->content;
            $parsedData1 = json_decode($data, true);
            $nameOnly = pathinfo($absolutePath, PATHINFO_FILENAME);
            $title = $folderName . '_' . $nameOnly;
            $dataQuestionImport = ImportQuestion::convertDataQuestionImportFix($parsedData1, $title);
            dd($dataQuestionImport, $parsedData1, json_encode($dataQuestionImport));
            $id = ImportQuestion::create([
                'data_import' => json_encode($dataQuestionImport),
                'question_id' => $folderName,
                'status' => 1
            ])->id;
            $results[] = $id;
        }
        dd($results);
        
    }

    /**
     * Tạo prompt phù hợp với ngôn ngữ
     */
    private function getQuizAnalysisPrompt1($language)
    {
        if ($language === 'vi') {
            return "Hãy phân tích ảnh này và đưa đầy đủ thông tin câu hỏi trắc nghiệm. Trả về kết quả dưới dạng JSON với cấu trúc sau:

        {
            \"question\": \"Nội dung câu hỏi đầy đủ không sót bất kì text nào\",
            \"options\": [
                \"Lựa chọn A\",
                \"Lựa chọn B\", 
                \"Lựa chọn C\",
                \"Lựa chọn D\"
            ],
            \"correct_answer\": \"Lựa chọn đúng\",
            \"correct_answer_key\": \"A\",
            \"explanation\": \"Giải thích tại sao đáp án đó đúng\",
            \"subject\": \"Môn học (nếu có)\",
            \"difficulty\": \"Mức độ khó (dễ/trung bình/khó)\"
        }

        Chú ý:
        - Đưa nội dung câu hỏi đầy đủ và không bỏ sót bất kì text nào, rõ ràng vào question và không bỏ sót thông tin và bao gồm html tag
        - Nếu không thể xác định đáp án đúng, để trống correct_answer
        - Phân tích kỹ lưỡng nội dung ảnh để đảm bảo độ chính xác";
                } else {
                    return "Please analyze this image and extract multiple choice quiz information. Return the result as JSON with the following structure:

        {
            \"question\": \"Question content fully\",
            \"options\": [
                \"Option A\",
                \"Option B\", 
                \"Option C\",
                \"Option D\"
            ],
            \"correct_answer\": \"Correct option\",
            \"correct_answer_key\": \"A\",
            \"explanation\": \"Explanation why this answer is correct\",
            \"subject\": \"Subject (if any)\",
            \"difficulty\": \"Difficulty level (easy/medium/hard)\"
        }

        Note:
        - Return content of question is fully
        - If there are multiple questions in the image, only return the first question
        - If correct answer cannot be determined, leave correct_answer empty
        - Analyze the image content carefully to ensure accuracy";
                }
    }
    /**
     * Chuyển đổi cấu trúc dữ liệu quiz theo yêu cầu
     */
    private function transformQuizData($parsedData)
    {
        if (!isset($parsedData['options']) || !isset($parsedData['correct_answer'])) {
            return $parsedData;
        }

        $options = $parsedData['options'];
        $correctAnswer = $parsedData['correct_answer'];
        
        // Tìm index của đáp án đúng
        $correctIndex = array_search($correctAnswer, $options);
        
        // Chuyển đổi options thành mảng với key là số
        $transformedOptions = [];
        foreach ($options as $index => $option) {
            $transformedOptions[$index] = $option;
        }
        
        // Cập nhật dữ liệu
        $parsedData['options'] = $transformedOptions;
        $parsedData['correct_answer'] = $correctIndex !== false ? $correctIndex : null;
        
        return $parsedData;
    }
    private function getQuizAnalysisPrompt($language)
    {
        if ($language === 'vi') {
            return <<<PROMPT
            Phân tích nội dung trong ảnh và trích xuất thông tin câu hỏi trắc nghiệm. 
            Chỉ sử dụng đúng văn bản xuất hiện trong ảnh, KHÔNG tự suy luận, không viết lại, không cắt bỏ.

            Trả về kết quả dưới dạng JSON với cấu trúc chính xác sau:

            {
                "question": "Toàn bộ nội dung câu hỏi, bao gồm mọi phần mô tả, chú thích, đoạn trích... Giữ nguyên dòng, ký tự, và HTML tag (nếu có)",
                "options": [
                    "Đáp án 1 (giữ nguyên thứ tự và nội dung gốc trong ảnh)",
                    "Đáp án 2",
                    "Đáp án 3",
                    "Đáp án 4"
                ],
                "correct_answer": "Nội dung đáp án đúng, lấy nguyên văn trong ảnh",
                "correct_answer_key": "Thứ tự của đáp án đúng (ví dụ: A, B, C, D hoặc 1, 2, 3, 4 — tùy theo ảnh)",
                "explanation": "Giữ nguyên toàn bộ phần giải thích trong ảnh, không thêm, không tóm tắt, không dịch, không suy luận. Nếu không có phần giải thích trong ảnh thì để trống.",
                "subject": "Tên môn học nếu có trong ảnh, nếu không có thì để trống",
                "difficulty": "Mức độ khó (dễ / trung bình / khó) nếu có thông tin, nếu không thì để trống"
            }

            Yêu cầu nghiêm ngặt:
            - KHÔNG được tự thêm từ hoặc diễn giải lại.
            - KHÔNG sắp xếp lại thứ tự đáp án.
            - KHÔNG tự tạo ra phần giải thích hoặc câu hỏi.
            - Giữ nguyên chính tả, dấu câu, và mọi định dạng trong ảnh.
            PROMPT;
                } else {
                    return <<<PROMPT
            Analyze the image and extract the full multiple-choice question information.
            You MUST use exactly the text from the image — do NOT summarize, paraphrase, or infer anything.

            Return a JSON object in the following format:

            {
                "question": "Full question text including all parts, instructions, or notes. Preserve line breaks and HTML tags if present.",
                "options": [
                    "Option 1 (keep the exact order and text as in the image)",
                    "Option 2",
                    "Option 3",
                    "Option 4"
                ],
                "correct_answer": "The exact text of the correct option, from the image only",
                "correct_answer_key": "The position of the correct option (e.g., A/B/C/D or 1/2/3/4 as shown in the image)",
                "explanation": "The full explanation as shown in the image, without rewriting, summarizing, or adding any content. If not present, leave empty.",
                "subject": "The subject if shown in the image, otherwise empty",
                "difficulty": "Difficulty level (easy/medium/hard) if shown, otherwise empty"
            }

            Strict rules:
            - Do NOT rephrase or omit any text.
            - Do NOT reorder the options.
            - Do NOT invent or guess explanations.
            - Preserve exact punctuation, formatting, and spelling from the image.
            PROMPT;
        }
    }

    public function geminiSpeechToText(Request $request)
    {
        // $response = Gemini::models()->list();
        // $data = [];
        // foreach ($response->models as $model) {
        //     // Tên model (ID để đưa vào generativeModel)
        //     echo "Model ID: " . $model->name . PHP_EOL;
        //     $data[] = $model->name;
        // }
        // dd($data);
        // Validate audio file
        if (!$request->hasFile('audio')) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy file audio.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $audio = $request->file('audio');
        $expectedText = $request->input('expected_text', 'hello my name is Alex');
        // Get MIME type from uploaded file
        $mimeType = $audio->getMimeType();
        
        // Read audio file and encode to base64
        $audioContent = file_get_contents($audio->getRealPath());
        $audioBase64 = base64_encode($audioContent);
        // Create detailed prompt text with specific instructions for each section
        $promptText = <<<PROMPT
Phân tích âm thanh theo script chuẩn "{$expectedText}" và điền đầy đủ vào schema JSON được yêu cầu với các quy tắc sau:

1. PRONUNCIATION (Ngữ âm & IPA):
   - Sử dụng ký hiệu IPA rút gọn (không dùng các dấu phụ hoặc dấu trọng âm phức tạp trừ khi cần thiết để phân biệt âm).
   - Nếu phoneme_score của một âm vị dưới 50, bạn BẮT BUỘC phải đưa âm vị đó vào danh sách lowest_scoring_phonemes.
   - Dự đoán điểm mock_ielts dựa trên độ chính xác của các phụ âm cuối và nguyên âm dài.

2. FLUENCY METRICS (Độ lưu loát):
   - Trong mục fluency.metrics, KHÔNG ĐƯỢC để trống các mảng ([]).
   - Hãy liệt kê các từ thừa (uhm, ah, like, um, er) vào filler_words_details với thông tin đầy đủ.
   - Nếu có quãng nghỉ lâu hơn 0.5 giây, hãy ghi nhận vào pause_details với vị trí thời gian cụ thể (start_time, end_time, duration).
   - Tính toán speech_rate dựa trên tổng số từ chia cho thời gian nói thực tế (giây) và quy đổi ra phút (words per minute).

3. METADATA & CONTENT RELEVANCE:
   - Mục metadata.predicted_text phải là bản phiên âm thô (verbatim) những gì bạn nghe thấy, kể cả khi nó không khớp với script.
   - Tính toán content_relevance (0-10): điểm 10 nếu khớp hoàn toàn, trừ 2 điểm cho mỗi từ bị đọc sai hoặc bỏ lỡ. Nếu predicted_text hoàn toàn không liên quan đến expected_text, điểm relevance phải dưới 3.

4. OVERALL & PROFICIENCY SCORES:
   - Tại các mục english_proficiency_scores, bạn KHÔNG ĐƯỢC để giá trị null.
   - Hãy thực hiện dự đoán logic: mock_cefr phải là các bậc (A1, A2, B1, B2, C1, C2), mock_ielts là dải điểm (0.0-9.0), và mock_pte (10-90).
   - Điểm overall_score là trung bình trọng số của Pronunciation (60%) và Fluency (40%).

5. CHẤM ĐIỂM NGHIÊM NGẶT (LCAT-STYLE STRICT SCORING):
   - Hãy đóng vai một giám khảo IELTS cực kỳ khắt khe.
   - Nếu người dùng phát âm thiếu âm cuối (ending sounds) hoặc sai trọng âm, hãy trừ điểm mạnh tay.
   - ĐỪNG cho điểm trên 80 trừ khi phát âm hoàn hảo như người bản ngữ.
   - Nếu nội dung audio không khớp với script, điểm overall_score phải dưới 20.
   - Áp dụng tiêu chuẩn chấm điểm khắt khe: mỗi lỗi phát âm đều phải được phản ánh rõ ràng trong điểm số.
PROMPT;
        
        // Map MIME type to Gemini MimeType enum
        $geminiMimeType = $this->mapAudioMimeTypeToGemini($mimeType);
        
        // Create audio blob
        $audioBlob = new Blob(
            mimeType: $geminiMimeType,
            data: $audioBase64
        );
        
        // Define response schema - create nested Schema objects
        // Schema for phoneme object
        $phonemeSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'ipa_label' => new Schema(type: DataType::STRING),
                'phoneme_score' => new Schema(type: DataType::NUMBER),
            ]
        );
        
        // Schema for word object
        $wordSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'word_text' => new Schema(type: DataType::STRING),
                'phonemes' => new Schema(
                    type: DataType::ARRAY,
                    items: $phonemeSchema
                ),
                'word_score' => new Schema(type: DataType::NUMBER),
            ]
        );
        
        // Schema for lowest_scoring_phonemes array items
        // Support both formats: {phoneme, score} and {ipa_label, phoneme_score}
        $lowestScoringPhonemeSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'phoneme' => new Schema(type: DataType::STRING, nullable: true),
                'score' => new Schema(type: DataType::NUMBER, nullable: true),
                'ipa_label' => new Schema(type: DataType::STRING, nullable: true),
                'phoneme_score' => new Schema(type: DataType::NUMBER, nullable: true),
            ]
        );
        
        // Schema for mock proficiency scores (IELTS, CEFR, PTE)
        // Required fields - không được để null theo prompt
        $mockProficiencyScoreSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'prediction' => new Schema(
                    type: DataType::STRING, // Can be number or string (e.g., "A1", "C2", "6.0", "89")
                    description: 'mock_cefr: A1-A2-B1-B2-C1-C2 | mock_ielts: 0.0-9.0 | mock_pte: 10-90',
                    nullable: false
                ),
            ]
        );
        
        // Schema for english_proficiency_scores object (LCAT format - only mock scores)
        // LCAT chỉ có mock_ielts, mock_cefr, mock_pte, không có overall/pronunciation/fluency/completeness
        $englishProficiencyScoresSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'mock_ielts' => $mockProficiencyScoreSchema,
                'mock_cefr' => $mockProficiencyScoreSchema,
                'mock_pte' => $mockProficiencyScoreSchema,
            ]
        );
        
        // Schema for pause detail item
        $pauseDetailSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'start_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'end_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'duration' => new Schema(type: DataType::NUMBER, nullable: true),
                'position' => new Schema(type: DataType::NUMBER, nullable: true),
            ]
        );
        
        // Schema for filler word detail item
        $fillerWordDetailSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'word' => new Schema(type: DataType::STRING, nullable: true),
                'position' => new Schema(type: DataType::NUMBER, nullable: true),
                'count' => new Schema(type: DataType::NUMBER, nullable: true),
                'time' => new Schema(type: DataType::NUMBER, nullable: true),
            ]
        );
        
        // Schema for repetition item
        $repetitionSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'text' => new Schema(type: DataType::STRING, nullable: true),
                'count' => new Schema(type: DataType::NUMBER, nullable: true),
                'position' => new Schema(type: DataType::NUMBER, nullable: true),
                'start_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'end_time' => new Schema(type: DataType::NUMBER, nullable: true),
            ]
        );
        
        // Schema for warnings object (can have dynamic keys)
        $warningsSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'NotEnoughWordsSpokenWarning' => new Schema(type: DataType::STRING, nullable: true),
                'LowAccuracyWarning' => new Schema(type: DataType::STRING, nullable: true),
                'TooManyPausesWarning' => new Schema(type: DataType::STRING, nullable: true),
                'TooManyFillerWordsWarning' => new Schema(type: DataType::STRING, nullable: true),
            ]
        );
        
        // Schema for fluency metrics
        $fluencyMetricsSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'speech_rate' => new Schema(type: DataType::NUMBER, nullable: true),
                'speech_rate_over_time' => new Schema(
                    type: DataType::ARRAY,
                    items: new Schema(type: DataType::NUMBER),
                    nullable: true
                ),
                'pauses' => new Schema(type: DataType::NUMBER, nullable: true),
                'filler_words' => new Schema(type: DataType::NUMBER, nullable: true),
                'discourse_markers' => new Schema(
                    type: DataType::ARRAY,
                    items: new Schema(type: DataType::STRING),
                    nullable: true
                ),
                'filler_words_per_min' => new Schema(type: DataType::NUMBER, nullable: true),
                'pause_details' => new Schema(
                    type: DataType::ARRAY,
                    items: $pauseDetailSchema,
                    nullable: true
                ),
                'repetitions' => new Schema(
                    type: DataType::ARRAY,
                    items: $repetitionSchema,
                    nullable: true
                ),
                'filler_words_details' => new Schema(
                    type: DataType::ARRAY,
                    items: $fillerWordDetailSchema,
                    nullable: true
                ),
            ]
        );
        
        // Schema for fluency feedback
        $fluencyFeedbackSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'speech_rate' => new Schema(
                    type: DataType::OBJECT,
                    properties: [
                        'feedback_code' => new Schema(type: DataType::STRING),
                        'feedback_text' => new Schema(type: DataType::STRING),
                    ],
                    nullable: true
                ),
                'pauses' => new Schema(
                    type: DataType::OBJECT,
                    properties: [
                        'feedback_code' => new Schema(type: DataType::STRING),
                        'feedback_text' => new Schema(type: DataType::STRING),
                    ],
                    nullable: true
                ),
                'filler_words' => new Schema(
                    type: DataType::OBJECT,
                    properties: [
                        'feedback_code' => new Schema(type: DataType::STRING),
                        'feedback_text' => new Schema(type: DataType::STRING),
                    ],
                    nullable: true
                ),
                'tagged_transcript' => new Schema(type: DataType::STRING, nullable: true),
            ]
        );
        
        // Schema for fluency object (LCAT format)
        // LCAT chỉ có: overall_score, metrics, english_proficiency_scores, warnings, feedback
        // Loại bỏ: score, pauses, speech_rate, rhythm (các trường này nằm trong metrics)
        $fluencySchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'overall_score' => new Schema(type: DataType::NUMBER, nullable: true),
                'metrics' => $fluencyMetricsSchema,
                'english_proficiency_scores' => $englishProficiencyScoresSchema,
                'warnings' => $warningsSchema,
                'feedback' => $fluencyFeedbackSchema,
            ]
        );
        
        // Schema for overall object (LCAT format)
        // LCAT chỉ có: overall_score và english_proficiency_scores
        // Loại bỏ: score, level, feedback
        $overallSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'overall_score' => new Schema(type: DataType::NUMBER, nullable: true),
                'english_proficiency_scores' => $englishProficiencyScoresSchema,
            ]
        );
        
        // Schema for metadata object (LCAT format)
        // LCAT chỉ có: predicted_text và content_relevance
        // Loại bỏ: duration, sample_rate, format (thông số kỹ thuật file không cần thiết)
        $metadataSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'predicted_text' => new Schema(
                    type: DataType::STRING,
                    description: 'Bản phiên âm thô (verbatim) những gì nghe thấy, kể cả khi không khớp với script',
                    nullable: false
                ),
                'content_relevance' => new Schema(
                    type: DataType::NUMBER,
                    description: 'Điểm 0-10: 10 nếu khớp hoàn toàn, trừ 2 điểm mỗi từ sai/bỏ lỡ. Dưới 3 nếu không liên quan',
                    nullable: false,
                    minimum: 0,
                    maximum: 10
                ),
            ]
        );
        
        // Schema for reading object
        $readingSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'total_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'words_read' => new Schema(type: DataType::NUMBER, nullable: true),
                'unique_words_read' => new Schema(type: DataType::NUMBER, nullable: true),
                'speed_wpm_correct' => new Schema(type: DataType::NUMBER, nullable: true),
                'completion' => new Schema(type: DataType::NUMBER, nullable: true),
                'reading_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'non_reading_time' => new Schema(type: DataType::NUMBER, nullable: true),
                'words_assigned' => new Schema(type: DataType::NUMBER, nullable: true),
                'unique_words_assigned' => new Schema(type: DataType::NUMBER, nullable: true),
                'correct_words_read' => new Schema(type: DataType::NUMBER, nullable: true),
                'words_added' => new Schema(type: DataType::NUMBER, nullable: true),
                'words_missed' => new Schema(type: DataType::NUMBER, nullable: true),
                'words_replaced' => new Schema(type: DataType::NUMBER, nullable: true),
                'speed_wpm' => new Schema(type: DataType::NUMBER, nullable: true),
                'accuracy' => new Schema(type: DataType::NUMBER, nullable: true),
            ]
        );
        
        // Schema for pronunciation object
        $pronunciationSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'words' => new Schema(
                    type: DataType::ARRAY,
                    items: $wordSchema
                ),
                'overall_score' => new Schema(type: DataType::NUMBER),
                'expected_text' => new Schema(type: DataType::STRING),
                'english_proficiency_scores' => $englishProficiencyScoresSchema,
                'lowest_scoring_phonemes' => new Schema(
                    type: DataType::ARRAY,
                    items: $lowestScoringPhonemeSchema
                ),
                'warnings' => $warningsSchema,
            ]
        );
        
        // Root response schema
        $responseSchema = new Schema(
            type: DataType::OBJECT,
            properties: [
                'pronunciation' => $pronunciationSchema,
                'fluency' => $fluencySchema,
                'overall' => $overallSchema,
                'metadata' => $metadataSchema,
                'warnings' => $warningsSchema,
                'reading' => $readingSchema,
            ]
        );
        
        // Create generation config
        $config = new GenerationConfig(
            responseMimeType: ResponseMimeType::APPLICATION_JSON,
            temperature: 0.1,
            responseSchema: $responseSchema
        );
        $client = GeminiClient::client(getenv('GEMINI_API_KEY'), null, [
            'timeout' => 120, // Thời gian tính bằng giây
        ]);
        // Generate content with text prompt and audio blob
        $response = $client->generativeModel('gemini-2.5-flash')
            ->withGenerationConfig($config)
            ->generateContent([
                $promptText,
                $audioBlob
            ]);
        
        // Get response as JSON
        $responseJson = $response->json();
        
        return response()->json([
            'success' => true,
            'data' => $responseJson
        ]);
    }

    /**
     * Map audio MIME type sang Gemini MimeType enum
     */
    private function mapAudioMimeTypeToGemini(string $mimeType): MimeType
    {
        return match (strtolower($mimeType)) {
            'audio/mp3', 'audio/mpeg' => MimeType::AUDIO_MP3,
            'audio/wav', 'audio/wave' => MimeType::AUDIO_WAV,
            'audio/aac' => MimeType::AUDIO_AAC,
            'audio/ogg' => MimeType::AUDIO_OGG,
            'audio/flac' => MimeType::AUDIO_FLAC,
            'audio/aiff', 'audio/x-aiff' => MimeType::AUDIO_AIFF,
            default => MimeType::AUDIO_MP3, // Default fallback to MP3
        };
    }

}
