<<<<<<< HEAD
@extends('layouts.app')
=======
<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-slate-500 mt-1">Chào mừng trở lại, {{ Auth::user()->name ?? 'User' }}!</p>
        </div>
    </x-slot>

    <div class="p-8">
        <!-- Quick Actions Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Video Generation Card -->
            @if(Route::has('video-generation.index'))
            <a href="{{ route('video-generation.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-blue-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3 group-hover:bg-blue-200 transition-colors">
                                <i data-lucide="video" class="w-8 h-8 text-blue-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-blue-600 transition-colors">Video Generation</h3>
                                <p class="text-sm text-slate-500 mt-1">Tạo video từ ảnh và text</p>
                            </div>
                        </div>
                        <div class="flex items-center text-blue-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif

            <!-- Video AI Card -->
            @if(Route::has('video-ai.index'))
            <a href="{{ route('video-ai.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-purple-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3 group-hover:bg-purple-200 transition-colors">
                                <i data-lucide="film" class="w-8 h-8 text-purple-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-purple-600 transition-colors">Video AI Manager</h3>
                                <p class="text-sm text-slate-500 mt-1">Quản lý training videos</p>
                            </div>
                        </div>
                        <div class="flex items-center text-purple-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif

            <!-- Open AI Context Card -->
            @if(Route::has('open_ai_context.index'))
            <a href="{{ route('open_ai_context.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-emerald-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-emerald-100 rounded-lg p-3 group-hover:bg-emerald-200 transition-colors">
                                <i data-lucide="message-square" class="w-8 h-8 text-emerald-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-emerald-600 transition-colors">Open AI Context</h3>
                                <p class="text-sm text-slate-500 mt-1">Quản lý context AI</p>
                            </div>
                        </div>
                        <div class="flex items-center text-emerald-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif

            <!-- Quotes Card -->
            @if(Route::has('quotes.index'))
            <a href="{{ route('quotes.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-amber-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-amber-100 rounded-lg p-3 group-hover:bg-amber-200 transition-colors">
                                <i data-lucide="quote" class="w-8 h-8 text-amber-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-amber-600 transition-colors">Quotes</h3>
                                <p class="text-sm text-slate-500 mt-1">Quản lý quotes</p>
                            </div>
                        </div>
                        <div class="flex items-center text-amber-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif

            <!-- Contacts Card -->
            @if(Route::has('contacts.index'))
            <a href="{{ route('contacts.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-indigo-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-indigo-100 rounded-lg p-3 group-hover:bg-indigo-200 transition-colors">
                                <i data-lucide="users" class="w-8 h-8 text-indigo-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-indigo-600 transition-colors">Contacts CRM</h3>
                                <p class="text-sm text-slate-500 mt-1">Quản lý contacts</p>
                            </div>
                        </div>
                        <div class="flex items-center text-indigo-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif

            <!-- Lesson Steps Card -->
            @if(Route::has('lesson-steps.index'))
            <a href="{{ route('lesson-steps.index') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-teal-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-teal-100 rounded-lg p-3 group-hover:bg-teal-200 transition-colors">
                                <i data-lucide="book-open" class="w-8 h-8 text-teal-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-teal-600 transition-colors">Lesson Steps</h3>
                                <p class="text-sm text-slate-500 mt-1">Quản lý bài học và bước học</p>
                            </div>
                        </div>
                        <div class="flex items-center text-teal-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
            @endif
        </div>

        <!-- Welcome Message Card -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 bg-slate-100 rounded-full p-4">
                        <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">{{ __("You're logged in!") }}</h2>
                        <p class="text-slate-500 mt-1">Bạn đã đăng nhập thành công vào hệ thống.</p>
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
</x-app-layout>
>>>>>>> production
