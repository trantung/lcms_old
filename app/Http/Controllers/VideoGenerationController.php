<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\VideoEpisode;
use OpenAI;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use FFMpeg\Coordinate\TimeCode;
use Illuminate\Support\Facades\Http;

class VideoGenerationController extends Controller
{
    /**
     * Show video generation form
     */
    public function index()
    {
        return view('video-generation.index');
    }
    
    /**
     * Generate video episode from form submission
     */
    public function store(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
                'text' => 'required|string|max:5000',
                'story_id' => 'nullable|string|max:255',
                'episode_number' => 'nullable|integer|min:1'
            ]);
            
            // Call the API method
            $response = $this->generateEpisode($request);
            $responseData = json_decode($response->getContent(), true);
            
            if ($responseData['status']) {
                return redirect()->route('video-generation.index')
                    ->with('success', 'Episode ' . $responseData['data']['episode_number'] . ' được tạo thành công!')
                    ->with('episode_data', $responseData['data']);
            } else {
                return redirect()->route('video-generation.index')
                    ->with('error', $responseData['message']);
            }
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('video-generation.index')
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            Log::error('Error in store: ' . $e->getMessage());
            return redirect()->route('video-generation.index')
                ->with('error', 'Lỗi khi tạo episode: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate video episode from image and text
     * Input: image (file), text (string), story_id (optional), episode_number (optional)
     */
    public function generateEpisode(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
                'text' => 'required|string|max:5000',
                'story_id' => 'nullable|string|max:255',
                'episode_number' => 'nullable|integer|min:1'
            ]);
            
            $image = $request->file('image');
            $text = $request->input('text');
            $storyId = $request->input('story_id') ?? uniqid('story_', true);
            $episodeNumber = $request->input('episode_number');
            
            // Determine episode number
            if (!$episodeNumber) {
                $latestEpisode = VideoEpisode::getLatestEpisode($storyId);
                $episodeNumber = $latestEpisode ? $latestEpisode->episode_number + 1 : 1;
            }
            
            // Get previous episode data if exists
            $previousEpisode = null;
            if ($episodeNumber > 1) {
                $previousEpisode = VideoEpisode::where('story_id', $storyId)
                    ->where('episode_number', $episodeNumber - 1)
                    ->first();
            }
            
            // Store input image
            $imagePath = $image->store('video_generation/input_images', 'public');
            $imageFullPath = Storage::disk('public')->path($imagePath);
            $imageBase64 = base64_encode(file_get_contents($image->getRealPath()));
            
            // Sử dụng text input trực tiếp làm prompt cho video generation
            // Người dùng nhập prompt mô tả video muốn tạo, ví dụ: "đây là hình ảnh sóc tham khảo, tôi muốn có clip về sóc nhỏ trong rừng leo cây và chạy nhảy"
            $prompt = $text;
            
            // Nếu có episode trước, thêm thông tin để giữ tính liên tục
            if ($previousEpisode) {
                $prompt = $text . "\n\nLưu ý: Đây là episode tiếp theo. Hãy giữ tính liên tục với episode trước về phong cách và nhân vật.";
            }
            
            // Generate video using OpenAI Sora API hoặc mock
            $videoPath = $this->generateVideoFromOpenAI($prompt, $imageBase64, $episodeNumber, $imageFullPath);
            
            if (!$videoPath) {
                // Lưu episode với status failed để người dùng biết
                VideoEpisode::create([
                    'episode_number' => $episodeNumber,
                    'story_id' => $storyId,
                    'input_image' => $imagePath,
                    'input_text' => $text,
                    'video_path' => null,
                    'frame_path' => null,
                    'frame_base64' => null,
                    'story_state' => $this->buildStoryState($text, $previousEpisode),
                    'style_bible' => $this->buildStyleBible($previousEpisode),
                    'status' => 'failed',
                    'error_message' => 'Video generation API chưa được tích hợp. Vui lòng liên hệ admin để cấu hình API.'
                ]);
                
                return response()->json([
                    'code' => 500,
                    'status' => false,
                    'message' => 'Video generation API chưa được tích hợp. Hiện tại hệ thống chỉ lưu thông tin episode nhưng chưa thể tạo video. Vui lòng liên hệ admin để cấu hình video generation API (OpenAI Sora, RunwayML, Pika Labs, v.v.)',
                    'data' => [
                        'episode_number' => $episodeNumber,
                        'story_id' => $storyId,
                        'note' => 'Episode đã được lưu với status = failed. Cần tích hợp video generation API để tạo video thực tế.'
                    ]
                ], 500);
            }
            
            // Extract frame from video
            $frameData = $this->extractFrameFromVideo($videoPath, $episodeNumber);
            
            // Build story state
            $storyState = $this->buildStoryState($text, $previousEpisode);
            
            // Build style bible
            $styleBible = $this->buildStyleBible($previousEpisode);
            
            // Save episode to database
            $episode = VideoEpisode::create([
                'episode_number' => $episodeNumber,
                'story_id' => $storyId,
                'input_image' => $imagePath,
                'input_text' => $text,
                'video_path' => $videoPath,
                'frame_path' => $frameData['frame_path'] ?? null,
                'frame_base64' => $frameData['frame_base64'] ?? null,
                'story_state' => $storyState,
                'style_bible' => $styleBible,
                'status' => 'completed'
            ]);
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Episode ' . $episodeNumber . ' được tạo thành công',
                'data' => [
                    'episode_id' => $episode->id,
                    'episode_number' => $episodeNumber,
                    'story_id' => $storyId,
                    'video_path' => $videoPath,
                    'frame_path' => $frameData['frame_path'] ?? null,
                    'frame_base64' => $frameData['frame_base64'] ?? null,
                    'story_state' => $storyState,
                    'style_bible' => $styleBible
                ]
            ], 200);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'code' => 422,
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in generateEpisode: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi tạo episode: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Extract frame from video using FFmpeg
     * Command: ffmpeg -i ep1.mp4 -vf "select=eq(n\,10)" -vframes 1 ep1_frame.png
     */
    private function extractFrameFromVideo($videoPath, $episodeNumber, $frameNumber = 10)
    {
        try {
            $videoFullPath = Storage::disk('public')->path($videoPath);
            
            if (!file_exists($videoFullPath)) {
                throw new \Exception("Video file not found: {$videoFullPath}");
            }
            
            // Create output directory for frames
            $frameDir = 'video_generation/frames';
            Storage::disk('public')->makeDirectory($frameDir);
            
            $frameFileName = "ep{$episodeNumber}_frame.png";
            $framePath = $frameDir . '/' . $frameFileName;
            $frameFullPath = Storage::disk('public')->path($framePath);
            
            // Get FFmpeg binary path from config
            $ffmpegPath = config('laravel-ffmpeg.ffmpeg.binaries', 'ffmpeg');
            
            // Use FFmpeg command line to extract frame
            // Command: ffmpeg -i video.mp4 -vf "select=eq(n\,10)" -vframes 1 frame.png
            $command = sprintf(
                '%s -y -i %s -vf "select=eq(n\,%d)" -vframes 1 %s 2>&1',
                escapeshellcmd($ffmpegPath),
                escapeshellarg($videoFullPath),
                $frameNumber,
                escapeshellarg($frameFullPath)
            );
            
            exec($command, $output, $returnCode);
            
            if ($returnCode !== 0 || !file_exists($frameFullPath)) {
                throw new \Exception("FFmpeg failed to extract frame. Return code: {$returnCode}. Output: " . implode("\n", $output));
            }
            
            // Encode frame to base64
            $frameBase64 = base64_encode(file_get_contents($frameFullPath));
            
            return [
                'frame_path' => $framePath,
                'frame_base64' => $frameBase64
            ];
            
        } catch (\Exception $e) {
            Log::error('Error extracting frame: ' . $e->getMessage(), [
                'video_path' => $videoPath,
                'episode' => $episodeNumber,
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'frame_path' => null,
                'frame_base64' => null
            ];
        }
    }
    
    /**
     * Generate video from OpenAI
     * NOTE: OpenAI Sora API chưa public, cần tích hợp service khác hoặc đợi API chính thức
     * Hiện tại sử dụng mock video để demo
     */
    private function generateVideoFromOpenAI($prompt, $imageBase64, $episodeNumber, $imageFullPath = null)
    {
        try {
            // TODO: Tích hợp video generation API thực tế
            // Có thể dùng:
            // 1. OpenAI Sora (khi có API)
            // 2. RunwayML API
            // 3. Pika Labs API
            // 4. Hoặc service khác
            
            $videoDir = 'video_generation/videos';
            Storage::disk('public')->makeDirectory($videoDir);
            
            $videoFileName = "ep{$episodeNumber}_" . time() . ".mp4";
            $videoPath = $videoDir . '/' . $videoFileName;
            $videoFullPath = Storage::disk('public')->path($videoPath);
            
            // Log để debug
            Log::info("Video generation requested", [
                'episode' => $episodeNumber,
                'prompt_length' => strlen($prompt),
                'image_size' => strlen($imageBase64)
            ]);
            
            // Chọn video generation provider
            $videoProvider = env('VIDEO_GENERATION_PROVIDER', 'mock'); // Options: sora, runwayml, pikalabs, mock
            
            // Thử sử dụng OpenAI Sora API
            if ($videoProvider === 'sora') {
                $soraApiKey = env('SORA_API_KEY') ?: getenv('API_KEY_NEW') ?: getenv('OPENAI_API_KEY');
                
                if ($soraApiKey) {
                try {
                    Log::info("Attempting to use OpenAI Sora API", [
                        'episode' => $episodeNumber
                    ]);
                    
                    // Sử dụng HTTP client trực tiếp vì Sora API có thể có cấu trúc khác
                    $soraApiUrl = env('SORA_API_URL', 'https://api.openai.com/v1/videos/generations');
                    $soraModel = env('SORA_MODEL', 'sora');
                    
                    // Gọi OpenAI Sora API để tạo video
                    // NOTE: Cấu trúc API này dựa trên dự đoán, có thể thay đổi khi API chính thức ra mắt
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $soraApiKey,
                        'Content-Type' => 'application/json',
                    ])->timeout(300)->post($soraApiUrl, [
                        'model' => $soraModel,
                        'prompt' => $prompt,
                        'image' => 'data:image/jpeg;base64,' . $imageBase64, // Base64 image với data URI
                        'duration' => (int)env('SORA_VIDEO_DURATION', 8), // Độ dài video (giây)
                        'size' => env('SORA_VIDEO_SIZE', '1280x720'), // Kích thước video
                        'aspect_ratio' => env('SORA_ASPECT_RATIO', '16:9'), // Tỷ lệ khung hình
                    ]);
                    
                    if ($response->successful()) {
                        $responseData = $response->json();
                        
                        // Kiểm tra response
                        if (isset($responseData['data']) && !empty($responseData['data'])) {
                            $videoData = $responseData['data'][0];
                            
                            // Lấy URL video từ response
                            $videoUrl = $videoData['url'] ?? null;
                            
                            if ($videoUrl) {
                                // Download video từ URL
                                $videoResponse = Http::timeout(300)->get($videoUrl);
                                
                                if ($videoResponse->successful()) {
                                    $videoContent = $videoResponse->body();
                                    
                                    if ($videoContent) {
                                        // Lưu video vào storage
                                        Storage::disk('public')->put($videoPath, $videoContent);
                                        
                                        Log::info("OpenAI Sora video created successfully", [
                                            'path' => $videoPath,
                                            'size' => strlen($videoContent),
                                            'url' => $videoUrl
                                        ]);
                                        
                                        return $videoPath;
                                    }
                                } else {
                                    Log::warning("Failed to download video from Sora API URL", [
                                        'url' => $videoUrl,
                                        'status' => $videoResponse->status()
                                    ]);
                                }
                            } else {
                                // Nếu response có video data trực tiếp (base64)
                                if (isset($videoData['b64_json'])) {
                                    $videoContent = base64_decode($videoData['b64_json']);
                                    Storage::disk('public')->put($videoPath, $videoContent);
                                    
                                    Log::info("OpenAI Sora video created from base64", [
                                        'path' => $videoPath,
                                        'size' => strlen($videoContent)
                                    ]);
                                    
                                    return $videoPath;
                                }
                            }
                        }
                        
                        Log::warning("OpenAI Sora API response format unexpected", [
                            'response' => $responseData
                        ]);
                    } else {
                        Log::error("OpenAI Sora API request failed", [
                            'status' => $response->status(),
                            'body' => $response->body()
                        ]);
                    }
                    
                } catch (\Exception $e) {
                    Log::error("Error calling OpenAI Sora API: " . $e->getMessage(), [
                        'trace' => $e->getTraceAsString()
                    ]);
                }
                }
            }
            
            // Thử sử dụng RunwayML API
            if ($videoProvider === 'runwayml') {
                $runwayApiKey = env('RUNWAY_API_KEY');
                
                if ($runwayApiKey) {
                    try {
                        Log::info("Attempting to use RunwayML API", [
                            'episode' => $episodeNumber
                        ]);
                        
                        $runwayApiUrl = env('RUNWAY_API_URL', 'https://api.runwayml.com/v1/image-to-video');
                        
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $runwayApiKey,
                            'Content-Type' => 'application/json',
                        ])->timeout(300)->post($runwayApiUrl, [
                            'image' => 'data:image/jpeg;base64,' . $imageBase64,
                            'prompt' => $prompt,
                            'duration' => (int)env('RUNWAY_VIDEO_DURATION', 5),
                            'ratio' => env('RUNWAY_VIDEO_RATIO', '16:9'),
                        ]);
                        
                        if ($response->successful()) {
                            $responseData = $response->json();
                            
                            // RunwayML thường trả về task ID, cần poll để lấy video
                            if (isset($responseData['id'])) {
                                $taskId = $responseData['id'];
                                
                                // Poll để lấy video (có thể cần implement async job)
                                $maxAttempts = 60; // 5 phút với 5 giây mỗi lần
                                $attempt = 0;
                                
                                while ($attempt < $maxAttempts) {
                                    sleep(5);
                                    $statusResponse = Http::withHeaders([
                                        'Authorization' => 'Bearer ' . $runwayApiKey,
                                    ])->get($runwayApiUrl . '/' . $taskId);
                                    
                                    if ($statusResponse->successful()) {
                                        $statusData = $statusResponse->json();
                                        
                                        if (isset($statusData['status']) && $statusData['status'] === 'succeeded') {
                                            $videoUrl = $statusData['output'] ?? null;
                                            
                                            if ($videoUrl) {
                                                $videoResponse = Http::timeout(300)->get($videoUrl);
                                                if ($videoResponse->successful()) {
                                                    Storage::disk('public')->put($videoPath, $videoResponse->body());
                                                    Log::info("RunwayML video created successfully", ['path' => $videoPath]);
                                                    return $videoPath;
                                                }
                                            }
                                        } elseif (isset($statusData['status']) && $statusData['status'] === 'failed') {
                                            break;
                                        }
                                    }
                                    $attempt++;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Log::error("Error calling RunwayML API: " . $e->getMessage());
                    }
                }
            }
            
            // Thử sử dụng Pika Labs API
            if ($videoProvider === 'pikalabs') {
                $pikaApiKey = env('PIKA_API_KEY');
                
                if ($pikaApiKey) {
                    try {
                        Log::info("Attempting to use Pika Labs API", [
                            'episode' => $episodeNumber
                        ]);
                        
                        $pikaApiUrl = env('PIKA_API_URL', 'https://api.pika.art/v1/generate');
                        
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $pikaApiKey,
                            'Content-Type' => 'application/json',
                        ])->timeout(300)->post($pikaApiUrl, [
                            'image_url' => 'data:image/jpeg;base64,' . $imageBase64,
                            'prompt' => $prompt,
                            'duration' => (int)env('PIKA_VIDEO_DURATION', 4),
                        ]);
                        
                        if ($response->successful()) {
                            $responseData = $response->json();
                            
                            if (isset($responseData['video_url'])) {
                                $videoUrl = $responseData['video_url'];
                                $videoResponse = Http::timeout(300)->get($videoUrl);
                                
                                if ($videoResponse->successful()) {
                                    Storage::disk('public')->put($videoPath, $videoResponse->body());
                                    Log::info("Pika Labs video created successfully", ['path' => $videoPath]);
                                    return $videoPath;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Log::error("Error calling Pika Labs API: " . $e->getMessage());
                    }
                }
            }
            
            // Fallback: Sử dụng mock video nếu các API không khả dụng
            $useMockVideo = env('USE_MOCK_VIDEO', true);
            
            if ($useMockVideo && $imageFullPath && file_exists($imageFullPath)) {
                // Tạo video mock từ ảnh input bằng FFmpeg
                // Đây là demo: tạo video từ ảnh tĩnh (3 giây)
                // Command: ffmpeg -loop 1 -i image.jpg -t 3 -pix_fmt yuv420p video.mp4
                $ffmpegPath = config('laravel-ffmpeg.ffmpeg.binaries', 'ffmpeg');
                
                $command = sprintf(
                    '%s -y -loop 1 -i %s -t 3 -vf "scale=1280:720:force_original_aspect_ratio=decrease,pad=1280:720:(ow-iw)/2:(oh-ih)/2" -pix_fmt yuv420p -r 30 %s 2>&1',
                    escapeshellcmd($ffmpegPath),
                    escapeshellarg($imageFullPath),
                    escapeshellarg($videoFullPath)
                );
                
                exec($command, $output, $returnCode);
                
                if ($returnCode === 0 && file_exists($videoFullPath) && filesize($videoFullPath) > 0) {
                    Log::info("Mock video created successfully", [
                        'path' => $videoPath,
                        'size' => filesize($videoFullPath)
                    ]);
                    return $videoPath;
                } else {
                    Log::warning("FFmpeg failed to create mock video", [
                        'return_code' => $returnCode,
                        'output' => implode("\n", $output),
                        'image_path' => $imageFullPath
                    ]);
                }
            }
            
            // Fallback cuối cùng: Tạo file placeholder
            if ($useMockVideo) {
                Storage::disk('public')->put($videoPath, "Mock video file for episode {$episodeNumber}\nPrompt: " . substr($prompt, 0, 100));
                Log::info("Mock video placeholder created (text file)", ['path' => $videoPath]);
                return $videoPath;
            }
            
            return null; // Return null nếu không dùng mock và không có API
            
        } catch (\Exception $e) {
            Log::error('Error generating video: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
    
    /**
     * Build prompt with story state and style bible
     * Sử dụng text input trực tiếp làm prompt chính, có thể thêm context nếu cần
     */
    private function buildPrompt($text, $previousEpisode = null)
    {
        // Sử dụng text input trực tiếp làm prompt chính
        // Ví dụ: "đây là hình ảnh sóc tham khảo, tôi muốn có clip về sóc nhỏ trong rừng leo cây và chạy nhảy"
        $prompt = trim($text);
        
        // Nếu có episode trước, thêm thông tin để giữ tính liên tục (tùy chọn)
        if ($previousEpisode && env('USE_STORY_CONTINUITY', false)) {
            $prompt .= "\n\n[Context: This is a continuation from a previous episode. Maintain visual consistency with the previous episode.]";
            
            if ($previousEpisode->style_bible && !empty($previousEpisode->style_bible)) {
                $prompt .= "\n[Style reference: " . json_encode($previousEpisode->style_bible, JSON_UNESCAPED_UNICODE) . "]";
            }
        }
        
        return $prompt;
    }
    
    /**
     * Build story state from current text and previous episode
     */
    private function buildStoryState($text, $previousEpisode = null)
    {
        $storyState = [
            'current_episode_text' => $text,
            'timestamp' => now()->toDateTimeString()
        ];
        
        if ($previousEpisode && $previousEpisode->story_state) {
            $storyState['previous_episodes'] = $previousEpisode->story_state['previous_episodes'] ?? [];
            $storyState['previous_episodes'][] = [
                'episode_number' => $previousEpisode->episode_number,
                'text' => $previousEpisode->input_text,
                'timestamp' => $previousEpisode->created_at
            ];
            $storyState['characters'] = $previousEpisode->story_state['characters'] ?? [];
            $storyState['locations'] = $previousEpisode->story_state['locations'] ?? [];
            $storyState['plot_points'] = $previousEpisode->story_state['plot_points'] ?? [];
        } else {
            $storyState['previous_episodes'] = [];
            $storyState['characters'] = [];
            $storyState['locations'] = [];
            $storyState['plot_points'] = [];
        }
        
        return $storyState;
    }
    
    /**
     * Build style bible from previous episode
     */
    private function buildStyleBible($previousEpisode = null)
    {
        if (!$previousEpisode) {
            return [
                'color_palette' => [],
                'art_style' => '',
                'character_designs' => []
            ];
        }
        
        return $previousEpisode->style_bible ?? [
            'color_palette' => [],
            'art_style' => '',
            'character_designs' => []
        ];
    }
    
    /**
     * Get all episodes for a story
     */
    public function getEpisodes(Request $request)
    {
        try {
            $request->validate([
                'story_id' => 'required|string'
            ]);
            
            $storyId = $request->input('story_id');
            $episodes = VideoEpisode::getEpisodesByStory($storyId);
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Lấy danh sách episodes thành công',
                'data' => [
                    'story_id' => $storyId,
                    'total' => $episodes->count(),
                    'episodes' => $episodes->map(function($episode) {
                        return [
                            'id' => $episode->id,
                            'episode_number' => $episode->episode_number,
                            'video_path' => $episode->video_path,
                            'frame_path' => $episode->frame_path,
                            'story_state' => $episode->story_state,
                            'created_at' => $episode->created_at
                        ];
                    })
                ]
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Error in getEpisodes: ' . $e->getMessage());
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi lấy episodes: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * Process multiple episodes in sequence
     */
    public function processMultipleEpisodes(Request $request)
    {
        try {
            $request->validate([
                'story_id' => 'required|string',
                'episodes' => 'required|array|min:1',
                'episodes.*.image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
                'episodes.*.text' => 'required|string|max:5000'
            ]);
            
            $storyId = $request->input('story_id');
            $episodesData = $request->input('episodes');
            
            $results = [];
            $previousEpisode = null;
            
            foreach ($episodesData as $index => $episodeData) {
                $episodeNumber = $index + 1;
                
                // Create request for this episode
                $episodeRequest = new Request([
                    'image' => $episodeData['image'],
                    'text' => $episodeData['text'],
                    'story_id' => $storyId,
                    'episode_number' => $episodeNumber
                ]);
                
                // Generate episode
                $response = $this->generateEpisode($episodeRequest);
                $responseData = json_decode($response->getContent(), true);
                
                if ($responseData['status']) {
                    $results[] = [
                        'episode_number' => $episodeNumber,
                        'status' => 'success',
                        'data' => $responseData['data']
                    ];
                    $previousEpisode = VideoEpisode::find($responseData['data']['episode_id']);
                } else {
                    $results[] = [
                        'episode_number' => $episodeNumber,
                        'status' => 'failed',
                        'error' => $responseData['message']
                    ];
                }
            }
            
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Xử lý ' . count($results) . ' episodes hoàn tất',
                'data' => [
                    'story_id' => $storyId,
                    'results' => $results
                ]
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Error in processMultipleEpisodes: ' . $e->getMessage());
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi xử lý episodes: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
}

