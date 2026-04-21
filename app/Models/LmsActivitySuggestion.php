<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LmsActivitySuggestion extends Model
{
    protected $table = "lms_activity_suggestions";
    
    public $fillable = [
        'activity_id',
        'step_id',
        'data_suggestion'
    ];
    
    public $timestamps = true;
}
