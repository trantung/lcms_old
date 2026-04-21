<?php

namespace App\Http\Controllers\Seo;

use Illuminate\Http\Request;
use App\Models\SeoArticle;
use App\Http\Controllers\Controller;
use OpenAI;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Html;

class SeoArticleController extends Controller
{
    /**
     * Show SEO article generator page (main page with form)
     * 
     * @return \Illuminate\View\View
     */
    public function showGeneratorPage()
    {
        return view('seo-article-generator');
    }
    
    /**
     * Show SEO article preview page (JSON to HTML converter)
     * 
     * @return \Illuminate\View\View
     */
    public function showPreviewPage()
    {
        return view('seo-article-preview');
    }
    
    /**
     * Generate SEO article using OpenAI
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateArticle(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'topic' => 'required|string',
                'keyword' => 'required|string',
                'word_count' => 'required|integer|min:300|max:5000',
                'keyword_percentage' => 'required|numeric|min:0.5|max:5',
                'h2_h3_structure' => 'required|array|min:1',
                'ai_model' => 'required|string|in:gpt-4.1,gpt-5-nano,gpt-5-mini'
            ]);
            
            $topic = $request->input('topic');
            $keyword = $request->input('keyword');
            $wordCount = $request->input('word_count');
            $keywordPercentage = $request->input('keyword_percentage');
            $h2h3Structure = $request->input('h2_h3_structure');
            $aiModel = $request->input('ai_model');
            
            // Initialize OpenAI client with timeout
            $yourApiKey = getenv('API_KEY_NEW');
            $client = OpenAI::factory()
                ->withApiKey($yourApiKey)
                ->withHttpClient(new \GuzzleHttp\Client([
                    'timeout' => 180, // 3 minutes timeout for GPT-5 with medium reasoning
                ]))
                ->make();
            
            // Create detailed prompt for SEO article
            $prompt = $this->buildSeoArticlePrompt($topic, $keyword, $wordCount, $keywordPercentage, $h2h3Structure);
            // Prepare API parameters based on model
            $apiParams = [
                'model' => $aiModel,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Bạn là một chuyên gia viết content SEO chuyên nghiệp với nhiều năm kinh nghiệm. Bạn am hiểu về cách tối ưu hóa nội dung cho công cụ tìm kiếm và viết bài theo chuẩn SEO. Bạn PHẢI trả về kết quả dưới dạng JSON hợp lệ.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ]
            ];
            
            // Add model-specific parameters
            if ($aiModel === 'gpt-4.1') {
                // GPT-4.1 supports temperature and max_tokens
                $apiParams['temperature'] = 0.8;
                $apiParams['max_tokens'] = 8192;
            } else {
                // GPT-5 models (nano, mini) only support max_completion_tokens
                $apiParams['max_completion_tokens'] = 8192;
                $apiParams['reasoning_effort'] = 'low';
                $apiParams['verbosity'] = 'low';
                $apiParams['store'] = false;
            }
            
            // Call OpenAI API
            $response = $client->chat()->create($apiParams);
            if (isset($response->choices[0]->message->content)) {
                $articleContent = trim($response->choices[0]->message->content);
                $articleData = json_decode($articleContent, true);
                if (!$articleData) {
                    return response()->json([
                        'code' => 500,
                        'status' => false,
                        'message' => 'Không thể parse JSON từ OpenAI',
                        'data' => null
                    ], 500);
                }
                
                // Render HTML from article data
                $htmlContent = $this->renderArticleToHtml($articleData);
                
                // Save to database
                $userId = Auth::id();
                
                // Log for debugging
                if (!$userId) {
                    \Log::warning('User ID is null when creating SEO article');
                }
                
                $seoArticle = SeoArticle::create([
                    'user_id' => $userId,
                    'ai_provider' => $aiModel, // Save model name (gpt-4.1, gpt-5-nano, gpt-5-mini)
                    'title' => $articleData['title'] ?? '',
                    'topic' => $topic,
                    'keyword' => $keyword,
                    'word_count' => $wordCount,
                    'keyword_percentage' => $keywordPercentage,
                    'h2_h3_structure' => $h2h3Structure,
                    'openai_response' => $articleData,
                    'html_content' => $htmlContent,
                    'tokens_used' => $response->usage->totalTokens ?? 0,
                    'token_input' => $response->usage->promptTokens ?? 0,
                    'token_output' => $response->usage->completionTokens ?? 0
                ]);
                
                // Generate Word file
                $filePath = $this->generateWordFile($htmlContent, $seoArticle->id);
                if ($filePath) {
                    $seoArticle->file_path = $filePath;
                    $seoArticle->save();
                }
                
                return response()->json([
                    'code' => 200,
                    'status' => true,
                    'message' => 'Tạo bài viết SEO thành công',
                    'data' => [
                        'id' => $seoArticle->id,
                        'topic' => $topic,
                        'keyword' => $keyword,
                        'article' => $articleData,
                        'tokens_used' => $response->usage->totalTokens ?? 0
                    ]
                ], 200);
            }
            
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Không thể tạo bài viết từ OpenAI',
                'data' => null
            ], 500);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'code' => 422,
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'status' => false,
                'message' => 'Lỗi khi tạo bài viết: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * List all SEO articles
     * 
     * @return \Illuminate\View\View
     */
    public function listArticles()
    {
        $articles = SeoArticle::orderBy('created_at', 'desc')->paginate(20);
        return view('seo-articles-list', compact('articles'));
    }
    
    /**
     * Show single SEO article
     * 
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function showArticle($id)
    {
        $article = SeoArticle::findOrFail($id);
        return view('seo-article-detail', compact('article'));
    }
    
    /**
     * Build detailed SEO article prompt
     * 
     * @param string $topic
     * @param string $keyword
     * @param int $wordCount
     * @param float $keywordPercentage
     * @param array $h2h3Structure
     * @return string
     */
    private function buildSeoArticlePrompt($topic, $keyword, $wordCount, $keywordPercentage, $h2h3Structure)
    {
        // Calculate keyword count based on percentage
        $keywordCount = (int) ceil(($wordCount * $keywordPercentage) / 100);
        
        // Build H2/H3 structure description
        $structureDescription = "**CẤU TRÚC H2/H3 CHI TIẾT:**\n\n";
        foreach ($h2h3Structure as $index => $h2) {
            $h2Number = $index + 1;
            $structureDescription .= "{$h2Number}. **H2: \"{$h2['title']}\"**\n";
            
            if (!empty($h2['note'])) {
                $structureDescription .= "   - Ghi chú: {$h2['note']}\n";
            }
            
            if (!empty($h2['h3_sections'])) {
                $structureDescription .= "   - Các H3 con:\n";
                foreach ($h2['h3_sections'] as $h3Index => $h3) {
                    $h3Number = $h3Index + 1;
                    $structureDescription .= "     {$h3Number}. H3: \"{$h3['title']}\"";
                    if (!empty($h3['note'])) {
                        $structureDescription .= " - Ghi chú: {$h3['note']}";
                    }
                    $structureDescription .= "\n";
                }
            } else {
                $structureDescription .= "   - Không có H3 (viết nội dung trực tiếp dưới H2)\n";
            }
            
            $structureDescription .= "\n";
        }
        
        return "Hãy viết cho tôi một bài viết chuẩn SEO với các yêu cầu chi tiết sau:

**Chủ đề:** {$topic}
**Từ khóa chính:** {$keyword}

**YÊU CẦU VỀ CẤU TRÚC BÀI VIẾT:**

1. **Tiêu đề chính (H1):**
   {$topic}

2. **Mở bài:**
   - Khoảng 100 từ
   - Từ khóa '{$keyword}' phải xuất hiện ở đầu đoạn (trong 2-3 câu đầu tiên)
   - Giới thiệu tổng quan về chủ đề

3. **Thân bài:**
   
{$structureDescription}

**⚠️ CẢNH BÁO QUAN TRỌNG VỀ CẤU TRÚC (PHẢI ĐỌC KỸ):**
- BẠN PHẢI tuân thủ CHÍNH XÁC 100% cấu trúc H2/H3 đã được chỉ định ở trên
- KHÔNG ĐƯỢC tự ý thay đổi H3 thành list_items hoặc ngược lại
- Nếu có H3 được chỉ định, BẮT BUỘC phải tạo H3 đó trong subsections
- KHÔNG ĐƯỢC gộp nội dung của nhiều H3 vào một H2
- KHÔNG ĐƯỢC bỏ qua bất kỳ H3 nào đã được chỉ định
- MỖI H3 được liệt kê PHẢI xuất hiện đúng vị trí trong JSON output

4. **YÊU CẦU VỀ TỪ KHÓA:**
   - Từ khóa '{$keyword}' xuất hiện khoảng {$keywordCount} lần trong toàn bài (tương đương {$keywordPercentage}% của {$wordCount} từ)
   - Rải đều trong bài, mỗi đoạn chỉ xuất hiện tối đa 1 lần
   - Phải có ít nhất ở 1 tiêu đề H2 và 1 tiêu đề H3 (nếu có H3)
   - Sử dụng tự nhiên, không gượng ép

5. **YÊU CẦU VỀ ĐOẠN VĂN VÀ SỐ TỪ (QUAN TRỌNG - PHẢI TUÂN THỦ):**
   
   **Quy tắc chung:**
   - Mỗi đoạn văn trong paragraphs: tối đa 95 từ
   - Các đoạn văn phải mạch lạc, logic, kết nối tự nhiên
   - Sử dụng trường \"paragraphs\" (mảng các đoạn văn) cho TẤT CẢ H2 và H3
   
   **Với H2 KHÔNG có H3 (TỔNG TỐI ĐA 300 TỪ):**
   
   a) **Nếu ghi chú KHÔNG yêu cầu \"viết dạng liệt kê\" hoặc \"liệt kê\" (MẶC ĐỊNH):**
      - Trường \"paragraphs\": mảng 3-4 đoạn văn, TỔNG 280-300 từ
      - **TUYỆT ĐỐI KHÔNG có trường \"list_items\" - BỎ QUA list_items hoàn toàn**
      - Ví dụ JSON ĐÚNG:
        {
          \\\"h2_title\\\": \\\"Tiêu đề H2\\\",
          \\\"paragraphs\\\": [\\\"Đoạn 1: 95 từ\\\", \\\"Đoạn 2: 95 từ\\\", \\\"Đoạn 3: 95 từ\\\", \\\"Đoạn 4: 15 từ\\\"],
          \\\"subsections\\\": []
        }
      - **LƯU Ý: KHÔNG ĐƯỢC có trường list_items trong JSON**
   
   b) **CHỈ KHI ghi chú RÕ RÀNG có từ \"viết dạng liệt kê\" hoặc \"liệt kê\":**
      - Trường \"paragraphs\": NGẮN GỌN, CHỈ 1 đoạn văn duy nhất, 20-30 từ (giới thiệu cực ngắn)
      - Trường \"list_items\": DÀI VÀ CHI TIẾT, BẮT BUỘC 4 items, mỗi item 60-70 từ (nội dung chính)
      - TỔNG: TỐI THIỂU 280 TỪ, TỐI ĐA 300 TỪ
      - **QUY TẮC VÀ GIỚI HẠN NGHIÊM NGẶT:**
        * paragraphs: CHỈ 1 đoạn, 20-30 từ (KHÔNG ĐƯỢC nhiều hơn 1 đoạn, KHÔNG ĐƯỢC dài quá 30 từ)
        * list_items: 4 items x 60-70 từ = 240-280 từ
        * Tổng = 20-30 + 240-280 = 260-310 từ (TỐI THIỂU 280, TỐI ĐA 300)
      - Ví dụ JSON ĐÚNG:
        {
          \\\"h2_title\\\": \\\"Tiêu đề H2\\\",
          \\\"paragraphs\\\": [\\\"Giới thiệu cực ngắn 25 từ\\\"],
          \\\"list_items\\\": [\\\"Item 1: 65 từ rất chi tiết\\\", \\\"Item 2: 68 từ rất chi tiết\\\", \\\"Item 3: 62 từ rất chi tiết\\\", \\\"Item 4: 66 từ rất chi tiết\\\"],
          \\\"subsections\\\": []
        }
      - Tổng: 25 + (65+68+62+66) = 286 từ ✅ (đạt tối thiểu 280)
      - **CẢNH BÁO:** TUYỆT ĐỐI KHÔNG viết paragraphs dài 4 đoạn văn khi có liệt kê!
   
   **Với H2 CÓ H3 (MỖI H3 TỐI THIỂU 150 TỪ, TỐI ĐA 200 TỪ):**
   
   a) **Nếu ghi chú H3 KHÔNG yêu cầu \"viết dạng liệt kê\" hoặc \"liệt kê\" (MẶC ĐỊNH):**
      - Trường \"paragraphs\": mảng 2-3 đoạn văn, TỔNG 150-200 từ (TỐI THIỂU 150)
      - **TUYỆT ĐỐI KHÔNG có trường \"list_items\" - BỎ QUA list_items hoàn toàn**
      - Ví dụ JSON ĐÚNG:
        {
          \\\"h3_title\\\": \\\"Tiêu đề H3\\\",
          \\\"paragraphs\\\": [\\\"Đoạn 1: 85 từ\\\", \\\"Đoạn 2: 75 từ\\\"]
        }
      - Tổng: 160 từ (đạt tối thiểu 150 từ) ✅
      - **LƯU Ý: KHÔNG ĐƯỢC có trường list_items trong JSON**
   
   b) **CHỈ KHI ghi chú H3 RÕ RÀNG có từ \"viết dạng liệt kê\" hoặc \"liệt kê\":**
      - Trường \"paragraphs\": NGẮN GỌN, CHỈ 1 đoạn văn duy nhất, 20-30 từ (giới thiệu cực ngắn)
      - Trường \"list_items\": DÀI VÀ CHI TIẾT, BẮT BUỘC 4 items, mỗi item 35-45 từ (nội dung chính)
      - TỔNG: TỐI THIỂU 160 TỪ, TỐI ĐA 200 TỪ
      - **QUY TẮC VÀ GIỚI HẠN NGHIÊM NGẶT:**
        * paragraphs: CHỈ 1 đoạn, 20-30 từ (KHÔNG ĐƯỢC nhiều hơn 1 đoạn, KHÔNG ĐƯỢC dài quá 30 từ)
        * list_items: 4 items x 35-45 từ = 140-180 từ
        * Tổng = 20-30 + 140-180 = 160-210 từ (TỐI THIỂU 160, TỐI ĐA 200)
      - Ví dụ JSON ĐÚNG:
        {
          \\\"h3_title\\\": \\\"Tiêu đề H3\\\",
          \\\"paragraphs\\\": [\\\"Giới thiệu cực ngắn 25 từ\\\"],
          \\\"list_items\\\": [\\\"Item 1: 40 từ chi tiết\\\", \\\"Item 2: 42 từ chi tiết\\\", \\\"Item 3: 38 từ chi tiết\\\", \\\"Item 4: 40 từ chi tiết\\\"]
        }
      - Tổng: 25 + (40+42+38+40) = 185 từ ✅ (đạt tối thiểu 160 từ)
      - **CẢNH BÁO:** TUYỆT ĐỐI KHÔNG viết paragraphs dài 2-3 đoạn văn khi có liệt kê!

6. **YÊU CẦU VỀ TIÊU ĐỀ:**
   - Tiêu đề H2 và H3 tối đa 64 ký tự
   - Tiêu đề súc tích, rõ ràng

7. **TỔNG SỐ TỪ (QUAN TRỌNG - PHẢI ĐẠT):**
   - Toàn bài: PHẢI ĐẠT {$wordCount} từ (cho phép {$wordCount} +/- 30 từ, KHÔNG ĐƯỢC THIẾU QUÁ 50 TỪ)
   - Nếu yêu cầu {$wordCount} từ thì BẮT BUỘC phải có ít nhất " . ($wordCount - 50) . " từ
   - Đảm bảo đủ số từ bằng cách viết đầy đủ nội dung cho mỗi phần H2/H3
   - Phân bổ số từ đều đặn:
     + Mở bài: ~100 từ
     + Mỗi H2 không có H3: TỐI THIỂU 280 từ, TỐI ĐA 300 từ (paragraphs hoặc paragraphs + list_items tùy ghi chú)
     + Mỗi H3: TỐI THIỂU 160 từ, TỐI ĐA 200 từ (paragraphs hoặc paragraphs + list_items tùy ghi chú)
     + Kết luận: ~100 từ
   - **QUAN TRỌNG - NGƯỠNG TỐI THIỂU (BẮT BUỘC):**
     + H2 không có H3 PHẢI ≥280 từ (không được ít hơn)
     + H3 PHẢI ≥160 từ (không được ít hơn)
     + Nếu thiếu số từ, hãy viết list_items DÀI HƠN (60-70 từ/item cho H2, 35-45 từ/item cho H3)

**FORMAT ĐẦU RA JSON:**
Trả về bài viết theo định dạng JSON với cấu trúc sau:

{
  \"title\": \"Tiêu đề H1 của bài viết\",
  \"meta_description\": \"Mô tả meta cho SEO (150-160 ký tự)\",
  \"introduction\": \"Nội dung đoạn mở bài (khoảng 100 từ)\",
  \"sections\": [
    {
      \"h2_title\": \"Tiêu đề H2 thứ nhất\",
      \"paragraphs\": [\"Đoạn văn 1\", \"Đoạn văn 2\", \"Đoạn văn 3\"],
      \"list_items\": [\"Item 1\", \"Item 2\"] (CHỈ có nếu ghi chú yêu cầu liệt kê),
      \"subsections\": [
        {
          \"h3_title\": \"Tiêu đề H3 (nếu có)\",
          \"paragraphs\": [\"Đoạn văn 1\", \"Đoạn văn 2\"],
          \"list_items\": [\"Item 1\", \"Item 2\"] (CHỈ có nếu ghi chú yêu cầu liệt kê)
        }
      ]
    }
  ],
  \"statistics\": {
    \"total_words\": {$wordCount},
    \"keyword_count\": {$keywordCount},
    \"h2_count\": " . count($h2h3Structure) . ",
    \"h3_count\": 0
  }
}

**LƯU Ý VỀ CẤU TRÚC JSON (QUAN TRỌNG):**
- TẤT CẢ H2 và H3 đều BẮT BUỘC có trường \"paragraphs\" (mảng các đoạn văn)
- Trường \"list_items\" CHỈ và CHỈ xuất hiện KHI ghi chú RÕ RÀNG yêu cầu \"viết dạng liệt kê\" hoặc \"liệt kê\"
- KHÔNG tự ý thêm \"list_items\" nếu không có yêu cầu trong ghi chú
- Nếu H2 không có H3 thì \"subsections\" là mảng rỗng []
- Đọc KỸ từng ghi chú của H2/H3 trước khi quyết định có thêm list_items hay không

**LƯU Ý QUAN TRỌNG (PHẢI TUÂN THỦ NGHIÊM NGẶT):**

**1. VỀ PARAGRAPHS (BẮT BUỘC - CỰC KỲ QUAN TRỌNG):**
- **TẤT CẢ H2 và H3 đều BẮT BUỘC phải có trường \"paragraphs\" (mảng các đoạn văn)**
- Mỗi đoạn văn tối đa 95 từ
- paragraphs chứa nội dung chính của phần đó

**2. VỀ LIST_ITEMS (CỰC KỲ QUAN TRỌNG - KIỂM TRA KỸ GHI CHÚ):**
- **NGUYÊN TẮC VÀNG: CHỈ thêm trường \"list_items\" KHI và CHỈ KHI ghi chú RÕ RÀNG có từ \"viết dạng liệt kê\" hoặc \"liệt kê\"**
- **TUYỆT ĐỐI KHÔNG tự ý thêm list_items nếu ghi chú không yêu cầu**
- **Nếu không có ghi chú về liệt kê → KHÔNG có list_items trong JSON → Chỉ dùng paragraphs**
- **Nếu có ghi chú yêu cầu liệt kê → CÓ list_items trong JSON → Dùng cả paragraphs và list_items**
- **KHI CÓ list_items - QUY TẮC NGHIÊM NGẶT (BẮT BUỘC):**
  * H2 không có H3: paragraphs CHỈ 1 đoạn 20-30 từ, list_items 4 items x 60-70 từ (TỔNG TỐI THIỂU 280 từ)
  * H3: paragraphs CHỈ 1 đoạn 20-30 từ, list_items 4 items x 35-45 từ (TỔNG TỐI THIỂU 160 từ)
  * **CẢNH BÁO:** Khi có \"liệt kê\", paragraphs PHẢI CỰC NGẮN (20-30 từ), CHỈ 1 đoạn duy nhất!
  * **MỤC ĐÍCH:** Khi có liệt kê, nội dung CHÍNH nằm trong list_items (rất dài), paragraphs chỉ giới thiệu (cực ngắn - 1 đoạn)
- **Ví dụ SAI H2:** Có \"liệt kê\" nhưng paragraphs có 90 từ → chỉ đạt 236 từ, THIẾU ❌
- **Ví dụ ĐÚNG H2:** Có ghi chú \\\"viết dạng liệt kê\\\" → paragraphs CHỈ 1 đoạn 25 từ + list_items 4 items x 65 từ = 285 từ (đạt tối thiểu 280) → ĐÚNG ✅
- **Ví dụ SAI H3:** Có \"liệt kê\" nhưng list_items chỉ 28 từ/item → chỉ đạt 124 từ, THIẾU ❌
- **Ví dụ ĐÚNG H3:** Có ghi chú \\\"viết dạng liệt kê\\\" → paragraphs CHỈ 1 đoạn 25 từ + list_items 4 items x 40 từ = 185 từ (đạt tối thiểu 160) → ĐÚNG ✅

**3. VỀ SỐ TỪ (GIỚI HẠN QUAN TRỌNG - PHẢI ĐẠT NGƯỠNG TỐI THIỂU):**
- Tổng số từ trong statistics phải đạt {$wordCount} từ (±30 từ). KHÔNG ĐƯỢC thiếu quá 50 từ
- **H2 KHÔNG có H3** (TỐI THIỂU 280 TỪ, TỐI ĐA 300 TỪ):
  * Không có ghi chú liệt kê: paragraphs 280-300 từ (3-4 đoạn), KHÔNG có list_items
  * Có ghi chú liệt kê: paragraphs CHỈ 1 đoạn 20-30 từ + list_items 4 items x 60-70 từ = TỐI THIỂU 280, TỐI ĐA 300 từ
- **H3** (TỐI THIỂU 160 TỪ, TỐI ĐA 200 TỪ):
  * Không có ghi chú liệt kê: paragraphs 160-200 từ (2-3 đoạn), KHÔNG có list_items
  * Có ghi chú liệt kê: paragraphs CHỈ 1 đoạn 20-30 từ + list_items 4 items x 35-45 từ = TỐI THIỂU 160, TỐI ĐA 200 từ
- **CẢNH BÁO NGHIÊM NGẶT:** 
  * Kiểm tra tổng số từ trước khi output
  * H2 không có H3 PHẢI ĐẠT TỐI THIỂU 280 từ (không được ít hơn)
  * H3 PHẢI ĐẠT TỐI THIỂU 160 từ (không được ít hơn)
  * KHÔNG được vượt quá giới hạn TỐI ĐA (H2: 300, H3: 200)

**4. VỀ CẤU TRÚC (CỰC KỲ QUAN TRỌNG):**
- **TUÂN THỦ NGHIÊM NGẶT**: Mỗi H2 và H3 đã được chỉ định PHẢI xuất hiện CHÍNH XÁC trong JSON
- **KHÔNG TỰ Ý THAY ĐỔI**: Nếu cấu trúc có H3, PHẢI tạo subsections với H3, KHÔNG được biến H3 thành list_items
- **ĐẾM KỸ**: Số lượng H2 và H3 trong output PHẢI BẰNG số lượng đã chỉ định
- Đảm bảo JSON hợp lệ, không có trailing comma
- Nội dung phải chuyên nghiệp, giàu thông tin và tuân thủ tất cả yêu cầu SEO trên

**5. QUY TRÌNH KIỂM TRA GHI CHÚ (BẮT BUỘC PHẢI LÀM - ĐÚNG THỨ TỰ):**
- Với MỖI H2: Đọc ghi chú → Có chữ \"liệt kê\" KHÔNG? 
  * KHÔNG → paragraphs DÀI (3-4 đoạn, tổng 280-300 từ), BỎ QUA list_items
  * CÓ → paragraphs CỰC NGẮN (CHỈ 1 đoạn 20-30 từ) + list_items RẤT DÀI (4 items x 60-70 từ) = TỐI THIỂU 280, TỐI ĐA 300 từ
- Với MỖI H3: Đọc ghi chú → Có chữ \"liệt kê\" KHÔNG?
  * KHÔNG → paragraphs DÀI (2-3 đoạn, tổng 160-200 từ), BỎ QUA list_items (TỐI THIỂU 160 từ)
  * CÓ → paragraphs CỰC NGẮN (CHỈ 1 đoạn 20-30 từ) + list_items DÀI (4 items x 35-45 từ) = TỐI THIỂU 160, TỐI ĐA 200 từ
  
**NGUYÊN TẮC QUAN TRỌNG (PHẢI NHỚ):**
- Khi KHÔNG có \"liệt kê\" → Nội dung chính ở paragraphs (DÀI, nhiều đoạn), KHÔNG có list_items
- Khi CÓ \"liệt kê\" → paragraphs CHỈ 1 đoạn CỰC NGẮN 20-30 từ (giới thiệu), list_items RẤT DÀI (nội dung chính)
- **LƯU Ý VỀ SỐ ĐOẠN VĂN:** Khi có \"liệt kê\", paragraphs CHỈ được có 1 đoạn văn duy nhất, tối đa 30 từ!
- **LƯU Ý VỀ NGƯỠNG TỐI THIỂU:** 
  * H2 không có H3 PHẢI ≥280 từ
  * H3 PHẢI ≥160 từ (dù có hay không có \"liệt kê\")

**VÍ DỤ MINH HỌA CẤU TRÚC ĐÚNG:**
Nếu cấu trúc input là:
- H2: \"Dự báo thời tiết\" có 2 H3: \"Mưa giảm\", \"Nhiệt độ\"
Thì JSON output PHẢI là:
{
  \\\"h2_title\\\": \\\"Dự báo thời tiết\\\",
  \\\"paragraphs\\\": [...],
  \\\"subsections\\\": [
    {\\\"h3_title\\\": \\\"Mưa giảm\\\", \\\"paragraphs\\\": [...]},
    {\\\"h3_title\\\": \\\"Nhiệt độ\\\", \\\"paragraphs\\\": [...]}
  ]
}
KHÔNG ĐƯỢC biến \"Nhiệt độ\" thành list_items của H2!";
    }
    
    /**
     * Render article JSON to HTML
     * 
     * @param array $article
     * @return string
     */
    private function renderArticleToHtml($article)
    {
        $html = '';

        if (isset($article['title'])) {
            $html .= "<h1>{$article['title']}</h1>\n";
        }

        if (isset($article['introduction'])) {
            $html .= "<p>{$article['introduction']}</p>\n";
        }

        if (isset($article['sections']) && is_array($article['sections'])) {
            foreach ($article['sections'] as $section) {
                if (isset($section['h2_title'])) {
                    $html .= "<h2>{$section['h2_title']}</h2>\n";
                }

                // Handle paragraphs for H2 (new structure)
                if (isset($section['paragraphs']) && is_array($section['paragraphs'])) {
                    foreach ($section['paragraphs'] as $paragraph) {
                        $html .= "<p>{$paragraph}</p>\n";
                    }
                }

                // Handle content for H2 (old structure - for backward compatibility)
                if (isset($section['content']) && !isset($section['paragraphs'])) {
                    $html .= "<p>{$section['content']}</p>\n";
                }

                if (isset($section['subsections']) && is_array($section['subsections'])) {
                    foreach ($section['subsections'] as $subsection) {
                        if (isset($subsection['h3_title'])) {
                            $html .= "<h3>{$subsection['h3_title']}</h3>\n";
                        }

                        if (isset($subsection['paragraphs']) && is_array($subsection['paragraphs'])) {
                            foreach ($subsection['paragraphs'] as $paragraph) {
                                $html .= "<p>{$paragraph}</p>\n";
                            }
                        }

                        if (isset($subsection['list_items']) && is_array($subsection['list_items'])) {
                            $html .= "<ul>\n";
                            foreach ($subsection['list_items'] as $item) {
                                $html .= "  <li>{$item}</li>\n";
                            }
                            $html .= "</ul>\n";
                        }
                    }
                }

                if (isset($section['list_items']) && is_array($section['list_items'])) {
                    $html .= "<ul>\n";
                    foreach ($section['list_items'] as $item) {
                        $html .= "  <li>{$item}</li>\n";
                    }
                    $html .= "</ul>\n";
                }
            }
        }

        return $html;
    }
    
    /**
     * Generate Word file from HTML content
     * 
     * @param string $htmlContent
     * @param int $articleId
     * @return string File path
     */
    private function generateWordFile($htmlContent, $articleId)
    {
        try {
            // Ensure directory exists
            $directory = storage_path('app/seo');
            if (!file_exists($directory)) {
                mkdir($directory, 0775, true);
            }
            
            // Create new PHPWord object
            $phpWord = new PhpWord();
            
            // Set default font
            $phpWord->setDefaultFontName('Times New Roman');
            $phpWord->setDefaultFontSize(13);
            
            // Add section
            $section = $phpWord->addSection();
            
            // Parse HTML content manually to apply proper styling
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $htmlContent);
            $body = $dom->getElementsByTagName('body')->item(0);
            
            if ($body) {
                $this->parseHtmlNode($section, $body);
            }
            
            // Define file path
            $fileName = "seo_article_{$articleId}.docx";
            $filePath = "seo/{$fileName}";
            $fullPath = storage_path("app/{$filePath}");
            
            // Remove old file if exists
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
            
            // Save file
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($fullPath);
            
            // Verify file was created
            if (!file_exists($fullPath)) {
                throw new \Exception('File was not created successfully');
            }
            
            return $filePath;
            
        } catch (\Exception $e) {
            \Log::error('Error generating Word file: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return null;
        }
    }
    
    /**
     * Parse HTML node and add to Word section with proper styling
     * 
     * @param mixed $section
     * @param \DOMNode $node
     * @return void
     */
    private function parseHtmlNode($section, $node)
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $tagName = strtolower($child->nodeName);
                $textContent = trim($child->textContent);
                
                if (empty($textContent)) {
                    continue;
                }
                
                switch ($tagName) {
                    case 'h1':
                        $section->addText(
                            $textContent,
                            [
                                'name' => 'Times New Roman',
                                'size' => 22,
                                'bold' => true
                            ],
                            [
                                'spaceAfter' => 240,
                                'spaceBefore' => 240
                            ]
                        );
                        break;
                        
                    case 'h2':
                        $section->addText(
                            $textContent,
                            [
                                'name' => 'Times New Roman',
                                'size' => 16,
                                'bold' => true
                            ],
                            [
                                'spaceAfter' => 200,
                                'spaceBefore' => 200
                            ]
                        );
                        break;
                        
                    case 'h3':
                        $section->addText(
                            $textContent,
                            [
                                'name' => 'Times New Roman',
                                'size' => 15,
                                'bold' => true
                            ],
                            [
                                'spaceAfter' => 160,
                                'spaceBefore' => 160
                            ]
                        );
                        break;
                        
                    case 'p':
                        $section->addText(
                            $textContent,
                            [
                                'name' => 'Times New Roman',
                                'size' => 13
                            ],
                            [
                                'spaceAfter' => 120,
                                'lineHeight' => 1.15,
                                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH
                            ]
                        );
                        break;
                        
                    case 'ul':
                        // Process list
                        $listItems = $child->getElementsByTagName('li');
                        foreach ($listItems as $li) {
                            $section->addListItem(
                                trim($li->textContent),
                                0,
                                [
                                    'name' => 'Times New Roman',
                                    'size' => 13
                                ],
                                [],
                                [
                                    'spaceAfter' => 80
                                ]
                            );
                        }
                        break;
                        
                    default:
                        // For other elements, try to parse children
                        if ($child->hasChildNodes()) {
                            $this->parseHtmlNode($section, $child);
                        }
                        break;
                }
            }
        }
    }
    
    /**
     * Download Word file
     * 
     * @param int $id
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function downloadWordFile($id)
    {
        $article = SeoArticle::findOrFail($id);
        
        if (!$article->file_path || !Storage::exists($article->file_path)) {
            abort(404, 'File không tồn tại');
        }
        
        $fileName = "seo_article_{$article->id}.docx";
        return Storage::download($article->file_path, $fileName);
    }
}

