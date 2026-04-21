<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsQuestion extends Model
{
    protected $fillable = [
        'ems_id',
        'content',
        'reading_title',
        'type',
        'parent_id'
    ];

    /**
     * Relationship với parent question
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(LmsQuestion::class, 'parent_id');
    }

    /**
     * Relationship với child questions
     */
    public function children(): HasMany
    {
        return $this->hasMany(LmsQuestion::class, 'parent_id');
    }

    /**
     * Relationship với answers
     */
    public function answers(): HasMany
    {
        return $this->hasMany(LmsAnswer::class, 'question_id');
    }
}
