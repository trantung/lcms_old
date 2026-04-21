<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Common;
use App\Models\Case3;
use App\Models\OpenAiContext;
use \OpenAI;
use Carbon\Carbon;
use Storage;
use Illuminate\Support\Facades\Log;

class ChatAiCase3Controller extends Controller
{
    protected $storagePath = 'case3';
    protected $jsonFilesPath = 'case3/json_files';

    public function index()
    {
        return view('chat_ai.case3.index');
    }

    /**
     * Create a new chat session
     */
    public function createChat(Request $request)
    {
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
        $userId = $request['user_id'];
        // Save to storage with UTF-8 encoding
        Storage::put($this->storagePath . '/' . $userId . '/' . $chatId . '.json', json_encode($chatData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return response()->json([
            'chat_id' => $chatId,
            'success' => true
        ]);
    }

    /**
     * Get chat history for the current user
     */
    public function getChatHistory(Request $request)
    {
        $user_id = $request['user_id'];
        // dd($user_id, $this->storagePath);
        // Create the directory if it doesn't exist
        $storagePath = $this->storagePath;
        $pathFind = $storagePath . '/' . $user_id;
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
        
        return response()->json([
            'chats' => $chats,
            'success' => true
        ]);
    }

    /**
     * Get a specific chat with its messages
     */
    public function getChat(Request $request, $chatId)
    {
        $user_id = $request['user_id'];
        $filePath = $this->storagePath . '/' . $user_id . '/' .$chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        $chatData = json_decode(Storage::get($filePath), true);
        
        return response()->json([
            'id' => $chatData['id'],
            'title' => $chatData['title'],
            'messages' => $chatData['messages'],
            'success' => true
        ]);
    }

    /**
     * Get list of JSON files in the json_files directory
     */
    public function getJsonFiles(Request $request)
    {
        $user_id = $request['user_id'];
        $jsonPath = $this->jsonFilesPath . '/' . $user_id;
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

    public function getTemplates()
    {
        $templates = OpenAiContext::pluck('prompt', 'id')->toArray();
        
        return response()->json([
            'templates' => $templates,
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
        $user_id = $request->input('user_id');
        $template = $request->input('template');

        if (empty($message) || empty($chatId)) {
            return response()->json([
                'error' => 'Message and chat_id are required',
                'success' => false
            ], 400);
        }
        
        $filePath = $this->storagePath . '/' . $user_id . '/' . $chatId . '.json';
        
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
                'openai_context_id' => $template,
                'question' => $message,
                'history' => $chatData['messages'] // Send all previous messages
            ];
            
            // Call OpenAI API
            // $response = Common::chatCase3($jsonData);
            $response = Case3::chatTest($jsonData);
            // Extract the response text
            // dd(json_decode($response)->answer);
            // $aiResponse = $response->choices[0]->message->content;
            $dataDecode = json_decode($response);
            $aiResponse = $dataDecode->answer;
            // Add AI message to chat history
            $aiMessage = [
                'role' => 'ai',
                'content' => $aiResponse,
                'timestamp' => Carbon::now()->toIso8601String()
            ];
            
            $chatData['messages'][] = $aiMessage;
            
            // Update the updated_at timestamp
            $chatData['updated_at'] = Carbon::now()->toIso8601String();
            
            // Save updated chat data
            Storage::put($filePath, json_encode($chatData, JSON_PRETTY_PRINT));
            
            return response()->json([
                'response' => $aiResponse,
                'status' => $dataDecode->status,
                'task_done' => $dataDecode->task_done,
                'task_next' => $dataDecode->task_next,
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
        // $message = $request['message'];
        // $user_id = $request['user_id'];
        // $jsonData = [
        //     'question' => $message,
        //     'history' => '' // Send all previous messages
        // ];
        // $jsonFilePath = $this->jsonFilesPath . '/'.$user_id . '/videotestcase2.mp4.json';
        // if (Storage::exists($jsonFilePath)) {
        //     $jsonContent = Storage::get($jsonFilePath);
        // }

        // Call OpenAI API with JSON content
        // $response = Common::chatCase2Attachment($jsonData, $jsonContent);
        $userPrompt = $request['user_prompt'];
        $tasks = $request['tasks'];
        $context = $request['context'];
        $response = Case3::autoBuildSystemFromOpenAI($request);
        // dd($response);
        return $this->responseSuccess(200, [
            'data' => $response,
        ]);
    }
}
