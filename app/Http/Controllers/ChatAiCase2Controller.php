<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Common;
use App\Models\ChatLimit;
use \OpenAI;
use Carbon\Carbon;
use Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\VideoAi;
use App\Models\LmsActivity;

class ChatAiCase2Controller extends Controller
{
    protected $storagePath = 'case2';
    protected $jsonFilesPath = 'case2/json_files';

    protected $maxDailyMessages = 20; // Maximum chats per day

    public function index()
    {
        // dd(ChatLimit::all());
        return view('chat_ai.case2.index');
    }

    /**
     * Create a new chat session
     */
    public function createChat(Request $request)
    {
        $userId = $request['user_id'];
        
        // Generate a unique chat ID
        $chatId = uniqid('chat_');
        
        // Create initial chat data
        $chatData = [
            'id' => $chatId,
            'title' => 'New Chat',
            'created_at' => Carbon::now()->toIso8601String(),
            'updated_at' => Carbon::now()->toIso8601String(),
            'messages' => []
        ];
        // Save to storage with UTF-8 encoding
        Storage::put($this->storagePath . '/' . $userId . '/' . $chatId . '.json', json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Get remaining messages info for the user
        $user = \App\Models\User::find($userId);
        $remainingMessages = $user ? $user->remainingMessages($this->maxDailyMessages) : $this->maxDailyMessages;
        
        return response()->json([
            'chat_id' => $chatId,
            'remaining_messages' => $remainingMessages,
            'max_messages' => $this->maxDailyMessages,
            'success' => true
        ]);
    }

    /**
     * Get chat history for the current user
     */
    public function getChatHistory(Request $request)
    {
        $userId = $request['user_id'];
        $user = \App\Models\User::find($userId);

        // dd($userId, $this->storagePath);
        // Create the directory if it doesn't exist
        $storagePath = $this->storagePath;
        $pathFind = $storagePath . '/' . $userId;
        if (!Storage::exists($pathFind)) {
            Storage::makeDirectory($pathFind);
        }
        
        // Get all JSON files in the directory
        $files = Storage::files($pathFind);
        $chats = [];
        
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') {
                $chatData = json_decode(Storage::get($file), true);
                
                // Extract basic info for the list
                $chats[] = [
                    'id' => $chatData['id'],
                    'title' => $chatData['title'],
                    'updated_at' => $chatData['updated_at']
                ];
            }
        }
        
        // Sort by updated_at (newest first)
        usort($chats, function($a, $b) {
            return strtotime($b['updated_at']) - strtotime($a['updated_at']);
        });
        
        // Add remaining messages info to the response
        if ($user) {
            $remainingMessages = $user->remainingMessages($this->maxDailyMessages);
        } else {
            $remainingMessages = $this->maxDailyMessages;
        }
        
        return response()->json([
            'chats' => $chats,
            'remaining_messages' => $remainingMessages,
            'max_messages' => $this->maxDailyMessages,
            'success' => true
        ]);
    }

    /**
     * Get a specific chat with its messages
     */
    public function getChat(Request $request, $chatId)
    {
        // $userId = $request['user_id'];
        // $filePath = $this->storagePath . '/' . $userId . '/' .$chatId . '.json';
        
        // if (!Storage::exists($filePath)) {
        //     return response()->json([
        //         'error' => 'Chat not found',
        //         'success' => false
        //     ], 404);
        // }
        
        $chatData = $this->chatHistoryData($request, $chatId);
        
        return response()->json([
            'id' => $chatData['id'],
            'title' => $chatData['title'],
            'messages' => $chatData['messages'],
            'success' => true
        ]);
    }

    private function chatHistoryData($request, $chatId)
    {
        $userId = $request['user_id'];
        $filePath = $this->storagePath . '/' . $userId . '/' .$chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        $chatData = json_decode(Storage::get($filePath), true);
        return $chatData;
    }

    /**
     * Get list of JSON files in the json_files directory
     */
    public function getJsonFiles(Request $request)
    {
        $userId = $request['user_id'];
        $jsonPath = $this->jsonFilesPath . '/' . $userId;
        // Create the directory if it doesn't exist
        if (!Storage::exists($jsonPath)) {
            Storage::makeDirectory($jsonPath);
        }
        
        // Get all JSON files in the directory
        $files = Storage::files($jsonPath);
        $jsonFiles = [];
        
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') {
                $jsonFiles[] = basename($file);
            }
        }
        
        return response()->json([
            'files' => $jsonFiles,
            'success' => true
        ]);
    }

    /**
     * Send a message and get a response
     */
    public function sendMessage(Request $request)
    {
        $message = $request->input('message');
        $chatId = $request->input('chat_id');
        $jsonFile = $request->input('json_file');
        $userId = $request->input('user_id');
        $historyChat = $this->chatHistoryData($request, $chatId);
        if (empty($message) || empty($chatId)) {
            return response()->json([
                'error' => 'Message and chat_id are required',
                'success' => false
            ], 400);
        }

        $user = \App\Models\User::find($userId);

        // Check if user has reached daily message limit
        if ($user && $user->hasReachedMessageLimit($this->maxDailyMessages)) {
            return response()->json([
                'error' => 'Daily message limit reached',
                'limit_reached' => true,
                'remaining_messages' => 0,
                'max_messages' => $this->maxDailyMessages,
                'success' => false
            ], 429); // 429 Too Many Requests
        }
        
        $filePath = $this->storagePath . '/' . $userId . '/' . $chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        // Load existing chat data with proper UTF-8 encoding
        $chatData = json_decode(Storage::get($filePath), true);
        
        // Add user message
        $userMessage = [
            'role' => 'user',
            'content' => $message,
            'timestamp' => Carbon::now()->toIso8601String()
        ];
        
        $chatData['messages'][] = $userMessage;
        
        // Update chat title if this is the first message
        if (count($chatData['messages']) === 1) {
            // Use the first ~30 chars of the message as the title
            $chatData['title'] = strlen($message) > 30 ? mb_substr($message, 0, 30, 'UTF-8') . '...' : $message;
        }
        
        try {
            // Prepare data for OpenAI with chat history
            $jsonData = [
                'question' => $message,
                'history' => $chatData['messages'] // Send all previous messages
            ];
            
            // Get JSON file content if provided
            $jsonContent = '';
            if (!empty($jsonFile)) {
                $jsonFilePath = $this->jsonFilesPath . '/' . $userId . '/' . $jsonFile;
                if (Storage::exists($jsonFilePath)) {
                    $jsonContent = Storage::get($jsonFilePath);
                }
            }

            // Call OpenAI API with JSON content
            $response = Common::chatCase2Attachment($jsonData, $jsonContent, $historyChat);
            // Extract the response text
            $aiResponse = $response->choices[0]->message->content;
            

            // Add AI message to chat history - store the full JSON response
            $aiMessage = [
                'role' => 'ai',
                'content' => $aiResponse, // Store the complete JSON string
                'timestamp' => Carbon::now()->toIso8601String(),
                'feedback' => null
            ];

            $chatData['messages'][] = $aiMessage;

            // Update the updated_at timestamp
            $chatData['updated_at'] = Carbon::now()->toIso8601String();

            // Save updated chat data with UTF-8 encoding
            Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Increment user's message count and get remaining messages
            if ($user) {
                $user->incrementMessageCount();
                $remainingMessages = $user->remainingMessages($this->maxDailyMessages);
            } else {
                $remainingMessages = $this->maxDailyMessages;
            }

            return response()->json([
                'response' => $aiResponse,
                'remaining_messages' => $remainingMessages,
                'max_messages' => $this->maxDailyMessages,
                'success' => true
            ]);
        } catch (\Exception $e) {
            Log::error('OpenAI API Error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Error processing your request',
                'message' => $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Send a message and get a response
     */
    public function sendMessageFeCheckmate(Request $request)
    {
        $message = $request->input('message');
        $chatId = $request->input('chat_id');
        $jsonFile = $request->input('json_file');
        $userId = $request->input('idStudent');
        $videoId = $request->input('video_id');
        $activityType = $request->input('activity_type') ?? 'video';
        
        $activity = LmsActivity::where('activity_id', $videoId )->first();
        if(!$activity) {
            return response()->json([
                'error' => 'Activity not found',
                'success' => false
            ], 404);
        }
        $activityContent = json_decode($activity->activity_data, true);
        // Xử lý steps theo type: loại bỏ HTML tags và ghép lại thành văn bản thuần túy
        $contentText = '';
        if (isset($activityContent['steps']) && is_array($activityContent['steps'])) {
            $contentParts = [];
            
            foreach ($activityContent['steps'] as $step) {
                $stepType = isset($step['type']) ? $step['type'] : '';
                
                if ($stepType === 'text') {
                    // Xử lý type = text: main_title, sub_heading, paragraphs
                    
                    // Thêm main_title
                    if (isset($step['main_title']) && !empty($step['main_title'])) {
                        $cleanText = strip_tags($step['main_title']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = $cleanText;
                        }
                    }
                    
                    // Thêm sub_heading
                    if (isset($step['sub_heading']) && !empty($step['sub_heading'])) {
                        $cleanText = strip_tags($step['sub_heading']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = $cleanText;
                        }
                    }
                    
                    // Thêm paragraphs
                    if (isset($step['paragraphs']) && is_array($step['paragraphs'])) {
                        foreach ($step['paragraphs'] as $paragraph) {
                            $cleanText = strip_tags($paragraph);
                            $cleanText = trim($cleanText);
                            if (!empty($cleanText)) {
                                $contentParts[] = $cleanText;
                            }
                        }
                    }
                    
                } elseif ($stepType === 'vocabulary') {
                    // Xử lý type = vocabulary: main_title, sub_heading, term, definition, example
                    
                    // Thêm main_title
                    if (isset($step['main_title']) && !empty($step['main_title'])) {
                        $cleanText = strip_tags($step['main_title']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = $cleanText;
                        }
                    }
                    
                    // Thêm sub_heading
                    if (isset($step['sub_heading']) && !empty($step['sub_heading'])) {
                        $cleanText = strip_tags($step['sub_heading']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = $cleanText;
                        }
                    }
                    
                    // Thêm term
                    if (isset($step['term']) && !empty($step['term'])) {
                        $cleanText = strip_tags($step['term']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = "Term: " . $cleanText;
                        }
                    }
                    
                    // Thêm definition
                    if (isset($step['definition']) && !empty($step['definition'])) {
                        $cleanText = strip_tags($step['definition']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = "Definition: " . $cleanText;
                        }
                    }
                    
                    // Thêm example
                    if (isset($step['example']) && !empty($step['example'])) {
                        $cleanText = strip_tags($step['example']);
                        $cleanText = trim($cleanText);
                        if (!empty($cleanText)) {
                            $contentParts[] = "Example: " . $cleanText;
                        }
                    }
                }
            }
            
            // Ghép lại với newline
            $contentText = implode("\n", $contentParts);
        }
        
        if (empty($message) || empty($chatId)) {
            return response()->json([
                'error' => 'Message and chat_id are required',
                'success' => false
            ], 400);
        }

        $filePath = $this->storagePath . '/' . $userId . '/' . $activityType . '/' .$videoId . '/' .  $chatId . '.json';

        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        // Load existing chat data with proper UTF-8 encoding
        $chatData = json_decode(Storage::get($filePath), true);
        
        // Add user message
        $userMessage = [
            'role' => 'user',
            'content' => $message,
            'timestamp' => Carbon::now()->toIso8601String()
        ];
        
        $chatData['messages'][] = $userMessage;
        
        // Update chat title if this is the first message
        if (count($chatData['messages']) === 1) {
            // Use the first ~30 chars of the message as the title
            $chatData['title'] = strlen($message) > 30 ? mb_substr($message, 0, 30, 'UTF-8') . '...' : $message;
        }
        
        try {
            // Prepare data for OpenAI with chat history
            $jsonData = [
                'question' => $message,
                'history' => $chatData['messages'] // Send all previous messages
            ];

            $jsonContent = '';
            
            // Xử lý theo activity_type
            if (!empty($activityType) && $activityType == 'stepbystep') {
                // Nếu là stepbystep thì sử dụng contentText đã xử lý từ paragraphs
                if (!empty($contentText)) {
                    // Call OpenAI API với prompt đặc biệt cho stepbystep
                    $historyChat = ['messages' => $chatData['messages']];
                    $response = Common::chatCase2AttachmentStepByStep($jsonData, $contentText, $historyChat);
                } else {
                    return response()->json([
                        'error' => 'Content is required for stepbystep activity',
                        'success' => false
                    ], 400);
                }
            } else {
                // Xử lý bình thường với video content
                $jsonFilePath = VideoAi::where('video_id', $videoId)->value('file_path');
                if($jsonFilePath){
                    if (Storage::exists($jsonFilePath)) {
                        $jsonContent = Storage::get($jsonFilePath);
                    }
                }
                
                // Call OpenAI API with JSON content
                $historyChat = ['messages' => $chatData['messages']];
                $response = Common::chatCase2Attachment($jsonData, $jsonContent, $historyChat);
            }
            
            // Extract the response text
            $aiResponse = $response->choices[0]->message->content;

            // Add AI message to chat history - store the full JSON response
            $aiMessage = [
                'role' => 'assistant',
                'content' => $aiResponse, // Store the complete JSON string
                'timestamp' => Carbon::now()->toIso8601String(),
                'feedback' => null
            ];

            $chatData['messages'][] = $aiMessage;

            // Update the updated_at timestamp
            $chatData['updated_at'] = Carbon::now()->toIso8601String();

            // Save updated chat data with UTF-8 encoding
            Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return response()->json([
                'response' => $aiResponse,
                'success' => true
            ]);
        } catch (\Exception $e) {
            Log::error('OpenAI API Error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Error processing your request',
                'message' => $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    public function responseSuccess($statusCode, $message)
    {
        return response()->json(array(
            'code' => $statusCode,
            'data' => $message,
            'message' => 'Success'
        ), 200);
    }

    public function aiVideoImport(Request $request)
    {
        $res = Common::aiVideoImportCase2($request);
        if($res['type'] == 1) {
            $chat = $res['data'];
            $dataResponseChat = $chat->choices[0]->message->content;
            $dataResponseChat = json_decode($dataResponseChat, true);
            return $this->responseSuccess(200, ['answer' => $dataResponseChat]);
        }
        
        // Get the JSON file name if available
        $jsonFileName = null;
        if (isset($res['data']) && is_string($res['data'])) {
            // If the original file name is available in the request
            if ($request->hasFile('file')) {
                $originalFileName = $request->file('file')->getClientOriginalName();
                $jsonFileName = $originalFileName . '.json';
            }
        }
        
        return $this->responseSuccess(200, [
            'json_content_file' => $res['data'],
            'json_file_name' => $jsonFileName
        ]);
    }

    public function test(Request $request)
    {
        $message = $request['message'];
        $userId = $request['user_id'];
        $jsonData = [
            'question' => $message,
            'history' => '' // Send all previous messages
        ];
        $jsonFilePath = $this->jsonFilesPath . '/'.$userId . '/videotestcase2.mp4.json';
        if (Storage::exists($jsonFilePath)) {
            $jsonContent = Storage::get($jsonFilePath);
        }

        // Call OpenAI API with JSON content
        $response = Common::chatCase2Attachment($jsonData, $jsonContent);
        dd($response);
    }

    public function createChatFeCheckmate(Request $request)
    {
        $userId = $request['idStudent'];
        
        // Generate a unique chat ID
        $chatId = uniqid('chat_');
        $activityType = request()->input('activity_type') ?? 'video';
        $videoId = request()->input('video_id');
        // Create initial chat data
        $chatData = [
            'id' => $chatId,
            'title' => 'New Chat',
            'created_at' => Carbon::now()->toIso8601String(),
            'updated_at' => Carbon::now()->toIso8601String(),
            'messages' => []
        ];
        $filePath = $this->storagePath . '/' . $userId . '/' . $activityType . '/' .$videoId . '/' . $chatId . '.json';
        // Save to storage with UTF-8 encoding
        Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Get remaining messages info for the user
        // $user = \App\Models\User::find($userId);
        // $remainingMessages = $user ? $user->remainingMessages($this->maxDailyMessages) : $this->maxDailyMessages;
        
        return response()->json([
            'chat_id' => $chatId,
            // 'remaining_messages' => $remainingMessages,
            // 'max_messages' => $this->maxDailyMessages,
            'success' => true
        ]);
    }


    public function getChatHistoryFeCheckmate(Request $request)
    {
        $userId = $request['idStudent'];
        // $user = \App\Models\User::find($userId);

        // Create the directory if it doesn't exist
        $storagePath = $this->storagePath;
        $videoId = request()->input('video_id');
        $activityType = request()->input('activity_type') ?? 'video';
        $pathFind = $storagePath . '/' . $userId . '/' . $activityType . '/' .$videoId;
        if (!Storage::exists($pathFind)) {
            Storage::makeDirectory($pathFind);
        }
        
        // Get all JSON files in the directory
        $files = Storage::files($pathFind);
        $chats = [];
        $latestChatData = null;
        $latestUpdatedAt = null;
        
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') {
                $chatData = json_decode(Storage::get($file), true);

                if (!$chatData) {
                    continue;
                }

                $updatedAt = isset($chatData['updated_at']) ? Carbon::parse($chatData['updated_at']) : null;

                if ($updatedAt && ($latestUpdatedAt === null || $updatedAt->greaterThan($latestUpdatedAt))) {
                    $latestUpdatedAt = $updatedAt;
                    $latestChatData = $chatData;
                }
                
                // Extract basic info for the list
                $chats[] = [
                    'id' => $chatData['id'],
                    'title' => $chatData['title'],
                    'timestamp' => Carbon::parse($chatData['updated_at'])->format('H:i d/m/Y'),
                    'updated_at' => $updatedAt ? $updatedAt->toIso8601String() : null,
                ];
            }
        }
        
        // Sort by updated_at (newest first)
        usort($chats, function($a, $b) {
            $timestampA = isset($a['updated_at']) && $a['updated_at'] ? Carbon::parse($a['updated_at'])->getTimestamp() : 0;
            $timestampB = isset($b['updated_at']) && $b['updated_at'] ? Carbon::parse($b['updated_at'])->getTimestamp() : 0;
            return $timestampB <=> $timestampA;
        });

        // Remove raw updated_at from response (keep formatted timestamp)
        foreach ($chats as &$chat) {
            unset($chat['updated_at']);
        }
        unset($chat);
        
        // Add remaining messages info to the response
        // if ($user) {
        //     $remainingMessages = $user->remainingMessages($this->maxDailyMessages);
        // } else {
        //     $remainingMessages = $this->maxDailyMessages;
        // }

        $latestConversation = null;
        if ($latestChatData) {
            $latestMessages = $latestChatData['messages'] ?? [];
            $questionCount = collect($latestChatData['messages'])->where('role', 'user')->count();

            $latestConversation = [
                'id' => $latestChatData['id'] ?? null,
                'title' => $latestChatData['title'] ?? null,
                // 'updated_at' => $latestChatData['updated_at'] ?? null,
                'messages' => $latestMessages,
                'question_count' => $questionCount,
            ];
        }

        return response()->json([
            'chats' => $chats,
            'latest_conversation' => $latestConversation,
            // 'remaining_messages' => $remainingMessages,
            // 'max_messages' => $this->maxDailyMessages,
            'success' => true
        ]);
    }

    public function getChatFeCheckmate(Request $request, $chatId)
    {
        $userId = $request['idStudent'];
        $storagePath = $this->storagePath;
        $videoId = request()->input('video_id');
        $activityType = request()->input('activity_type') ?? 'video';
        $pathFind = $storagePath . '/' . $userId . '/' . $activityType . '/' .$videoId;
        $filePath = $pathFind . '/' . $chatId . '.json';

        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }

        $chatData = json_decode(Storage::get($filePath), true);

        // Đếm số message có role là 'user'
        $questionCount = collect($chatData['messages'])->where('role', 'user')->count();

        return response()->json([
            'id' => $chatData['id'],
            'title' => $chatData['title'],
            'messages' => $chatData['messages'],
            'question_count' => $questionCount,
            'success' => true
        ]);
    }

    /**
     * Update feedback (like/dislike) for an assistant message - Case2
     */
    public function updateFeedback(Request $request)
    {
        $chatId = $request->input('chat_id');
        $messageIndex = $request->input('message_index');
        $feedback = $request->input('feedback');
        $userId = $request->input('user_id');
        
        // Validation
        if (empty($chatId) || $messageIndex === null || empty($feedback) || empty($userId)) {
            return response()->json([
                'error' => 'Missing required parameters',
                'success' => false
            ], 400);
        }
        
        // Validate feedback value
        $validFeedbacks = ['like', 'dislike'];
        if (!in_array($feedback, $validFeedbacks)) {
            return response()->json([
                'error' => 'Invalid feedback value. Must be "like" or "dislike"',
                'success' => false
            ], 400);
        }
        
        // Load chat data
        $filePath = $this->storagePath . '/' . $userId . '/' . $chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        $chatData = json_decode(Storage::get($filePath), true);
        
        // Validate message index
        if (!isset($chatData['messages'][$messageIndex])) {
            return response()->json([
                'error' => 'Invalid message index',
                'success' => false
            ], 400);
        }
        
        // Validate message is assistant
        $message = $chatData['messages'][$messageIndex];
        $validRoles = ['assistant', 'ai'];
        if (!in_array($message['role'], $validRoles)) {
            return response()->json([
                'error' => 'Message is not an assistant message',
                'success' => false
            ], 400);
        }
        
        // Update feedback
        $chatData['messages'][$messageIndex]['feedback'] = $feedback;
        $chatData['updated_at'] = Carbon::now()->toIso8601String();
        
        // Save updated chat data
        Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return response()->json([
            'success' => true,
            'message' => 'Feedback updated successfully',
            'feedback' => $feedback,
            'message_index' => $messageIndex
        ]);
    }

    /**
     * Update feedback (like/dislike) for an assistant message - FE Checkmate
     */
    public function updateFeedbackFeCheckmate(Request $request)
    {
        $chatId = $request->input('chat_id');
        $messageIndex = $request->input('message_index');
        $feedback = $request->input('feedback');
        $userId = $request->input('idStudent');
        $videoId = $request->input('video_id');
        $activityType = $request->input('activity_type') ?? 'video';
        
        // Validation
        if (empty($chatId) || $messageIndex === null || empty($feedback) || empty($userId) || empty($videoId)) {
            return response()->json([
                'error' => 'Missing required parameters',
                'success' => false
            ], 400);
        }
        
        // Validate feedback value
        $validFeedbacks = ['like', 'dislike'];
        if (!in_array($feedback, $validFeedbacks)) {
            return response()->json([
                'error' => 'Invalid feedback value. Must be "like" or "dislike"',
                'success' => false
            ], 400);
        }
        
        // Load chat data
        $filePath = $this->storagePath . '/' . $userId . '/' . $activityType . '/' . $videoId . '/' . $chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        $chatData = json_decode(Storage::get($filePath), true);
        
        // Validate message index
        if (!isset($chatData['messages'][$messageIndex])) {
            return response()->json([
                'error' => 'Invalid message index',
                'success' => false
            ], 400);
        }
        
        // Validate message is assistant
        $message = $chatData['messages'][$messageIndex];
        $validRoles = ['assistant', 'ai'];
        if (!in_array($message['role'], $validRoles)) {
            return response()->json([
                'error' => 'Message is not an assistant message',
                'success' => false
            ], 400);
        }
        
        // Update feedback
        $chatData['messages'][$messageIndex]['feedback'] = $feedback;
        $chatData['updated_at'] = Carbon::now()->toIso8601String();
        
        // Save updated chat data
        Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return response()->json([
            'success' => true,
            'message' => 'Feedback updated successfully',
            'feedback' => $feedback,
            'message_index' => $messageIndex
        ]);
    }
}
