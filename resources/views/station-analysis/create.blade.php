<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('station-analysis.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Phân tích trạm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Upload ảnh phân tích</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Phân tích ảnh trạm viễn thông</h1>
            <p class="text-slate-500 mt-1">Upload ảnh và nhập mã trạm để phân tích bằng AI</p>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @if(session('success'))
                    <div id="successAlert" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('successAlert')" class="text-emerald-600 hover:text-emerald-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div id="errorAlert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('errorAlert')" class="text-red-600 hover:text-red-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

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

                <form id="uploadForm" action="{{ route('station-analysis.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- Mã trạm -->
                    <div class="mb-6">
                        <label for="station_code" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="hash" class="w-4 h-4 inline"></i>
                            Mã trạm <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="station_code" 
                            name="station_code" 
                            value="{{ old('station_code') }}"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                            placeholder="Nhập mã trạm (ví dụ: TRAM001)"
                            required>
                        <small class="text-slate-500 text-xs mt-1 block">
                            <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                            Mã trạm để nhận diện và quản lý
                        </small>
                    </div>

                    <!-- Nhóm trạm -->
                    <div class="mb-6">
                        <label for="group_ids" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="folder" class="w-4 h-4 inline"></i>
                            Nhóm trạm (tùy chọn)
                        </label>
                        <select
                            id="group_ids"
                            name="group_ids[]"
                            multiple
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent min-h-[42px]"
                        >
                            @foreach(($groups ?? []) as $group)
                                <option value="{{ $group->id }}" {{ collect(old('group_ids', []))->contains($group->id) ? 'selected' : '' }}>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-slate-500 text-xs mt-1 block">
                            <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                            Hãy tạo nhóm trước trong mục <strong>Nhóm trạm</strong>, sau đó chọn một hoặc nhiều nhóm phù hợp cho trạm này.
                        </small>
                        @if(($groups ?? collect())->isEmpty())
                            <small class="text-amber-600 text-xs mt-1 block">
                                Chưa có nhóm nào. Vui lòng vào menu <strong>Nhóm trạm</strong> để tạo nhóm trước.
                            </small>
                        @endif
                    </div>

                    <!-- Upload ảnh -->
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            <i data-lucide="image" class="w-4 h-4 inline"></i>
                            Upload ảnh <span class="text-red-500">*</span>
                        </label>
                        
                        <div class="border-2 border-dashed border-slate-300 rounded-lg p-6 text-center hover:border-blue-400 transition-colors" id="dropZone">
                            <input 
                                type="file" 
                                id="images" 
                                name="images[]" 
                                multiple 
                                accept="image/jpeg,image/jpg,image/png,image/webp"
                                class="hidden"
                                required>
                            
                            <div id="uploadArea" class="cursor-pointer">
                                <i data-lucide="upload-cloud" class="w-12 h-12 mx-auto mb-3 text-slate-400"></i>
                                <p class="text-slate-600 font-medium mb-1">Click để chọn ảnh hoặc kéo thả ảnh vào đây</p>
                                <p class="text-sm text-slate-500">Hỗ trợ: JPEG, PNG, WebP (Tối đa 10MB mỗi ảnh)</p>
                                <p class="text-sm text-slate-500 mt-1">Có thể upload nhiều ảnh cùng lúc</p>
                            </div>
                        </div>

                        <!-- Preview ảnh đã chọn -->
                        <div id="imagePreview" class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4 hidden">
                            <!-- Preview images will be inserted here -->
                        </div>
                    </div>

                    <!-- Thông tin bổ sung -->
                    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start gap-2">
                            <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5"></i>
                            <div class="text-sm text-blue-800">
                                <p class="font-semibold mb-1">Lưu ý:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Hệ thống sẽ sử dụng Gemini AI để phân tích ảnh và trích xuất thông số kỹ thuật</li>
                                    <li>Quá trình phân tích có thể mất vài giây đến vài phút</li>
                                    <li>Kết quả sẽ được lưu tự động sau khi phân tích xong</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('station-analysis.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors flex items-center gap-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            Hủy
                        </a>
                        <button 
                            type="submit" 
                            id="submitBtn"
                            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            <span id="submitText">Gửi phân tích</span>
                            <span id="loadingText" class="hidden">Đang xử lý...</span>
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

            const fileInput = document.getElementById('images');
            const dropZone = document.getElementById('dropZone');
            const uploadArea = document.getElementById('uploadArea');
            const imagePreview = document.getElementById('imagePreview');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const loadingText = document.getElementById('loadingText');

            // Click to select files
            uploadArea.addEventListener('click', () => {
                fileInput.click();
            });

            // Drag and drop
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('border-blue-500', 'bg-blue-50');
            });

            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('border-blue-500', 'bg-blue-50');
            });

            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-blue-500', 'bg-blue-50');
                
                if (e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelect();
                }
            });

            // File input change
            fileInput.addEventListener('change', handleFileSelect);

            function handleFileSelect() {
                const files = fileInput.files;
                if (files.length === 0) {
                    imagePreview.classList.add('hidden');
                    return;
                }

                imagePreview.innerHTML = '';
                imagePreview.classList.remove('hidden');

                Array.from(files).forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            const div = document.createElement('div');
                            div.className = 'relative group';
                            div.setAttribute('data-file-index', index);
                            div.innerHTML = `
                                <img src="${e.target.result}" alt="Preview ${index + 1}" class="w-full h-32 object-cover rounded-lg border border-slate-200">
                                <button type="button" onclick="removeImage(${index})" class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1.5 opacity-0 group-hover:opacity-100 transition-opacity shadow-lg" title="Xóa ảnh này">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                                <button type="button" onclick="replaceImage(${index})" class="absolute top-2 left-2 bg-blue-500 hover:bg-blue-600 text-white rounded-full p-1.5 opacity-0 group-hover:opacity-100 transition-opacity shadow-lg" title="Thay đổi ảnh">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                </button>
                                <p class="text-xs text-slate-600 mt-1 truncate" title="${file.name}">${file.name}</p>
                                <p class="text-xs text-slate-500">${(file.size / 1024 / 1024).toFixed(2)} MB</p>
                            `;
                            imagePreview.appendChild(div);
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // Form submission
            document.getElementById('uploadForm').addEventListener('submit', function(e) {
                const files = fileInput.files;
                if (files.length === 0) {
                    e.preventDefault();
                    alert('Vui lòng chọn ít nhất một ảnh');
                    return;
                }

                submitBtn.disabled = true;
                submitText.classList.add('hidden');
                loadingText.classList.remove('hidden');
            });

            window.removeImage = function(index) {
                const dt = new DataTransfer();
                const files = fileInput.files;
                
                for (let i = 0; i < files.length; i++) {
                    if (i !== index) {
                        dt.items.add(files[i]);
                    }
                }
                
                fileInput.files = dt.files;
                handleFileSelect();
            };

            window.replaceImage = function(index) {
                // Tạo input file mới để chọn ảnh thay thế
                const newInput = document.createElement('input');
                newInput.type = 'file';
                newInput.accept = 'image/jpeg,image/jpg,image/png,image/webp';
                newInput.style.display = 'none';
                
                newInput.addEventListener('change', function(e) {
                    if (e.target.files.length > 0) {
                        const newFile = e.target.files[0];
                        const dt = new DataTransfer();
                        const files = fileInput.files;
                        
                        // Thay thế file tại index bằng file mới
                        for (let i = 0; i < files.length; i++) {
                            if (i === index) {
                                dt.items.add(newFile);
                            } else {
                                dt.items.add(files[i]);
                            }
                        }
                        
                        fileInput.files = dt.files;
                        handleFileSelect();
                    }
                    
                    // Xóa input tạm
                    document.body.removeChild(newInput);
                });
                
                document.body.appendChild(newInput);
                newInput.click();
            };

            window.closeAlert = function(alertId) {
                document.getElementById(alertId).style.display = 'none';
            };
        });
    </script>
</x-app-layout>

