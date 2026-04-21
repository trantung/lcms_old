<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class LumosReading extends Model
{
    protected $table = 'lumos_readings';
    
    protected $fillable = [
        'title',
        'slug',
        'content',
        'ai_response',
        'ai_response_step1',
        'ai_response_step2',
        'ai_response_step3',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($reading) {
            if (empty($reading->slug)) {
                $reading->slug = static::generateUniqueSlug($reading->title);
            }
        });

        static::updating(function ($reading) {
            if ($reading->isDirty('title') && empty($reading->slug)) {
                $reading->slug = static::generateUniqueSlug($reading->title, $reading->id);
            }
        });
    }

    /**
     * Generate unique slug from title
     */
    protected static function generateUniqueSlug($title, $excludeId = null)
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $counter = 1;

        while (static::where('slug', $slug)
            ->when($excludeId, function ($query) use ($excludeId) {
                return $query->where('id', '!=', $excludeId);
            })
            ->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function passages(): HasMany
    {
        return $this->hasMany(LumosReadingPassage::class, 'lumos_reading_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LumosRequest::class, 'lumos_reading_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(LumosUser::class, 'lumos_user_reading', 'lumos_reading_id', 'user_id');
    }

    public function userHistories(): HasMany
    {
        return $this->hasMany(LumosUserHistory::class, 'lumos_reading_id');
    }

    public function readingStatuses(): HasMany
    {
        return $this->hasMany(LumosReadingStatus::class, 'lumos_reading_id');
    }
}

