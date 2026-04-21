<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lesson-steps.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lesson Steps</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Course: {{ $courseId }}</span>
            </nav>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">{{ $courseTitle }}</h1>
                    <p class="text-slate-500 mt-1">Danh sách lessons và sections của course</p>
                    @if(isset($moodleCourseId) && $moodleCourseId)
                        <p class="text-sm text-emerald-600 mt-1">
                            <i data-lucide="check-circle" class="w-4 h-4 inline"></i>
                            Moodle Course ID: {{ $moodleCourseId }}
                        </p>
                    @endif
                </div>
                <button type="button" onclick="openSyncModal()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium flex items-center gap-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    Sync Moodle
                </button>
            </div>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3 flex-1">
                        <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 mt-0.5 flex-shrink-0"></i>
                        <div class="flex-1">
                            <div class="font-semibold text-emerald-900 mb-1">Thành công</div>
                            <div class="text-sm">{{ session('success') }}</div>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 flex-shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3 flex-1">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0"></i>
                        <div class="flex-1">
                            <div class="font-semibold text-red-900 mb-1">Lỗi đồng bộ</div>
                            <div class="text-sm">{!! session('error') !!}</div>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-red-600 hover:text-red-800 flex-shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @forelse($sections as $section)
                    <div class="mb-8 last:mb-0">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h2 class="text-xl font-semibold text-slate-900">Section: {{ $section['title'] ?? 'N/A' }}</h2>
                                <p class="text-xs text-slate-500">Order: {{ $section['order'] ?? '-' }} | ID: {{ $section['id'] ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="border border-slate-200 rounded-lg overflow-hidden">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Lesson ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Lesson Title</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Steps</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Sync Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Moodle IDs</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    @forelse($section['lessons'] as $lesson)
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-4 py-3 text-sm text-slate-800 font-semibold">{{ $lesson['lesson_id'] }}</td>
                                            <td class="px-4 py-3 text-sm text-slate-700">{{ $lesson['lesson_title'] }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @php
                                                    $statusColors = [
                                                        'pending' => 'bg-slate-100 text-slate-800',
                                                        'processing' => 'bg-yellow-100 text-yellow-800',
                                                        'completed' => 'bg-green-100 text-green-800',
                                                        'failed' => 'bg-red-100 text-red-800',
                                                    ];
                                                    $status = $lesson['status'] ?? 'pending';
                                                @endphp
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $statusColors[$status] ?? 'bg-slate-100 text-slate-800' }}">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-slate-700">
                                                {{ $lesson['steps_count'] }} steps
                                            </td>
                                            <td class="px-4 py-3">
                                                @php
                                                    $syncStatus = $lesson['sync_status'] ?? null;
                                                    $syncStatusColors = [
                                                        'pending' => 'bg-slate-100 text-slate-800',
                                                        'processing' => 'bg-yellow-100 text-yellow-800',
                                                        'completed' => 'bg-green-100 text-green-800',
                                                        'failed' => 'bg-red-100 text-red-800',
                                                    ];
                                                @endphp
                                                @if($syncStatus)
                                                    <div class="flex flex-col gap-1">
                                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $syncStatusColors[$syncStatus] ?? 'bg-slate-100 text-slate-800' }}">
                                                            {{ ucfirst($syncStatus) }}
                                                        </span>
                                                        @if($syncStatus === 'failed' && !empty($lesson['error_message']))
                                                            <div class="text-xs text-red-600 mt-1 max-w-xs" title="{{ $lesson['error_message'] }}">
                                                                <i data-lucide="alert-circle" class="w-3 h-3 inline"></i>
                                                                {{ Str::limit($lesson['error_message'], 50) }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                                        Chưa sync
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-slate-600">
                                                @if($lesson['moodle_activity_id'] || $lesson['moodle_section_id'])
                                                    <div class="space-y-1">
                                                        @if($lesson['moodle_section_id'])
                                                            <div class="text-xs">
                                                                <span class="font-medium">Section:</span> {{ $lesson['moodle_section_id'] }}
                                                            </div>
                                                        @endif
                                                        @if($lesson['moodle_activity_id'])
                                                            <div class="text-xs">
                                                                <span class="font-medium">Activity:</span> {{ $lesson['moodle_activity_id'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-xs text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-slate-700">
                                                <a href="{{ route('lesson-steps.lesson.show', [$courseId, $lesson['lesson_id']]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-medium transition-colors">
                                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                                    Xem chi tiết
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-4 text-center text-sm text-slate-500">Không có lesson nào trong section này</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <p class="text-slate-500">Không có dữ liệu section nào cho course này.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Sync Modal -->
    <div id="syncModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold text-slate-900">Xác nhận đồng bộ</h3>
                    <button type="button" onclick="closeSyncModal()" class="text-slate-400 hover:text-slate-600 transition-colors">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <div class="mb-6">
                    <p class="text-sm text-slate-600 mb-3">
                        Bạn có chắc chắn muốn đồng bộ course <span class="font-semibold text-slate-900">{{ $courseId }}</span> sang Moodle không?
                    </p>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <div class="flex items-start gap-2">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600 mt-0.5 flex-shrink-0"></i>
                            <div class="text-xs text-blue-800">
                                <p class="font-semibold mb-1">Lưu ý:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Tất cả lessons phải ở trạng thái "Completed"</li>
                                    <li>Quá trình sync sẽ chạy trong background</li>
                                    <li>Vui lòng refresh trang để xem kết quả</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeSyncModal()" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                        Hủy
                    </button>
                    <form action="{{ route('lesson-steps.course.sync-moodle', $courseId) }}" method="POST" id="syncForm">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium flex items-center gap-2">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            Đồng bộ ngay
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        function openSyncModal() {
            const modal = document.getElementById('syncModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            
            // Re-initialize icons after showing modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeSyncModal() {
            const modal = document.getElementById('syncModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        // Close modal when clicking outside
        document.getElementById('syncModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeSyncModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSyncModal();
            }
        });
    </script>
</x-app-layout>
