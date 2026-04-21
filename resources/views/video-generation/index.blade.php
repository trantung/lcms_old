<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Video Generation</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Video Generation</h1>
            <p class="text-slate-500 mt-1">Tạo Video từ Ảnh và Text</p>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                
                <!-- Success Message -->
                @if (session('success'))
                    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                            <span class="font-semibold">{{ session('success') }}</span>
                        </div>
                        @if (session('episode_data'))
                            <div class="mt-3 pt-3 border-t border-emerald-200 text-sm space-y-1">
                                <p><strong>Story ID:</strong> {{ session('episode_data')['story_id'] }}</p>
                                <p><strong>Episode Number:</strong> {{ session('episode_data')['episode_number'] }}</p>
                                @if (session('episode_data')['video_path'])
                                    <p><strong>Video Path:</strong> {{ session('episode_data')['video_path'] }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Error Message -->
                @if (session('error'))
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                            <div class="flex-1">
                                <h3 class="font-bold text-lg mb-2">Lỗi xảy ra!</h3>
                                <p class="text-sm whitespace-pre-line">{{ session('error') }}</p>
                            </div>
                        </div>
                    </div>
                @endif
                
                <!-- Validation Errors -->
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                            <div class="flex-1">
                                <h3 class="font-bold text-lg mb-2">Vui lòng kiểm tra lại thông tin:</h3>
                                <ul class="list-disc list-inside text-sm space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('video-generation.store') }}" method="POST" enctype="multipart/form-data" id="videoForm">
                    @csrf
                    
                    <div class="space-y-6">
                        <!-- Image Upload -->
                        <div>
                            <label for="image" class="block text-sm font-semibold text-slate-700 mb-2">
                                Upload Ảnh <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1 flex justify-center px-6 pt-8 pb-8 border-2 border-dashed border-slate-300 rounded-lg hover:border-blue-400 transition-colors bg-slate-50">
                                <div class="space-y-3 text-center">
                                    <i data-lucide="upload" class="w-12 h-12 mx-auto text-slate-400"></i>
                                    <div class="flex items-center justify-center text-sm text-slate-600">
                                        <label for="image" class="relative cursor-pointer bg-white rounded-lg font-medium text-blue-600 hover:text-blue-500 px-4 py-2 border border-blue-300 hover:border-blue-400 transition-colors">
                                            <span>Chọn file ảnh</span>
                                            <input id="image" name="image" type="file" accept="image/*" class="sr-only" required>
                                        </label>
                                        <span class="ml-2">hoặc kéo thả vào đây</span>
                                    </div>
                                    <p class="text-xs text-slate-500">PNG, JPG, GIF lên đến 10MB</p>
                                    <div id="imagePreview" class="mt-4 hidden">
                                        <img id="previewImg" src="" alt="Preview" class="max-h-48 mx-auto rounded-lg shadow-sm border border-slate-200">
                                    </div>
                                </div>
                            </div>
                            @error('image')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Text/Prompt Input -->
                        <div>
                            <label for="text" class="block text-sm font-semibold text-slate-700 mb-2">
                                Prompt mô tả video <span class="text-red-500">*</span>
                            </label>
                            <textarea 
                                id="text" 
                                name="text" 
                                rows="6" 
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                                placeholder="Ví dụ: Đây là hình ảnh sóc tham khảo, tôi muốn có clip về sóc nhỏ trong rừng leo cây và chạy nhảy"
                                required
                            >{{ old('text') }}</textarea>
                            <p class="mt-2 text-sm text-slate-500">
                                Mô tả chi tiết video bạn muốn tạo. Prompt này sẽ được gửi trực tiếp đến video generation API cùng với ảnh.
                                <br><strong>Ví dụ:</strong> "Đây là hình ảnh sóc tham khảo, tôi muốn có clip về sóc nhỏ trong rừng leo cây và chạy nhảy"
                            </p>
                            @error('text')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Story ID (Optional) -->
                        <div>
                            <label for="story_id" class="block text-sm font-semibold text-slate-700 mb-2">
                                Story ID (Tùy chọn)
                            </label>
                            <input 
                                type="text" 
                                id="story_id" 
                                name="story_id" 
                                value="{{ old('story_id') }}"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Để trống để tự động tạo Story ID mới"
                            >
                            <p class="mt-2 text-sm text-slate-500">Nếu để trống, hệ thống sẽ tự động tạo Story ID mới. Nếu nhập Story ID có sẵn, episode mới sẽ tiếp nối từ episode cuối cùng.</p>
                            @error('story_id')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Episode Number (Optional) -->
                        <div>
                            <label for="episode_number" class="block text-sm font-semibold text-slate-700 mb-2">
                                Episode Number (Tùy chọn)
                            </label>
                            <input 
                                type="number" 
                                id="episode_number" 
                                name="episode_number" 
                                value="{{ old('episode_number') }}"
                                min="1"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Để trống để tự động tăng số episode"
                            >
                            <p class="mt-2 text-sm text-slate-500">Nếu để trống, hệ thống sẽ tự động tăng số episode dựa trên Story ID.</p>
                            @error('episode_number')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Submit Button -->
                        <div class="flex items-center justify-end pt-6 border-t border-slate-200">
                            <button 
                                type="submit" 
                                id="submitBtn"
                                class="inline-flex items-center gap-2 px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white text-base font-semibold rounded-lg shadow-sm shadow-blue-200 focus:outline-none focus:ring-4 focus:ring-blue-300 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200"
                            >
                                <i id="loadingSpinner" class="hidden animate-spin w-5 h-5" data-lucide="loader-2"></i>
                                <i id="videoIcon" class="w-5 h-5" data-lucide="video"></i>
                                <span id="submitText">Tạo Video Episode</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- User Info -->
                <div class="mt-8 pt-6 border-t border-slate-200">
                    <p class="text-sm text-slate-500">
                        Đăng nhập bởi: <strong class="text-slate-700">{{ Auth::user()->name ?? Auth::user()->email }}</strong>
                    </p>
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

        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    const previewImg = document.getElementById('previewImg');
                    previewImg.src = e.target.result;
                    preview.classList.remove('hidden');
                    
                    // Re-initialize icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        // Form submission with loading state
        document.getElementById('videoForm').addEventListener('submit', function(e) {
            console.log('Form submitted');
            const submitBtn = document.getElementById('submitBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const videoIcon = document.getElementById('videoIcon');
            const submitText = document.getElementById('submitText');
            
            // Validate required fields
            const imageInput = document.getElementById('image');
            const textInput = document.getElementById('text');
            
            if (!imageInput.files || imageInput.files.length === 0) {
                e.preventDefault();
                alert('Vui lòng chọn ảnh!');
                return false;
            }
            
            if (!textInput.value || textInput.value.trim() === '') {
                e.preventDefault();
                alert('Vui lòng nhập nội dung câu chuyện!');
                return false;
            }
            
            submitBtn.disabled = true;
            loadingSpinner.classList.remove('hidden');
            videoIcon.classList.add('hidden');
            submitText.textContent = 'Đang xử lý...';
            
            // Re-initialize icons to show spinner
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            console.log('Form validation passed, submitting...');
        });
    </script>
</x-app-layout>
