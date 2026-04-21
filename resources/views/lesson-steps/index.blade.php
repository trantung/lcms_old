<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Lesson Steps</span>
            </nav>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Lesson Steps Courses</h1>
                    <p class="text-slate-500 mt-1">Danh sách các course đã upload dùng để generate lesson steps</p>
                </div>
                <a href="{{ route('lesson-steps.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Upload JSON mới
                </a>
            </div>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        <!-- Thống kê -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-slate-500 overflow-hidden">
                <div class="p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tổng số</p>
                    <p class="text-2xl font-bold text-slate-900">{{ $totalCount }}</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-green-500 overflow-hidden">
                <div class="p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Hoàn thành</p>
                    <p class="text-2xl font-bold text-green-600">{{ $completedCount }}</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-yellow-500 overflow-hidden">
                <div class="p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Đang xử lý</p>
                    <p class="text-2xl font-bold text-yellow-600">{{ $processingCount }}</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-slate-400 overflow-hidden">
                <div class="p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Chờ xử lý</p>
                    <p class="text-2xl font-bold text-slate-700">{{ $pendingCount }}</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-red-500 overflow-hidden">
                <div class="p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Lỗi</p>
                    <p class="text-2xl font-bold text-red-600">{{ $failedCount }}</p>
                </div>
            </div>
        </div>

        <!-- Form lọc -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <form method="GET" action="{{ route('lesson-steps.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Course ID</label>
                        <input
                            type="text"
                            name="course_id"
                            value="{{ request('course_id') }}"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Nhập course_id...">
                    </div>
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center gap-2">
                            <i data-lucide="search" class="w-4 h-4"></i>
                            Lọc
                        </button>
                        <a href="{{ route('lesson-steps.index') }}" class="px-3 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-medium flex items-center gap-2">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bảng danh sách course -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Course ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Course Title</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Lessons</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Completed</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Last Updated</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @forelse($courses as $course)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-sm text-slate-800 font-semibold">{{ $course->course_id }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <div class="font-medium">{{ $course->course_title }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    {{ $course->lesson_count }} lessons
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    {{ $course->completed_lessons }} completed
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-500 whitespace-nowrap">
                                    {{ $course->last_updated ? \Carbon\Carbon::parse($course->last_updated)->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('lesson-steps.course.show', $course->course_id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-medium transition-colors">
                                            <i data-lucide=\"eye\" class=\"w-4 h-4\"></i>
                                            Chi tiết
                                        </a>
                                        <button type="button" onclick="openSyncModal('{{ $course->course_id }}', '{{ addslashes($course->course_title) }}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-xs font-medium transition-colors">
                                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                            Sync Moodle
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                    <p class="text-slate-500">Chưa có course nào</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($courses->hasPages())
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                    <div class="flex justify-center">
                        {{ $courses->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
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
                        Bạn có chắc chắn muốn đồng bộ course <span class="font-semibold text-slate-900" id="modalCourseId"></span> sang Moodle không?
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
                    <form action="" method="POST" id="syncForm">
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

        function openSyncModal(courseId, courseTitle) {
            const modal = document.getElementById('syncModal');
            const modalCourseId = document.getElementById('modalCourseId');
            const syncForm = document.getElementById('syncForm');
            
            modalCourseId.textContent = courseId;
            syncForm.action = '{{ route("lesson-steps.course.sync-moodle", ":id") }}'.replace(':id', courseId);
            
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
