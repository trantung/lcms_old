<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('open_ai_context.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">AI Training</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Chỉnh sửa Context</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Chỉnh sửa Context</h1>
            <p class="text-slate-500 mt-1">Cập nhật thông tin AI Training context</p>
        </div>
    </x-slot>
 
    @include('open_ai_context.partials.styles')
    @include('open_ai_context.partials.structured_editor_styles')
    
    @php
        $user_id = Auth::user()->id ?? null;
    @endphp
    <div id="user-data" data-user-id="{{ $user_id }}"></div>
    
    <div class="p-8">
        <div class="mb-6">
            <a href="{{ route('open_ai_context.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('open_ai_context.update', $openAiContext->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="space-y-6">
                        <div>
                            <label for="categories" class="block text-sm font-semibold text-slate-700 mb-2">Categories</label>
                            <select name="categories[]" id="categories" multiple class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" 
                                        {{ in_array($category->id, $selectedCategoryIds) ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('name') border-red-500 @enderror" id="name" name="name" value="{{ old('name', $openAiContext->name) }}" required>
                            @error('name')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="image_url" class="block text-sm font-semibold text-slate-700 mb-2">
                                Image <span class="text-red-500">*</span>
                            </label>
                            <input type="file" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('image_url') border-red-500 @enderror" id="image_url" name="image_url">
                            @if(isset($openAiContext->image_url))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $openAiContext->image_url) }}" alt="Ảnh đã lưu" class="rounded-lg border border-slate-200" style="max-height: 200px;">
                                </div>
                            @endif
                            @error('image_url')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="prompt" class="block text-sm font-semibold text-slate-700 mb-2">
                                Prompt <span class="text-red-500">*</span>
                            </label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('prompt') border-red-500 @enderror" id="prompt" name="prompt" value="{{ old('prompt', $openAiContext->prompt) }}" required>
                            @error('prompt')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="system_role" class="block text-sm font-semibold text-slate-700 mb-2">
                                System role <span class="text-red-500">*</span>
                            </label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('system_role') border-red-500 @enderror" id="system_role" name="system_role" value="{{ old('system_role', $openAiContext->system_role) }}">
                            @error('system_role')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="user_role" class="block text-sm font-semibold text-slate-700 mb-2">
                                User role <span class="text-red-500">*</span>
                            </label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('user_role') border-red-500 @enderror" id="user_role" name="user_role" value="{{ old('user_role', $openAiContext->user_role) }}">
                            @error('user_role')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="greeting" class="block text-sm font-semibold text-slate-700 mb-2">
                                Greeting <span class="text-red-500">*</span>
                            </label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('greeting') border-red-500 @enderror" id="greeting" name="greeting" value="{{ old('greeting', $openAiContext->greeting) }}">
                            @error('greeting')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="context" class="block text-sm font-semibold text-slate-700 mb-2">
                                Context <span class="text-red-500">*</span>
                            </label>
                            <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none @error('context') border-red-500 @enderror" id="context" name="context" rows="4">{{ old('context', $openAiContext->context) }}</textarea>
                            @error('context')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Thay thế phần Context AI cũ bằng partial mới -->
                        @include('open_ai_context.partials.context_ai_structured_editor')

                        <!-- Replace individual task fields with the task editor -->
                        @include('open_ai_context.partials.task_editor')

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Level</label>
                            <div class="flex flex-wrap gap-4">
                                @php
                                    $levels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
                                    // Chuyển đổi chuỗi JSON từ database thành mảng PHP
                                    $oldLevels = old('level', json_decode($openAiContext->level, true) ?? []);
                                @endphp
                                @foreach($levels as $level)
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="level[]" id="level_{{ $level }}" value="{{ $level }}" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" @if(in_array($level, $oldLevels)) checked @endif>
                                        <span class="text-sm text-slate-700">{{ $level }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('level')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="level_ai_voice" class="block text-sm font-semibold text-slate-700 mb-2">
                                Level AI Voice <span class="text-red-500">*</span>
                            </label>
                            <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('level_ai_voice') border-red-500 @enderror" id="level_ai_voice" name="level_ai_voice" required>
                                <option value="">Chọn level AI voice</option>
                                @php
                                    $aiVoiceLevels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
                                    $oldAiVoiceLevel = old('level_ai_voice', $openAiContext->level_ai_voice ?? '');
                                @endphp
                                @foreach($aiVoiceLevels as $level)
                                    <option value="{{ $level }}" {{ $oldAiVoiceLevel == $level ? 'selected' : '' }}>{{ $level }}</option>
                                @endforeach
                            </select>
                            @error('level_ai_voice')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-semibold text-slate-700 mb-2">Status</label>
                            <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('status') border-red-500 @enderror" id="status" name="status">
                                <option value="1" {{ old('status', $openAiContext->status) == '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ old('status', $openAiContext->status) == '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
                            <button type="submit" class="flex items-center gap-2 px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                Cập nhật
                            </button>
                            <a href="{{ route('open_ai_context.index') }}" class="flex items-center gap-2 px-6 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                                <i data-lucide="x" class="w-4 h-4"></i>
                                Hủy
                            </a>
                        </div>
                    </div>
                </form>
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

    <!-- @include('open_ai_context.partials.scripts') -->
    @include('open_ai_context.partials.structured_editor_scripts')
    @include('open_ai_context.partials.task_editor_scripts')
</x-app-layout>
