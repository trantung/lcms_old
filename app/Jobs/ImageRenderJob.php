<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use App\Models\ImportQuestion;
use \OpenAI;
use Illuminate\Support\Facades\Storage;

class ImageRenderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    // timeout tối đa cho 1 lần chạy (tùy chỉnh vì GPT-5 chậm)
    public $timeout = 300;

    protected $folderName; 
    /**
     * Create a new job instance.
     */
    public function __construct($folderName)
    {
        $this->folderName = $folderName;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        Log::info("ImageRenderJob started for folder: {$this->folderName}");
        try {
            $this->analyzeImageWithOpenAI();
            Log::info("ImageRenderJob completed successfully for folder: {$this->folderName}");
        } catch (\Exception $e) {
            Log::error("ImageRenderJob failed for folder {$this->folderName}: " . $e->getMessage(), [
                'folder_name' => $this->folderName,
                'exception' => $e->getTraceAsString()
            ]);
            throw $e; // Re-throw to mark job as failed
        }
    }

    public function analyzeImageWithOpenAI()
    {
        Log::info("Starting analyzeImageWithOpenAI for folder: {$this->folderName}");
        
        $language = 'vi';
        $yourApiKey = getenv('API_KEY_NEW');
        
        if (!$yourApiKey) {
            Log::error("API_KEY_NEW environment variable is not set");
            throw new \Exception("API_KEY_NEW environment variable is not set");
        }
        
        Log::info("Using OpenAI API key (length: " . strlen($yourApiKey) . ")");
        
        $prompt = $this->getQuizAnalysisPrompt($language);
        Log::info("Generated prompt for language: {$language}");
        
        $client = OpenAI::client($yourApiKey);
        Log::info("OpenAI client initialized successfully");

        $disk = Storage::disk('local');
        $baseDir = 'image_render';

        $folders = $disk->directories($baseDir);
        Log::info("Found directories in {$baseDir}: " . json_encode($folders));

        $results = [];
        Log::info("Processing folder: {$this->folderName}");
        $folderName = $this->folderName;
        $folder = 'image_render/' . $folderName;
        
        if (!$disk->exists($folder)) {
            Log::error("Folder does not exist: {$folder}");
            throw new \Exception("Folder does not exist: {$folder}");
        }
        
        $files = Storage::files($folder);
        Log::info("Found " . count($files) . " files in folder {$folder}: " . json_encode($files));
        foreach ($files as $index => $relativeFilePath) {
            Log::info("Processing file " . ($index + 1) . "/" . count($files) . ": {$relativeFilePath}");
            
            $absolutePath = storage_path('app/' . $relativeFilePath);
            
            if (!file_exists($absolutePath)) {
                Log::error("File does not exist: {$absolutePath}");
                continue;
            }
            
            $imageContent = file_get_contents($absolutePath);
            if ($imageContent === false) {
                Log::error("Failed to read file content: {$absolutePath}");
                continue;
            }
            
            $mimeType = mime_content_type($absolutePath) ?: 'image/png';
            $base64Image = base64_encode($imageContent);
            
            Log::info("Image details: " . json_encode([
                'file_path' => $relativeFilePath,
                'file_size' => strlen($imageContent),
                'mime_type' => $mimeType,
                'base64_length' => strlen($base64Image)
            ]));

            Log::info("Sending request to OpenAI API for file: {$relativeFilePath}");
            $startTime = microtime(true);
            
            try {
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
                
                $endTime = microtime(true);
                $duration = round($endTime - $startTime, 2);
                Log::info("OpenAI API response received in {$duration} seconds for file: {$relativeFilePath}");
                
            } catch (\Exception $e) {
                Log::error("OpenAI API call failed for file {$relativeFilePath}: " . $e->getMessage(), [
                    'file_path' => $relativeFilePath,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                continue;
            }

            $data = $openai_response = $response->choices[0]->message->content;
            Log::info("Raw OpenAI response for file {$relativeFilePath}: " . substr($data, 0, 500) . (strlen($data) > 500 ? '...' : ''));
            
            $parsedData = json_decode($data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error("Failed to parse JSON response for file {$relativeFilePath}: " . json_last_error_msg(), [
                    'raw_response' => $data,
                    'json_error' => json_last_error_msg()
                ]);
                continue;
            }
            
            Log::info("Successfully parsed JSON response for file {$relativeFilePath}: " . json_encode(array_keys($parsedData)));
            
            $nameOnly = pathinfo($absolutePath, PATHINFO_FILENAME);
            $title = $folderName . '_' . $nameOnly;
            Log::info("Generated title for file {$relativeFilePath}: {$title}");
            
            $dataQuestionImport = ImportQuestion::convertDataQuestionImportFix($parsedData, $title);
            if(!$dataQuestionImport) {
                Log::error("convertDataQuestionImportFix returned null for file {$relativeFilePath}", [
                    'parsed_data' => $parsedData,
                    'title' => $title
                ]);
                continue;
            }
            
            Log::info("Successfully converted data for file {$relativeFilePath}: " . json_encode(array_keys($dataQuestionImport)));
            
            Log::info("Looking for existing ImportQuestion record with question_id={$folderName} and status=2");
            $check = ImportQuestion::where('question_id','=',$folderName)->where('status',2)->first();
            
            if($check) {
                Log::info("Found existing record with ID {$check->id}, updating with new data");
                try {
                    $check->update([
                        'data_import' => json_encode($dataQuestionImport),
                        'openai_response' => $openai_response,
                        'status' => 3
                    ]);
                    Log::info("Successfully updated record ID {$check->id} with status=3");
                    $results[] = $check->id;
                } catch (\Exception $e) {
                    Log::error("Failed to update record ID {$check->id}: " . $e->getMessage(), [
                        'record_id' => $check->id,
                        'error' => $e->getMessage()
                    ]);
                }
            } else {
                Log::warning("No existing record found with question_id={$folderName} and status=2, creating new record");
                try {
                    $id = ImportQuestion::create([
                        'data_import' => json_encode($dataQuestionImport),
                        'openai_response' => $openai_response,
                        'question_id' => $folderName,
                        'status' => 1
                    ])->id;
                    Log::info("Successfully created new record with ID {$id}");
                    $results[] = $id;
                } catch (\Exception $e) {
                    Log::error("Failed to create new record: " . $e->getMessage(), [
                        'question_id' => $folderName,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
        
        Log::info("Processing completed for folder {$folderName}", [
            'total_files_processed' => count($files),
            'successful_results' => count($results),
            'result_ids' => $results
        ]);
        
        if (empty($results)) {
            Log::warning("No successful results for folder {$folderName}");
        }
        
        return $results;
    }

    private function getQuizAnalysisPromptShortAnswer($language)
    {
        if ($language === 'vi') {
            return "Hãy phân tích ảnh này và trích xuất thông tin của câu hỏi dạng điền từ ngắn. 
            Trả về kết quả dưới dạng JSON với cấu trúc sau:

            {
                \"question\": \"Nội dung đầy đủ của câu hỏi (bao gồm cả đoạn văn, ngữ cảnh, phần hỏi, và HTML tag nếu có)\",
                \"correct_answer\": [\"đáp án đúng 1\", \"đáp án đúng 2\"],
                \"explanation\": \"Giải thích chi tiết tại sao các đáp án đó đúng, bao gồm ý nghĩa và căn cứ trong đoạn văn.\"
            }

            Chú ý:
            - Phải lấy đầy đủ phần câu hỏi, bao gồm đoạn văn, câu hỏi, chỗ trống, và hướng dẫn.
            - Nếu chỉ có một đáp án đúng thì mảng 'correct_answer' chỉ có 1 phần tử.
            - Nếu không thể xác định đáp án đúng, để mảng 'correct_answer' rỗng [].
            - 'explanation' phải mô tả rõ nghĩa của đáp án và tại sao nó chính xác trong ngữ cảnh.
            - Phải phân tích kỹ nội dung trong ảnh để đảm bảo tính chính xác và đầy đủ.";
                } else {
                    return "Please analyze this image and extract the short answer quiz information.
            Return the result in JSON format as follows:

            {
                \"question\": \"Full question content (including passage, question text, blank, and HTML tags if any)\",
                \"correct_answer\": [\"correct answer 1\", \"correct answer 2\"],
                \"explanation\": \"Detailed explanation of why the answers are correct, including meaning and textual evidence.\"
            }

            Notes:
            - Include all parts of the question: passage, question text, blank, and instructions.
            - If there is only one correct answer, include only one item in the 'correct_answer' array.
            - If correct answers cannot be determined, leave the array empty [].
            - 'explanation' must clearly explain why the correct answer(s) fit the context.
            - Analyze the image carefully to ensure full accuracy.";
        }
    }


    /**
     * Tạo prompt phù hợp với ngôn ngữ
     */
    private function getQuizAnalysisPromptTrueFalse($language)
    {
        if ($language === 'vi') {
            return "Hãy phân tích ảnh này và đưa đầy đủ thông tin câu hỏi trắc nghiệm. Trả về kết quả dưới dạng JSON với cấu trúc sau:

        {
            \"question\": \"Nội dung câu hỏi\",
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
        - Đưa nội dung câu hỏi đầy đủ và rõ ràng vào question và không bỏ sót thông tin và bao gồm html tag
        - Nếu không thể xác định đáp án đúng, để trống correct_answer
        - Phân tích kỹ lưỡng nội dung ảnh để đảm bảo độ chính xác";
                } else {
                    return "Please analyze this image and extract multiple choice quiz information. Return the result as JSON with the following structure:

        {
            \"question\": \"Question content\",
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
        $correctAnswer = trim($parsedData['correct_answer']);

        // --- Check if correct_answer_key is actually a single combined option ---
        $isCombinedOption = false;
        foreach ($options as $opt) {
            if (stripos($opt, $correctAnswer) !== false) {
                $isCombinedOption = true;
                break;
            }
        }

        $correctIndex = null;

        if ($isCombinedOption) {
            // Trường hợp: chỉ có 1 option chứa toàn bộ chuỗi đáp án
            foreach ($options as $index => $option) {
                if (stripos($option, $correctAnswer) !== false) {
                    $correctIndex = $index;
                    break;
                }
            }
        } else {
            // Trường hợp: có nhiều đáp án đúng (ví dụ "B, C, F")
            $correctKeys = array_map('trim', explode(',', $correctAnswer));
            $correctIndexes = [];

            foreach ($options as $index => $option) {
                foreach ($correctKeys as $key) {
                    if (preg_match('/^' . preg_quote($key, '/') . '\b/i', trim($option))) {
                        $correctIndexes[] = $index;
                        break;
                    }
                }
            }

            // Nếu chỉ có 1 index thì convert về số, còn nhiều thì giữ mảng
            $correctIndex = count($correctIndexes) === 1 ? $correctIndexes[0] : $correctIndexes;
        }

        // Chuyển đổi options thành mảng với key là số
        $transformedOptions = [];
        foreach ($options as $index => $option) {
            $transformedOptions[$index] = $option;
        }

        // Cập nhật dữ liệu
        $parsedData['options'] = $transformedOptions;
        $parsedData['correct_answer'] = $correctIndex;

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

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception)
    {
        Log::error("ImageRenderJob failed for folder {$this->folderName}: " . $exception->getMessage(), [
            'folder_name' => $this->folderName,
            'exception_class' => get_class($exception),
            'exception_message' => $exception->getMessage(),
            'exception_file' => $exception->getFile(),
            'exception_line' => $exception->getLine(),
            'exception_trace' => $exception->getTraceAsString()
        ]);
    }

}
