<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Danh sách Readings</span>
            </nav>
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Lumos - Danh sách Readings</h1>
                    <p class="text-slate-500 mt-1">Quản lý danh sách câu hỏi đọc hiểu</p>
                </div>
                <a href="{{ route('lumos.admin.readings.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Tạo Reading Mới
                </a>
            </div>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="w-full mx-auto">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <!-- Success Message -->
                    @if(session('success'))
                        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                            <div class="flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                                <span class="font-semibold">{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Error Message -->
                    @if(session('error'))
                        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                            <div class="flex items-center gap-2">
                                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                                <span class="font-semibold">{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Search Form -->
                    <div class="bg-slate-50 rounded-lg p-4 mb-6 border border-slate-200">
                        <form method="GET" action="{{ route('lumos.admin.readings.index') }}">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-5">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Tìm kiếm</label>
                                    <input type="text" 
                                           name="search" 
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                           placeholder="Tìm kiếm theo tên bài đọc..." 
                                           value="{{ request('search') }}">
                                </div>
                                <div class="md:col-span-3">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Loại</label>
                                    <select name="type" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Tất cả loại</option>
                                        <option value="multiple_choice" {{ request('type') == 'multiple_choice' ? 'selected' : '' }}>Multiple Choice</option>
                                        <option value="manual" {{ request('type') == 'manual' ? 'selected' : '' }}>Manual</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                                        <i data-lucide="search" class="w-4 h-4 inline"></i>
                                        Tìm kiếm
                                    </button>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                    <a href="{{ route('lumos.admin.readings.index') }}" class="block w-full px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-medium transition-colors text-center">
                                        <i data-lucide="rotate-ccw" class="w-4 h-4 inline"></i>
                                        Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Table -->
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="bg-slate-50 px-4 py-3 border-b border-slate-200">
                            <h5 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                                <i data-lucide="list" class="w-4 h-4"></i>
                                Danh sách Câu Hỏi
                            </h5>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider" style="width: 80px;">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tên bài đọc</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider" style="width: 150px;">Ngày tạo</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider" style="width: 150px;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    @forelse($questions as $question)
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-4 py-4 whitespace-nowrap text-sm font-semibold text-slate-600">#{{ $question->id }}</td>
                                            <td class="px-4 py-4 text-sm text-slate-900">
                                                @if($question->title)
                                                    <div class="truncate max-w-md" title="{{ $question->title }}">
                                                        {{ $question->title }}
                                                    </div>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-500">
                                                {{ $question->created_at ? $question->created_at->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm">
                                                <div class="flex items-center gap-2">
                                                    <div class="prompt-buttons-container" data-reading-id="{{ $question->id }}">
                                                        @php
                                                            $promptStatuses = $question->prompt_statuses ?? [];
                                                            $hasPrompt2 = in_array(2, $promptStatuses);
                                                            $hasPrompt3 = in_array(3, $promptStatuses);
                                                            $allFinished = $hasPrompt2 && $hasPrompt3;
                                                        @endphp
                                                        <!-- Prompt buttons - shown when not all finished -->
                                                        <div class="flex items-center gap-1 prompt-buttons" style="{{ $allFinished ? 'display: none;' : '' }}">
                                                            <button type="button" 
                                                                    class="prompt-btn px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium cursor-not-allowed" 
                                                                    data-prompt="1" 
                                                                    data-status="finish" 
                                                                    disabled>
                                                                <i data-lucide="check-circle" class="w-3 h-3 inline"></i> Prompt 1
                                                            </button>
                                                            <button type="button" 
                                                                    class="prompt-btn px-2 py-1 {{ $hasPrompt2 ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700 hover:bg-blue-200' }} rounded text-xs font-medium transition-colors" 
                                                                    data-prompt="2" 
                                                                    data-status="{{ $hasPrompt2 ? 'finish' : 'click' }}"
                                                                    {{ $hasPrompt2 ? 'disabled' : '' }}>
                                                                <i data-lucide="{{ $hasPrompt2 ? 'check-circle' : 'play-circle' }}" class="w-3 h-3 inline"></i> Prompt 2
                                                            </button>
                                                            <button type="button" 
                                                                    class="prompt-btn px-2 py-1 {{ $hasPrompt3 ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700 hover:bg-blue-200' }} rounded text-xs font-medium transition-colors" 
                                                                    data-prompt="3" 
                                                                    data-status="{{ $hasPrompt3 ? 'finish' : 'click' }}"
                                                                    {{ $hasPrompt3 ? 'disabled' : '' }}>
                                                                <i data-lucide="{{ $hasPrompt3 ? 'check-circle' : 'play-circle' }}" class="w-3 h-3 inline"></i> Prompt 3
                                                            </button>
                                                        </div>
                                                        <!-- Status badge - shown when all finished -->
                                                        <span class="inline-flex items-center px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium all-finished-badge" style="{{ $allFinished ? 'display: inline-flex;' : 'display: none;' }}">
                                                            <i data-lucide="check-check" class="w-3 h-3 mr-1"></i>
                                                            Hoàn thành
                                                        </span>
                                                    </div>
                                                    <!-- Chi tiết button -->
                                                    <a href="{{ route('lumos.admin.readings.show', $question->id) }}" 
                                                       class="inline-flex items-center gap-1 px-2 py-1 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded text-xs font-medium transition-colors">
                                                        <i data-lucide="eye" class="w-3 h-3"></i>
                                                        Chi tiết
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-12 text-center">
                                                <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                                <p class="text-slate-500">Không có dữ liệu</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($questions->hasPages())
                            <div class="bg-slate-50 px-4 py-4 border-t border-slate-200">
                                <div class="flex justify-center">
                                    {{ $questions->appends(request()->query())->links() }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Handle prompt button clicks
            document.querySelectorAll('.prompt-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    const readingId = this.closest('.prompt-buttons-container').dataset.readingId;
                    const promptNumber = this.dataset.prompt;
                    const currentStatus = this.dataset.status;

                    // Only process if status is "click"
                    if (currentStatus !== 'click') {
                        return;
                    }

                    // Disable button and show loading
                    this.disabled = true;
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i data-lucide="loader-2" class="w-3 h-3 inline animate-spin"></i> Đang xử lý...';

                    // Re-initialize icons to show spinner
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }

                    // Determine API endpoint based on prompt number
                    let apiUrl = '';
                    if (promptNumber === '2') {
                        apiUrl = '/api/lumos/backend/readings/step2';
                    } else if (promptNumber === '3') {
                        apiUrl = '/api/lumos/backend/readings/step3';
                    } else {
                        // Fallback for prompt 1 or others
                        alert('Prompt không hợp lệ');
                        this.disabled = false;
                        this.innerHTML = originalHtml;
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                        return;
                    }

                    // Call API
                    fetch(apiUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            reading_id: parseInt(readingId)
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.code === 200) {
                            // Update button to finish status
                            this.dataset.status = 'finish';
                            this.classList.remove('bg-blue-100', 'text-blue-700', 'hover:bg-blue-200');
                            this.classList.add('bg-green-100', 'text-green-700', 'cursor-not-allowed');
                            this.innerHTML = '<i data-lucide="check-circle" class="w-3 h-3 inline"></i> Prompt ' + promptNumber;
                            this.disabled = true;

                            // Re-initialize icons
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }

                            // Check if all prompts are finished
                            checkAllFinished(readingId);
                            
                            // Reload page after 1 second to sync with database
                            setTimeout(function() {
                                window.location.reload();
                            }, 1000);
                        } else {
                            // Show error and re-enable button
                            alert('Có lỗi xảy ra: ' + (data.message || 'Unknown error'));
                            this.disabled = false;
                            this.innerHTML = originalHtml;
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Có lỗi xảy ra khi gọi API');
                        this.disabled = false;
                        this.innerHTML = originalHtml;
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                    });
                });
            });

            // Check if all prompts are finished
            function checkAllFinished(readingId) {
                const container = document.querySelector(`.prompt-buttons-container[data-reading-id="${readingId}"]`);
                if (!container) return;

                const buttons = container.querySelectorAll('[data-prompt]');
                let allFinished = true;

                buttons.forEach(function(button) {
                    if (button.dataset.status !== 'finish') {
                        allFinished = false;
                    }
                });

                if (allFinished) {
                    // Hide buttons and show status badge
                    const buttonsGroup = container.querySelector('.prompt-buttons');
                    const statusBadge = container.querySelector('.all-finished-badge');
                    
                    if (buttonsGroup) buttonsGroup.style.display = 'none';
                    if (statusBadge) statusBadge.style.display = 'inline-flex';
                }
            }

            // Initialize: check all finished status on page load
            document.querySelectorAll('.prompt-buttons-container').forEach(function(container) {
                const readingId = container.dataset.readingId;
                checkAllFinished(readingId);
            });
        });
    </script>
</x-lumos-app-layout>
