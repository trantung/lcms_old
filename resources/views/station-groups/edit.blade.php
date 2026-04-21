<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('station-groups.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Quản lý nhóm trạm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('station-groups.show', $group->id) }}" class="hover:text-blue-600 cursor-pointer transition-colors">{{ $group->name }}</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Sửa</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Sửa nhóm: {{ $group->name }}</h1>
            <p class="text-slate-500 mt-1">Cập nhật thông tin nhóm và danh sách trạm</p>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('station-groups.update', $group->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="mb-6">
                        <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="tag" class="w-4 h-4 inline"></i>
                            Tên nhóm <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            value="{{ old('name', $group->name) }}"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                            placeholder="Nhập tên nhóm"
                            required>
                        @error('name')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <label for="description" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="file-text" class="w-4 h-4 inline"></i>
                            Mô tả
                        </label>
                        <textarea 
                            id="description" 
                            name="description" 
                            rows="3"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                            placeholder="Nhập mô tả nhóm (tùy chọn)">{{ old('description', $group->description) }}</textarea>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="database" class="w-4 h-4 inline"></i>
                            Chọn trạm (có thể chọn nhiều)
                        </label>
                        <div class="border border-slate-300 rounded-lg p-4 max-h-96 overflow-y-auto">
                            @php
                                $selectedStationIds = $group->stations->pluck('id')->toArray();
                            @endphp
                            @forelse($allStations as $station)
                                <label class="flex items-center gap-3 p-2 hover:bg-slate-50 rounded cursor-pointer">
                                    <input 
                                        type="checkbox" 
                                        name="station_ids[]" 
                                        value="{{ $station->id }}"
                                        {{ in_array($station->id, $selectedStationIds) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <div class="flex-1">
                                        <span class="font-semibold text-blue-600">{{ $station->station_code }}</span>
                                        <span class="text-sm text-slate-500 ml-2">{{ $station->created_at->format('d/m/Y') }}</span>
                                    </div>
                                </label>
                            @empty
                                <p class="text-slate-500 text-center py-4">Chưa có trạm nào</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('station-groups.show', $group->id) }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            Hủy
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            Cập nhật
                        </button>
                    </div>
                </form>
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

