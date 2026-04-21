<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \OpenAI;
use App\Models\Question;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ContextCustomerAi extends Model
{
    public static function buildSystemPrompt(string $context)
    {
        return <<<EOT
        Bạn là một công cụ kiểm tra ngữ cảnh. Chủ đề hội thoại là: "{$context}".

        Dựa trên toàn bộ lịch sử hội thoại giữa người dùng và trợ lý AI, bạn cần đánh giá một câu hỏi hoặc phản hồi mới theo các tiêu chí sau:

        - status = 0 nếu nội dung KHÔNG liên quan đến chủ đề "{$context}"
        - status = 1 nếu nội dung CÓ liên quan đến chủ đề "{$context}" nhưng KHÔNG hợp lý để nối tiếp nội dung ngay trước đó (ví dụ: lệch mạch hội thoại, không phản hồi trực tiếp yêu cầu của trợ lý)
        - status = 2 nếu nội dung VỪA liên quan VỪA phù hợp để tiếp tục mạch hội thoại — ví dụ:
        - người dùng phản hồi trực tiếp lại đề nghị, câu hỏi hoặc yêu cầu trợ giúp từ trợ lý
        - người dùng cung cấp thông tin cần thiết hoặc có tính xây dựng tiếp theo cho quá trình hỗ trợ theo chủ đề "{$context}"

        Lưu ý:
        - Đánh giá dựa trên mạch hội thoại và logic tự nhiên của phản hồi.
        - KHÔNG giả định nội dung ngoài lịch sử hội thoại đã cung cấp.

        Ví dụ trong chủ đề "{$context}":
        - Nếu trợ lý đưa ra lời chào và hỏi người dùng cần hỗ trợ gì, thì phản hồi như "Tôi muốn đặt phòng" là status = 2.
        - Nếu người dùng hỏi "Phòng có đẹp không?" thì là status = 1 — vì liên quan đến chủ đề nhưng không phản hồi trực tiếp yêu cầu hỗ trợ.

        Chỉ trả về JSON với cú pháp:
        {
        "status": (0|1|2),
        "feedback": "(Giải thích lý do cụ thể bằng tiếng Việt)"
        }
        EOT;
    }

    public static function answerLcat($jsonData)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $openAiContextId = 10;
        $context = 'đặt phòng khách sạn';
        if(isset($jsonData['openai_context_id'])) {
            $openAiContextId = $jsonData['openai_context_id'];
        }
        $contextData = OpenAiContext::find($openAiContextId);
        if($contextData) {
            $context = $contextData->name;
        }
        $systemPrompt = self::buildSystemPrompt($context);

        $messages = [
            [
                "role" => "system",
                "content" => $systemPrompt
            ]
        ];

        // Thêm lịch sử nếu có
        if (isset($jsonData['history']) && is_array($jsonData['history'])) {
            foreach ($jsonData['history'] as $message) {
                $role = ($message['role'] === 'ai') ? 'assistant' : $message['role'];
                $messages[] = [
                    "role" => $role,
                    "content" => $message['content']
                ];
            }
        }

        // Nếu không có lịch sử, thêm câu hỏi hiện tại
        if (!isset($jsonData['history']) && isset($jsonData['question'])) {
            $messages[] = [
                "role" => "user",
                "content" => $jsonData['question']
            ];
        }
        // dd($messages);
        // Gửi đến API
        // dd($model, $messages);
        $chat = $client->chat()->create([
            'model' => $model,
            'response_format' => ['type' => 'json_object'],
            'messages' => $messages,
            'temperature' => 0.2,
            'max_tokens' => 2000
        ]);
        $responseContent = $chat['choices'][0]['message']['content'] ?? '';
        return $responseContent;
    }

    public static function autoBuildSystemFromOpenAI($request)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        $userPrompt = $request['user_prompt'];
        $tasks = $request['tasks'];
        $context = $request['context'];
        $systemRole = $request['system_role'] ?? 'trợ lý ảo';

        $taskLines = "";
        $taskListJson = "";
        $taskLogicRules = "";
        $followUpSuggestions = "";
        $completionStatus = count($tasks);

        foreach ($tasks as $i => $task) {
            $taskLines .= "    {$i} => \"{$task}\"\n";
            $taskListJson .= "        {\"description\": \"{$task}\", \"status\": 0},\n";
            $taskLogicRules .= "- Nếu nhiệm vụ '{$task}' chưa hoàn thành (status = 0), bạn phải chủ động hỏi người dùng để hoàn tất nhiệm vụ đó.\n";

            // Thêm gợi ý nhiệm vụ tiếp theo nếu có
            if ($i < count($tasks) - 1) {
                $nextTask = $tasks[$i + 1];
                $followUpSuggestions .= "+ Sau khi hoàn thành \"{$task}\", hãy hỏi người dùng: \"Bạn có muốn {$nextTask} không?\"\n";
            } else {
                $followUpSuggestions .= "+ Sau khi hoàn thành \"{$task}\", nếu không còn nhiệm vụ nào, hãy kết thúc hội thoại một cách lịch sự.\n";
            }
        }
        $initialPrompt = <<<EOD
    Bạn là một chuyên gia thiết kế hệ thống hội thoại cho AI chatbot.

    Yêu cầu: "{$userPrompt}"

    Công việc của bạn:
    - Phân tích yêu cầu trên.
    - Tạo bối cảnh chi tiết (context): "{$context}".
    - systemRole: "{$systemRole}"
    - Xây dựng một object JSON gồm:
        - systemRole: Vai trò của AI
        - userRole: Vai trò của người dùng
        - context: Bối cảnh cụ thể
        - tasks: Danh sách nhiệm vụ cần thực hiện kèm trạng thái
        - task_done: nhiệm vụ cuối cùng đã hoàn thành (null nếu chưa có)
        - task_next: nhiệm vụ đầu tiên chưa hoàn thành (null nếu không còn)
        - completionCondition: Điều kiện hoàn thành hội thoại (status = {$completionStatus})
        - referenceData: Thông tin tham chiếu (nếu có)

    Quy tắc xử lý:
    - Luôn theo dõi trạng thái từng nhiệm vụ.
    {$taskLogicRules}
    - Khi hoàn thành một nhiệm vụ, hãy gợi ý người dùng làm nhiệm vụ tiếp theo nếu có:
    {$followUpSuggestions}
    - Chỉ khi tất cả nhiệm vụ có status = 1, bạn mới trả về status = {$completionStatus} và kết thúc hội thoại.
    - Nếu người dùng hỏi ngoài phạm vi nhiệm vụ, trả lời: "Xin lỗi, tôi chỉ hỗ trợ trong phạm vi được giao."bạn phải khéo léo **gợi ý nhiệm vụ tiếp theo (nếu còn)**, ví dụ: \"Bạn có muốn [mô tả nhiệm vụ tiếp theo] không?\"\n và đặt status = -1.

    Định dạng JSON mẫu:
    {
        "systemRole": "{$systemRole}",
        "userRole": "Vai trò người dùng",
        "context": "Ngữ cảnh cụ thể",
        "tasks": [
    {$taskListJson}    ],
        "task_done": null,
        "task_next": 0,
        "completionCondition": {
            "status": {$completionStatus},
            "action": "Kết thúc hội thoại khi tất cả các nhiệm vụ đều có status = 1"
        },
        "referenceData": {
            "Thông tin 1": "Giá trị 1"
        }
    }

    Trả về đúng 1 object JSON duy nhất. Không giải thích thêm.
    EOD;

        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ["role" => "user", "content" => $initialPrompt]
            ],
            'temperature' => 0,
            'max_tokens' => 2000,
            'response_format' => ['type' => 'json_object'],
        ]);
        $resultContent = $response['choices'][0]['message']['content'];
        $configData = json_decode($resultContent, true);
        if (!$configData) {
            throw new Exception("Không thể parse JSON từ OpenAI.");
        }

        return self::generateAdvancedSystemMessageWithNextTaskHint($configData);
    }

    public static function generateAdvancedSystemMessageWithNextTaskHint($config)
    {
        $systemRole = $config['systemRole'] ?? 'nhân viên';
        $userRole = $config['userRole'] ?? 'khách hàng';
        $context = $config['context'] ?? '';
        $tasks = $config['tasks'] ?? [];
        $task_end = end($tasks)['description'];
        $taskDone = $config['task_done']; // số nguyên hoặc null
        $taskNext = $config['task_next']; // số nguyên hoặc null
        $completionCondition = $config['completionCondition'] ?? ['status' => count($tasks), 'action' => 'kết thúc hội thoại'];
        $referenceData = $config['referenceData'] ?? [];

        $message = "Bạn đóng vai trò là {$systemRole}.\n";
        $message .= "Khách hàng là {$userRole}.\n\n";
        $message .= "Bối cảnh: {$context}\n\n";

        $message .= "Nhiệm vụ của bạn:\n";
        foreach ($tasks as $index => $task) {
            $message .= "- [{$index}] {$task['description']} (status = {$task['status']})\n";
        }

        $message .= "\nTiến độ:\n";
        $message .= "- Nhiệm vụ đã hoàn thành gần nhất: " . ($taskDone !== null ? $taskDone : 'null') . "\n";
        $message .= "- Nhiệm vụ tiếp theo cần thực hiện: " . ($taskNext !== null ? $taskNext : 'null') . "\n";

        if (!empty($referenceData)) {
            $message .= "\nThông tin tham chiếu:\n";
            foreach ($referenceData as $key => $value) {
                if (is_array($value)) {
                    $message .= "- {$key}:\n";
                    foreach ($value as $subKey => $subValue) {
                        if (is_array($subValue)) {
                            $message .= "  + {$subKey}:\n";
                            foreach ($subValue as $k => $v) {
                                $message .= "    - {$k}: {$v}\n";
                            }
                        } else {
                            $message .= "  + {$subKey}: {$subValue}\n";
                        }
                    }
                } else {
                    $message .= "- {$key}: {$value}\n";
                }
            }
        }
        
        $message .= "\nQuy tắc trả lời:\n";
        $message .= "- Trả lời ngắn gọn, rõ ràng, tập trung hoàn thành nhiệm vụ.\n";
        $message .= "- Nếu nhiệm vụ (task) chưa hoàn thành (status = 0), bạn phải chủ động hỏi người dùng để hoàn tất nhiệm vụ đó.\n";
        $message .= "- Các nhiệm vụ phải được thực hiện theo thứ tự (task 0 → task 1 → task 2...). Không được bỏ qua nhiệm vụ trước đó.\n";
        $message .= "- Nếu người dùng hỏi về một nhiệm vụ chưa tới lượt (ví dụ đang ở nhiệm vụ 1 nhưng hỏi nhiệm vụ 2), bạn phải lịch sự từ chối và hướng dẫn họ hoàn thành nhiệm vụ đã hoàn thành trước đó của họ, nếu không có nhiệm vụ nào hoàn thành thì hãy hướng dẫn họ hoàn thành nhiệm vụ đầu tiên. Trong trường hợp này, status = -1.\n";

        $message .= "- Nếu khách hỏi ngoài phạm vi nhiệm vụ, hãy trả lời: trả lời lịch sự và **nên gợi ý nhiệm vụ tiếp theo nếu có** và đặt status = -1.\n";

        $message .= "- Nếu khách hoàn thành một nhiệm vụ, trả về status tương ứng.\n";

        $message .= "- Trong trường \"answer\", ngoài việc trả lời câu hỏi hiện tại, bạn phải khéo léo **gợi ý nhiệm vụ tiếp theo (nếu còn)**, ví dụ: \"Bạn có muốn [mô tả nhiệm vụ tiếp theo] không?\"\n";

        $message .= "- Nếu không còn nhiệm vụ tiếp theo và thông tin nhận được đủ để hoàn thành nhiệm vụ {$task_end}, hãy kết thúc hội thoại một cách lịch sự.\n";

        $message .= "- Đưa ra 3 câu gợi ý cho khách để khách hỏi theo.\n";

        $incompleteTasks = array_filter($tasks, fn($t) => $t['status'] === 0);
        $incompleteDescriptions = implode(', ', array_map(fn($t) => $t['description'], $incompleteTasks));
        if ($incompleteDescriptions) {
            $message .= "- Các nhiệm vụ chưa hoàn thành: {$incompleteDescriptions}\n";
        }

        $message .= "- Khi tất cả nhiệm vụ hoàn tất (status = {$completionCondition['status']}), hãy {$completionCondition['action']}.\n";

        // Gợi ý nhiệm vụ tiếp theo (dùng để hướng dẫn AI trả lời)
        if ($taskDone !== null && isset($tasks[$taskDone + 1]) && $tasks[$taskDone + 1]['status'] === 0) {
            $nextTaskDesc = $tasks[$taskDone + 1]['description'];
            $message .= "\nGợi ý: Sau khi hoàn thành nhiệm vụ này, bạn nên hỏi khách về nhiệm vụ tiếp theo là '{$nextTaskDesc}'.\n";
        } elseif ($taskNext !== null && $taskDone === null && isset($tasks[$taskNext]) && $tasks[$taskNext]['status'] === 0) {
            $nextTaskDesc = $tasks[$taskNext]['description'];
            $message .= "\nGợi ý: Bạn có thể bắt đầu với nhiệm vụ đầu tiên là '{$nextTaskDesc}'.\n";
        }

        // Ví dụ mẫu JSON trả lời có gợi ý nhiệm vụ tiếp theo
        $message .= "\nVí dụ mẫu trả lời (dưới dạng JSON):\n";
        $exampleAnswer = "Thank you for your interest. To provide you with accurate room rates, could you please let me know which type of room you are interested in? We offer Single, Double, Family, and Suite rooms. Would you like to ask about our available room types first?";
        $exampleAnswerVi = "Chúng tôi có 3 loại phòng: Phòng tiêu chuẩn (1 giường đôi, 20m2), Phòng cao cấp (2 giường đơn, 30m2), và Phòng suite (1 giường king, phòng khách riêng, 50m2). Bạn có muốn biết thêm về dịch vụ đặt phòng không?";
        $suggestion_example = ['I want to know about the different room types available, please.', 'Can you tell me the prices for the rooms?', 'I would like to know both the room types and their prices, please.'];
        $suggestion_example_vi = ['Tôi muốn biết các thể loại phòng khách nhau.', 'Bạn có thể cho tôi biết giá phòng?', 'Tôi muốn biết thể loại phòng và giá phòng tương ứng.'];

        $message .= json_encode([
            "answer" => $exampleAnswer,
            "answer_vi" => $exampleAnswerVi,
            "suggestion_example" => $suggestion_example,
            "suggestion_example_vi" => $suggestion_example_vi,
            "status" => 1,
            "task_done" => $taskDone !== null ? $taskDone : 0,
            "task_next" => $taskNext !== null ? $taskNext : 1
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

        $message .= "\nĐịnh dạng trả lời:\n";
        $message .= "Mỗi câu trả lời dưới dạng JSON:\n";
        $message .= "{\n";
        $message .= "  \"answer\": \"Nội dung trả lời\",\n";
        $message .= "  \"answer_vi\": \"Nội dung trả lời bằng tiếng việt\",\n";
        $message .= "  \"suggestion_example\": \"Các câu gợi ý cho người dùng\",\n";
        $message .= "  \"suggestion_example_vi\": \"Các câu gợi ý cho người dùng bằng tiếng việt\",\n";
        $message .= "  \"status\": -1 | 0 | 1 | ... | {$completionCondition['status']},\n";
        $message .= "  \"task_done\": số nhiệm vụ đã hoàn thành gần nhất (hoặc null),\n";
        $message .= "  \"task_next\": số nhiệm vụ tiếp theo cần thực hiện (hoặc null)\n";
        $message .= "}\n";

        $message .= "\nQuan trọng: Hãy trả lời bằng tiếng anh và tiếng việt.\n";

        return $message;
    }

    public static function generateGreetingFromOpenAI($userPrompt, $context, $systemRole, $userRole)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        $prompt = <<<EOD
        Bạn là một AI chuyên viết lời chào đầu hội thoại.

        Thông tin đầu vào:
        - Yêu cầu tổng quát: "{$userPrompt}"
        - Bối cảnh: "{$context}"
        - Vai trò của AI: "{$systemRole}"
        - Vai trò của người dùng: "{$userRole}"

        Viết một lời chào mở đầu thân thiện, tự nhiên, phù hợp với vai trò và ngữ cảnh trên. Lời chào này sẽ hiển thị khi người dùng mở khung chat lần đầu tiên.

        Chỉ trả về duy nhất một câu chào (greeting), không giải thích gì thêm. Trả lời bằng tiếng Anh
        EOD;

        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
            'max_tokens' => 200,
        ]);

        return trim($response['choices'][0]['message']['content']);
    }

    public static function debug()
    {
        $openAiContextId = 10;
        return OpenAiContext::find($openAiContextId)->context_ai;
    }
}
