<?php

namespace App\Models\HeatUser;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentContestStudyTime extends Model
{
    use HasFactory;

    protected $table = 'student_contest_study_time';

    protected $fillable = [
        'student_id',
        'id_history_contest',
        'id_bai_kiem_tra',
        'contest_type',
        'total_minutes',
        'total_sessions',
        'parts_completed',
        'total_parts',
        'status',
        'first_started_at',
        'last_activity_at',
        'completed_at',
    ];

    protected $casts = [
        'contest_type' => 'integer',
        'total_minutes' => 'decimal:2',
        'total_sessions' => 'integer',
        'parts_completed' => 'integer',
        'total_parts' => 'integer',
        'first_started_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Status constants
     */
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_STOPPED = 'stopped';

    /**
     * Scope: By student
     */
    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    /**
     * Scope: By contest
     */
    public function scopeByContest($query, $idHistoryContest)
    {
        return $query->where('id_history_contest', $idHistoryContest);
    }

    /**
     * Scope: In progress
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Scope: Completed
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Get formatted total time (hours:minutes)
     */
    public function getFormattedTimeAttribute()
    {
        $hours = floor($this->total_minutes / 60);
        $minutes = $this->total_minutes % 60;
        
        return sprintf('%02d:%02d', $hours, $minutes);
    }

    /**
     * Get completion percentage
     */
    public function getCompletionPercentageAttribute()
    {
        if ($this->total_parts == 0) {
            return 0;
        }
        
        return round(($this->parts_completed / $this->total_parts) * 100, 2);
    }

    /**
     * Check if all parts completed
     */
    public function isFullyCompleted()
    {
        return $this->parts_completed >= $this->total_parts && 
               $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if single part contest
     */
    public function isSinglePart()
    {
        return $this->contest_type === 29;
    }

    /**
     * Check if multi part contest
     */
    public function isMultiPart()
    {
        return $this->contest_type !== 29;
    }
}

