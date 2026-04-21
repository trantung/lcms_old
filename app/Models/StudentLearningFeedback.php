<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentLearningFeedback extends Model
{
    protected $table = 'student_learning_feedbacks';
    
    protected $fillable = [
        'id_student',
        'id_student_code',
        'feedback_type',
        'skill_name',
        'skill_feedback',
        'scores_data',
        'scores_count',
        'last_updated_at'
    ];
    
    protected $casts = [
        'scores_data' => 'array',
        'last_updated_at' => 'datetime'
    ];
    
    /**
     * Get feedback for a student by type
     */
    public static function getFeedbackByStudent($idStudent, $idStudentCode, $feedbackType = 'practice')
    {
        return self::where('id_student', $idStudent)
            ->where('id_student_code', $idStudentCode)
            ->where('feedback_type', $feedbackType)
            ->get();
    }
    
    /**
     * Update or create feedback
     */
    public static function updateOrCreateFeedback($data)
    {
        return self::updateOrCreate(
            [
                'id_student' => $data['id_student'],
                'id_student_code' => $data['id_student_code'],
                'feedback_type' => $data['feedback_type'],
                'skill_name' => $data['skill_name']
            ],
            [
                'skill_feedback' => $data['skill_feedback'],
                'scores_data' => $data['scores_data'],
                'scores_count' => count($data['scores_data']),
                'last_updated_at' => now()
            ]
        );
    }
}
