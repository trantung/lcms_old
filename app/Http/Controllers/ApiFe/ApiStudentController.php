<?php

namespace App\Http\Controllers\ApiFe;

use Illuminate\Http\Request;
use App\Models\OpenAiContext;
use App\Models\ContextCustomer;
use App\Models\CommonContext;
use App\Models\ContextCategory;
use App\Models\Category;
use App\Models\StudentLearningFeedback;
use App\Http\Controllers\BaseApiController;
use OpenAI;

class ApiStudentController extends BaseApiController
{

    public function learningInsight(Request $request)
    {
        $bearerToken = $request->bearerToken();
        // dd($bearerToken);
        $ch = curl_init();
        $urlInsight = getenv('EMS_API_DOMAIN') . '/portal/student/stats/learningInsight';
        curl_setopt($ch, CURLOPT_URL, $urlInsight);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Authorization: Bearer ' . $bearerToken,
            'Content-Type: application/json'
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);
        
        // Process feedback for practice
        if (isset($result['data']['practice'])) {
            $practice = $result['data']['practice'];
            $feedbackData = [];
            
            // Skills to analyze
            $skills = ['listening', 'reading', 'writing', 'speaking'];
            $skillNames = [
                'listening' => 'Listening',
                'reading' => 'Reading',
                'writing' => 'Writing',
                'speaking' => 'Speaking'
            ];
            
            foreach ($skills as $skill) {
                $scores = [];
                
                // Extract scores from each skill
                if (isset($practice[$skill]) && is_array($practice[$skill])) {
                    foreach ($practice[$skill] as $record) {
                        if (isset($record['score'])) {
                            $scores[] = $record['score'];
                        }
                    }
                }
                
                // Generate feedback only if we have enough data (>= 2 records)
                if (count($scores) >= 2) {
                    $feedback = $this->generateSkillFeedback($skillNames[$skill], $scores);
                    $feedbackData[] = [
                        "skill_name" => $skillNames[$skill],
                        "skill_feedback" => $feedback
                    ];
                }
            }
            
            // Add feedback to result
            $result['data']['practice']['feedback'] = $feedbackData;
        }
        
        // Process feedback for exam
        if (isset($result['data']['exam']['all']) && is_array($result['data']['exam']['all'])) {
            $examAll = $result['data']['exam']['all'];
            
            // Type mapping to skill names
            $typeMapping = [
                6 => 'Listening',
                7 => 'Reading',
                8 => 'Writing',
                9 => 'Speaking'
            ];
            
            // Group scores by type/skill
            $scoresByType = [
                6 => [], // Listening
                7 => [], // Reading
                8 => [], // Writing
                9 => []  // Speaking
            ];
            
            // Extract scores from all exams
            foreach ($examAll as $exam) {
                if (isset($exam['roundsMerged']) && is_array($exam['roundsMerged'])) {
                    foreach ($exam['roundsMerged'] as $round) {
                        if (isset($round['type']) && isset($round['score'])) {
                            $type = $round['type'];
                            if (isset($scoresByType[$type])) {
                                $scoresByType[$type][] = $round['score'];
                            }
                        }
                    }
                }
            }
            
            // Generate feedback for each skill
            $examFeedbackData = [];
            foreach ($typeMapping as $type => $skillName) {
                $scores = $scoresByType[$type];
                
                // Generate feedback only if we have enough data (>= 2 records)
                if (count($scores) >= 2) {
                    $feedback = $this->generateSkillFeedback($skillName, $scores);
                    $examFeedbackData[] = [
                        "skill_name" => $skillName,
                        "skill_feedback" => $feedback
                    ];
                }
            }
            
            // Add feedback to result
            $result['data']['exam']['feedback'] = $examFeedbackData;
        }
        
        return  response()->json(array(
            'code' => 200,
            'status' => true,
            'message' => 'Success',
            'data' => $result['data'],
        ), 200);
    }
    
    /**
     * Get learning insight from database (cached feedback)
     * This function retrieves pre-generated feedback from database instead of calling OpenAI
     */
    public function getLearningInsightFromDB(Request $request)
    {
        // Validate request
        $request->validate([
            'idStudent' => 'required',
            'idStudentCode' => 'required'
        ]);
        
        $idStudent = $request->input('idStudent');
        $idStudentCode = $request->input('idStudentCode');
        
        try {
            // Get practice feedback from database
            $practiceFeedbacks = StudentLearningFeedback::where('id_student', $idStudent)
                ->where('id_student_code', $idStudentCode)
                ->where('feedback_type', 'practice')
                ->get();
            
            // Get exam feedback from database
            $examFeedbacks = StudentLearningFeedback::where('id_student', $idStudent)
                ->where('id_student_code', $idStudentCode)
                ->where('feedback_type', 'exam')
                ->get();
            
            // Format practice feedback
            $practiceFeedbackData = [];
            foreach ($practiceFeedbacks as $feedback) {
                $practiceFeedbackData[] = [
                    'skill_name' => $feedback->skill_name,
                    'skill_feedback' => $feedback->skill_feedback,
                    'scores_data' => $feedback->scores_data,
                    'scores_count' => $feedback->scores_count,
                    'last_updated_at' => $feedback->last_updated_at
                ];
            }
            
            // Format exam feedback
            $examFeedbackData = [];
            foreach ($examFeedbacks as $feedback) {
                $examFeedbackData[] = [
                    'skill_name' => $feedback->skill_name,
                    'skill_feedback' => $feedback->skill_feedback,
                    'scores_data' => $feedback->scores_data,
                    'scores_count' => $feedback->scores_count,
                    'last_updated_at' => $feedback->last_updated_at
                ];
            }
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Success',
                'data' => [
                    'practice' => [
                        'feedback' => $practiceFeedbackData
                    ],
                    'exam' => [
                        'feedback' => $examFeedbackData
                    ]
                ]
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Error fetching feedback: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    private function generateSkillFeedback($skillName, $scores)
    {
        try {
            // Prepare scores data for analysis
            $scoresString = implode(', ', $scores);
            
            // Initialize OpenAI client
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::client($yourApiKey);
            $model = getenv('OPENAI_API_MODEL') ?? 'gpt-4.1';
            
            $prompt = "Bạn là một chuyên gia đánh giá IELTS. Dựa vào chuỗi điểm số của kỹ năng {$skillName}: [{$scoresString}], hãy đưa ra nhận xét ngắn gọn về xu hướng thay đổi điểm số và lời khuyên (2-3 câu). Ví dụ: 'Điểm số của kỹ năng {$skillName} có tăng nhưng theo xu hướng không rõ ràng. Hãy ổn định tâm lý, phương pháp học hiệu quả hơn nhé.'";
            
            $response = $client->chat()->create([
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 200
            ]);
            
            if (isset($response->choices[0]->message->content)) {
                return trim($response->choices[0]->message->content);
            }
            
            // Fallback if API fails
            return "Điểm số của kỹ năng {$skillName} đang được phân tích. Hãy tiếp tục luyện tập để cải thiện kết quả nhé.";
            
        } catch (\Exception $e) {
            return "Điểm số của kỹ năng {$skillName} đang được phân tích. Hãy tiếp tục luyện tập để cải thiện kết quả nhé.";
        }
    }


}
