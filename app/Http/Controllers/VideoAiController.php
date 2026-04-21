<?php
// app/Http/Controllers/VideoAiController.php

namespace App\Http\Controllers;

use App\Models\VideoAi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class VideoAiController extends Controller
{
    protected $jsonPath = 'case2/json_files';
    
    /**
     * Display a listing of users with JSON files.
     */
    public function index()
    {
        $users = [];
        
        // Get all directories in the json_files path
        if (Storage::exists($this->jsonPath)) {
            $directories = Storage::directories($this->jsonPath);
            
            foreach ($directories as $directory) {
                $userId = basename($directory);
                
                // Get user details if available
                $user = User::find($userId);
                $userName = $user ? $user->name : 'User ' . $userId;
                
                // Count JSON files in the directory
                $fileCount = count(Storage::files($directory));
                
                $users[] = [
                    'id' => $userId,
                    'name' => $userName,
                    'file_count' => $fileCount
                ];
            }
        }
        
        return view('video-ai.index', compact('users'));
    }
    
    /**
     * Display a listing of JSON files for a specific user.
     */
    public function userFiles($userId)
    {
        $files = [];
        $userPath = $this->jsonPath . '/' . $userId;
        
        if (Storage::exists($userPath)) {
            $fileList = Storage::files($userPath);

            foreach ($fileList as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) === 'json') {
                    // Check if file is already in database
                    $videoAi = VideoAi::where('file_path', $file)->first();

                    $files[] = [
                        'path' => $file,
                        'name' => basename($file),
                        'video_id' => $videoAi->video_id ?? '',
                        'topic' => $videoAi ? $videoAi->topic : null,
                        'in_db' => $videoAi ? true : false
                    ];
                }
            }
        }
        
        // Get user details if available
        $user = User::find($userId);
        $userName = $user ? $user->name : 'User ' . $userId;
        
        return view('video-ai.files', compact('files', 'userId', 'userName'));
    }
    
    /**
     * Show the form for editing a JSON file.
     */
    public function edit($userId, $fileName)
    {
        $filePath = $this->jsonPath . '/' . $userId . '/' . $fileName;
        
        if (!Storage::exists($filePath)) {
            return redirect()->route('video-ai.user-files', $userId)
                ->with('error', 'File not found.');
        }
        
        $content = Storage::get($filePath);
        
        // Format JSON for better readability
        $jsonContent = json_decode($content);
        if ($jsonContent) {
            $content = json_encode($jsonContent, JSON_PRETTY_PRINT);
        }
        
        // Check if file is already in database
        $videoAi = VideoAi::where('file_path', $filePath)->first();
        $topic = $videoAi ? $videoAi->topic : '';
        $name = $videoAi ? $videoAi->name : pathinfo($fileName, PATHINFO_FILENAME);

        $videoId = $videoAi ? $videoAi->video_id : '';
        
        return view('video-ai.edit', compact('content', 'videoId', 'filePath', 'userId', 'fileName', 'topic', 'name'));
    }
    
    /**
     * Update the JSON file.
     */
    // Update the VideoAiController.php file
    public function update(Request $request, $userId, $fileName)
    {
        $request->validate([
            'content' => 'required',
            'topic' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
        ]);
        
        $filePath = $this->jsonPath . '/' . $userId . '/' . $fileName;
        
        if (!Storage::exists($filePath)) {
            return redirect()->route('video-ai.user-files', $userId)
                ->with('error', 'File not found.');
        }
        
        // Validate JSON content
        $jsonContent = json_decode($request->content);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return back()->withInput()->with('error', 'Invalid JSON format: ' . json_last_error_msg());
        }

        // Check if video_id is already used in another record
        if (!empty($request->videoId)) {
            $existing = VideoAi::where('video_id', $request->videoId)
                ->where('file_path', '!=', $filePath)
                ->first();

            if ($existing) {
                return back()->withInput()->with('error', "Video ID already assigned to: {$existing->name}");
            }
        }
        
        // Re-encode JSON with consistent formatting and Unicode handling
        $formattedJson = json_encode($jsonContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        // Save content to file
        Storage::put($filePath, $formattedJson);
        
        // Update or create database record
        VideoAi::updateOrCreate(
            ['file_path' => $filePath],
            [
                'topic' => $request->topic,
                'name' => $request->name,
                'content' => $formattedJson,
                'user_id' => $userId,
                'video_id' => $request->videoId
            ]
        );
        
        return redirect()->route('video-ai.user-files', $userId)
            ->with('success', 'File updated successfully.');
    }
}