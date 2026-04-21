<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class QuoteController extends Controller
{
    /**
     * Lấy quote của ngày hôm nay
     * Cache 24h với key 'quote_of_the_day'
     */
    public function today(): JsonResponse
    {
        try {
            // Sử dụng cache key dựa trên ngày để đảm bảo quote thay đổi vào nửa đêm
            $cacheKey = 'quote_of_the_day_' . Carbon::today()->toDateString();
            $quote = Cache::remember($cacheKey, 60 * 60 * 24, function () {
                $totalQuotes = Quote::count();

                if ($totalQuotes === 0) {
                    return [
                        'quote' => 'Cùng IELTS Checkmate luyện tập nào!'
                    ];
                }

                // Tính chỉ số quote dựa vào ngày trong năm
                $dayOfYear = Carbon::today()->dayOfYear;
                $index = $dayOfYear % $totalQuotes;

                // Lấy quote theo thứ tự ID (offset từ 0)
                $selectedQuote = Quote::orderBy('id', 'asc')
                    ->offset($index)
                    ->limit(1)
                    ->first();

                if (!$selectedQuote) {
                    return [
                        'quote' => 'Cùng IELTS Checkmate luyện tập nào!'
                    ];
                }

                return [
                    'quote' => $selectedQuote->content
                ];
            });

            return response()->json($quote);

        } catch (\Exception $e) {
            Log::error('Error fetching today quote: ' . $e->getMessage());
            return response()->json([
                'quote' => 'Cùng IELTS Checkmate luyện tập nào!'
            ]);
        }
    }

    /**
     * Hiển thị trang quản lý quotes (Admin View)
     */
    public function indexView()
    {
        $quotes = Quote::orderBy('created_at', 'desc')->paginate(15);
        return view('quotes.index', compact('quotes'));
    }

    /**
     * Lấy danh sách quotes (Admin API)
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Quote::query();

            // Search by content
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where('content', 'like', "%{$search}%");
            }

            // Order by created_at desc
            $quotes = $query->orderBy('created_at', 'desc')
                ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $quotes,
                'message' => 'Danh sách quotes được tải thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching quotes: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải danh sách quotes'
            ], 500);
        }
    }

    /**
     * Tạo quote mới (Web Form)
     */
    public function storeWeb(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:1'
        ], [
            'content.required' => 'Nội dung quote là bắt buộc',
            'content.string' => 'Nội dung quote phải là chuỗi ký tự',
            'content.min' => 'Nội dung quote không được để trống'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            Quote::create([
                'content' => $request->content
            ]);

            // Clear cache
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return redirect()->route('quotes.index')->with('success', 'Tạo quote thành công!');
        } catch (\Exception $e) {
            Log::error('Error creating quote: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Có lỗi xảy ra khi tạo quote')->withInput();
        }
    }

    /**
     * Xóa quote (Web Form)
     */
    public function destroyWeb($id)
    {
        try {
            $quote = Quote::findOrFail($id);
            $quote->delete();

            // Clear cache
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return redirect()->route('quotes.index')->with('success', 'Xóa quote thành công!');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('quotes.index')->with('error', 'Không tìm thấy quote');
        } catch (\Exception $e) {
            Log::error('Error deleting quote: ' . $e->getMessage());
            return redirect()->route('quotes.index')->with('error', 'Có lỗi xảy ra khi xóa quote');
        }
    }

    /**
     * Cập nhật quote (Web Form)
     */
    public function updateWeb(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:1'
        ], [
            'content.required' => 'Nội dung quote là bắt buộc',
            'content.string' => 'Nội dung quote phải là chuỗi ký tự',
            'content.min' => 'Nội dung quote không được để trống'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $quote = Quote::findOrFail($id);
            $quote->update([
                'content' => $request->content
            ]);

            // Clear cache
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return redirect()->route('quotes.index')->with('success', 'Cập nhật quote thành công!');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('quotes.index')->with('error', 'Không tìm thấy quote');
        } catch (\Exception $e) {
            Log::error('Error updating quote: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Có lỗi xảy ra khi cập nhật quote')->withInput();
        }
    }

    /**
     * Tạo quote mới (Admin API)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'content' => 'required|string|min:1'
            ], [
                'content.required' => 'Nội dung quote là bắt buộc',
                'content.string' => 'Nội dung quote phải là chuỗi ký tự',
                'content.min' => 'Nội dung quote không được để trống'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $quote = Quote::create([
                'content' => $request->content
            ]);

            // Clear cache để quote mới có thể xuất hiện
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return response()->json([
                'success' => true,
                'data' => $quote,
                'message' => 'Tạo quote thành công'
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating quote: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo quote'
            ], 500);
        }
    }

    /**
     * Cập nhật quote (Admin)
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $quote = Quote::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'content' => 'required|string|min:1'
            ], [
                'content.required' => 'Nội dung quote là bắt buộc',
                'content.string' => 'Nội dung quote phải là chuỗi ký tự',
                'content.min' => 'Nội dung quote không được để trống'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $quote->update([
                'content' => $request->content
            ]);

            // Clear cache để quote đã cập nhật có thể xuất hiện
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return response()->json([
                'success' => true,
                'data' => $quote->fresh(),
                'message' => 'Cập nhật quote thành công'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy quote'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating quote: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật quote'
            ], 500);
        }
    }

    /**
     * Xóa quote (Admin)
     */
    public function destroy($id): JsonResponse
    {
        try {
            $quote = Quote::findOrFail($id);
            $quote->delete();

            // Clear cache để đảm bảo không lấy quote đã xóa
            Cache::forget('quote_of_the_day_' . Carbon::today()->toDateString());

            return response()->json([
                'success' => true,
                'message' => 'Xóa quote thành công'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy quote'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting quote: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa quote'
            ], 500);
        }
    }
}
