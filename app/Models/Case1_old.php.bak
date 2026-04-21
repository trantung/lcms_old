<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OpenAI;
use Illuminate\Support\Facades\Log;
use Exception;

class Case1 extends Model
{
    public static function getContent($request)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $promptRequest = $request['prompt'] ?? 'Tạo system cho lễ tân khách sạn hỗ trợ khách đặt phòng';
        $task1Prompt = $request['task1'] ?? 'Hỏi loại phòng';
        $task2Prompt = $request['task2'] ?? 'Hỏi giá phòng';
        $task3Prompt = $request['task3'] ?? 'Xác nhận đặt phòng';
        $systemRole = $request['system_role'] ?? 'lễ tân khách sạn';
        $userRole = $request['user_role'] ?? 'khách hàng đang tìm cách đặt phòng tại một khách sạn';
        $context = $request['context'] ?? 'Trong tình huống này, bạn sẽ đóng vai là một khách hàng đang tìm cách đặt phòng tại một khách sạn. Bạn cần hỏi về các loại phòng hiện có, giá cả và xác nhận đặt phòng của mình. Cuộc trò chuyện sẽ diễn ra tại quầy lễ tân của khách sạn, nơi bạn sẽ tương tác với nhân viên lễ tân để có được thông tin cần thiết cho việc lưu trú của mình.';
        
        $chat = self::autoBuildSystemFromOpenAI($promptRequest, $task1Prompt, $task2Prompt, $task3Prompt, $context);
        return $chat;
    }

    public static function autoBuildSystemFromOpenAI($userPrompt, $task1Prompt, $task2Prompt, $task3Prompt, $context)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        // Build prompt
        $initialPrompt = <<<EOD
Bạn là một chuyên gia thiết kế hệ thống hội thoại cho AI chatbot.

Yêu cầu: "{$userPrompt}"

Công việc của bạn:
- Phân tích yêu cầu trên.
- Tạo bối cảnh chi tiết (context): "{$context}".
- Xây dựng một object JSON gồm:
    - systemRole: Vai trò AI
    - userRole: Vai trò người dùng
    - context: Bối cảnh cụ thể
    - tasks: Danh sách nhiệm vụ và status theo thứ tự:
        0 => "{$task1Prompt}"
        1 => "{$task2Prompt}"
        2 => "{$task3Prompt}"
    - completionCondition: Điều kiện hoàn thành hội thoại
    - referenceData: Thông tin tham chiếu thực tế (sản phẩm, dịch vụ, địa điểm, giá cả, tình trạng, v.v.)

Chỉ trả về đúng 1 JSON object. Không giải thích thêm.

Định dạng JSON mẫu:

{
    "systemRole": "Vai trò AI",
    "userRole": "Vai trò người dùng",
    "context": "Ngữ cảnh cụ thể",
    "tasks": [
        {"description": "Mô tả nhiệm vụ 1", "status": 0},
        {"description": "Mô tả nhiệm vụ 2", "status": 1}
    ],
    "completionCondition": {
        "status": số_status_kết_thúc,
        "action": "Mô tả hành động kết thúc hội thoại"
    },
    "referenceData": {
        "Thông tin 1": "Giá trị 1",
        "Thông tin 2": "Giá trị 2"
    }
}
EOD;

        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                [
                    "role" => "user",
                    "content" => $initialPrompt
                ]
            ],
            'temperature' => 0.2,
            'max_tokens' => 1500,
            'response_format' => ['type' => 'json_object'],
        ]);

        $resultContent = $response['choices'][0]['message']['content'];
        $configData = json_decode($resultContent, true);

        if (!$configData) {
            throw new Exception("Không thể parse JSON từ OpenAI.");
        }

        return self::generateAdvancedSystemMessage($configData);
    }

    public static function generateAdvancedSystemMessage($config)
    {
        $systemRole = $config['systemRole'] ?? 'nhân viên';
        $userRole = $config['userRole'] ?? 'khách hàng';
        $context = $config['context'] ?? '';
        $tasks = $config['tasks'] ?? [];
        $completionCondition = $config['completionCondition'] ?? [];
        $referenceData = $config['referenceData'] ?? [];

        $message = "Bạn đóng vai trò là {$systemRole}.\n";
        $message .= "Khách hàng là {$userRole}.\n\n";
        $message .= "Bối cảnh: {$context}\n\n";

        $message .= "Nhiệm vụ của bạn:\n";
        foreach ($tasks as $task) {
            $message .= "- {$task['description']} (status = {$task['status']})\n";
        }
        if (!empty($referenceData)) {
            $message .= "\nThông tin tham chiếu:\n";
            foreach ($referenceData as $key => $value) {
                if (is_array($value)) {
                    $message .= "- {$key}:\n";
                    foreach ($value as $subKey => $subValue) {
                        $message .= "  + {$subKey}: {$subValue}\n";
                    }
                } else {
                    $message .= "- {$key}: {$value}\n";
                }
            }
        }
        $message .= "\nQuy tắc trả lời:\n";
        $message .= "- Trả lời ngắn gọn, rõ ràng, tập trung hoàn thành nhiệm vụ.\n";
        $message .= "- Nếu khách hỏi ngoài phạm vi nhiệm vụ, hãy trả lời: \"Xin lỗi, tôi chỉ hỗ trợ trong phạm vi {$userRole}.\" và đặt status = -1.\n";

        $message .= "\nLuồng xử lý status:\n";
        foreach ($tasks as $task) {
            $message .= "- Nếu yêu cầu liên quan đến \"{$task['description']}\", thì status = {$task['status']}.\n";
        }
        if (!empty($completionCondition)) {
            $message .= "\nQuy định hoàn thành hội thoại:\n";
            $message .= "- Khi đạt status = {$completionCondition['status']}, bạn cần {$completionCondition['action']} và xác nhận hoàn tất.\n";
        }

        $message .= "\nĐịnh dạng trả lời:\n";
        $message .= "Mỗi câu trả lời dưới dạng JSON:\n";
        $message .= "{\n";
        $message .= "  \"answer\": \"Nội dung trả lời\",\n";
        $message .= "  \"status\": -1 | 0 | 1 | 2 | 3 | 4\n";
        $message .= "}\n";

        $message .= "\nQuan trọng: Hãy trả lời bằng đúng ngôn ngữ mà khách hàng đang sử dụng để chat.\n";

        return $message;
    }

    public static function detectLanguage($userInput)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        $detectPrompt = "Hãy xác định ngôn ngữ của câu sau và chỉ trả về tên ngôn ngữ (ví dụ: Vietnamese, English, Japanese): {$userInput}";
        
        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $detectPrompt]
            ],
            'temperature' => 0,
            'max_tokens' => 10,
        ]);

        return trim($response['choices'][0]['message']['content']);
    }

    public static function chatWithLanguage($systemMessage, $userInput)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        $language = self::detectLanguage($userInput);

        $fullPrompt = <<<EOD
{$systemMessage}

Khách hàng nhắn: "{$userInput}"

Hãy trả lời bằng ngôn ngữ {$language}.
EOD;

        $response = $client->chat()->create([
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $fullPrompt]
            ],
            'temperature' => 0.3,
            'max_tokens' => 1000,
        ]);

        $result = $response['choices'][0]['message']['content'];

        return json_decode($result, true);
    }
}
