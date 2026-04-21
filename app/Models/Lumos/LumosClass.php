<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LumosClass extends Model
{
    use HasFactory;

    protected $table = 'lumos_class';
    
    protected $fillable = [
        'teacher_id',
        'student_id',
        'name'
    ];
    
    /**
     * Get the teachers (users) for the class.
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(LumosUser::class, 'lumos_class_teachers', 'lumos_class_id', 'teacher_id');
    }
    
    /**
     * Get the students for the class (many-to-many).
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Student::class, 'lumos_class_students', 'lumos_class_id', 'student_id');
    }
    
    /**
     * Get the student for the class (legacy single student).
     */
    public function student()
    {
        return $this->belongsTo(\App\Models\Student::class, 'student_id');
    }
}

