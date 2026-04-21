<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\StudentLearningFeedback;
use OpenAI;

class UpdateStudentLearningFeedback extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'learning:update-feedback 
                            {idStudent? : The student ID} 
                            {idStudentCode? : The student code}
                            {--all : Update all students}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update student learning feedback by fetching data from EMS API and generating AI feedback';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to update student learning feedback...');
        
        if ($this->option('all')) {
            // Update all students
            $this->info('Updating all students... (Feature needs student list implementation)');
            // TODO: Implement logic to get all students and update them
            return 0;
        }
        
        $idStudent = $this->argument('idStudent');
        $idStudentCode = $this->argument('idStudentCode');
        
        if (!$idStudent || !$idStudentCode) {
            $this->error('Please provide idStudent and idStudentCode or use --all flag');
            return 1;
        }
        
        $this->info("Updating feedback for student: {$idStudent} ({$idStudentCode})");
        
        try {
            // Fetch data from EMS API
            $data = $this->fetchLearningInsightData($idStudent, $idStudentCode);
            
            if (!$data) {
                $this->error('Failed to fetch data from EMS API');
                return 1;
            }
            
            // Process practice feedback
            if (isset($data['practice'])) {
                $this->processPracticeFeedback($idStudent, $idStudentCode, $data['practice']);
            }
            
            // Process exam feedback
            if (isset($data['exam']['all'])) {
                $this->processExamFeedback($idStudent, $idStudentCode, $data['exam']['all']);
            }
            
            $this->info('Feedback updated successfully!');
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
    
    /**
     * Fetch learning insight data from EMS API
     */
    private function fetchLearningInsightData($idStudent, $idStudentCode)
    {
        // Note: You need to pass the actual bearer token
        // This is a placeholder - you may need to adjust based on your auth system
        $bearerToken = $this->getBearerToken($idStudent, $idStudentCode);
        
        if (!$bearerToken) {
            $this->warn('No bearer token found for this student');
            return null;
        }
        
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
        return $result['data'] ?? null;
    }
    
    /**
     * Get bearer token for student
     * TODO: Implement your own logic to get bearer token
     */
    private function getBearerToken($idStudent, $idStudentCode)
    {
        // Placeholder - implement your logic here
        // For example, you might have a tokens table or need to generate one
        return getenv('DEFAULT_STUDENT_TOKEN');
    }
    
    /**
     * Process practice feedback
     */
    private function processPracticeFeedback($idStudent, $idStudentCode, $practice)
    {
        $skills = ['listening', 'reading', 'writing', 'speaking'];
        $skillNames = [
            'listening' => 'Listening',
            'reading' => 'Reading',
            'writing' => 'Writing',
            'speaking' => 'Speaking'
        ];
        
        foreach ($skills as $skill) {
            $scores = [];
            
            if (isset($practice[$skill]) && is_array($practice[$skill])) {
                foreach ($practice[$skill] as $record) {
                    if (isset($record['score'])) {
                        $scores[] = $record['score'];
                    }
                }
            }
            
            // Only generate feedback if we have enough data
            if (count($scores) >= 2) {
                $feedback = $this->generateSkillFeedback($skillNames[$skill], $scores);
                
                StudentLearningFeedback::updateOrCreateFeedback([
                    'id_student' => $idStudent,
                    'id_student_code' => $idStudentCode,
                    'feedback_type' => 'practice',
                    'skill_name' => $skillNames[$skill],
                    'skill_feedback' => $feedback,
                    'scores_data' => $scores
                ]);
                
                $this->info("  - Updated {$skillNames[$skill]} practice feedback (scores: " . count($scores) . ")");
            }
        }
    }
    
    /**
     * Process exam feedback
     */
    private function processExamFeedback($idStudent, $idStudentCode, $examAll)
    {
        $typeMapping = [
            6 => 'Listening',
            7 => 'Reading',
            8 => 'Writing',
            9 => 'Speaking'
        ];
        
        $scoresByType = [
            6 => [],
            7 => [],
            8 => [],
            9 => []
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
        foreach ($typeMapping as $type => $skillName) {
            $scores = $scoresByType[$type];
            
            if (count($scores) >= 2) {
                $feedback = $this->generateSkillFeedback($skillName, $scores);
                
                StudentLearningFeedback::updateOrCreateFeedback([
                    'id_student' => $idStudent,
                    'id_student_code' => $idStudentCode,
                    'feedback_type' => 'exam',
                    'skill_name' => $skillName,
                    'skill_feedback' => $feedback,
                    'scores_data' => $scores
                ]);
                
                $this->info("  - Updated {$skillName} exam feedback (scores: " . count($scores) . ")");
            }
        }
    }
    
    /**
     * Generate skill feedback using OpenAI
     */
    private function generateSkillFeedback($skillName, $scores)
    {
        try {
            $scoresString = implode(', ', $scores);
            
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
            
            return "Điểm số của kỹ năng {$skillName} đang được phân tích. Hãy tiếp tục luyện tập để cải thiện kết quả nhé.";
            
        } catch (\Exception $e) {
            $this->warn("Failed to generate AI feedback for {$skillName}: " . $e->getMessage());
            return "Điểm số của kỹ năng {$skillName} đang được phân tích. Hãy tiếp tục luyện tập để cải thiện kết quả nhé.";
        }
    }
}
