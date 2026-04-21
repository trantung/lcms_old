<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('lumos.admin.readings.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Danh sách Readings</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Chi tiết</span>
            </nav>
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Chi tiết Reading</h1>
                    <p class="text-slate-500 mt-1">{{ $reading->title }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('lumos.admin.readings.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Quay lại
                    </a>
                    <a href="{{ route('lumos.admin.readings.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tạo mới
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="w-full mx-auto space-y-6">
            <!-- Reading Information -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-blue-600 px-6 py-4">
                    <h5 class="text-white font-semibold flex items-center gap-2">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                        Thông tin Reading
                    </h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <strong class="text-slate-700">ID:</strong> 
                            <span class="text-slate-600">{{ $reading->id }}</span>
                        </div>
                        <div>
                            <strong class="text-slate-700">Slug:</strong> 
                            <span class="text-slate-600">{{ $reading->slug ?? '-' }}</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <strong class="text-slate-700">Ngày tạo:</strong> 
                            <span class="text-slate-600">{{ $reading->created_at->format('d/m/Y H:i:s') }}</span>
                        </div>
                        <div>
                            <strong class="text-slate-700">Cập nhật lần cuối:</strong> 
                            <span class="text-slate-600">{{ $reading->updated_at->format('d/m/Y H:i:s') }}</span>
                        </div>
                    </div>
                    <div class="mb-4">
                        <strong class="block text-slate-700 mb-2">Title:</strong>
                        <p class="text-slate-600">{{ $reading->title }}</p>
                    </div>
                    <div>
                        <strong class="block text-slate-700 mb-2">Content:</strong>
                        <div class="p-4 bg-slate-50 border border-slate-200 rounded-lg">
                            {!! $reading->content !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 1: Passages -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-emerald-600 px-6 py-4">
                    <h5 class="text-white font-semibold flex items-center gap-2">
                        <i data-lucide="list" class="w-5 h-5"></i>
                        Step 1: Passages ({{ $reading->passages->count() }})
                    </h5>
                </div>
                <div class="p-6">
                    @if($reading->passages->count() > 0)
                        <div class="space-y-4">
                            @foreach($reading->passages as $index => $passage)
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <div class="bg-slate-50 px-4 py-3 border-b border-slate-200">
                                        <strong class="text-slate-700">Passage #{{ $index + 1 }}</strong> - Code: <span class="text-slate-600">{{ $passage->code }}</span>
                                    </div>
                                    <div class="p-4">
                                        <div class="mb-3">
                                            <strong class="block text-slate-700 mb-1">Content:</strong>
                                            <p class="text-slate-600">{{ $passage->content }}</p>
                                        </div>
                                        @if($passage->role)
                                            <div class="mb-2">
                                                <strong class="text-slate-700">Role:</strong>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 ml-2">
                                                    {{ $passage->role->content }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($passage->hint)
                                            <div>
                                                <strong class="text-slate-700">Hint:</strong>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 ml-2">
                                                    {{ $passage->hint->content }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-400">Chưa có passages. Chạy Step 1 để tạo.</p>
                    @endif
                </div>
            </div>

            <!-- Step 2: Requests (Questions) -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-blue-500 px-6 py-4">
                    <h5 class="text-white font-semibold flex items-center gap-2">
                        <i data-lucide="help-circle" class="w-5 h-5"></i>
                        Step 2: Questions/Requests ({{ $reading->requests->count() }})
                    </h5>
                </div>
                <div class="p-6">
                    @if($reading->requests->count() > 0)
                        <div class="space-y-4">
                            @foreach($reading->requests as $index => $requestItem)
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <div class="bg-slate-50 px-4 py-3 border-b border-slate-200">
                                        <strong class="text-slate-700">Request #{{ $index + 1 }}</strong> - ID: <span class="text-slate-600">{{ $requestItem->id }}</span>
                                    </div>
                                    <div class="p-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                                            <div>
                                                <strong class="block text-slate-700 mb-1">Request:</strong>
                                                <p class="text-slate-600">{{ $requestItem->request }}</p>
                                            </div>
                                            <div>
                                                <strong class="block text-slate-700 mb-1">Type:</strong>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">
                                                    {{ $requestItem->type ?? '-' }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <strong class="block text-slate-700 mb-1">Question:</strong>
                                            <p class="text-slate-600">{{ $requestItem->questions }}</p>
                                        </div>
                                        <div class="mb-3">
                                            <strong class="text-slate-700">Is Ordered:</strong>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $requestItem->is_order ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-800' }} ml-2">
                                                {{ $requestItem->is_order ? 'Yes' : 'No' }}
                                            </span>
                                        </div>
                                        
                                        @if($requestItem->answer || $requestItem->a_hint_01)
                                            <div class="mt-4 pt-4 border-t border-slate-200">
                                                <h6 class="text-emerald-700 font-semibold mb-3 flex items-center gap-2">
                                                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                                                    Step 3 Data:
                                                </h6>
                                                
                                                @if($requestItem->answer)
                                                    <div class="mb-3">
                                                        <strong class="block text-slate-700 mb-1">Answer:</strong>
                                                        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                                                            <p class="text-slate-700">{{ $requestItem->answer }}</p>
                                                        </div>
                                                    </div>
                                                @endif
                                                
                                                @if($requestItem->a_hint_01)
                                                    <div class="mb-3">
                                                        <strong class="block text-slate-700 mb-1">Hint 01:</strong>
                                                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                                            <p class="text-slate-700">{{ $requestItem->a_hint_01 }}</p>
                                                        </div>
                                                    </div>
                                                @endif
                                                
                                                @if($requestItem->a_hint_02)
                                                    <div class="mb-3">
                                                        <strong class="block text-slate-700 mb-1">Hint 02:</strong>
                                                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                                            <p class="text-slate-700">{{ $requestItem->a_hint_02 }}</p>
                                                        </div>
                                                    </div>
                                                @endif
                                                
                                                @if($requestItem->a_hint_03)
                                                    <div class="mb-3">
                                                        <strong class="block text-slate-700 mb-1">Hint 03:</strong>
                                                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                                            <p class="text-slate-700">{{ $requestItem->a_hint_03 }}</p>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-400">Chưa có requests/questions. Chạy Step 2 để tạo.</p>
                    @endif
                </div>
            </div>

            <!-- Processing Status -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-amber-500 px-6 py-4">
                    <h5 class="text-white font-semibold flex items-center gap-2">
                        <i data-lucide="check-square" class="w-5 h-5"></i>
                        Trạng thái xử lý
                    </h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @php
                            $statuses = $reading->readingStatuses->pluck('prompt_step_id')->toArray();
                            $hasStep2 = in_array(2, $statuses);
                            $hasStep3 = in_array(3, $statuses);
                            $hasStep1 = $reading->passages->count() > 0;
                        @endphp
                        <div>
                            <div class="text-center p-4 border rounded-lg {{ $hasStep1 ? 'bg-emerald-100 border-emerald-300' : 'bg-slate-50 border-slate-200' }}">
                                <i data-lucide="{{ $hasStep1 ? 'check-circle' : 'circle' }}" class="w-8 h-8 mx-auto mb-2 {{ $hasStep1 ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <h6 class="font-semibold {{ $hasStep1 ? 'text-emerald-700' : 'text-slate-600' }}">Step 1</h6>
                                <p class="text-sm {{ $hasStep1 ? 'text-emerald-600' : 'text-slate-500' }}">{{ $hasStep1 ? 'Hoàn thành' : 'Chưa hoàn thành' }}</p>
                            </div>
                        </div>
                        <div>
                            <div class="text-center p-4 border rounded-lg {{ $hasStep2 ? 'bg-emerald-100 border-emerald-300' : 'bg-slate-50 border-slate-200' }}">
                                <i data-lucide="{{ $hasStep2 ? 'check-circle' : 'circle' }}" class="w-8 h-8 mx-auto mb-2 {{ $hasStep2 ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <h6 class="font-semibold {{ $hasStep2 ? 'text-emerald-700' : 'text-slate-600' }}">Step 2</h6>
                                <p class="text-sm {{ $hasStep2 ? 'text-emerald-600' : 'text-slate-500' }}">{{ $hasStep2 ? 'Hoàn thành' : 'Chưa hoàn thành' }}</p>
                            </div>
                        </div>
                        <div>
                            <div class="text-center p-4 border rounded-lg {{ $hasStep3 ? 'bg-emerald-100 border-emerald-300' : 'bg-slate-50 border-slate-200' }}">
                                <i data-lucide="{{ $hasStep3 ? 'check-circle' : 'circle' }}" class="w-8 h-8 mx-auto mb-2 {{ $hasStep3 ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <h6 class="font-semibold {{ $hasStep3 ? 'text-emerald-700' : 'text-slate-600' }}">Step 3</h6>
                                <p class="text-sm {{ $hasStep3 ? 'text-emerald-600' : 'text-slate-500' }}">{{ $hasStep3 ? 'Hoàn thành' : 'Chưa hoàn thành' }}</p>
                            </div>
                        </div>
                    </div>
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
    </script>
</x-lumos-app-layout>
