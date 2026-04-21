<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function responseSuccess($statusCode, $message)
    {
        return response()->json(array(
            'code' => $statusCode,
            'data' => $message,
            'message' => 'Success'
        ), 200);
    }
    
    /**
     * API: Tạo contact mới (cho frontend)
     */
    public function create(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string',
            'email' => 'nullable|string|email',
            'timeSlot' => 'nullable|string',
            'message' => 'nullable|string'
        ]);

        // Tìm contact theo phone, nếu có thì update, không thì tạo mới
        $contact = Contact::updateOrCreate(
            ['phone' => $data['phone']], // Điều kiện tìm kiếm
            $data // Dữ liệu để update hoặc tạo mới
        );

        return $this->responseSuccess(200, $contact);
    }

    /**
     * Hiển thị danh sách contacts (CRM View)
     */
    public function index(Request $request)
    {
        $query = Contact::with('processor')->orderBy('created_at', 'desc');

        // Lọc theo trạng thái
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Tìm kiếm theo tên, phone, email
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $contacts = $query->paginate(15);
        $pendingCount = Contact::pending()->count();
        $processedCount = Contact::processed()->count();

        return view('contacts.index', compact('contacts', 'pendingCount', 'processedCount'));
    }

    /**
     * Đánh dấu contact đã xử lý
     */
    public function markAsProcessed(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'note' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $contact = Contact::findOrFail($id);
            $contact->update([
                'status' => 'processed',
                'note' => $request->note,
                'processed_at' => now(),
                'processed_by' => Auth::id()
            ]);

            return redirect()->route('contacts.index')->with('success', 'Đã đánh dấu contact là đã xử lý!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Chuyển trạng thái về chưa xử lý
     */
    public function markAsPending($id)
    {
        try {
            $contact = Contact::findOrFail($id);
            $contact->update([
                'status' => 'pending',
                'note' => null,
                'processed_at' => null,
                'processed_by' => null
            ]);

            return redirect()->route('contacts.index')->with('success', 'Đã chuyển contact về trạng thái chưa xử lý!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Xem chi tiết contact
     */
    public function show($id)
    {
        $contact = Contact::with('processor')->findOrFail($id);
        return view('contacts.show', compact('contact'));
    }

    /**
     * Cập nhật ghi chú (riêng biệt)
     */
    public function updateNote(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'note' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $contact = Contact::findOrFail($id);
            $contact->update([
                'note' => $request->note
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật ghi chú thành công',
                'note' => $contact->note
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}
