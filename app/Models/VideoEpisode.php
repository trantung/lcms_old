<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoEpisode extends Model
{
    protected $table = 'video_episodes';
    
    protected $fillable = [
        'episode_number',
        'story_id',
        'input_image',
        'input_text',
        'video_path',
        'frame_path',
        'frame_base64',
        'story_state',
        'style_bible',
        'status',
        'error_message'
    ];
    
    protected $casts = [
        'story_state' => 'array',
        'style_bible' => 'array',
        'episode_number' => 'integer'
    ];
    
    public $timestamps = true;
    
    /**
     * Get all episodes for a story
     */
    public static function getEpisodesByStory($storyId)
    {
        return self::where('story_id', $storyId)
            ->orderBy('episode_number')
            ->get();
    }
    
    /**
     * Get the latest episode for a story
     */
    public static function getLatestEpisode($storyId)
    {
        return self::where('story_id', $storyId)
            ->orderBy('episode_number', 'desc')
            ->first();
    }
    
    /**
     * Get previous episode
     */
    public function getPreviousEpisode()
    {
        return self::where('story_id', $this->story_id)
            ->where('episode_number', '<', $this->episode_number)
            ->orderBy('episode_number', 'desc')
            ->first();
    }
}

