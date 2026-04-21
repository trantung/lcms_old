<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lesson-steps.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lesson Steps</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('lesson-steps.course.show', $courseId) }}" class="hover:text-blue-600 cursor-pointer transition-colors">Course: {{ $courseId }}</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Lesson: {{ $lessonStep->lesson_title }}</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">{{ $lessonStep->lesson_title }}</h1>
            <p class="text-slate-500 mt-1">Chi tiết các bước (steps) cho lesson này</p>
        </div>
    </x-slot>

    <div class="p-8 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <div class="mb-4 text-sm text-slate-600">
                    <p><span class="font-semibold">Course ID:</span> {{ $lessonStep->course_id }}</p>
                    <p><span class="font-semibold">Section:</span> {{ $lessonStep->section_title }} (Order: {{ $lessonStep->section_order ?? '-' }})</p>
                    <p><span class="font-semibold">Lesson ID:</span> {{ $lessonStep->lesson_id }}</p>
                    <p><span class="font-semibold">Status:</span>
                        @php
                            $statusColors = [
                                'pending' => 'bg-slate-100 text-slate-800',
                                'processing' => 'bg-yellow-100 text-yellow-800',
                                'completed' => 'bg-green-100 text-green-800',
                                'failed' => 'bg-red-100 text-red-800',
                            ];
                            $status = $lessonStep->status ?? 'pending';
                        @endphp
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $statusColors[$status] ?? 'bg-slate-100 text-slate-800' }}">
                            {{ ucfirst($status) }}
                        </span>
                    </p>
                </div>

                @php
                    $steps = is_array($lessonStep->steps) ? $lessonStep->steps : [];
                @endphp

                @if(empty($steps))
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-600">
                        Chưa có steps nào được generate cho lesson này.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($steps as $step)
                            <div class="border border-slate-200 rounded-lg p-4 bg-slate-50">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-semibold">
                                            {{ $step['step_order'] ?? $loop->iteration }}
                                        </span>
                                        <h3 class="text-sm font-semibold text-slate-900">{{ $step['title'] ?? 'Step ' . ($step['step_order'] ?? $loop->iteration) }}</h3>
                                    </div>
                                </div>
                                <div class="mt-2 text-sm text-slate-700 whitespace-pre-line">
                                    {{ $step['content'] ?? '' }}
                                </div>
                            </div>
                        @endforeach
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
