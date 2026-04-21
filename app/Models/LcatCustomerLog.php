<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LcatCustomerLog extends Model
{
    use HasFactory;
    
    protected $table = "lcat_customer_logs";
    public $fillable = ['context_customer_id', 'user_id', 'file_path', 'lcat_response', 'lcat_format', 'status'];
    public $timestamps = true;
}
