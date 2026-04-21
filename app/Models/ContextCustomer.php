<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContextCustomer extends Model
{
    use HasFactory;
    
    protected $table = "context_customers";
    public $fillable = ['openai_context_id', 'user_id', 'number_task_done', 'is_finish', 'file_path', 'task_detail', 'task_next'];
    public $timestamps = true;

    /**
     * Relationship with OpenAiContext
     */
    public function openaiContext()
    {
        return $this->belongsTo(OpenAiContext::class, 'openai_context_id', 'id');
    }

    public static function getInfoTask($id)
    {
        $taskDone = $taskNext = $messageDone = $messageNext = false;
        $data = self::find($id);
        $contextId = $data->openai_context_id;
        $contextData = OpenAiContext::find($contextId);
        $contextTasksDecode = json_decode($contextData->tasks, true);
        $contextTasks = $contextTasksDecode['tasks'];
        $taskDetail = json_decode($data->task_detail);
        if(!empty($taskDetail)) {
            $taskDone = max($taskDetail);
            if(isset($contextTasks[$taskDone])) {
                $messageDone = $contextTasks[$taskDone];
            }
            if(isset($contextTasks[$taskDone + 1])) {
                $taskNext = $taskDone + 1;
                $messageNext = $contextTasks[$taskDone + 1];
            }
        }
        return $res = [
            'task_done' => $taskDone,
            'message_done' => $messageDone,
            'task_next' => $taskNext,
            'message_next' => $messageNext,
            'task_detail' => $contextTasks
        ];
    }

}