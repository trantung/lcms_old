<?php

namespace App\Http\Controllers;

use App\Models\DomainMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class DomainMaintenanceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = DomainMaintenance::orderBy('created_at', 'desc');

        // Tìm kiếm theo domain
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where('domain', 'like', "%{$search}%");
        }

        // Lọc theo trạng thái
        if ($request->has('status') && $request->status !== '') {
            if ($request->status == 'enabled') {
                $query->where('is_enabled', true);
            } elseif ($request->status == 'disabled') {
                $query->where('is_enabled', false);
            }
        }

        $maintenances = $query->paginate(15);
        $enabledCount = DomainMaintenance::where('is_enabled', true)->count();
        $disabledCount = DomainMaintenance::where('is_enabled', false)->count();

        return view('domain-maintenances.index', compact('maintenances', 'enabledCount', 'disabledCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('domain-maintenances.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255|unique:domain_maintenances,domain',
            'is_enabled' => 'boolean',
            'title' => 'required|string|max:255',
            'message' => 'nullable|string',
            'allowed_ips' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Tự động xóa dấu / cuối domain nếu có
            $domain = trim($request->domain);
            $domain = rtrim($domain, '/');
            
            $allowedIps = null;
            if ($request->filled('allowed_ips')) {
                // Chuyển đổi string thành array (split by newline or comma)
                $ips = preg_split('/[\r\n,]+/', $request->allowed_ips);
                $ips = array_map('trim', $ips);
                $ips = array_filter($ips); // Remove empty values
                if (!empty($ips)) {
                    $allowedIps = array_values($ips);
                }
            }

            DomainMaintenance::create([
                'domain' => $domain,
                'is_enabled' => $request->has('is_enabled') ? true : false,
                'title' => $request->title,
                'message' => $request->message,
                'allowed_ips' => $allowedIps,
            ]);

            return redirect()->route('domain-maintenances.index')->with('success', 'Đã tạo cấu hình bảo trì thành công!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $maintenance = DomainMaintenance::findOrFail($id);
        return view('domain-maintenances.edit', compact('maintenance'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $maintenance = DomainMaintenance::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255|unique:domain_maintenances,domain,' . $id,
            'is_enabled' => 'boolean',
            'title' => 'required|string|max:255',
            'message' => 'nullable|string',
            'allowed_ips' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Tự động xóa dấu / cuối domain nếu có
            $domain = trim($request->domain);
            $domain = rtrim($domain, '/');
            
            $allowedIps = null;
            if ($request->filled('allowed_ips')) {
                // Chuyển đổi string thành array (split by newline or comma)
                $ips = preg_split('/[\r\n,]+/', $request->allowed_ips);
                $ips = array_map('trim', $ips);
                $ips = array_filter($ips); // Remove empty values
                if (!empty($ips)) {
                    $allowedIps = array_values($ips);
                }
            }

            $maintenance->update([
                'domain' => $domain,
                'is_enabled' => $request->has('is_enabled') ? true : false,
                'title' => $request->title,
                'message' => $request->message,
                'allowed_ips' => $allowedIps,
            ]);

            return redirect()->route('domain-maintenances.index')->with('success', 'Đã cập nhật cấu hình bảo trì thành công!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $maintenance = DomainMaintenance::findOrFail($id);
            $maintenance->delete();

            return redirect()->route('domain-maintenances.index')->with('success', 'Đã xóa cấu hình bảo trì thành công!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * API: Kiểm tra domain có đang ở chế độ bảo trì không
     * GET/POST /api/domain-maintenance/check
     * 
     * Parameters:
     * - domain (required): Domain cần kiểm tra
     * 
     * Response:
     * {
     *   "success": true,
     *   "is_maintenance": true,
     *   "domain": "example.com",
     *   "data": {
     *     "title": "Đang bảo trì",
     *     "message": "Chúng tôi đang nâng cấp hệ thống...",
     *     "allowed_ips": ["192.168.1.1", "10.0.0.1"]
     *   }
     * }
     */
    public function apiCheck(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $domain = $request->input('domain');
            $maintenance = DomainMaintenance::getMaintenanceInfo($domain);

            if ($maintenance && $maintenance->is_enabled) {
                return response()->json([
                    'success' => true,
                    'is_maintenance' => true,
                    'domain' => $domain,
                    'data' => [
                        'title' => $maintenance->title,
                        'message' => $maintenance->message,
                        'allowed_ips' => $maintenance->allowed_ips ?? [],
                    ]
                ], 200);
            }

            return response()->json([
                'success' => true,
                'is_maintenance' => false,
                'domain' => $domain,
                'data' => null
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}