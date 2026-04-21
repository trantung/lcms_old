<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StationGroup extends Model
{
    use HasFactory;

    protected $table = 'station_groups';

    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Relationship với StationAnalysis (many-to-many)
     */
    public function stations()
    {
        return $this->belongsToMany(StationAnalysis::class, 'station_group_station', 'station_group_id', 'station_analysis_id')
            ->withTimestamps();
    }
}
