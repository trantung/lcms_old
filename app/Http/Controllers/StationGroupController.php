<?php

namespace App\Http\Controllers;

use App\Models\StationGroup;
use App\Models\StationAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StationGroupController extends BaseApiController
{
    /**
     * GET /station-groups
     * 
     * Hiển thị danh sách groups
     */
    public function index()
    {
        $groups = StationGroup::withCount('stations')->orderByDesc('id')->paginate(20);
        return view('station-groups.index', compact('groups'));
    }

    /**
     * GET /station-groups/create
     * 
     * Hiển thị form tạo group
     */
    public function create()
    {
        $stations = StationAnalysis::where('status', 'completed')
            ->orderByDesc('id')
            ->get();
        return view('station-groups.create', compact('stations'));
    }

    /**
     * POST /station-groups
     * 
     * Lưu group mới
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'station_ids' => 'nullable|array',
            'station_ids.*' => 'exists:station_analyses,id',
        ]);

        try {
            $group = StationGroup::create([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
            ]);

            if ($request->has('station_ids')) {
                $group->stations()->attach($request->input('station_ids'));
            }

            return redirect()->route('station-groups.index')
                ->with('success', 'Tạo nhóm trạm thành công!');
        } catch (\Exception $e) {
            Log::error('StationGroupController::store - Error: ' . $e->getMessage());
            return redirect()->route('station-groups.create')
                ->with('error', 'Lỗi khi tạo nhóm: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * GET /station-groups/{id}
     * 
     * Hiển thị chi tiết group
     */
    public function show($id)
    {
        $group = StationGroup::with('stations')->findOrFail($id);
        $allStations = StationAnalysis::where('status', 'completed')
            ->orderByDesc('id')
            ->get();
        return view('station-groups.show', compact('group', 'allStations'));
    }

    /**
     * GET /station-groups/{id}/edit
     * 
     * Hiển thị form sửa group
     */
    public function edit($id)
    {
        $group = StationGroup::with('stations')->findOrFail($id);
        $allStations = StationAnalysis::where('status', 'completed')
            ->orderByDesc('id')
            ->get();
        return view('station-groups.edit', compact('group', 'allStations'));
    }

    /**
     * PUT /station-groups/{id}
     * 
     * Cập nhật group
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'station_ids' => 'nullable|array',
            'station_ids.*' => 'exists:station_analyses,id',
        ]);

        try {
            $group = StationGroup::findOrFail($id);
            $group->update([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
            ]);

            if ($request->has('station_ids')) {
                $group->stations()->sync($request->input('station_ids'));
            } else {
                $group->stations()->detach();
            }

            return redirect()->route('station-groups.show', $group->id)
                ->with('success', 'Cập nhật nhóm trạm thành công!');
        } catch (\Exception $e) {
            Log::error('StationGroupController::update - Error: ' . $e->getMessage());
            return redirect()->route('station-groups.edit', $id)
                ->with('error', 'Lỗi khi cập nhật nhóm: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * DELETE /station-groups/{id}
     * 
     * Xóa group
     */
    public function destroy($id)
    {
        try {
            $group = StationGroup::findOrFail($id);
            $group->delete();

            return redirect()->route('station-groups.index')
                ->with('success', 'Xóa nhóm trạm thành công!');
        } catch (\Exception $e) {
            Log::error('StationGroupController::destroy - Error: ' . $e->getMessage());
            return redirect()->route('station-groups.index')
                ->with('error', 'Lỗi khi xóa nhóm: ' . $e->getMessage());
        }
    }

    /**
     * GET /station-groups/{id}/export-csv
     * 
     * Xuất CSV cho group
     */
    public function exportCsv($id)
    {
        $group = StationGroup::with('stations')->findOrFail($id);
        
        // Lấy comment của các field từ database
        $columns = DB::select("SHOW FULL COLUMNS FROM station_analyses");
        $fieldComments = [];
        foreach ($columns as $column) {
            $fieldComments[$column->Field] = $column->Comment ?: $column->Field;
        }

        // Tạo CSV
        $filename = 'station_group_' . $group->id . '_' . date('Y-m-d_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($group, $fieldComments) {
            $file = fopen('php://output', 'w');
            
            // BOM UTF-8 để Excel hiển thị đúng tiếng Việt
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header row với comment
            $headers = [
                'ID',
                $fieldComments['station_code'] ?? 'Mã trạm',
                $fieldComments['coordinates'] ?? 'Tọa độ',
                $fieldComments['building_height'] ?? 'Chiều cao nhà đặt cột (số mét)',
                $fieldComments['building_width'] ?? 'Chiều rộng nhà trạm',
                $fieldComments['building_depth'] ?? 'Chiều sâu nhà trạm',
                $fieldComments['column_distance_from_left'] ?? 'Cột cách mép trái nhà trạm',
                $fieldComments['column_distance_from_bottom'] ?? 'Cột cách mép dưới nhà trạm',
                $fieldComments['antenna_column_height'] ?? 'Độ cao cột anten',
                $fieldComments['ctcn_height_within_100m'] ?? 'Độ cao CTCN có người ở trong bán kính 100m (số mét)',
                $fieldComments['ctcn_angle_from_column_base'] ?? 'Góc của CTCN tính từ chân cột anten',
                $fieldComments['distance_from_column_to_ctcn'] ?? 'Khoảng cách từ chân cột anten đến CTCN',
                $fieldComments['observation_direction'] ?? 'Hướng quan sát',
                'Trạng thái',
                'Ngày tạo',
                'Ngày cập nhật',
            ];
            
            fputcsv($file, $headers);
            
            // Data rows
            foreach ($group->stations as $station) {
                fputcsv($file, [
                    $station->id,
                    $station->station_code,
                    $station->coordinates ?? '',
                    $station->building_height ?? '',
                    $station->building_width ?? '',
                    $station->building_depth ?? '',
                    $station->column_distance_from_left ?? '',
                    $station->column_distance_from_bottom ?? '',
                    $station->antenna_column_height ?? '',
                    $station->ctcn_height_within_100m ?? '',
                    $station->ctcn_angle_from_column_base ?? '',
                    $station->distance_from_column_to_ctcn ?? '',
                    $station->observation_direction ?? '',
                    $station->status,
                    $station->created_at->format('Y-m-d H:i:s'),
                    $station->updated_at->format('Y-m-d H:i:s'),
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
