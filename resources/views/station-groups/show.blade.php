<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('station-groups.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Quản lý nhóm trạm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>{{ $group->name }}</span>
            </nav>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">{{ $group->name }}</h1>
                    <p class="text-slate-500 mt-1">{{ $group->description ?? 'Không có mô tả' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('station-groups.export-csv', $group->id) }}" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        Xuất CSV
                    </a>
                    <a href="{{ route('station-groups.edit', $group->id) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                        Sửa
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        @if(session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                <div class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="database" class="w-5 h-5"></i>
                    Danh sách trạm trong nhóm ({{ $group->stations->count() }})
                </h2>
                
                @if($group->stations->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Mã trạm</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tọa độ</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @foreach($group->stations as $station)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-semibold text-slate-900">#{{ $station->id }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-semibold text-blue-600">{{ $station->station_code }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-slate-700">{{ $station->coordinates ?? '-' }}</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($station->status == 'completed')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                                    Hoàn thành
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                                    {{ $station->status }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="{{ route('station-analysis.show', $station->id) }}" class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-sm font-medium transition-colors">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                                Xem chi tiết
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-12">
                        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                        <p class="text-slate-500">Nhóm này chưa có trạm nào</p>
                    </div>
                @endif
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

