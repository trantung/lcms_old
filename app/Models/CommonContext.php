<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \OpenAI;
use App\Models\Question;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use FFMpeg\FFMpeg;
use GuzzleHttp\Client;
use App\Token\Services\TokenService;
use App\Token\Services\TokenRuleResolver;

class CommonContext extends Model
{
    const STORAGE_PATH = 'context/customer';

    public static function formatTaskDetailContext($task_detail)
    {
        $i = 1;
        $output = [];
        foreach ($task_detail as $value) {
            $output[$i++] = $value;
        }
        return $output;
    }

    public static function getDetailContext($contextId, $contextCustomerObject = null, $search = null)
    {
        $data = OpenAiContext::find($contextId);

        if (!$data) {
            return [];
        }

        $tasks = json_decode($data->tasks);
        $res = [
            'context_id' => $data->id,
            'system_role' => $data->system_role,
            'user_role' => $data->user_role,
            'context' => $data->context,
            'task_detail' => $tasks->tasks,
            'image_url' => asset('storage/' . $data->image_url),
            'number_click' => $data->number_click,
            'name' => $data->name,
            'greeting' => $data->greeting,
            'total_task' => isset($tasks->tasks) && is_array($tasks->tasks) ? count($tasks->tasks) : 0,
            'level' => json_decode($data->level) ?? [],
        ];
        if($contextCustomerObject) {

            $task_detail = json_decode($contextCustomerObject->task_detail);
            $res['context_customer_id'] = $contextCustomerObject->id;
            $res['is_finish'] = $contextCustomerObject->is_finish;
            $res['context_customer_task_detail'] = $task_detail;
            $res['task_done_number'] = $contextCustomerObject->number_task_done;
        }
        
        return $res;
    }

    public static function getDataHistory($userId)
    {
        $historyData = ContextCustomer::where('user_id', $userId)->orderBy('id', 'desc')->get();
        $res = [];
        foreach($historyData as $value)
        {
            $res[] = self::getDetailContext($value->openai_context_id, $value);
        }
        return $res;
    }

    public static function getValueFromData($data, $field)
    {
        if(isset($data[$field]) && !empty($data[$field])) {
            return $data[$field];
        }
        return null;
    }
    
    public static function createNewChat($user_id, $openai_context_id)
    {
        $insertData = [
            'openai_context_id' => $openai_context_id,
            'user_id' => $user_id,
        ];
        $context_customer_id = ContextCustomer::create($insertData)->id;
        $openaiData = OpenAiContext::find($openai_context_id);
        $messageDefault = [
            "role" => "ai",
            "content" => $openaiData->greeting,
            'voiceAiLink' => $openaiData->file_path_ai_voice_greeting,
            "timestamp" => Carbon::now()->toIso8601String(),
        ];
        $chatData = [
            'id' => $context_customer_id,
            'title' => $user_id . ' chat with openai_context_id: ' . $openai_context_id,
            'created_at' => Carbon::now()->toIso8601String(),
            'updated_at' => Carbon::now()->toIso8601String(),
            'messages' => [$messageDefault]
        ];

        $file_path = self::STORAGE_PATH . '/' . $user_id . '/' . $context_customer_id . '.json';
        Storage::put($file_path, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        //update ContextCustomer.file_path
        ContextCustomer::where('id', $context_customer_id)->update(['file_path' => $file_path]);
        return [
            'context_customer_id' => $context_customer_id,
            'file_path' => $file_path
        ];
    }

    public static function getTasksOfContext($openAiContextId)
    {
        $openAiContext = OpenAiContext::find($openAiContextId);
        $tasks = $openAiContext->tasks;
        $tasksDecode = json_decode($tasks, true);
        $output = [];
        $i = 1;
        foreach ($tasksDecode['tasks'] as $value) {
            $output[$i++] = $value;
        }
        return $output;
    }
    
    public static function ttsWithLevel($text, $context_customer_id, $level = "B1", $lcat_log_id = null)
    {
        $client = new Client();
        $instructions = [
            "A1" => "Read very slowly, clearly, with flat intonation.",
            "A2" => "Read slowly, simple intonation, slight stress on key words.",
            "B1" => "Read naturally with some rising intonation at the end.",
            "B2" => "Read fluently, with clear intonation and emphasis.",
            "C1" => "Read almost like a native, natural intonation and rhythm.",
            "C2" => "Read exactly like a native speaker, natural rhythm and stress."
        ];
        $relativePath = "voice_ais/{$context_customer_id}";
        if($lcat_log_id) {
            $relativePath = "voice_ais/{$context_customer_id}/{$lcat_log_id}";
        }
        $fileName     = "speech_{$level}.mp3";
        $storagePath  = "{$relativePath}/{$fileName}";
        $response = $client->post("https://api.openai.com/v1/audio/speech", [
            "headers" => [
                "Authorization" => "Bearer " . env("OPENAI_API_KEY"),
                "Content-Type"  => "application/json",
            ],
            "json" => [
                "model" => "gpt-4o-mini-tts",
                "voice" => "alloy",
                "input" => "[" . ($instructions[$level] ?? $instructions["B1"]) . "] " . $text,
            ],
        ]);
        Storage::put($storagePath, $response->getBody());
        return $storagePath;
    }

    public static function convertTextToDialogue($text)
    {
        $client = new Client();

        $response = $client->post("https://api.openai.com/v1/chat/completions", [
            "headers" => [
                "Authorization" => "Bearer " . env("OPENAI_API_KEY"),
                "Content-Type"  => "application/json",
            ],
            "json" => [
                "model" => "gpt-4o-mini",
                "messages" => [
                    [
                        "role" => "system",
                        "content" => "You are a script writer. Convert the provided text into a natural dialogue between a Teacher and a Student. 
                        Detect the language of the input text automatically. 
                        - If the text is in Vietnamese, output the dialogue in Vietnamese using 'Giáo viên:' and 'Học sinh:' as prefixes. 
                        - If the text is in English, output the dialogue in English using 'Teacher:' and 'Student:' as prefixes. 
                        Keep the dialogue clear, short, and engaging."
                    ],
                    [
                        "role" => "user",
                        "content" => $text
                    ]
                ],
            ],

        ]);

        $dialogue = json_decode($response->getBody(), true)["choices"][0]["message"]["content"];

        return $dialogue;
    }

    public static function ttsWithConversion($text, $course_id)
    {
        $client = new Client();
        $storagePath  = "voice_conversion/{$course_id}.mp3"; // <- đổi sang voice_conversion

        // Step 1: Convert text -> dialogue
        $dialogue = self::convertTextToDialogue($text);

        // Step 2: Split by lines
        $lines = preg_split("/\r\n|\n|\r/", $dialogue);

        $tempFiles = [];
        foreach ($lines as $i => $line) {
            if (empty(trim($line))) continue;

            // Xác định giọng đọc
            if (str_starts_with($line, "Teacher:")) {
                $voice = "alloy";
                $lineText = trim(substr($line, strlen("Teacher:")));
            } elseif (str_starts_with($line, "Student:")) {
                $voice = "verse";
                $lineText = trim(substr($line, strlen("Student:")));
            } else {
                // Nếu không có prefix thì mặc định giọng giáo viên
                $voice = "alloy";
                $lineText = $line;
            }

            // Gọi TTS API
            $response = $client->post("https://api.openai.com/v1/audio/speech", [
                "headers" => [
                    "Authorization" => "Bearer " . env("OPENAI_API_KEY"),
                    "Content-Type"  => "application/json",
                ],
                "json" => [
                    "model" => "gpt-4o-mini-tts",
                    "voice" => $voice,
                    "input" => $lineText, // chỉ đọc nội dung, bỏ "Teacher:" / "Student:"
                ],
            ]);

            $audioContent = $response->getBody()->getContents();
            $tempFile = storage_path("app/tmp_part_{$course_id}_{$i}.mp3");
            file_put_contents($tempFile, $audioContent);
            $tempFiles[] = $tempFile;
        }


        // Step 3: Merge audio bằng ffmpeg
        $finalFile = storage_path("app/tmp_final_{$course_id}.mp3");

        // Tạo file list cho ffmpeg
        $listFile = storage_path("app/tmp_list_{$course_id}.txt");
        $listContent = "";
        foreach ($tempFiles as $file) {
            $listContent .= "file '" . $file . "'\n";
        }
        file_put_contents($listFile, $listContent);

        // Merge
        $cmd = "ffmpeg -y -f concat -safe 0 -i $listFile -c copy $finalFile";
        exec($cmd);

        // Lưu vào Storage (disk mặc định là local)
        $finalContent = file_get_contents($finalFile);
        \Storage::put($storagePath, $finalContent);

        // Cleanup
        foreach ($tempFiles as $f) unlink($f);
        unlink($listFile);
        unlink($finalFile);

        // Trả về đường dẫn đã lưu trong storage
        return $storagePath; // "voice_conversion/{course_id}.mp3"
    }
    
    public static function customerChat($dataRequest)
    {
        $user_id = self::getValueFromData($dataRequest, 'user_id');
        $message = self::getValueFromData($dataRequest, 'message');
        $context_customer_id = self::getValueFromData($dataRequest, 'context_customer_id');
        $openai_context_id = self::getValueFromData($dataRequest, 'openai_context_id');
        
        //neu ko co lich su chat-->tao moi lich su chat
        if(!$context_customer_id) {
            //create new history chat: save context_customers table
            $insertData = [
                'openai_context_id' => $openai_context_id,
                'user_id' => $user_id,
            ];
            $context_customer_data = self::createNewChat($user_id, $openai_context_id);
            $filePath = $context_customer_data['file_path'];
            $context_customer_id = $context_customer_data['context_customer_id'];
            ContextCustomer::where('id', $context_customer_id)->update(['task_detail' => json_encode([])]);
            return [
                'context_customer_id' => $context_customer_id,
                'response' => '',
                'status' => -1,
                'task_done' => null,
                'task_next' => false,
                'success' => true
            ];
        }
        //kiem tra xem co lich su chat khong
        $context_customer_data = ContextCustomer::find($context_customer_id);
        if(!$context_customer_data) {
            return [
                'message' => 'ko co context_customer_id',
                'context_customer_id' => $context_customer_id,
            ];
        }
        //lay lich su chat:
        $filePath = $context_customer_data->file_path;
        $chatData = json_decode(Storage::get($filePath), true);
        //add lcat
        $lcat_log_id = self::getValueFromData($dataRequest, 'lcat_log_id');
        $lcatResponse = $lcatFeedBack = '';
        
        $userMessage = [
            'role' => 'user',
            'content' => $message,
            'timestamp' => Carbon::now()->toIso8601String()
        ];
        $chatData['messages'][] = $userMessage;
        if (count($chatData['messages']) === 1) {
            $chatData['title'] = strlen($message) > 30 ? mb_substr($message, 0, 30, 'UTF-8') . '...' : $message;
        }
        $jsonData = [
            'openai_context_id' => $openai_context_id,
            'context_customer_id' => $dataRequest['context_customer_id'] ?? null,
            'question' => $message,
            'history' => $chatData['messages'] // Send all previous messages
        ];
        $userMessageEnd = end($chatData['messages']);
        end($chatData['messages']);
        $lastKey = key($chatData['messages']);
        if($lcat_log_id) {
            $lcatData = LcatCustomerLog::find($lcat_log_id);
            if(!$lcatData) {
                return [
                    'message' => 'ko co lcat_log_id',
                    'lcat_log_id' => $lcat_log_id,
                ];
            }
            $lcatResponse = $lcatData->lcat_format;
            $lcatFeedBack = ContextCustomerAi::answerLcat($jsonData);
        }
        $chatData['messages'][$lastKey]['lcat_response'] = $lcatResponse;
        $chatData['messages'][$lastKey]['lcat_feedBack'] = $lcatFeedBack;
        $chatData['messages'][$lastKey]['lcat_log_id'] = $lcat_log_id;
        $response = Case3::chatTest($jsonData);
        $dataDecode = json_decode($response);
        $aiResponse = $dataDecode->answer;
        $aiResponseVi = $dataDecode->answer_vi;
        $openAiContextData = OpenAiContext::find($openai_context_id);
        $voiceAiLink = self::ttsWithLevel($aiResponse, $context_customer_id, $openAiContextData->level_ai_voice, $lcat_log_id);
        // Add AI message to chat history
        $aiMessage = [
            'role' => 'ai',
            'content' => $aiResponse,
            'voiceAiLink' => $voiceAiLink,
            'suggestion_example' => json_encode($dataDecode->suggestion_example),
            'suggestion_example_vi' => json_encode($dataDecode->suggestion_example_vi),
            'context_content_id' => uniqid(),
            'timestamp' => Carbon::now()->toIso8601String()
        ];
        $chatData['messages'][] = $aiMessage;
        // Update the updated_at timestamp
        $chatData['updated_at'] = Carbon::now()->toIso8601String();
        // Save updated chat data
        Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT));
        $task_done = $dataDecode->task_done;
        $task_next = $dataDecode->task_next;
        //get task of context
        $tasks = self::getTasksOfContext($openai_context_id);
        //update task done into task_detail
        $context_customer_data_final = ContextCustomer::find($context_customer_id);
        $task_detail_data = $context_customer_data_final->task_detail;
        $task_detail_decode = json_decode($task_detail_data, true);
        $is_finish = 0;
        $task_done_final = null;
        if($dataDecode->status != -1) {
            $task_done_final = $task_done;
            //hỏi đúng luồng-->update task_detail == json_encode($task done)
            //lấy data hiện tại của task_detail
            if(!empty($task_detail_decode)) {
                //kiểm tra xem task_done có trong array không
                if(!in_array($task_done, $task_detail_decode)) {
                    $task_merge = array_merge($task_detail_decode, [$task_done]);
                }else {
                    $task_merge = $task_detail_decode;
                }
            } else {
                $task_merge = [$task_done];
            }
            if(count($task_merge) >= count($tasks) && $dataDecode->status == count($tasks)) {
                $is_finish = 1;
            }
            if($task_done_final !== null) {
                $context_customer_data_final->update([
                    'number_task_done' => $task_done_final,
                    'task_next' => $task_next,
                    'is_finish' => $is_finish,
                    'task_detail' => json_encode($task_merge)
                ]);
            }
        }
        
        // Reward token when context is finished (is_finish = 1)
        if ($is_finish == 1 && !empty($context_customer_data_final->user_id)) {
            try {
                $tokenService = app(TokenService::class);
                $ruleResolver = new TokenRuleResolver();
                $rewardAmount = $ruleResolver->getAmount('context_finish');
                $tokenService->credit(
                    userId: (string) $context_customer_data_final->user_id,
                    amount: $rewardAmount,
                    reasonCode: 'context_finish',
                    refType: 'context_finish',
                    refId: (string) $context_customer_id,
                    meta: ['context_customer_id' => $context_customer_id, 'openai_context_id' => $openai_context_id],
                    type: 'earn'
                );
            } catch (\Exception $e) {
                // Log error but don't fail the chat flow
                Log::warning('Failed to reward context_finish token', [
                    'context_customer_id' => $context_customer_id,
                    'user_id' => $context_customer_data_final->user_id,
                    'error' => $e->getMessage()
                ]);
            }
        }
        $suggestionExample = $dataDecode->suggestion_example;
        $suggestionExampleVi = $dataDecode->suggestion_example_vi;

        $context_customer_data = ContextCustomer::find($context_customer_id);
        $task_detail = json_decode($context_customer_data->task_detail, true);
        $context_customer_task_detail = self::formatTaskDetailContext($task_detail);
        $openai_context_data = OpenAiContext::find($openai_context_id);
        $tasks = json_decode($openai_context_data->tasks);
        $total_task = count($tasks->tasks);
        
        return [
            'context_customer_id' => $context_customer_id,
            'response' => $aiResponse,
            'response_vi' => $aiResponseVi,
            'voiceAi' => $voiceAiLink,
            'suggestion_example' => $suggestionExample,
            'suggestion_example_vi' => $suggestionExampleVi,
            'lcat_response' => json_decode($lcatResponse, true),
            'lcat_feedBack' => json_decode($lcatFeedBack, true),
            'context_customer_task_detail' => $context_customer_task_detail,
            'total_task' => $total_task,
            'status' => $dataDecode->status,
            'task_done' => $task_done,
            'task_next' => $task_next,
            'is_finish' => $is_finish,
            'success' => true
        ];
    }

    public static function getDataDetail($dataRequest)
    {
        $context_customer_id = self::getValueFromData($dataRequest, 'context_customer_id');
        $context_customer_data = ContextCustomer::find($context_customer_id);
        if(!$context_customer_data) {
            return false;
        }
        $filePath = $context_customer_data->file_path;
        $chatData = json_decode(Storage::get($filePath), true);
        $openai_context_id = $context_customer_data->openai_context_id;
        $openai_context_data = OpenAiContext::find($openai_context_id);
        $tasks = json_decode($openai_context_data->tasks);
        $task_detail = json_decode($context_customer_data->task_detail, true);
        $chatData['context_customer_id'] = $context_customer_id;
        $chatData['openai_context_id'] = $openai_context_id;
        $chatData['user_id'] = $context_customer_data->user_id;
        $chatData['is_finish'] = $context_customer_data->is_finish;
        $chatData['context_customer_task_detail'] = self::formatTaskDetailContext($task_detail);
        $chatData['task_done_number'] = $context_customer_data->number_task_done;
        $chatData['total_task'] = count($tasks->tasks);
        $lcatCustomerContextReport = LcatCustomerContextReport::where('context_customer_id', $context_customer_id)->where('status', 1)->first();
        $is_report = 0;
        if($lcatCustomerContextReport) {
            $is_report = 1;
        }
        $chatData['is_report'] = $is_report;
        $messagesRes = [];
        foreach($chatData['messages'] as $value) {
            $role = self::getValueFromData($value, 'role');
            $gramma = self::getValueFromData($value, 'lcat_gramma');
            $audio_url = $audio_time ='';
            $voiceAi = '';
            //tunglaso1
            if(isset($value['voiceAiLink'])) {
                $voiceAi = $value['voiceAiLink'];
            }
            if(isset($value['lcat_log_id'])) {
                $audioData = self::getAudioUrl($value['lcat_log_id']);
                $audio_url = $audioData['audio_url'];
                $audio_time = $audioData['audio_time'];
            }
            $messagesRes[] = [
                'role' => self::getValueFromData($value, 'role'),
                'content' => self::getValueFromData($value, 'content'),
                'suggestion_example' => json_decode(self::getValueFromData($value, 'suggestion_example'), true),
                'suggestion_example_vi' => json_decode(self::getValueFromData($value, 'suggestion_example_vi'), true),
                'lcat_response' => json_decode(self::getValueFromData($value, 'lcat_response'), true),
                'lcat_feedBack' => json_decode(self::getValueFromData($value, 'lcat_feedBack'), true),
                'lcat_log_id' => self::getValueFromData($value, 'lcat_log_id'),
                'lcat_gramma' => self::getValueFromData($value, 'lcat_gramma'),
                'audio_url' => $audio_url,
                'audio_time' => $audio_time,
                'voiceAi' => $voiceAi,
                'timestamp' => self::getValueFromData($value, 'timestamp'),
            ];
        }
        $chatData['messages'] = $messagesRes;
        $chatEnd = end($chatData['messages']);
        $chatData['suggestion_example'] = self::getValueFromData($chatEnd, 'suggestion_example');
        $chatData['suggestion_example_vi'] = self::getValueFromData($chatEnd, 'suggestion_example_vi');
        $chatData['level'] = json_decode($openai_context_data->level) ?? [];
        if(empty($chatData['suggestion_example']) || empty($chatData['suggestion_example_vi'])) {
            $suggestion_for_new_chat = json_decode($openai_context_data->suggestion_for_new_chat, true);
            $chatData['suggestion_example'] = $suggestion_for_new_chat['suggestion_example'];
            $chatData['suggestion_example_vi'] = $suggestion_for_new_chat['suggestion_example_vi'];
        }
        return $chatData;
    }

    //dem thoi gian audio
    public static function getAudioUrl($lcatLogId)
    {
        $lcatLog = LcatCustomerLog::find($lcatLogId);
        if (!$lcatLog) {
            return [];
        }

        $storagePath  = $lcatLog->file_path;         // ví dụ: 'voice/100024/xxx.webm'
        $absolutePath = Storage::path($storagePath); // đường dẫn tuyệt đối

        $ffprobePath = '/usr/bin/ffprobe';
        $ffmpegPath  = '/usr/bin/ffmpeg';

        // Hàm tiện ích đo duration
        $probe = function (string $path) use ($ffprobePath) {
            try {
                $ffprobe = \FFMpeg\FFProbe::create([
                    'ffprobe.binaries' => $ffprobePath,
                ]);
                $d = $ffprobe->format($path)->get('duration');
                return (is_numeric($d) && (float)$d > 0) ? (float)$d : null;
            } catch (\Throwable $e) {
                \Log::warning('ffprobe failed', ['path' => $path, 'err' => $e->getMessage()]);
                return null;
            }
        };

        $duration = $probe($absolutePath);

        // Nếu duration null => remux
        if ($duration === null) {
            $tmpFile = $absolutePath . '.tmp.webm';

            $cmd = sprintf(
                '%s -y -hide_banner -loglevel error -i %s -map 0 -c copy -f webm %s',
                escapeshellcmd($ffmpegPath),
                escapeshellarg($absolutePath),
                escapeshellarg($tmpFile)
            );

            exec($cmd . ' 2>&1', $output, $code);
            \Log::info('ffmpeg remux run', ['code' => $code, 'cmd' => $cmd, 'out' => implode("\n", $output)]);

            clearstatcache(true, $tmpFile);

            if (is_file($tmpFile) && filesize($tmpFile) > 0) {
                $tmpDuration = $probe($tmpFile);

                if ($tmpDuration !== null) {
                    // Xóa file cũ và ghi đè bằng file mới
                    @unlink($absolutePath);
                    if (!@rename($tmpFile, $absolutePath)) {
                        @copy($tmpFile, $absolutePath);
                        @unlink($tmpFile);
                    }
                    $duration = $tmpDuration;
                } else {
                    @unlink($tmpFile);
                }
            } else {
                \Log::warning('ffmpeg produced no tmp file', ['tmp' => $tmpFile]);
            }
        }

        $seconds = $duration ? (int)ceil($duration) : 0;
        $mmss    = sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);

        return [
            'audio_url'         => $storagePath, // giữ nguyên đường dẫn gốc
            'audio_time'        => $mmss,
            'duration_seconds'  => $seconds,
        ];
    }

    public static function translateMessage($dataRequest)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $requestMessage = $dataRequest['message'];
        $messages = [
            [
                "role" => "system",
                "content" => "Bạn là chuyên gia dịch thuật. Hãy giúp tôi dịch {$requestMessage} sau sang tiếng việt. Chỉ đưa ra câu dịch tiếng việt và không trả lời gì thêm"
            ]
        ];
        $chat = $client->chat()->create([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
            'max_tokens' => 500
        ]);
        $responseContent = $chat['choices'][0]['message']['content'] ?? '';
        return [
            'message' => $responseContent
        ];
    }

    public static function contextCustomerFix($dataRequest)
    {
        $context_customer_id = self::getValueFromData($dataRequest, 'context_customer_id');
        $context_customer_data = ContextCustomer::find($context_customer_id);
        if(!$context_customer_data) {
            return [
                'message' => 'ko co context_customer_id',
                'context_customer_id' => $context_customer_id,
            ];
        }
        //lay lich su chat:
        $filePath = $context_customer_data->file_path;
        $chatData = json_decode(Storage::get($filePath), true);
        dd($chatData);
    }

    public static function contextCustomerFinish($dataRequest)
    {
        $context_customer_id = self::getValueFromData($dataRequest, 'context_customer_id');
        //tinh toan tổng hợp để lưu vào bảng LcatCustomerContextReport với status = 1
        $context_customer_data = ContextCustomer::find($context_customer_id);
        if(!$context_customer_data) {
            return [
                'message' => 'ko co context_customer_id',
                'context_customer_id' => $context_customer_id,
            ];
        }
        //lay lich su chat:
        $filePath = $context_customer_data->file_path;
        $chatData = json_decode(Storage::get($filePath), true);
        //lay thong tin lcat_log_id
        $lcatLogIds = [];
        foreach($chatData['messages'] as $value)
        {
            if($value['role'] == 'user') {
                $lcatLogIds[] = $value['lcat_log_id'];
            }
        }
        $lcatLogDatas = LcatCustomerLog::whereIn('id', $lcatLogIds)->get();
        //pronunciation report
        $pronunciationReport = LcatCustomerContextReport::calculatePronunciation($chatData);
        $vocalbularyReport = LcatCustomerContextReport::calculateVocabulary($lcatLogDatas);
        $speechRateReport = LcatCustomerContextReport::calculateSpeechRate($lcatLogDatas, $chatData);
        $grammaReport = LcatCustomerContextReport::extractGrammarAnalysis($chatData);
        $chatData['vocalbulary_report'] = $vocalbularyReport;
        Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT));
        $check = LcatCustomerContextReport::where('context_customer_id', $context_customer_id)->first();
        if($check) {
            $check->update([
                'context_customer_id' => $context_customer_id,
                'report' => json_encode($chatData, JSON_PRETTY_PRINT)]
            );
            return $chatData;
        }
        LcatCustomerContextReport::create([
            'context_customer_id' => $context_customer_id,
            'report' => json_encode($chatData, JSON_PRETTY_PRINT)
        ]);
        //update context_customer_id is_finish = 1
        ContextCustomer::where('id', $context_customer_id)->update(['is_finish' => 1]);
        return $chatData;
    }

    public static function getDetailPhonemes($phonemes)
    {
        $res = [];
        if(empty($phonemes)) {
            return [];
        }
        foreach($phonemes as $value) 
        {
            $res[] = [
                'ipa_label' => $value['ipa_label'],
                'phonemes_score' => $value['phoneme_score']
            ];
        }
        return $res;
    }

    public static function formatLcat($data)
    {
        $pronunciation = [];
        if(!isset($data['pronunciation']['words'])) {
            return false;
        }
        foreach ($data['pronunciation']['words'] as $word) {
            $phonemes = implode('', array_column($word['phonemes'], 'ipa_label'));
            $pronunciation[] = [
                'word_text' => $word['word_text'],
                'phonemes' => $phonemes,
                'score' => $word['word_score'],
                'phoneme_score' => self::getDetailPhonemes($word['phonemes'])
            ];
        }
        $rawFeedback = $data['fluency']['feedback']['tagged_transcript'];
        $discourseMarkers = $data['fluency']['metrics']['discourse_markers'] ?? [];
        $markerWords = array_map(function($marker) {
            return $marker['text'];
        }, $discourseMarkers);
        $markerReplacementText = implode(' ', $markerWords);
        $cleanedFeedback = preg_replace('/<discourse-marker[^>]*>.*?<\/discourse-marker>/', $markerReplacementText, $rawFeedback);
        $metrics = $data['fluency']['metrics'];
        $feedback = $data['fluency']['feedback'];

        $fluency = [
            'connectives' => count($metrics['discourse_markers']),
            'word_repetitions' => count($metrics['repetitions']),
            'filler_word' => $metrics['filler_words'],
            'pauses' => $metrics['pauses'],
            'feedback' => $cleanedFeedback,
            'speech_rate_number' => $metrics['speech_rate'],
            'speech_rate' => $feedback['speech_rate']['feedback_text'],
            'tagged_transcript' => $feedback['tagged_transcript'],
        ];

        $result = [
            'pronunciation' => $pronunciation,
            'fluency' => $fluency
        ];
        return $result;
    }

    public static function contextCustomerContextReport($dataRequest)
    {
        $data = self::getDataDetail($dataRequest);
        return $data;
    }
}