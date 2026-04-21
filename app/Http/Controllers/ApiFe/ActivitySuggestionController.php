<?php

namespace App\Http\Controllers\ApiFe;

use App\Http\Controllers\Controller;
use App\Http\Controllers\BaseApiController;
use Illuminate\Http\Request;
use App\Models\LmsActivity;
use App\Models\LmsActivitySuggestion;
use OpenAI;
use Illuminate\Support\Facades\Log;

class ActivitySuggestionController extends BaseApiController
{
    /**
     * Process activity suggestions using OpenAI
     * Quét toàn bộ bảng lms_activity với status = 0 và tạo suggestions
     */
    public function processActivitySuggestions(Request $request)
    {
        try {
            // Lấy tất cả activity chưa xử lý (status = 0)
            $courseIdFilter = $request->input('course_id');
            $activityIdFilter = $request->input('activity_id') ?? 0;
            
            $activitiesQuery = LmsActivity::where('status', 0)
                ->where('activity_type', 'stepbystep');
            
            if (!empty($courseIdFilter)) {
                $activitiesQuery->where('course_id', $courseIdFilter);
            }
            
            if (!empty($activityIdFilter)) {
                $activitiesQuery->where('activity_id', $activityIdFilter);
            }
            
            $activities = $activitiesQuery->get();
            
            $processedCount = 0;
            $errorCount = 0;
            $suggestionCount = 0;
            
            foreach ($activities as $activity) {
                try {
                    // Lấy activity_data (JSON string) và decode
                    $activityData = $activity->activity_data;
                    
                    // Nếu activity_data là string, decode nó
                    if (is_string($activityData)) {
                        $activityData = json_decode($activityData, true);
                    }
                    
                    // Nếu activity_data đã là array (từ model cast), sử dụng trực tiếp
                    if (empty($activityData) || !is_array($activityData)) {
                        // Nếu không có dữ liệu, vẫn đánh dấu là đã xử lý
                        $activity->update(['status' => 1]);
                        continue;
                    }
                    
                    // Lấy activity_id từ activity_data hoặc từ bảng lms_activity
                    // activity_id trong bảng lms_activity là ID từ Moodle (cmid)
                    // Nhưng trong activity_data có thể có id khác, nên dùng activity_id từ bảng
                    $activityId = $activity->activity_id;
                    $checkActivityProcess = LmsActivitySuggestion::where('activity_id',$activityId)->count();
                    if($checkActivityProcess > 0) {
                        continue;
                    }
                    // Kiểm tra steps trong activity_data
                    if (!isset($activityData['steps']) || !is_array($activityData['steps'])) {
                        // Nếu không có steps, đánh dấu đã xử lý
                        $activity->update(['status' => 1]);
                        continue;
                    }
                    
                    // Xử lý từng step
                    foreach ($activityData['steps'] as $step) {
                        $stepId = $step['id'] ?? null;
                        $stepType = $step['type'] ?? '';
                        
                        if (!$stepId) {
                            continue;
                        }
                        
                        // Kiểm tra xem đã có suggestion cho step này chưa
                        $existingSuggestion = LmsActivitySuggestion::where('activity_id', $activityId)
                            ->where('step_id', $stepId)
                            ->first();
                        
                        if ($existingSuggestion) {
                            // Đã có suggestion, bỏ qua
                            continue;
                        }
                        
                        // Xử lý theo type
                        $suggestion = null;
                        
                        if ($stepType === 'text') {
                            // Lấy content_paragraphs
                            $content = $step['content_paragraphs'] ?? '';
                            
                            if (!empty($content)) {
                                // Loại bỏ HTML tags để lấy nội dung text
                                $cleanContent = strip_tags($content);
                                $cleanContent = html_entity_decode($cleanContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                
                                if (!empty($cleanContent)) {
                                    $suggestion = $this->generateTextSuggestion($cleanContent);
                                }
                            }
                        } elseif ($stepType === 'vocabulary') {
                            // Lấy term và definition
                            $term = $step['term'] ?? '';
                            $definition = $step['definition'] ?? '';
                            
                            if (!empty($term) && !empty($definition)) {
                                $suggestion = $this->generateVocabularySuggestion($term, $definition);
                            }
                        }
                        
                        // Lưu suggestion vào database
                        if ($suggestion) {
                            LmsActivitySuggestion::create([
                                'activity_id' => $activityId,
                                'step_id' => $stepId,
                                'data_suggestion' => $suggestion
                            ]);
                            $suggestionCount++;
                        }
                    }
                    
                    // Cập nhật status = 1 sau khi xử lý xong
                    $activity->update(['status' => 1]);
                    $processedCount++;
                    
                } catch (\Exception $e) {
                    Log::error('Error processing activity ID ' . $activity->id . ': ' . $e->getMessage());
                    $errorCount++;
                    // Không update status nếu có lỗi, để có thể xử lý lại sau
                }
            }
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Xử lý hoàn tất',
                'data' => [
                    'processed_count' => $processedCount,
                    'error_count' => $errorCount,
                    'suggestion_count' => $suggestionCount
                ]
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Error in processActivitySuggestions: ' . $e->getMessage());
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi xử lý: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Lấy suggestions theo activity_id
     * Input: activity_id
     * Output: Danh sách suggestions với step_id và data_suggestion (đã decode)
     */
    public function getActivitySuggestions(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'activity_id' => 'required|integer'
            ]);
            
            $activityId = $request->input('activity_id');
            
            // Lấy tất cả suggestions cho activity_id này
            $suggestions = LmsActivitySuggestion::where('activity_id', $activityId)
                ->orderBy('step_id')
                ->get();
            
            // Format dữ liệu
            $suggestionData = [];
            foreach ($suggestions as $suggestion) {
                // Decode data_suggestion từ JSON string về array
                $dataSuggestion = json_decode($suggestion->data_suggestion, true);
                
                $suggestionData[] = [
                    'id' => $suggestion->id,
                    'activity_id' => $suggestion->activity_id,
                    'step_id' => $suggestion->step_id,
                    'suggestions' => $dataSuggestion ?: [], // Nếu decode fail thì trả về array rỗng
                    'created_at' => $suggestion->created_at,
                    'updated_at' => $suggestion->updated_at
                ];
            }
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Lấy danh sách suggestions thành công',
                'data' => [
                    'activity_id' => $activityId,
                    'total' => count($suggestionData),
                    'suggestions' => $suggestionData
                ]
            ], 200);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'code' => 422,
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in getActivitySuggestions: ' . $e->getMessage());
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi lấy suggestions: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Generate suggestion cho type = text
     * Mục đích: Đưa ra các thắc mắc hoặc ý kiến của học sinh về nội dung trong content_paragraphs
     * Trả về: JSON encoded array của các suggestions
     */
    private function generateTextSuggestion($content)
    {
        try {
            $yourApiKey = getenv('API_KEY_NEW') ?: getenv('OPENAI_API_KEY');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?: 'gpt-4';
            
            // Tạo prompt cho text suggestion với yêu cầu JSON format
            $prompt = "Bạn là một học sinh đang học bài. Dựa vào nội dung bài học sau đây, hãy tạo 3-4 thắc mắc hoặc ý kiến mà học sinh thường có khi đọc nội dung này. Các thắc mắc/ý kiến phải tự nhiên, thể hiện sự tò mò, muốn hiểu rõ hơn hoặc có thể là những điểm chưa rõ mà học sinh muốn hỏi.\n\n";
            $prompt .= "Nội dung bài học:\n" . $content . "\n\n";
            $prompt .= "Ví dụ thắc mắc/ý kiến: 'Em chưa hiểu rõ phần này, thầy/cô có thể giải thích thêm không?', 'Em muốn biết thêm về...', 'Em thắc mắc tại sao...', 'Em nghĩ rằng...'\n\n";
            $prompt .= "Hãy trả về JSON với cấu trúc: {\"suggestions\": [\"thắc mắc/ý kiến 1\", \"thắc mắc/ý kiến 2\", \"thắc mắc/ý kiến 3\", \"thắc mắc/ý kiến 4\"]}";
            
            $response = $client->chat()->create([
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000
            ]);
            
            if (isset($response->choices[0]->message->content)) {
                $responseContent = trim($response->choices[0]->message->content);
                $jsonData = json_decode($responseContent, true);
                
                // Kiểm tra và lấy mảng suggestions
                if (isset($jsonData['suggestions']) && is_array($jsonData['suggestions'])) {
                    // Trả về JSON encoded array để lưu vào database
                    return json_encode($jsonData['suggestions']);
                }
            }
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Error generating text suggestion: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Generate suggestion cho type = vocabulary
     * Mục đích: Đưa ra các thắc mắc hoặc ý kiến của học sinh về từ vựng (term + definition)
     * Trả về: JSON encoded array của các suggestions
     */
    private function generateVocabularySuggestion($term, $definition)
    {
        try {
            $yourApiKey = getenv('API_KEY_NEW') ?: getenv('OPENAI_API_KEY');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?: 'gpt-4';
            
            // Tạo prompt cho vocabulary suggestion với yêu cầu JSON format
            $prompt = "Bạn là một học sinh đang học từ vựng. Dựa vào từ vựng sau đây, hãy tạo 3-4 thắc mắc hoặc ý kiến mà học sinh thường có khi học từ này. Các thắc mắc/ý kiến phải tự nhiên, thể hiện sự tò mò, muốn hiểu rõ hơn về cách sử dụng, ví dụ minh họa hoặc những điểm chưa rõ về từ vựng này.\n\n";
            $prompt .= "Từ vựng: " . $term . "\n";
            $prompt .= "Định nghĩa: " . $definition . "\n\n";
            $prompt .= "Ví dụ thắc mắc/ý kiến: 'Em chưa hiểu rõ cách sử dụng từ " . $term . " này, thầy/cô có thể cho ví dụ không?', 'Em muốn biết từ này dùng trong trường hợp nào?', 'Em thắc mắc từ " . $term . " khác gì với...', 'Em nghĩ từ này có nghĩa là...'\n\n";
            $prompt .= "Hãy trả về JSON với cấu trúc: {\"suggestions\": [\"thắc mắc/ý kiến 1\", \"thắc mắc/ý kiến 2\", \"thắc mắc/ý kiến 3\", \"thắc mắc/ý kiến 4\"]}";
            
            $response = $client->chat()->create([
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000
            ]);
            
            if (isset($response->choices[0]->message->content)) {
                $responseContent = trim($response->choices[0]->message->content);
                $jsonData = json_decode($responseContent, true);
                
                // Kiểm tra và lấy mảng suggestions
                if (isset($jsonData['suggestions']) && is_array($jsonData['suggestions'])) {
                    // Trả về JSON encoded array để lưu vào database
                    return json_encode($jsonData['suggestions']);
                }
            }
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Error generating vocabulary suggestion: ' . $e->getMessage());
            return null;
        }
    }
}
