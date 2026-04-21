<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lumos Login - IELTS Checkmate</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom, #f8fafc 0%, #ffffff 100%);
        }
    </style>
</head>
<body class="text-slate-800 antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12">
        <!-- Back to Welcome Button -->
        <div class="w-full max-w-md mb-6">
            <a href="{{ url('/') }}" 
               class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 transition-colors text-sm font-medium">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Quay về trang chủ</span>
            </a>
        </div>

        <!-- Login Card -->
        <div class="w-full max-w-md bg-white rounded-xl shadow-lg border border-slate-200 overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-6">
                <div class="flex items-center justify-center gap-3 mb-2">
                    <div class="flex items-center justify-center w-12 h-12 bg-white/20 rounded-lg backdrop-blur-sm">
                        <i data-lucide="lock" class="w-6 h-6 text-white"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Lumos Login</h2>
                </div>
                <p class="text-center text-blue-100 text-sm">Đăng nhập vào hệ thống Lumos</p>
            </div>

            <!-- Body -->
            <div class="px-6 py-6">
                <!-- Error Messages -->
                @if (session()->has('error'))
                <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 flex-shrink-0"></i>
                    <span class="text-sm">{{ session('error') }}</span>
                </div>
                @endif

                @if ($errors->any())
                <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                    <div class="flex items-center gap-2 mb-2">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                        <span class="text-sm font-semibold">Có lỗi xảy ra:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-sm ml-7">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Login Form -->
                <form method="POST" action="{{ route('lumos.login.store') }}">
                    @csrf

                    <!-- Username Field -->
                    <div class="mb-4">
                        <label for="username" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="user" class="w-4 h-4 inline mr-1"></i>
                            Tên đăng nhập
                        </label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="{{ old('username') }}" 
                               required 
                               autofocus
                               class="w-full px-4 py-2.5 border {{ $errors->has('username') ? 'border-red-300 focus:border-red-500 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-200' }} rounded-lg text-sm focus:outline-none focus:ring-2 transition-all"
                               placeholder="Nhập tên đăng nhập">
                        @error('username')
                            <p class="mt-1.5 text-sm text-red-600 flex items-center gap-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Password Field -->
                    <div class="mb-4">
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="key" class="w-4 h-4 inline mr-1"></i>
                            Mật khẩu
                        </label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               required
                               class="w-full px-4 py-2.5 border {{ $errors->has('password') ? 'border-red-300 focus:border-red-500 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-200' }} rounded-lg text-sm focus:outline-none focus:ring-2 transition-all"
                               placeholder="Nhập mật khẩu">
                        @error('password')
                            <p class="mt-1.5 text-sm text-red-600 flex items-center gap-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="mb-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" 
                                   id="remember" 
                                   name="remember"
                                   class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500 focus:ring-2">
                            <span class="text-sm text-slate-700">Ghi nhớ đăng nhập</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-colors shadow-sm shadow-blue-200 flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-5 h-5"></i>
                        <span>Đăng nhập</span>
                    </button>
                </form>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 text-center">
                <p class="text-xs text-slate-500">
                    © {{ date('Y') }} IELTS Checkmate. All rights reserved.
                </p>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
