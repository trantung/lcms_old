<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lesson-steps.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lesson Steps</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Upload JSON</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Upload JSON Course Structure</h1>
            <p class="text-slate-500 mt-1">Gửi file JSON mô tả course để generate lesson steps bằng OpenAI</p>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                        <div class="flex items-center gap-2 mb-2">
                            <i data-lucide="alert-circle" class="w-5 h-5"></i>
                            <span class="font-semibold">Có lỗi xảy ra:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('lesson-steps.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            File JSON <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="file"
                            name="json_file"
                            accept="application/json"
                            class="block w-full text-sm text-slate-500
                                   file:mr-4 file:py-2 file:px-4
                                   file:rounded-lg file:border-0
                                   file:text-sm file:font-semibold
                                   file:bg-blue-50 file:text-blue-700
                                   hover:file:bg-blue-100"
                            required>
                        <p class="text-xs text-slate-500 mt-1">
                            Cấu trúc JSON phải giống với format của API (course.id, course.title, course.sections[].lessons[]...)
                        </p>
                        <div class="mt-3">
                            <a href="{{ route('lesson-steps.sample') }}" class="inline-flex items-center gap-2 px-3 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium border border-slate-200 transition-colors">
                                <i data-lucide="download" class="w-4 h-4"></i>
                                Download sample JSON
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Min steps mỗi lesson</label>
                            <input
                                type="number"
                                name="min_steps"
                                value="{{ old('min_steps', 3) }}"
                                min="1"
                                max="20"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Max steps mỗi lesson</label>
                            <input
                                type="number"
                                name="max_steps"
                                value="{{ old('max_steps', 6) }}"
                                min="1"
                                max="20"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-800">
                        <div class="flex items-start gap-2">
                            <i data-lucide="info" class="w-5 h-5 mt-0.5"></i>
                            <div>
                                <p class="font-semibold mb-1">Lưu ý:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Hệ thống sẽ tự động tạo <code>course_id</code> mới nếu trùng với course_id đã tồn tại.</li>
                                    <li>Mỗi lesson sẽ được generate step-by-step content bằng OpenAI.</li>
                                    <li>Bạn có thể theo dõi tiến trình và kết quả tại trang Lesson Steps.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('lesson-steps.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            Hủy
                        </a>
                        <button
                            type="submit"
                            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            Gửi generate steps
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
