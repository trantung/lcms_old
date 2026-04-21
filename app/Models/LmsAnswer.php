<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAnswer extends Model
{
    protected $fillable = [
        'question_id',
        'content'
    ];

    /**
     * Relationship với question
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(LmsQuestion::class, 'question_id');
    }
}
