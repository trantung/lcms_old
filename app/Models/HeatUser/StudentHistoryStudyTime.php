<?php

namespace App\Models\HeatUser;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentHistoryStudyTime extends Model
{
    use HasFactory;

    protected $table = 'student_history_study_time';

    protected $fillable = [
        'student_id',
        'id_history',
        'id_bai_kiem_tra',
        'total_minutes',
        'session_count',
        'status',
        'first_started_at',
        'last_activity_at',
        'completed_at',
    ];

    protected $casts = [
        'total_minutes' => 'decimal:2',
        'session_count' => 'integer',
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
     * Scope: By history
     */
    public function scopeByHistory($query, $idHistory)
    {
        return $query->where('id_history', $idHistory);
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
     * Check if completed
     */
    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}

