<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StationAnalysis extends Model
{
    use HasFactory;

    protected $table = 'station_analyses';

    protected $fillable = [
        'station_code',
        'coordinates',
        'building_height',
        'building_width',
        'building_depth',
        'column_distance_from_left',
        'column_distance_from_bottom',
        'antenna_column_height',
        'ctcn_height_within_100m',
        'ctcn_angle_from_column_base',
        'distance_from_column_to_ctcn',
        'observation_direction',
        'image_paths',
        'gemini_response',
        'status',
        'error_message',
    ];

    protected $casts = [
        'image_paths' => 'array',
        'observation_direction' => 'integer',
        'building_height' => 'decimal:2',
        'building_width' => 'decimal:2',
        'building_depth' => 'decimal:2',
        'column_distance_from_left' => 'decimal:2',
        'column_distance_from_bottom' => 'decimal:2',
        'antenna_column_height' => 'decimal:2',
        'ctcn_height_within_100m' => 'decimal:2',
        'ctcn_angle_from_column_base' => 'decimal:2',
        'distance_from_column_to_ctcn' => 'decimal:2',
    ];

    /**
     * Relationship với StationGroup (many-to-many)
     */
    public function groups()
    {
        return $this->belongsToMany(StationGroup::class, 'station_group_station', 'station_analysis_id', 'station_group_id')
            ->withTimestamps();
    }
}
