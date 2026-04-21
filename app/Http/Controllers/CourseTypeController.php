<?php

namespace App\Http\Controllers;

use App\Models\CourseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class CourseTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = CourseType::query();

            // Filter by active status
            if ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            // Search by name or code
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Order by sort_order and name
            $courseTypes = $query->ordered()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $courseTypes,
                'message' => 'Danh sách loại khóa học được tải thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching course types: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải danh sách loại khóa học'
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50|unique:course_types,code',
                'description' => 'nullable|string',
                'sort_order' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean'
            ], [
                'name.required' => 'Tên loại khóa học là bắt buộc',
                'name.max' => 'Tên loại khóa học không được vượt quá 255 ký tự',
                'code.required' => 'Mã loại khóa học là bắt buộc',
                'code.max' => 'Mã loại khóa học không được vượt quá 50 ký tự',
                'code.unique' => 'Mã loại khóa học đã tồn tại',
                'sort_order.integer' => 'Thứ tự sắp xếp phải là số nguyên',
                'sort_order.min' => 'Thứ tự sắp xếp phải lớn hơn hoặc bằng 0',
                'is_active.boolean' => 'Trạng thái hoạt động phải là true hoặc false'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $courseType = CourseType::create([
                'name' => $request->name,
                'code' => $request->code,
                'description' => $request->description,
                'sort_order' => $request->sort_order ?? 0,
                'is_active' => $request->is_active ?? true
            ]);

            return response()->json([
                'success' => true,
                'data' => $courseType,
                'message' => 'Tạo loại khóa học thành công'
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating course type: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo loại khóa học'
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(CourseType $courseType): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $courseType,
                'message' => 'Thông tin loại khóa học được tải thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching course type: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải thông tin loại khóa học'
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CourseType $courseType): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50|unique:course_types,code,' . $courseType->id,
                'description' => 'nullable|string',
                'sort_order' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean'
            ], [
                'name.required' => 'Tên loại khóa học là bắt buộc',
                'name.max' => 'Tên loại khóa học không được vượt quá 255 ký tự',
                'code.required' => 'Mã loại khóa học là bắt buộc',
                'code.max' => 'Mã loại khóa học không được vượt quá 50 ký tự',
                'code.unique' => 'Mã loại khóa học đã tồn tại',
                'sort_order.integer' => 'Thứ tự sắp xếp phải là số nguyên',
                'sort_order.min' => 'Thứ tự sắp xếp phải lớn hơn hoặc bằng 0',
                'is_active.boolean' => 'Trạng thái hoạt động phải là true hoặc false'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $courseType->update([
                'name' => $request->name,
                'code' => $request->code,
                'description' => $request->description,
                'sort_order' => $request->sort_order ?? $courseType->sort_order,
                'is_active' => $request->is_active ?? $courseType->is_active
            ]);

            return response()->json([
                'success' => true,
                'data' => $courseType->fresh(),
                'message' => 'Cập nhật loại khóa học thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating course type: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật loại khóa học'
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CourseType $courseType): JsonResponse
    {
        try {
            // Check if course type is being used
            // You can add logic here to check if any courses are using this type
            
            $courseType->delete();

            return response()->json([
                'success' => true,
                'message' => 'Xóa loại khóa học thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting course type: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa loại khóa học'
            ], 500);
        }
    }

    /**
     * Get course types for select dropdown
     */
    public function getForSelect(): JsonResponse
    {
        try {
            $courseTypes = CourseType::getForSelect();

            return response()->json([
                'success' => true,
                'data' => $courseTypes,
                'message' => 'Danh sách loại khóa học cho dropdown được tải thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching course types for select: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải danh sách loại khóa học'
            ], 500);
        }
    }

    /**
     * Toggle active status
     */
    public function toggleStatus(CourseType $courseType): JsonResponse
    {
        try {
            $courseType->update([
                'is_active' => !$courseType->is_active
            ]);

            return response()->json([
                'success' => true,
                'data' => $courseType->fresh(),
                'message' => 'Cập nhật trạng thái thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling course type status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật trạng thái'
            ], 500);
        }
    }
}