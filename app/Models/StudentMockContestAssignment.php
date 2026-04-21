<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMockContestAssignment extends Model
{
    use HasFactory;
    
    protected $table = 'student_mock_contest_assignments';
    
    protected $fillable = [
        'student_id',
        'id_mock_contest',
        'contest_name',
        'contest_type',
        'deadline',
        'status'
    ];
    
    protected $casts = [
        'deadline' => 'datetime',
        'status' => 'integer',
        'contest_type' => 'integer'
    ];
    
    /**
     * Get the student that owns the assignment.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
