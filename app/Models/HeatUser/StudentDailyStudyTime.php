<?php

namespace App\Models\HeatUser;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentDailyStudyTime extends Model
{
    use HasFactory;

    protected $table = 'student_daily_study_time';

    protected $fillable = [
        'student_id',
        'study_date',
        'total_minutes',
        'session_count',
    ];

    protected $casts = [
        'study_date' => 'date',
        'total_minutes' => 'decimal:2',
        'session_count' => 'integer',
    ];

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
        return $query->whereBetween('study_date', [$startDate, $endDate]);
    }

    /**
     * Scope: Current month
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('study_date', now()->month)
                     ->whereYear('study_date', now()->year);
    }

    /**
     * Scope: Current year
     */
    public function scopeCurrentYear($query)
    {
        return $query->whereYear('study_date', now()->year);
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
}

