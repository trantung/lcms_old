<?php

namespace App\Models\HeatUser;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class StudentStudySession extends Model
{
    use HasFactory;

    protected $table = 'student_study_sessions';

    protected $fillable = [
        'student_id',
        'id_history_contest',
        'id_history',
        'id_bai_kiem_tra',
        'session_start_at',
        'session_end_at',
        'last_heartbeat_at',
        'status',
        'duration_seconds',
        'adjusted_duration_seconds',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'session_start_at' => 'datetime',
        'session_end_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'duration_seconds' => 'integer',
        'adjusted_duration_seconds' => 'integer',
    ];

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_AUTO_ENDED = 'auto_ended';
    const STATUS_PAUSED = 'paused';
    const STATUS_COMPLETED = 'completed';
    const STATUS_STOPPED = 'stopped';

    /**
     * Get duration in minutes
     */
    public function getDurationMinutesAttribute()
    {
        return round($this->duration_seconds / 60, 2);
    }

    /**
     * Get adjusted duration in minutes
     */
    public function getAdjustedDurationMinutesAttribute()
    {
        return round($this->adjusted_duration_seconds / 60, 2);
    }

    /**
     * Scope: Active sessions
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope: Inactive sessions (timeout)
     */
    public function scopeInactive($query, $minutes = 10)
    {
        $threshold = Carbon::now()->subMinutes($minutes);
        
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(function($q) use ($threshold) {
                $q->where('last_heartbeat_at', '<', $threshold)
                  ->orWhereNull('last_heartbeat_at');
            });
    }

    /**
     * Scope: By student
     */
    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    /**
     * Scope: By date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('session_start_at', [$startDate, $endDate]);
    }

    /**
     * Check if session is active
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if session is ended
     */
    public function isEnded()
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_STOPPED,
            self::STATUS_AUTO_ENDED,
        ]);
    }

    /**
     * Check if can continue
     */
    public function canContinue()
    {
        return in_array($this->status, [
            self::STATUS_ACTIVE,
            self::STATUS_AUTO_ENDED,
            self::STATUS_PAUSED,
        ]);
    }
}

