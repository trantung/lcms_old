<?php

namespace App\Models;

<<<<<<< HEAD
use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ApiEms.
 *
 * @package namespace App\Models;
 */
class Course extends Model implements Transformable
{
    use TransformableTrait;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'api_moodle_id', 'code'
    ];

    /**
     * @return BelongsTo
     */
    public function api_moodle(): BelongsTo
    {
        return $this->belongsTo(ApiMoodle::class);
    }

}
=======
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';
    
    protected $fillable = [
        'name',
        'ems_course_id',
        'thumbnail'
    ];
    
    /**
     * Get the students for the course.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_course', 'course_id', 'student_id');
    }
}

>>>>>>> production
