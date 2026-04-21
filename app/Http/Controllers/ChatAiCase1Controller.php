<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Common;
use App\Models\Case1;
use App\Models\OpenAiContext;
use \OpenAI;
use Carbon\Carbon;
use Storage;
use Illuminate\Support\Facades\Log;

class ChatAiCase1Controller extends Controller
{
    protected $storagePath = 'case1';

    public function index()
    {
        return view('chat_ai.case1.index');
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
        
        // Save to storage
        Storage::put($this->storagePath . '/' . $chatId . '.json', json_encode($chatData, JSON_PRETTY_PRINT));
        
        return response()->json([
            'chat_id' => $chatId,
            'success' => true
        ]);
    }

    /**
     * Get chat history for the current user
     */
    public function getChatHistory()
    {
        // Create the directory if it doesn't exist
        if (!Storage::exists($this->storagePath)) {
            Storage::makeDirectory($this->storagePath);
        }
        
        // Get all JSON files in the directory
        $files = Storage::files($this->storagePath);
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
    public function getChat($chatId)
    {
        $filePath = $this->storagePath . '/' . $chatId . '.json';
        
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
     * Send a message and get a response
     */
    public function sendMessage(Request $request)
    {
        $message = $request->input('message');
        $chatId = $request->input('chat_id');
        
        if (empty($message) || empty($chatId)) {
            return response()->json([
                'error' => 'Message and chat_id are required',
                'success' => false
            ], 400);
        }
        
        $filePath = $this->storagePath . '/' . $chatId . '.json';
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'error' => 'Chat not found',
                'success' => false
            ], 404);
        }
        
        // Load existing chat data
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
            $chatData['title'] = strlen($message) > 30 ? substr($message, 0, 30) . '...' : $message;
        }
        
        try {
            // Prepare data for OpenAI with chat history
            $jsonData = [
                'question' => $message,
                'history' => $chatData['messages'] // Send all previous messages
            ];
            
            // Call OpenAI API
            $response = Common::chatCase1($jsonData);
            
            // Extract the response text
            $aiResponse = $response->choices[0]->message->content;
            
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


    public function createChatTest(Request $request)
    {
        $data = Case1::getContent($request);
        dd($data);
        return response()->json([
            'data' => $data,
        ]);
    }

    public function showChatContext(Request $request)
    {
        $data = OpenAiContext::orderBy('id', 'desc')->pluck('context', 'id');
        // dd($data);
        return response()->json([
            'data' => $data,
        ]);
        dd($data->toArray());
    }

    public function updateChatContext(Request $request)
    {
        $id = $request->input('context_id');
        $data = OpenAiContext::find($id);
        $context = $request->input('context');
        $data->update(['context' => $context]);
        $dataUpdate = OpenAiContext::find($id);
        dd($data->toArray());
    }
}
