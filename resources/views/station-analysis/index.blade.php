<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Phân tích trạm viễn thông</span>
            </nav>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Phân tích trạm viễn thông</h1>
                    <p class="text-slate-500 mt-1">Quản lý và xem kết quả phân tích ảnh trạm</p>
                </div>
                <a href="{{ route('station-analysis.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Upload ảnh mới
                </a>
            </div>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        <!-- Thống kê -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-blue-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tổng số</p>
                            <p class="text-3xl font-bold text-slate-900">{{ $analyses->total() }}</p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-4">
                            <i data-lucide="database" class="w-8 h-8 text-blue-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-green-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Hoàn thành</p>
                            <p class="text-3xl font-bold text-green-600">{{ $completedCount }}</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-4">
                            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-yellow-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Đang xử lý</p>
                            <p class="text-3xl font-bold text-yellow-600">{{ $processingCount }}</p>
                        </div>
                        <div class="bg-yellow-100 rounded-full p-4">
                            <i data-lucide="clock" class="w-8 h-8 text-yellow-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-red-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Lỗi</p>
                            <p class="text-3xl font-bold text-red-600">{{ $failedCount }}</p>
                        </div>
                        <div class="bg-red-100 rounded-full p-4">
                            <i data-lucide="alert-circle" class="w-8 h-8 text-red-600"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form tìm kiếm -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <form method="GET" action="{{ route('station-analysis.index') }}">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Tìm kiếm theo mã trạm</label>
                            <input 
                                type="text" 
                                name="station_code" 
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                placeholder="Nhập mã trạm..." 
                                value="{{ request('station_code') }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Trạng thái</label>
                            <select name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Tất cả</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Chờ xử lý</option>
                                <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Đang xử lý</option>
                                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                                <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Lỗi</option>
                            </select>
                        </div>
                        <div class="flex gap-2 items-end">
                            <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                <i data-lucide="search" class="w-4 h-4"></i>
                                Tìm kiếm
                            </button>
                            <a href="{{ route('station-analysis.index') }}" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bảng danh sách -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <!-- Toolbar với checkbox all và nút xóa all -->
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="selectAll" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                        <span class="text-sm font-medium text-slate-700">Chọn tất cả</span>
                    </label>
                    <button 
                        type="button" 
                        id="deleteSelectedBtn" 
                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled>
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Xóa đã chọn (<span id="selectedCount">0</span>)
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider w-12">
                                <input type="checkbox" id="selectAllHeader" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Mã trạm</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Số ảnh</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thời gian</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @forelse($analyses as $analysis)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox" class="row-checkbox w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" value="{{ $analysis->id }}">
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">#{{ $analysis->id }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-semibold text-blue-600">{{ $analysis->station_code }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-slate-700">{{ count($analysis->image_paths ?? []) }} ảnh</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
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
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm text-slate-500">{{ $analysis->created_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('station-analysis.show', $analysis->id) }}" class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-sm font-medium transition-colors">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                            Xem
                                        </a>
                                        <form action="{{ route('station-analysis.destroy', $analysis->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phân tích #{{ $analysis->id }} không?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-lg text-xs font-medium transition-colors">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                Xóa
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                    <p class="text-slate-500">Không có dữ liệu</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($analyses->hasPages())
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                    <div class="flex justify-center">
                        {{ $analyses->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            const selectAll = document.getElementById('selectAll');
            const selectAllHeader = document.getElementById('selectAllHeader');
            const rowCheckboxes = document.querySelectorAll('.row-checkbox');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            const selectedCount = document.getElementById('selectedCount');

            function updateSelectedCount() {
                const checked = document.querySelectorAll('.row-checkbox:checked');
                const count = checked.length;
                selectedCount.textContent = count;
                deleteSelectedBtn.disabled = count === 0;
            }

            function toggleAll(checked) {
                rowCheckboxes.forEach(checkbox => {
                    checkbox.checked = checked;
                });
                updateSelectedCount();
            }

            // Select all checkbox
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    toggleAll(this.checked);
                    if (selectAllHeader) selectAllHeader.checked = this.checked;
                });
            }

            // Select all header checkbox
            if (selectAllHeader) {
                selectAllHeader.addEventListener('change', function() {
                    toggleAll(this.checked);
                    if (selectAll) selectAll.checked = this.checked;
                });
            }

            // Individual row checkboxes
            rowCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateSelectedCount();
                    // Update select all checkboxes
                    const allChecked = Array.from(rowCheckboxes).every(cb => cb.checked);
                    if (selectAll) selectAll.checked = allChecked;
                    if (selectAllHeader) selectAllHeader.checked = allChecked;
                });
            });

            // Delete selected
            if (deleteSelectedBtn) {
                deleteSelectedBtn.addEventListener('click', function() {
                    const checked = document.querySelectorAll('.row-checkbox:checked');
                    if (checked.length === 0) {
                        alert('Vui lòng chọn ít nhất một mục để xóa');
                        return;
                    }

                    const ids = Array.from(checked).map(cb => cb.value);
                    if (confirm(`Bạn có chắc chắn muốn xóa ${ids.length} phân tích đã chọn không?`)) {
                        // Tạo form để submit với ids
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '{{ route("station-analysis.destroy", ":id") }}'.replace(':id', ids[0]);
                        form.innerHTML = `
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="ids" value="${ids.join(',')}">
                        `;
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            }

            updateSelectedCount();
        });
    </script>
</x-app-layout>

