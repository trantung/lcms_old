<x-lumos-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Chi tiết Câu Hỏi #') . $question->id }}
            </h2>
            <div class="space-x-2">
                <a href="{{ route('lumos.admin.readings.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    ← Quay lại
                </a>
                <a href="{{ route('lumos.admin.readings.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    ➕ Tạo mới
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="space-y-6">
                <!-- Question Info Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">Thông tin Câu Hỏi</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">ID:</label>
                                <p class="mt-1 text-sm text-gray-900">{{ $question->id }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">EMS ID:</label>
                                <p class="mt-1 text-sm text-gray-900">{{ $question->ems_id ?? '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Loại:</label>
                                <p class="mt-1">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $question->type == 'multiple_choice' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $question->type ?? 'N/A' }}
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Ngày tạo:</label>
                                <p class="mt-1 text-sm text-gray-900">{{ $question->created_at->format('d/m/Y H:i:s') }}</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nội dung Câu Hỏi:</label>
                            <div class="bg-gray-50 p-4 rounded-md">
                                <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ $question->content }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Answers Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">
                            Câu Trả Lời ({{ $question->answers->count() }})
                        </h3>
                        @if($question->answers->count() > 0)
                            <div class="space-y-3">
                                @foreach($question->answers as $index => $answer)
                                    <div class="border-l-4 border-indigo-500 bg-indigo-50 p-4 rounded">
                                        <div class="flex justify-between items-start">
                                            <div class="flex-1">
                                                <span class="text-sm font-medium text-indigo-800">Câu trả lời #{{ $index + 1 }}</span>
                                                <p class="mt-1 text-sm text-gray-900">{{ $answer->content }}</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500">Chưa có câu trả lời</p>
                        @endif
                    </div>
                </div>

                <!-- Hint Card -->
                @if($hint)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">Hint</h3>
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
                            <h4 class="font-medium text-yellow-800 mb-2">{{ $hint->title }}</h4>
                            <div class="text-sm text-gray-700">
                                @if(is_array($hint->content))
                                    <pre class="whitespace-pre-wrap">{{ json_encode($hint->content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    <p>{{ $hint->content }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Student History Card -->
                @if($studentHistories->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 text-gray-800">
                            Lịch sử Học sinh ({{ $studentHistories->count() }})
                        </h3>
                        <div class="space-y-3">
                            @foreach($studentHistories as $history)
                                <div class="border border-gray-200 rounded-md p-4">
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="text-sm font-medium text-gray-700">Student ID: {{ $history->student_id }}</span>
                                        <span class="text-xs text-gray-500">{{ $history->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                    @if($history->content)
                                        <div class="text-sm text-gray-600 mb-2">
                                            <strong>Content:</strong>
                                            <pre class="mt-1 text-xs bg-gray-50 p-2 rounded overflow-x-auto">{{ json_encode($history->content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                    @endif
                                    @if($history->feedback)
                                        <div class="text-sm text-gray-600">
                                            <strong>Feedback:</strong>
                                            <p class="mt-1 whitespace-pre-wrap">{{ $history->feedback }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-lumos-app-layout>

