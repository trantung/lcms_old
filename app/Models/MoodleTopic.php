<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoodleTopic extends Model
{
    protected $table = 'moodle_topics';
    protected $fillable = [
        'name', // topic name
        'code',
    ];
    public function vocalbularies()
    {
        return $this->hasMany(MoodleVocalbulary::class, 'moodle_topic_id', 'id');
    }
}
