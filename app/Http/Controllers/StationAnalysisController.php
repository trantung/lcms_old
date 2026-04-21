<?php

namespace App\Http\Controllers;

use App\Models\StationAnalysis;
use App\Models\StationGroup;
use App\Services\StationAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class StationAnalysisController extends BaseApiController
{
    public function __construct(
        private readonly StationAnalysisService $stationAnalysisService = new StationAnalysisService(),
    ) {}

    /**
     * GET /station-analysis
     * 
     * Hiển thị danh sách phân tích (Web interface)
     */
    public function indexView(Request $request)
    {
        $query = StationAnalysis::query();

        // Filter theo station_code nếu có
        if ($request->has('station_code') && $request->input('station_code')) {
            $query->where('station_code', 'like', '%' . $request->input('station_code') . '%');
        }

        // Filter theo status nếu có
        if ($request->has('status') && $request->input('status')) {
            $query->where('status', $request->input('status'));
        }

        // Pagination
        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $analyses = $query->orderByDesc('id')->paginate($perPage);

        // Thống kê
        $completedCount = StationAnalysis::where('status', 'completed')->count();
        $processingCount = StationAnalysis::where('status', 'processing')->count();
        $failedCount = StationAnalysis::where('status', 'failed')->count();

        return view('station-analysis.index', compact('analyses', 'completedCount', 'processingCount', 'failedCount'));
    }

    /**
     * GET /station-analysis/create
     * 
     * Hiển thị form upload ảnh
     */
    public function createView()
    {
        // Lấy danh sách nhóm trạm để gán khi tạo mới
        $groups = StationGroup::orderBy('name')->get();

        return view('station-analysis.create', compact('groups'));
    }

    /**
     * POST /station-analysis
     * 
     * Xử lý form upload ảnh (Web interface)
     */
    public function storeWeb(Request $request)
    {
        // Validate input - chỉ lấy images từ files, không từ query string
        $request->validate([
            'station_code' => 'required|string|max:255',
            'group_ids' => 'nullable|array',
            'group_ids.*' => 'integer|exists:station_groups,id',
        ]);

        // Kiểm tra files riêng (chỉ lấy từ files, bỏ qua query string)
        if (!$request->hasFile('images')) {
            return redirect()->route('station-analysis.create')
                ->with('error', 'Vui lòng upload ít nhất một ảnh')
                ->withInput();
        }

        $imageFiles = $request->file('images');
        
        // Đảm bảo images là array
        if (!is_array($imageFiles)) {
            $imageFiles = [$imageFiles];
        }

        // Validate files - chỉ validate từ file uploads
        $validator = \Validator::make(['images' => $imageFiles], [
            'images' => 'required|array|min:1',
            'images.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        if ($validator->fails()) {
            return redirect()->route('station-analysis.create')
                ->withErrors($validator)
                ->withInput();
        }

        $stationCode = $request->input('station_code');
        $groupIds = $request->input('group_ids', []);

        try {
            // 1. Kiểm tra xem đã có record với mã trạm này chưa
            $stationAnalysis = StationAnalysis::where('station_code', $stationCode)->first();
            
            // 2. Lưu các ảnh vào storage trước
            $imagePaths = [];
            foreach ($imageFiles as $imageFile) {
                $path = $imageFile->store('station_analyses/images', 'public');
                $imagePaths[] = $path;
            }

            // 3. Nếu chưa có record thì tạo mới, nếu có thì update image_paths
            if (!$stationAnalysis) {
                $stationAnalysis = StationAnalysis::create([
                    'station_code' => $stationCode,
                    'image_paths' => $imagePaths,
                    'status' => 'processing',
                ]);
            } else {
                // Merge image_paths mới vào danh sách cũ
                $existingPaths = $stationAnalysis->image_paths ?? [];
                $mergedPaths = array_merge($existingPaths, $imagePaths);
                $stationAnalysis->update([
                    'image_paths' => $mergedPaths,
                    'status' => 'processing',
                ]);
            }

            // 4. Gọi Gemini API để phân tích TẤT CẢ ảnh trong một lần
            Log::info("Starting multiple-image analysis for {$stationCode} with " . count($imageFiles) . " images (Web)");

            $analysisResult = $this->stationAnalysisService->analyzeMultipleImages($imageFiles, $stationCode);

            Log::info("Multiple-image analysis result (Web)", [
                'success' => $analysisResult['success'] ?? null,
                'has_data' => !empty($analysisResult['data'] ?? []),
                'data_keys' => !empty($analysisResult['data'] ?? []) ? array_keys($analysisResult['data']) : [],
            ]);

            if (!$analysisResult['success'] || empty($analysisResult['data'])) {
                $stationAnalysis->update([
                    'status' => 'failed',
                    'error_message' => $analysisResult['error'] ?? 'Lỗi không xác định khi phân tích ảnh',
                    'gemini_response' => $analysisResult['raw_response'] ?? null,
                ]);

                return redirect()->route('station-analysis.create')
                    ->with('error', 'Lỗi khi phân tích ảnh: ' . ($analysisResult['error'] ?? 'Lỗi không xác định'))
                    ->withInput();
            }

            // 6. Lưu kết quả vào database - LUÔN dùng giá trị mới từ phân tích
            $mergedData = $analysisResult['data'] ?? [];
            
            // Luôn dùng giá trị mới từ phân tích, kể cả khi là null
            // (Vì null có thể có nghĩa là ô thực sự trống trong ảnh)
            $updateData = [
                'status' => 'completed',
                'gemini_response' => $analysisResult['raw_response'] ?? null,
            ];

            // Đảm bảo update tất cả các field từ merged data
            // LUÔN dùng giá trị mới, không giữ giá trị cũ
            foreach ($mergedData as $key => $value) {
                // Luôn set giá trị mới, kể cả khi là null
                $updateData[$key] = $value;
            }

            Log::info("Updating station analysis {$stationAnalysis->id} (Web)", [
                'update_data' => $updateData,
                'image_paths_count' => count($imagePaths),
            ]);

            $stationAnalysis->update($updateData);
            
            // Refresh model để lấy dữ liệu mới nhất từ database
            $stationAnalysis = $stationAnalysis->fresh();

            // 7. Gán nhóm trạm (nếu có chọn)
            if (is_array($groupIds)) {
                $stationAnalysis->groups()->sync($groupIds);
            }
            
            Log::info("Station analysis updated successfully (Web)", [
                'station_id' => $stationAnalysis->id,
                'final_data' => $stationAnalysis->toArray(),
            ]);

            // 5. Redirect đến trang chi tiết
            return redirect()->route('station-analysis.show', $stationAnalysis->id)
                ->with('success', 'Phân tích ảnh thành công!');

        } catch (\Exception $e) {
            Log::error('StationAnalysisController::store - Error: ' . $e->getMessage(), [
                'station_code' => $stationCode,
                'trace' => $e->getTraceAsString(),
            ]);

            // Nếu đã tạo record thì cập nhật status failed
            if (isset($stationAnalysis)) {
                $stationAnalysis->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return redirect()->route('station-analysis.create')
                ->with('error', 'Lỗi hệ thống: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * GET /station-analysis/{id}
     * 
     * Hiển thị chi tiết một phân tích (Web interface)
     */
    public function showView($id)
    {
        $analysis = StationAnalysis::find($id);

        if (!$analysis) {
            return redirect()->route('station-analysis.index')
                ->with('error', 'Không tìm thấy bản ghi phân tích');
        }

        return view('station-analysis.show', compact('analysis'));
    }

    /**
     * GET /station-analysis/{id}/edit
     *
     * Hiển thị form chỉnh sửa nhóm trạm cho một phân tích (Web interface)
     */
    public function editView($id)
    {
        $analysis = StationAnalysis::find($id);

        if (!$analysis) {
            return redirect()->route('station-analysis.index')
                ->with('error', 'Không tìm thấy bản ghi phân tích');
        }

        // Lấy danh sách nhóm trạm và nhóm hiện tại của trạm
        $groups = StationGroup::orderBy('name')->get();
        $selectedGroupIds = $analysis->groups()->pluck('station_groups.id')->toArray();

        return view('station-analysis.edit', compact('analysis', 'groups', 'selectedGroupIds'));
    }

    /**
     * PUT /station-analysis/{id}
     *
     * Cập nhật nhóm trạm cho một phân tích (Web interface)
     */
    public function updateWeb(Request $request, $id)
    {
        $analysis = StationAnalysis::find($id);

        if (!$analysis) {
            return redirect()->route('station-analysis.index')
                ->with('error', 'Không tìm thấy bản ghi phân tích');
        }

        $request->validate([
            'group_ids' => 'nullable|array',
            'group_ids.*' => 'integer|exists:station_groups,id',
        ]);

        $groupIds = $request->input('group_ids', []);

        try {
            if (is_array($groupIds)) {
                $analysis->groups()->sync($groupIds);
            }

            Log::info('StationAnalysisController::updateWeb - Updated groups for station analysis', [
                'station_analysis_id' => $analysis->id,
                'group_ids' => $groupIds,
            ]);

            return redirect()->route('station-analysis.show', $analysis->id)
                ->with('success', 'Cập nhật nhóm trạm thành công!');
        } catch (\Exception $e) {
            Log::error('StationAnalysisController::updateWeb - Error updating groups', [
                'station_analysis_id' => $analysis->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('station-analysis.edit', $analysis->id)
                ->with('error', 'Lỗi khi cập nhật nhóm trạm: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /station-analysis/{id}
     * 
     * Xóa một bản ghi phân tích (Web interface)
     */
    public function destroyWeb($id, Request $request)
    {
        // Kiểm tra nếu có ids trong request (xóa nhiều)
        if ($request->has('ids') && $request->input('ids')) {
            $ids = explode(',', $request->input('ids'));
            $deletedCount = 0;
            $errors = [];

            foreach ($ids as $analysisId) {
                $analysis = StationAnalysis::find(trim($analysisId));
                
                if (!$analysis) {
                    $errors[] = "Không tìm thấy phân tích #{$analysisId}";
                    continue;
                }

                try {
                    // Xóa file ảnh trên storage (nếu có)
                    if (is_array($analysis->image_paths) && !empty($analysis->image_paths)) {
                        foreach ($analysis->image_paths as $path) {
                            try {
                                Storage::disk('public')->delete($path);
                            } catch (\Throwable $e) {
                                Log::warning('StationAnalysisController::destroyWeb - Cannot delete image file', [
                                    'path' => $path,
                                    'error' => $e->getMessage(),
                                ]);
                            }
                        }
                    }

                    // Tách khỏi các nhóm
                    try {
                        $analysis->groups()->detach();
                    } catch (\Throwable $e) {
                        Log::warning('StationAnalysisController::destroyWeb - Cannot detach groups', [
                            'id' => $analysis->id,
                            'error' => $e->getMessage(),
                        ]);
                    }

                    $analysis->delete();
                    $deletedCount++;

                } catch (\Exception $e) {
                    $errors[] = "Lỗi khi xóa phân tích #{$analysisId}: " . $e->getMessage();
                    Log::error('StationAnalysisController::destroyWeb - Error deleting', [
                        'id' => $analysisId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $message = "Đã xóa thành công {$deletedCount} phân tích";
            if (!empty($errors)) {
                $message .= ". Có " . count($errors) . " lỗi: " . implode(', ', $errors);
            }

            return redirect()->route('station-analysis.index')
                ->with($errors ? 'error' : 'success', $message);
        }

        // Xóa một item
        $analysis = StationAnalysis::find($id);

        if (!$analysis) {
            return redirect()->route('station-analysis.index')
                ->with('error', 'Không tìm thấy bản ghi phân tích để xóa');
        }

        try {
            // Xóa file ảnh trên storage (nếu có)
            if (is_array($analysis->image_paths) && !empty($analysis->image_paths)) {
                foreach ($analysis->image_paths as $path) {
                    try {
                        Storage::disk('public')->delete($path);
                    } catch (\Throwable $e) {
                        Log::warning('StationAnalysisController::destroyWeb - Cannot delete image file', [
                            'path' => $path,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Tách khỏi các nhóm (pivot sẽ tự xóa do onDelete cascade, nhưng detach để rõ ràng)
            try {
                $analysis->groups()->detach();
            } catch (\Throwable $e) {
                Log::warning('StationAnalysisController::destroyWeb - Cannot detach groups', [
                    'id' => $analysis->id,
                    'error' => $e->getMessage(),
                ]);
            }

            $analysisId = $analysis->id;
            $stationCode = $analysis->station_code;

            $analysis->delete();

            Log::info('StationAnalysisController::destroyWeb - Deleted station analysis', [
                'id' => $analysisId,
                'station_code' => $stationCode,
            ]);

            return redirect()->route('station-analysis.index')
                ->with('success', 'Đã xóa bản ghi phân tích #' . $analysisId . ' thành công');
        } catch (\Exception $e) {
            Log::error('StationAnalysisController::destroyWeb - Error deleting station analysis', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('station-analysis.index')
                ->with('error', 'Lỗi khi xóa bản ghi phân tích: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/station-analysis/analyze
     * 
     * Content-Type: multipart/form-data
     * 
     * Fields:
     * - station_code (required): Mã trạm
     * - images[] (required): Mảng các file ảnh (có thể upload nhiều ảnh)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function analyze(Request $request)
    {
        // Validate input - chỉ lấy images từ files, không từ query string
        $request->validate([
            'station_code' => 'required|string|max:255',
        ]);

        // Kiểm tra files riêng (chỉ lấy từ files, bỏ qua query string)
        if (!$request->hasFile('images')) {
            return $this->responseError(400, 'Vui lòng upload ít nhất một ảnh');
        }

        $imageFiles = $request->file('images');
        
        // Đảm bảo images là array
        if (!is_array($imageFiles)) {
            $imageFiles = [$imageFiles];
        }

        // Validate files - chỉ validate từ file uploads
        $validator = \Validator::make(['images' => $imageFiles], [
            'images' => 'required|array|min:1',
            'images.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        if ($validator->fails()) {
            return $this->responseError(400, $validator->errors()->first());
        }

        $stationCode = $request->input('station_code');
        try {
            // 1. Kiểm tra xem đã có record với mã trạm này chưa
            $stationAnalysis = StationAnalysis::where('station_code', $stationCode)->first();
            
            // 2. Lưu các ảnh vào storage trước
            $imagePaths = [];
            foreach ($imageFiles as $imageFile) {
                $path = $imageFile->store('station_analyses/images', 'public');
                $imagePaths[] = $path;
            }

            // 3. Nếu chưa có record thì tạo mới, nếu có thì update image_paths
            if (!$stationAnalysis) {
                $stationAnalysis = StationAnalysis::create([
                    'station_code' => $stationCode,
                    'image_paths' => $imagePaths,
                    'status' => 'processing',
                ]);
            } else {
                // Merge image_paths mới vào danh sách cũ
                $existingPaths = $stationAnalysis->image_paths ?? [];
                $mergedPaths = array_merge($existingPaths, $imagePaths);
                $stationAnalysis->update([
                    'image_paths' => $mergedPaths,
                    'status' => 'processing',
                ]);
            }

            // 4. Gọi Gemini API để phân tích TẤT CẢ ảnh trong một lần
            Log::info("Starting multiple-image analysis for {$stationCode} with " . count($imageFiles) . " images (API)");

            $analysisResult = $this->stationAnalysisService->analyzeMultipleImages($imageFiles, $stationCode);

            Log::info("Multiple-image analysis result (API)", [
                'success' => $analysisResult['success'] ?? null,
                'has_data' => !empty($analysisResult['data'] ?? []),
                'data_keys' => !empty($analysisResult['data'] ?? []) ? array_keys($analysisResult['data']) : [],
            ]);

            if (!$analysisResult['success'] || empty($analysisResult['data'])) {
                $stationAnalysis->update([
                    'status' => 'failed',
                    'error_message' => $analysisResult['error'] ?? 'Lỗi không xác định khi phân tích ảnh',
                    'gemini_response' => $analysisResult['raw_response'] ?? null,
                ]);

                return $this->responseError(500, 'Lỗi khi phân tích ảnh: ' . ($analysisResult['error'] ?? 'Lỗi không xác định'));
            }

            // 6. Lưu kết quả vào database (merge với dữ liệu cũ nếu có)
            $mergedData = $analysisResult['data'] ?? [];
            
            // Merge với dữ liệu cũ: ưu tiên giá trị mới không null, nếu mới null thì giữ giá trị cũ
            $updateData = [
                'status' => 'completed',
                'gemini_response' => $analysisResult['raw_response'] ?? null,
            ];

            // Đảm bảo update tất cả các field từ merged data
            foreach ($mergedData as $key => $value) {
                if ($value !== null) {
                    // Nếu có giá trị mới thì dùng giá trị mới
                    $updateData[$key] = $value;
                } else {
                    // Nếu giá trị mới là null, giữ nguyên giá trị cũ (nếu có)
                    // Chỉ giữ giá trị cũ nếu đây là update (đã có record cũ)
                    if ($stationAnalysis->exists && $stationAnalysis->$key !== null) {
                        $updateData[$key] = $stationAnalysis->$key;
                    } else {
                        $updateData[$key] = null;
                    }
                }
            }

            Log::info("Updating station analysis {$stationAnalysis->id} (API)", [
                'update_data' => $updateData,
                'image_paths_count' => count($imagePaths),
            ]);

            $stationAnalysis->update($updateData);
            
            // Refresh model để lấy dữ liệu mới nhất từ database
            $stationAnalysis = $stationAnalysis->fresh();
            
            Log::info("Station analysis updated successfully (API)", [
                'station_id' => $stationAnalysis->id,
                'final_data' => $stationAnalysis->toArray(),
            ]);

            // 5. Trả về kết quả
            return $this->responseSuccess(200, [
                'id' => $stationAnalysis->id,
                'station_code' => $stationAnalysis->station_code,
                'status' => $stationAnalysis->status,
                'data' => [
                    'coordinates' => $stationAnalysis->coordinates,
                    'building_height' => $stationAnalysis->building_height,
                    'building_width' => $stationAnalysis->building_width,
                    'building_depth' => $stationAnalysis->building_depth,
                    'column_distance_from_left' => $stationAnalysis->column_distance_from_left,
                    'column_distance_from_bottom' => $stationAnalysis->column_distance_from_bottom,
                    'antenna_column_height' => $stationAnalysis->antenna_column_height,
                    'ctcn_height_within_100m' => $stationAnalysis->ctcn_height_within_100m,
                    'ctcn_angle_from_column_base' => $stationAnalysis->ctcn_angle_from_column_base,
                    'distance_from_column_to_ctcn' => $stationAnalysis->distance_from_column_to_ctcn,
                    'observation_direction' => $stationAnalysis->observation_direction,
                ],
                'image_paths' => $stationAnalysis->image_paths,
                'created_at' => $stationAnalysis->created_at,
                'updated_at' => $stationAnalysis->updated_at,
            ]);

        } catch (\Exception $e) {
            Log::error('StationAnalysisController::analyze - Error: ' . $e->getMessage(), [
                'station_code' => $stationCode,
                'trace' => $e->getTraceAsString(),
            ]);

            // Nếu đã tạo record thì cập nhật status failed
            if (isset($stationAnalysis)) {
                $stationAnalysis->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return $this->responseError(500, 'Lỗi hệ thống: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/station-analysis/{id}
     * 
     * Lấy thông tin chi tiết một phân tích (API)
     */
    public function apiShow($id)
    {
        $stationAnalysis = StationAnalysis::find($id);

        if (!$stationAnalysis) {
            return $this->responseError(404, 'Không tìm thấy bản ghi phân tích');
        }

        return $this->responseSuccess(200, [
            'id' => $stationAnalysis->id,
            'station_code' => $stationAnalysis->station_code,
            'status' => $stationAnalysis->status,
            'data' => [
                'coordinates' => $stationAnalysis->coordinates,
                'building_height' => $stationAnalysis->building_height,
                'building_width' => $stationAnalysis->building_width,
                'building_depth' => $stationAnalysis->building_depth,
                'column_distance_from_left' => $stationAnalysis->column_distance_from_left,
                'column_distance_from_bottom' => $stationAnalysis->column_distance_from_bottom,
                'antenna_column_height' => $stationAnalysis->antenna_column_height,
                'ctcn_height_within_100m' => $stationAnalysis->ctcn_height_within_100m,
                'ctcn_angle_from_column_base' => $stationAnalysis->ctcn_angle_from_column_base,
                'distance_from_column_to_ctcn' => $stationAnalysis->distance_from_column_to_ctcn,
                'observation_direction' => $stationAnalysis->observation_direction,
            ],
            'image_paths' => $stationAnalysis->image_paths,
            'error_message' => $stationAnalysis->error_message,
            'created_at' => $stationAnalysis->created_at,
            'updated_at' => $stationAnalysis->updated_at,
        ]);
    }

    /**
     * GET /api/station-analysis?station_code=XXX&page=1&per_page=20
     * 
     * Lấy danh sách phân tích (có thể filter theo station_code) (API)
     */
    public function apiIndex(Request $request)
    {
        $query = StationAnalysis::query();

        // Filter theo station_code nếu có
        if ($request->has('station_code')) {
            $query->where('station_code', $request->input('station_code'));
        }

        // Pagination
        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return $this->responseSuccess(200, [
            'items' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * DELETE /api/station-analysis/{id}
     * 
     * Xóa một bản ghi phân tích (API)
     */
    public function apiDestroy($id)
    {
        $analysis = StationAnalysis::find($id);

        if (!$analysis) {
            return $this->responseError(404, 'Không tìm thấy bản ghi phân tích để xóa');
        }

        try {
            // Xóa file ảnh trên storage (nếu có)
            if (is_array($analysis->image_paths) && !empty($analysis->image_paths)) {
                foreach ($analysis->image_paths as $path) {
                    try {
                        Storage::disk('public')->delete($path);
                    } catch (\Throwable $e) {
                        Log::warning('StationAnalysisController::apiDestroy - Cannot delete image file', [
                            'path' => $path,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Tách khỏi các nhóm (pivot sẽ tự xóa do onDelete cascade, nhưng detach để rõ ràng)
            try {
                $analysis->groups()->detach();
            } catch (\Throwable $e) {
                Log::warning('StationAnalysisController::apiDestroy - Cannot detach groups', [
                    'id' => $analysis->id,
                    'error' => $e->getMessage(),
                ]);
            }

            $analysisId = $analysis->id;
            $stationCode = $analysis->station_code;

            $analysis->delete();

            Log::info('StationAnalysisController::apiDestroy - Deleted station analysis', [
                'id' => $analysisId,
                'station_code' => $stationCode,
            ]);

            return $this->responseSuccess(200, [
                'message' => 'Đã xóa bản ghi phân tích #' . $analysisId . ' thành công',
                'id' => $analysisId,
                'station_code' => $stationCode,
            ]);
        } catch (\Exception $e) {
            Log::error('StationAnalysisController::apiDestroy - Error deleting station analysis', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->responseError(500, 'Lỗi khi xóa bản ghi phân tích: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/station-analysis/test-single-image
     * 
     * API test để upload 1 ảnh riêng biệt và xem kết quả phân tích (KHÔNG lưu vào database)
     * Dùng để debug và kiểm tra prompt có đúng không
     */
    public function testSingleImage(Request $request)
    {
        // Validate input
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
            'station_code' => 'nullable|string|max:255',
        ]);

        $imageFile = $request->file('image');
        $stationCode = $request->input('station_code', 'TEST_' . time());

        try {
            Log::info("Starting single-image test analysis", [
                'station_code' => $stationCode,
                'file_name' => $imageFile->getClientOriginalName(),
                'file_size' => $imageFile->getSize(),
                'mime_type' => $imageFile->getMimeType(),
            ]);

            // Gọi service để phân tích 1 ảnh
            $analysisResult = $this->stationAnalysisService->analyzeSingleImage($imageFile, $stationCode);

            Log::info("Single-image test analysis result", [
                'success' => $analysisResult['success'] ?? null,
                'has_data' => !empty($analysisResult['data'] ?? []),
                'data_keys' => !empty($analysisResult['data'] ?? []) ? array_keys($analysisResult['data']) : [],
            ]);

            if (!$analysisResult['success']) {
                return $this->responseError(500, 'Lỗi khi phân tích ảnh: ' . ($analysisResult['error'] ?? 'Lỗi không xác định'), [
                    'raw_response' => $analysisResult['raw_response'] ?? null,
                ]);
            }

            // Trả về kết quả chi tiết bao gồm raw_response để debug
            return $this->responseSuccess(200, [
                'station_code' => $stationCode,
                'file_name' => $imageFile->getClientOriginalName(),
                'file_size' => $imageFile->getSize(),
                'mime_type' => $imageFile->getMimeType(),
                'success' => true,
                'data' => $analysisResult['data'] ?? [],
                'raw_response' => $analysisResult['raw_response'] ?? null, // Để xem Gemini trả về gì
                'extracted_fields' => [
                    'coordinates' => $analysisResult['data']['coordinates'] ?? null,
                    'observation_direction' => $analysisResult['data']['observation_direction'] ?? null,
                    'building_height' => $analysisResult['data']['building_height'] ?? null,
                    'building_width' => $analysisResult['data']['building_width'] ?? null,
                    'building_depth' => $analysisResult['data']['building_depth'] ?? null,
                    'column_distance_from_left' => $analysisResult['data']['column_distance_from_left'] ?? null,
                    'column_distance_from_bottom' => $analysisResult['data']['column_distance_from_bottom'] ?? null,
                    'ctcn_height_within_100m' => $analysisResult['data']['ctcn_height_within_100m'] ?? null,
                    'ctcn_angle_from_column_base' => $analysisResult['data']['ctcn_angle_from_column_base'] ?? null,
                    'distance_from_column_to_ctcn' => $analysisResult['data']['distance_from_column_to_ctcn'] ?? null,
                    'antenna_column_height' => $analysisResult['data']['antenna_column_height'] ?? null,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('StationAnalysisController::testSingleImage - Error: ' . $e->getMessage(), [
                'station_code' => $stationCode,
                'file_name' => $imageFile->getClientOriginalName() ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->responseError(500, 'Lỗi hệ thống: ' . $e->getMessage(), [
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ]);
        }
    }
}

