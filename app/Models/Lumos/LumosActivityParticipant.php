<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosActivityParticipant extends Model
{
    use HasFactory;

    protected $table = 'lumos_activity_participants';
    
    protected $fillable = [
        'activity_id',
        'teacher_id',
        'student_id',
        'type',
        'deadline'
    ];
    
    protected $casts = [
        'deadline' => 'datetime'
    ];
    
    /**
     * Get the teacher that assigned this activity
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Lumos\LumosUser::class, 'teacher_id');
    }
}

