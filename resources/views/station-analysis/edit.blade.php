<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('station-analysis.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Phân tích trạm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('station-analysis.show', $analysis->id) }}" class="hover:text-blue-600 cursor-pointer transition-colors">Chi tiết #{{ $analysis->id }}</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Chỉnh sửa nhóm trạm</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Chỉnh sửa nhóm trạm cho phân tích</h1>
            <p class="text-slate-500 mt-1">Mã trạm: {{ $analysis->station_code }}</p>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        @if(session('success'))
            <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    <span class="font-semibold">Có lỗi xảy ra:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 space-y-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 mb-2 flex items-center gap-2">
                        <i data-lucide="info" class="w-5 h-5"></i>
                        Thông tin trạm
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <p class="text-slate-500 mb-1">Mã trạm</p>
                            <p class="font-semibold text-blue-600">{{ $analysis->station_code }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500 mb-1">Trạng thái</p>
                            <p class="font-semibold text-slate-800">{{ $analysis->status }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500 mb-1">Số nhóm hiện tại</p>
                            <p class="font-semibold text-slate-800">{{ count($selectedGroupIds) }}</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('station-analysis.update', $analysis->id) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Nhóm trạm -->
                    <div>
                        <label for="group_ids" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="folder" class="w-4 h-4 inline"></i>
                            Nhóm trạm
                        </label>
                        <select
                            id="group_ids"
                            name="group_ids[]"
                            multiple
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent min-h-[42px]"
                        >
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}"
                                    {{ in_array($group->id, old('group_ids', $selectedGroupIds)) ? 'selected' : '' }}>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-slate-500 text-xs mt-1 block">
                            Giữ Ctrl (Windows) hoặc Cmd (Mac) để chọn nhiều nhóm. Bỏ chọn để xóa trạm khỏi nhóm tương ứng.
                        </small>
                    </div>

                    <div class="flex items-center justify-between">
                        <a href="{{ route('station-analysis.show', $analysis->id) }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors flex items-center gap-2">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            Quay lại chi tiết
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            Lưu thay đổi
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


