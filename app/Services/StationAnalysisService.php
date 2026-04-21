<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;
use Gemini\Data\Blob;
use Gemini\Data\GenerationConfig;
use Gemini\Enums\MimeType;
use Gemini\Enums\ResponseMimeType;
use Illuminate\Support\Facades\Log;

class StationAnalysisService
{
    /**
     * Phân tích nhiều ảnh trạm bằng quy trình 3 bước: Phân loại -> Trích xuất -> Hợp nhất
     *
     * @param \Illuminate\Http\UploadedFile[] $imageFiles Danh sách file ảnh đã upload
     * @param string $stationCode Mã trạm
     * @return array Kết quả phân tích từ Gemini
     */
    public function analyzeMultipleImages(array $imageFiles, string $stationCode): array
    {
        try {
            $finalData = [];
            $allRawResponses = [];

            Log::info("Starting 3-step analysis process", [
                'station_code' => $stationCode,
                'image_count' => count($imageFiles),
            ]);

            // BƯỚC 1: Phân loại ảnh
            $imageClassifications = [];
            foreach ($imageFiles as $index => $imageFile) {
                $type = $this->classifyImage($imageFile);
                $imageClassifications[$index] = [
                    'file' => $imageFile,
                    'type' => $type,
                ];
                Log::info("Image classified", [
                    'index' => $index,
                    'file_name' => $imageFile->getClientOriginalName(),
                    'type' => $type,
                ]);
            }

            // BƯỚC 2: Trích xuất dữ liệu từng ảnh dựa trên loại
            foreach ($imageClassifications as $index => $classification) {
                $imageFile = $classification['file'];
                $type = $classification['type'];
                try {
                    switch ($type) {
                        case 'BAN_VE':
                            $result = $this->extractBanVe($imageFile, $stationCode);
                            if ($result['success'] && !empty($result['data'])) {
                                $finalData = array_merge($finalData, $result['data']);
                                $allRawResponses[] = [
                                    'type' => 'BAN_VE',
                                    'response' => $result['raw_response'],
                                ];
                            }
                            break;

                        case 'BANG_THONG_TIN':
                            $result = $this->extractAntennaHeight($imageFile, $stationCode);
                            if ($result['success'] && isset($result['data']['antenna_column_height'])) {
                                $finalData['antenna_column_height'] = $result['data']['antenna_column_height'];
                                $allRawResponses[] = [
                                    'type' => 'BANG_THONG_TIN',
                                    'response' => $result['raw_response'],
                                ];
                            }
                            break;

                        case 'GOOGLE_MAPS':
                        case 'MAPS': // Tương thích với response từ classifyImage
                            $result = $this->extractCoordinates($imageFile, $stationCode);
                            if ($result['success'] && isset($result['data']['coordinates'])) {
                                $finalData['coordinates'] = $result['data']['coordinates'];
                                $allRawResponses[] = [
                                    'type' => 'GOOGLE_MAPS',
                                    'response' => $result['raw_response'],
                                ];
                            }
                            break;

                        default:
                            Log::warning("Unknown image type", [
                                'type' => $type,
                                'file_name' => $imageFile->getClientOriginalName(),
                            ]);
                            break;
                    }
                } catch (\Exception $e) {
                    Log::error("Error extracting data from image", [
                        'type' => $type,
                        'file_name' => $imageFile->getClientOriginalName(),
                        'error' => $e->getMessage(),
                    ]);
                    // Tiếp tục xử lý ảnh khác
                }
            }

            // BƯỚC 3: Chuẩn hóa và hợp nhất dữ liệu
            if (isset($finalData['coordinates']) && $finalData['coordinates'] !== null) {
                $finalData['coordinates'] = $this->normalizeCoordinates($finalData['coordinates']);
            }

            // Chuẩn hóa các trường số: convert string sang number và xử lý null
            $integerFields = ['observation_direction'];
            $decimalFields = [
                'building_height',
                'building_width',
                'building_depth',
                'column_distance_from_left',
                'column_distance_from_bottom',
                'ctcn_height_within_100m',
                'ctcn_angle_from_column_base',
                'distance_from_column_to_ctcn',
                'antenna_column_height',
            ];

            // Xử lý integer fields
            foreach ($integerFields as $field) {
                if (isset($finalData[$field])) {
                    $value = $finalData[$field];
                    
                    if ($value === null || $value === '' || $value === 'null') {
                        $finalData[$field] = null;
                    } elseif (is_string($value) && is_numeric($value)) {
                        $finalData[$field] = (int) $value;
                    } elseif (is_numeric($value)) {
                        $finalData[$field] = (int) $value;
                    } else {
                        Log::warning("StationAnalysisService - Invalid integer value for field", [
                            'field' => $field,
                            'value' => $value,
                            'type' => gettype($value),
                        ]);
                        $finalData[$field] = null;
                    }
                }
            }

            // Xử lý decimal fields
            foreach ($decimalFields as $field) {
                if (isset($finalData[$field])) {
                    $value = $finalData[$field];
                    
                    if ($value === null || $value === '' || $value === 'null') {
                        $finalData[$field] = null;
                    } elseif (is_string($value) && is_numeric($value)) {
                        $finalData[$field] = (float) $value;
                    } elseif (is_numeric($value)) {
                        $finalData[$field] = (float) $value;
                    } else {
                        Log::warning("StationAnalysisService - Invalid decimal value for field", [
                            'field' => $field,
                            'value' => $value,
                            'type' => gettype($value),
                        ]);
                        $finalData[$field] = null;
                    }
                }
            }

            // Đảm bảo tất cả các trường đều có (null nếu không có)
            $defaultFields = [
                'coordinates' => null,
                'observation_direction' => null,
                'building_height' => null,
                'building_width' => null,
                'building_depth' => null,
                'column_distance_from_left' => null,
                'column_distance_from_bottom' => null,
                'ctcn_height_within_100m' => null,
                'ctcn_angle_from_column_base' => null,
                'distance_from_column_to_ctcn' => null,
                'antenna_column_height' => null,
            ];

            $finalData = array_merge($defaultFields, $finalData);

            Log::info("3-step analysis completed", [
                'station_code' => $stationCode,
                'extracted_fields' => array_keys(array_filter($finalData, fn($v) => $v !== null)),
            ]);

            return [
                'success' => true,
                'data' => $finalData,
                'raw_response' => json_encode($allRawResponses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            ];

        } catch (\Exception $e) {
            Log::error('StationAnalysisService::analyzeMultipleImages - Error: ' . $e->getMessage(), [
                'station_code' => $stationCode,
                'image_count' => count($imageFiles),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'raw_response' => null,
            ];
        }
    }
    /**
     * Phân tích một ảnh trạm bằng Gemini API
     * 
     * @param \Illuminate\Http\UploadedFile $imageFile File ảnh đã upload
     * @param string $stationCode Mã trạm
     * @return array Kết quả phân tích từ Gemini
     */
    /**
     * Phân tích một ảnh trạm – hiện tại wrap sang phân tích nhiều ảnh (1 phần tử)
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @param string $stationCode
     * @return array
     */
    public function analyzeSingleImage($imageFile, string $stationCode): array
    {
        // Tái sử dụng logic phân tích nhiều ảnh, nhưng chỉ truyền 1 ảnh
        return $this->analyzeMultipleImages([$imageFile], $stationCode);
    }

    /**
     * Merge kết quả từ nhiều ảnh (ưu tiên giá trị không null từ tất cả ảnh)
     * 
     * @param array $results Mảng các kết quả từ analyzeSingleImage
     * @return array Kết quả đã merge
     */
    public function mergeResults(array $results): array
    {
        $merged = [
            'coordinates' => null,
            'building_height' => null,
            'building_width' => null,
            'building_depth' => null,
            'column_distance_from_left' => null,
            'column_distance_from_bottom' => null,
            'antenna_column_height' => null,
            'ctcn_height_within_100m' => null,
            'ctcn_angle_from_column_base' => null,
            'distance_from_column_to_ctcn' => null,
            'observation_direction' => null,
        ];

        $rawResponses = [];

        // Thu thập tất cả giá trị từ tất cả ảnh thành công
        foreach ($results as $result) {
            if (!$result['success'] || !$result['data']) {
                continue;
            }

            $data = $result['data'];
            $rawResponses[] = $result['raw_response'];

            // Merge: lấy giá trị không null từ bất kỳ ảnh nào
            // Nếu đã có giá trị thì giữ nguyên, nếu chưa có thì lấy từ ảnh hiện tại
            foreach ($merged as $key => $value) {
                if (isset($data[$key]) && $data[$key] !== null) {
                    // Nếu chưa có giá trị thì lấy, nếu đã có thì giữ nguyên (ưu tiên giá trị đầu tiên)
                    if ($merged[$key] === null) {
                        $merged[$key] = $data[$key];
                    }
                }
            }
        }

        // Log để debug
        Log::info('StationAnalysisService::mergeResults', [
            'total_results' => count($results),
            'successful_results' => count($rawResponses),
            'merged_data' => $merged,
        ]);

        return [
            'success' => true,
            'data' => $merged,
            'raw_response' => json_encode($rawResponses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * BƯỚC 1: Phân loại ảnh - xác định loại ảnh (BAN_VE, BANG_THONG_TIN, GOOGLE_MAPS)
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @return string Loại ảnh: BAN_VE, BANG_THONG_TIN, GOOGLE_MAPS
     */
    private function classifyImage($imageFile): string
    {
        try {
            $prompt = <<<PROMPT
Phân tích ảnh và trả về duy nhất 1 từ thuộc nhóm sau:

BAN_VE (Nếu là sơ đồ bản vẽ có bảng 9 dòng)

BANG_THONG_TIN (Nếu là bảng danh sách thiết bị công nghệ)

MAPS (Nếu là ảnh chụp màn hình bản đồ có tọa độ)

Chỉ trả về text, không giải thích.
PROMPT;

            $mimeType = $imageFile->getMimeType();
            $geminiMimeType = $this->mapMimeTypeToGemini($mimeType);

            $content = [
                $prompt,
                new Blob(
                    mimeType: $geminiMimeType,
                    data: base64_encode(file_get_contents($imageFile->getRealPath()))
                ),
            ];

            $config = new GenerationConfig(
                temperature: 0,
            );

            $result = Gemini::generativeModel(model: 'gemini-2.0-flash')
                ->withGenerationConfig($config)
                ->generateContent($content);

            $responseText = trim($result->text());
            
            // Xử lý response text (có thể là "BAN_VE", "BANG_THONG_TIN", hoặc "MAPS")
            $responseText = strtoupper($responseText);
            
            // Map MAPS thành GOOGLE_MAPS để tương thích với code hiện tại
            if ($responseText === 'MAPS') {
                $responseText = 'GOOGLE_MAPS';
            }
            
            // Validate response
            $validTypes = ['BAN_VE', 'BANG_THONG_TIN', 'GOOGLE_MAPS'];
            if (!in_array($responseText, $validTypes)) {
                Log::warning('StationAnalysisService::classifyImage - Invalid response', [
                    'response' => $responseText,
                ]);
                // Default fallback
                return 'BAN_VE';
            }

            return $responseText;

        } catch (\Exception $e) {
            Log::error('StationAnalysisService::classifyImage - Error: ' . $e->getMessage());
            // Default fallback
            return 'BAN_VE';
        }
    }

    /**
     * BƯỚC 2a: Trích xuất dữ liệu từ ảnh BẢN VẼ TRẠM
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @param string $stationCode
     * @return array
     */
    private function extractBanVe($imageFile, string $stationCode): array
    {
        try {
            $prompt = <<<PROMPT
Nhiệm vụ: OCR trích xuất dữ liệu kỹ thuật từ bảng 9 hàng trong ảnh "BẢN VẼ TRẠM".

QUY TẮC ĐỐI CHIẾU HÀNG NGANG (BẮT BUỘC):
1. Bạn phải xác định trục ngang (y-axis) của từng dòng kẻ trong bảng. Chỉ trích xuất giá trị viết tay nếu nó nằm chính xác trên cùng một đường thẳng ngang với nhãn văn bản ở cột trái.
2. XỬ LÝ Ô TRỐNG: Tại dòng "Chiều cao nhà đặt cột", nếu ô bên phải hoàn toàn không có vết mực viết tay, bạn PHẢI trả về null. Tuyệt đối không được "mượn" số 4 ở dòng "Chiều rộng" bên dưới.
3. XỬ LÝ KÝ HIỆU SỐ: 
   - Đối với các ô có ký hiệu độ (°) hoặc đơn vị mét (m), tầng (t): CHỈ trích xuất phần giá trị số (ví dụ: "330°" lấy "330", "9m" lấy "9").
   - Nếu ô có vết mực nhưng khó đọc, hãy phân tích hình khối để đưa ra con số chính xác nhất, không trả về null trừ khi ô đó thực sự trắng.

Yêu cầu khớp nhãn tiếng Việt vào JSON theo đúng các cặp sau:
- "Hướng quan sát (Độ)" -> observation_direction (Lấy số ở hàng đầu tiên)
- "Chiều cao nhà đặt cột (Nếu cột đặt trên nóc nhà)" -> building_height (Nếu trống trả về null)
- "Chiều rộng nhà trạm (hoặc nhà đặt cột) (mét)" -> building_width
- "Chiều sâu nhà trạm (hoặc nhà đặt cột) (mét)" -> building_depth
- "Cột cách mép trái nhà trạm (hoặc nhà đặt cột) (mét)" -> column_distance_from_left
- "Cột cách mép dưới nhà trạm (hoặc nhà đặt cột) (mét)" -> column_distance_from_bottom
- "Độ cao CTCN có người ở trong bán kính 100m..." -> ctcn_height_within_100m
- "Góc của CTCN tính từ chân cột anten (độ)" -> ctcn_angle_from_column_base
- "Khoảng cách từ chân cột anten đến CTCN (mét)" -> distance_from_column_to_ctcn

LƯU Ý: Chỉ trả về mã JSON duy nhất, không giải thích thêm.
PROMPT;

            $mimeType = $imageFile->getMimeType();
            $geminiMimeType = $this->mapMimeTypeToGemini($mimeType);

            $content = [
                $prompt,
                new Blob(
                    mimeType: $geminiMimeType,
                    data: base64_encode(file_get_contents($imageFile->getRealPath()))
                ),
            ];

            $config = new GenerationConfig(
                responseMimeType: ResponseMimeType::APPLICATION_JSON,
                temperature: 0,
                topP: 0.1,
            );

            $result = Gemini::generativeModel(model: 'gemini-2.0-flash')
                ->withGenerationConfig($config)
                ->generateContent($content);

            $responseText = $result->text();
            $data = json_decode($responseText, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Lỗi parse JSON từ Gemini: ' . json_last_error_msg());
            }

            // Xử lý trường hợp Gemini trả về array [{...}] thay vì object {...}
            if (is_array($data) && isset($data[0]) && is_array($data[0]) && !isset($data['observation_direction'])) {
                // Nếu là indexed array, lấy phần tử đầu tiên
                $data = $data[0];
            }

            // Đảm bảo $data là associative array (object), không phải indexed array
            if (!is_array($data) || (is_array($data) && array_keys($data) === range(0, count($data) - 1))) {
                // Nếu vẫn là indexed array hoặc không phải array, log warning
                Log::warning('StationAnalysisService::extractBanVe - Unexpected data format', [
                    'data' => $data,
                    'raw_response' => $responseText,
                ]);
                $data = [];
            }

            return [
                'success' => true,
                'data' => $data,
                'raw_response' => $responseText,
            ];

        } catch (\Exception $e) {
            Log::error('StationAnalysisService::extractBanVe - Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => [],
                'raw_response' => null,
            ];
        }
    }

    /**
     * BƯỚC 2b: Trích xuất độ cao cột anten từ ảnh BẢNG THÔNG TIN TRẠM
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @param string $stationCode
     * @return array
     */
    private function extractAntennaHeight($imageFile, string $stationCode): array
    {
        try {
            $prompt = <<<PROMPT
Mục tiêu: Lấy đúng số 42 mà không bị lẫn với các số đo feeder/jumper.

Nhiệm vụ: Tìm nhãn "Độ cao cột anten (m):" ở góc dưới bên trái của bảng.

- Trích xuất con số viết tay nằm NGAY CẠNH nhãn đó.

Trả về JSON: {"antenna_column_height": number}
PROMPT;

            $mimeType = $imageFile->getMimeType();
            $geminiMimeType = $this->mapMimeTypeToGemini($mimeType);

            $content = [
                $prompt,
                new Blob(
                    mimeType: $geminiMimeType,
                    data: base64_encode(file_get_contents($imageFile->getRealPath()))
                ),
            ];

            $config = new GenerationConfig(
                responseMimeType: ResponseMimeType::APPLICATION_JSON,
                temperature: 0,
            );

            $result = Gemini::generativeModel(model: 'gemini-2.0-flash')
                ->withGenerationConfig($config)
                ->generateContent($content);

            $responseText = $result->text();
            $data = json_decode($responseText, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Lỗi parse JSON từ Gemini: ' . json_last_error_msg());
            }

            return [
                'success' => true,
                'data' => $data,
                'raw_response' => $responseText,
            ];

        } catch (\Exception $e) {
            Log::error('StationAnalysisService::extractAntennaHeight - Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => ['antenna_column_height' => null],
                'raw_response' => null,
            ];
        }
    }

    /**
     * BƯỚC 2c: Trích xuất tọa độ từ ảnh Google Maps
     *
     * @param \Illuminate\Http\UploadedFile $imageFile
     * @param string $stationCode
     * @return array
     */
    private function extractCoordinates($imageFile, string $stationCode): array
    {
        try {
            $prompt = <<<PROMPT
Mục tiêu: Lấy tọa độ sạch.

Nhiệm vụ: Tìm dãy số tọa độ nằm trong ngoặc đơn (lat, lng) ở phần dưới cùng của ảnh.

Trả về JSON: {"coordinates": "lat, lng"}
PROMPT;

            $mimeType = $imageFile->getMimeType();
            $geminiMimeType = $this->mapMimeTypeToGemini($mimeType);

            $content = [
                $prompt,
                new Blob(
                    mimeType: $geminiMimeType,
                    data: base64_encode(file_get_contents($imageFile->getRealPath()))
                ),
            ];

            $config = new GenerationConfig(
                responseMimeType: ResponseMimeType::APPLICATION_JSON,
                temperature: 0,
            );

            $result = Gemini::generativeModel(model: 'gemini-2.0-flash')
                ->withGenerationConfig($config)
                ->generateContent($content);

            $responseText = $result->text();
            $data = json_decode($responseText, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Lỗi parse JSON từ Gemini: ' . json_last_error_msg());
            }

            return [
                'success' => true,
                'data' => $data,
                'raw_response' => $responseText,
            ];

        } catch (\Exception $e) {
            Log::error('StationAnalysisService::extractCoordinates - Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => ['coordinates' => null],
                'raw_response' => null,
            ];
        }
    }

    /**
     * Chuẩn hóa format tọa độ
     * 
     * @param string $coordinates Tọa độ có thể có format sai (có khoảng trắng, dấu gạch ngang, etc.)
     * @return string|null Tọa độ đã được chuẩn hóa hoặc null nếu không hợp lệ
     */
    private function normalizeCoordinates(string $coordinates): ?string
    {
        if (empty($coordinates)) {
            return null;
        }

        // Loại bỏ tất cả khoảng trắng
        $cleaned = preg_replace('/\s+/', '', $coordinates);
        
        // Thay thế dấu gạch ngang bằng dấu chấm (nếu có)
        $cleaned = str_replace('-', '.', $cleaned);
        
        // Loại bỏ các ký tự đặc biệt không cần thiết (giữ lại số, dấu chấm, dấu phẩy, dấu trừ ở đầu)
        $cleaned = preg_replace('/[^0-9.,\-]/', '', $cleaned);
        
        // Tách lat và lng
        $parts = explode(',', $cleaned);
        
        if (count($parts) !== 2) {
            // Thử tách bằng dấu cách nếu không có dấu phẩy
            $parts = preg_split('/[\s,]+/', $cleaned, 2);
        }
        
        if (count($parts) !== 2) {
            Log::warning('StationAnalysisService::normalizeCoordinates - Invalid format', [
                'original' => $coordinates,
                'cleaned' => $cleaned,
            ]);
            return null;
        }
        
        $lat = trim($parts[0]);
        $lng = trim($parts[1]);
        
        // Validate lat và lng là số hợp lệ
        if (!is_numeric($lat) || !is_numeric($lng)) {
            Log::warning('StationAnalysisService::normalizeCoordinates - Non-numeric values', [
                'original' => $coordinates,
                'lat' => $lat,
                'lng' => $lng,
            ]);
            return null;
        }
        
        // Format: lat, lng (có dấu cách sau dấu phẩy) - format chuẩn của Google GPS
        // Ví dụ: "20.186011, 106.059070"
        return $lat . ', ' . $lng;
    }

    /**
     * Map MIME type sang Gemini MimeType enum
     */
    private function mapMimeTypeToGemini(string $mimeType): MimeType
    {
        return match ($mimeType) {
            'image/jpeg', 'image/jpg' => MimeType::IMAGE_JPEG,
            'image/png' => MimeType::IMAGE_PNG,
            'image/webp' => MimeType::IMAGE_WEBP,
            default => MimeType::IMAGE_JPEG, // Default fallback
        };
    }
}

