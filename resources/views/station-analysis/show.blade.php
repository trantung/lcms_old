<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('station-analysis.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Phân tích trạm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Chi tiết phân tích #{{ $analysis->id }}</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Chi tiết phân tích trạm</h1>
            <p class="text-slate-500 mt-1">Mã trạm: {{ $analysis->station_code }}</p>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        <!-- Thông tin chung -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5"></i>
                    Thông tin chung
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <p class="text-sm text-slate-500 mb-1">Mã trạm</p>
                        <p class="text-lg font-semibold text-blue-600">{{ $analysis->station_code }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 mb-1">Trạng thái</p>
                        <div>
                            @if($analysis->status == 'completed')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                    Hoàn thành
                                </span>
                            @elseif($analysis->status == 'processing')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                    Đang xử lý
                                </span>
                            @elseif($analysis->status == 'failed')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    Lỗi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-800">
                                    <i data-lucide="hourglass" class="w-3.5 h-3.5"></i>
                                    Chờ xử lý
                                </span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 mb-1">Thời gian tạo</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $analysis->created_at->format('d/m/Y H:i:s') }}</p>
                    </div>
                </div>
                @if($analysis->error_message)
                    <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <p class="text-sm font-semibold text-red-800 mb-1">Lỗi:</p>
                        <p class="text-sm text-red-700">{{ $analysis->error_message }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Ảnh đã upload -->
        @if($analysis->image_paths && count($analysis->image_paths) > 0)
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="image" class="w-5 h-5"></i>
                    Ảnh đã upload ({{ count($analysis->image_paths) }})
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach($analysis->image_paths as $imagePath)
                        <div class="relative group">
                            @php
                                $fullPath = Storage::disk('public')->exists($imagePath) 
                                    ? Storage::disk('public')->url($imagePath) 
                                    : asset('storage/' . $imagePath);
                            @endphp
                            <img src="{{ $fullPath }}" alt="Image" class="w-full h-32 object-cover rounded-lg border border-slate-200" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\'%3E%3Crect width=\'100\' height=\'100\' fill=\'%23ddd\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\'%3EẢnh không tìm thấy%3C/text%3E%3C/svg%3E';">
                            <a href="{{ $fullPath }}" target="_blank" class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all rounded-lg flex items-center justify-center">
                                <i data-lucide="maximize" class="w-6 h-6 text-white opacity-0 group-hover:opacity-100"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <!-- Kết quả phân tích -->
        @if($analysis->status == 'completed')
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                    Kết quả phân tích
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Tọa độ</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->coordinates ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Chiều cao nhà đặt cột (mét)</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->building_height ? number_format($analysis->building_height, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Chiều rộng nhà trạm</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->building_width ? number_format($analysis->building_width, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Chiều sâu nhà trạm</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->building_depth ? number_format($analysis->building_depth, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Cột cách mép trái nhà trạm</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->column_distance_from_left ? number_format($analysis->column_distance_from_left, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Cột cách mép dưới nhà trạm</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->column_distance_from_bottom ? number_format($analysis->column_distance_from_bottom, 2) . ' m' : '-' }}</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Độ cao cột anten</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->antenna_column_height ? number_format($analysis->antenna_column_height, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Độ cao CTCN có người ở trong bán kính 100m (mét)</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->ctcn_height_within_100m ? number_format($analysis->ctcn_height_within_100m, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Góc của CTCN tính từ chân cột anten</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->ctcn_angle_from_column_base ? number_format($analysis->ctcn_angle_from_column_base, 2) . '°' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Khoảng cách từ chân cột anten đến CTCN</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->distance_from_column_to_ctcn ? number_format($analysis->distance_from_column_to_ctcn, 2) . ' m' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500 mb-1">Hướng quan sát</p>
                            <p class="text-base font-semibold text-slate-900">{{ $analysis->observation_direction ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Raw Response (nếu cần debug) -->
        @if($analysis->gemini_response && request('debug'))
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="code" class="w-5 h-5"></i>
                    Raw Response (Debug)
                </h2>
                <pre class="bg-slate-50 p-4 rounded-lg text-xs overflow-auto max-h-96">{{ json_encode(json_decode($analysis->gemini_response), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </div>
        </div>
        @endif

        <!-- Actions -->
        <div class="flex items-center justify-between">
            <a href="{{ route('station-analysis.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors flex items-center gap-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại danh sách
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('station-analysis.edit', $analysis->id) }}" class="px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                    <i data-lucide="edit" class="w-4 h-4"></i>
                    Chỉnh sửa nhóm
                </a>
                <form action="{{ route('station-analysis.destroy', $analysis->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phân tích #{{ $analysis->id }} không?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Xóa phân tích
                    </button>
                </form>
                <a href="{{ route('station-analysis.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Upload ảnh mới
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</x-app-layout>

