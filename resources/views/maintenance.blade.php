<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $maintenance->title ?? 'Đang bảo trì' }} - {{ config('app.name', 'Laravel') }}</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .maintenance-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .maintenance-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            max-width: 600px;
            width: 100%;
            padding: 3rem;
            text-align: center;
        }
        .pulse-animation {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: .5;
            }
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <div class="maintenance-card">
            <div class="mb-6">
                <div class="bg-blue-100 rounded-full p-6 w-24 h-24 mx-auto mb-4 flex items-center justify-center pulse-animation">
                    <i data-lucide="wrench" class="w-12 h-12 text-blue-600"></i>
                </div>
                <h1 class="text-3xl font-bold text-slate-900 mb-2">{{ $maintenance->title ?? 'Đang bảo trì hệ thống' }}</h1>
                @if($maintenance->message)
                    <div class="text-slate-600 text-lg mt-4 prose prose-sm max-w-none text-left">{!! $maintenance->message !!}</div>
                @else
                    <p class="text-slate-600 text-lg mt-4">Chúng tôi đang nâng cấp hệ thống để mang đến trải nghiệm tốt hơn cho bạn. Vui lòng quay lại sau.</p>
                @endif
            </div>
            
            <div class="mt-8 pt-8 border-t border-slate-200">
                <div class="flex flex-col items-center gap-4">
                    <div class="flex items-center gap-2 text-slate-500">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                        <span class="text-sm">Thời gian bảo trì: {{ $maintenance->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="text-sm text-slate-400">
                        <p>Cảm ơn bạn đã kiên nhẫn chờ đợi!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>
</html>
