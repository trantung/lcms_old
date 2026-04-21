<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Quản lý Bảo trì Domain</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Quản lý Bảo trì Domain</h1>
            <p class="text-slate-500 mt-1">Cấu hình hiển thị màn hình bảo trì theo domain</p>
        </div>
    </x-slot>
 
    <div class="p-8 space-y-6">
        <!-- Thống kê nhanh -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-blue-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tổng số</p>
                            <p class="text-3xl font-bold text-slate-900">{{ $maintenances->total() }}</p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-4">
                            <i data-lucide="server" class="w-8 h-8 text-blue-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-red-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Đang bảo trì</p>
                            <p class="text-3xl font-bold text-red-600">{{ $enabledCount }}</p>
                        </div>
                        <div class="bg-red-100 rounded-full p-4">
                            <i data-lucide="alert-circle" class="w-8 h-8 text-red-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-green-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Không bảo trì</p>
                            <p class="text-3xl font-bold text-green-600">{{ $disabledCount }}</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-4">
                            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @if(session('success'))
                    <div id="successAlert" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('successAlert')" class="text-emerald-600 hover:text-emerald-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div id="errorAlert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('errorAlert')" class="text-red-600 hover:text-red-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                <!-- Header với nút tạo mới -->
                <div class="flex items-center justify-between mb-6">
                    <h5 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                        <i data-lucide="list" class="w-5 h-5"></i>
                        Danh sách Domain
                    </h5>
                    <a href="{{ route('domain-maintenances.create') }}" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Thêm mới
                    </a>
                </div>

                <!-- Form tìm kiếm và lọc -->
                <div class="bg-slate-50 rounded-lg p-4 mb-6">
                    <form method="GET" action="{{ route('domain-maintenances.index') }}">
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Tìm kiếm Domain</label>
                                <input 
                                    type="text" 
                                    name="search" 
                                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                    placeholder="Nhập domain..." 
                                    value="{{ request('search') }}">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Trạng thái</label>
                                <select name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">Tất cả</option>
                                    <option value="enabled" {{ request('status') == 'enabled' ? 'selected' : '' }}>Đang bảo trì</option>
                                    <option value="disabled" {{ request('status') == 'disabled' ? 'selected' : '' }}>Không bảo trì</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                    Tìm kiếm
                                </button>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                <a href="{{ route('domain-maintenances.index') }}" class="block w-full px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-medium transition-colors text-center flex items-center justify-center gap-2">
                                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                    Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Bảng danh sách -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Domain</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tiêu đề</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">IP được phép</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thời gian</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($maintenances as $maintenance)
                                    <tr class="hover:bg-slate-50 transition-colors {{ $maintenance->is_enabled ? 'bg-red-50' : '' }}">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-semibold text-slate-900">#{{ $maintenance->id }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-blue-600">{{ $maintenance->domain }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-slate-900">{{ $maintenance->title }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($maintenance->is_enabled)
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                                    Đang bảo trì
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                                    Không bảo trì
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($maintenance->allowed_ips && count($maintenance->allowed_ips) > 0)
                                                <span class="text-sm text-slate-700">{{ count($maintenance->allowed_ips) }} IP</span>
                                                <div class="text-xs text-slate-500 mt-1">
                                                    {{ implode(', ', array_slice($maintenance->allowed_ips, 0, 2)) }}{{ count($maintenance->allowed_ips) > 2 ? '...' : '' }}
                                                </div>
                                            @else
                                                <span class="text-sm text-slate-400">Tất cả IP</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm text-slate-700">{{ $maintenance->created_at->format('d/m/Y H:i') }}</span>
                                            <div class="text-xs text-slate-500 mt-1">Cập nhật: {{ $maintenance->updated_at->format('d/m/Y H:i') }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-col gap-2">
                                                <a href="{{ route('domain-maintenances.edit', $maintenance->id) }}" class="flex items-center justify-center gap-2 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-sm font-medium transition-colors">
                                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                                    Sửa
                                                </a>
                                                <form action="{{ route('domain-maintenances.destroy', $maintenance->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa cấu hình này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-lg text-sm font-medium transition-colors">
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
                    @if($maintenances->hasPages())
                        <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                            <div class="flex justify-center">
                                {{ $maintenances->appends(request()->query())->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        function closeAlert(alertId) {
            document.getElementById(alertId).style.display = 'none';
        }
    </script>
</x-app-layout>
