<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('video-ai.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Video AI Manager</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('video-ai.user-files', $userId) }}" class="hover:text-blue-600 cursor-pointer transition-colors">JSON Files</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Edit</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Edit JSON File</h1>
            <p class="text-slate-500 mt-1">{{ $fileName }}</p>
        </div>
    </x-slot>
    
    @include('video-ai.partials.styles')
    @php
        $user_id = Auth::user()->id ?? null;
    @endphp
    <div id="user-data" data-user-id="{{ $user_id }}"></div>
    
    <div class="p-8">
        <div class="mb-6">
            <a href="{{ route('video-ai.user-files', $userId) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back to Files
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('video-ai.update', [$userId, $fileName]) }}" method="POST">
                    @csrf
                    
                    <div class="space-y-6">
                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">Video Name</label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('name') border-red-500 @enderror" 
                                id="name" name="name" value="{{ old('name', $name) }}" required>
                            @error('name')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="topic" class="block text-sm font-semibold text-slate-700 mb-2">Video Topic</label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('topic') border-red-500 @enderror" 
                                id="topic" name="topic" value="{{ old('topic', $topic) }}">
                            @error('topic')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="videoId" class="block text-sm font-semibold text-slate-700 mb-2">Video ID</label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('videoId') border-red-500 @enderror" 
                                id="videoId" name="videoId" value="{{ old('videoId', $videoId) }}">
                            @error('videoId')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="json-editor" class="block text-sm font-semibold text-slate-700 mb-2">JSON Content</label>
                            <textarea id="json-editor" name="content" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none @error('content') border-red-500 @enderror" 
                                    rows="15">{{ old('content', $content) }}</textarea>
                            @error('content')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="flex justify-between items-center pt-4 border-t border-slate-200">
                            <button type="button" class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors" id="format-json">
                                <i data-lucide="code" class="w-4 h-4"></i>
                                Format JSON
                            </button>
                            <button type="submit" class="flex items-center gap-2 px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                Save Changes
                            </button>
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

    @include('video-ai.partials.scripts')
</x-app-layout>
