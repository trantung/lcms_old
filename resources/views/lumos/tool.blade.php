<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('lumos.admin.readings.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Danh sách Readings</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Tạo Reading Mới</span>
            </nav>
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Lumos - Tạo Reading Mới</h1>
                    <p class="text-slate-500 mt-1">Tạo bài đọc mới cho hệ thống</p>
                </div>
                <a href="{{ route('lumos.admin.readings.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Quay lại
                </a>
            </div>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="w-full mx-auto">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <!-- Success Message -->
                    @if(session('success'))
                        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                            <div class="flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                                <span class="font-semibold">{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Error Message -->
                    @if(session('error'))
                        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                            <div class="flex items-center gap-2">
                                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                                <span class="font-semibold">{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Form Card -->
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                            <h5 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                Tạo Reading Mới
                            </h5>
                        </div>
                        <div class="p-6">
                            <form id="createReadingForm" method="POST" action="{{ route('lumos.admin.readings.store') }}">
                                @csrf
                                
                                <div class="space-y-6">
                                    <!-- Reading Title -->
                                    <div>
                                        <label for="readingTitle" class="block text-sm font-semibold text-slate-700 mb-2">
                                            Tên bài đọc: <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" 
                                               id="readingTitle" 
                                               name="reading_title" 
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                               placeholder="Nhập tên bài đọc..."
                                               value="{{ old('reading_title') }}"
                                               required>
                                        @error('reading_title')
                                            <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <!-- Reading Content -->
                                    <div>
                                        <label for="readingContent" class="block text-sm font-semibold text-slate-700 mb-2">
                                            Nội dung bài đọc: <span class="text-red-500">*</span>
                                        </label>
                                        <div id="editorContainer"></div>
                                        <textarea id="readingContent" 
                                                  name="reading_content" 
                                                  class="hidden">{{ old('reading_content') }}</textarea>
                                        @error('reading_content')
                                            <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <style>
                                    /* Ensure CKEditor maintains fixed height */
                                    .ck-editor {
                                        height: 500px !important;
                                        max-height: 500px !important;
                                        overflow: hidden !important;
                                        margin-bottom: 20px !important;
                                    }
                                    .ck-editor__editable {
                                        min-height: 450px !important;
                                        max-height: 450px !important;
                                        height: 450px !important;
                                        overflow-y: auto !important;
                                    }
                                    .ck-content {
                                        min-height: 450px !important;
                                        max-height: 450px !important;
                                        height: 450px !important;
                                        overflow-y: auto !important;
                                    }
                                </style>

                                <!-- Form Actions -->
                                <div class="flex justify-end gap-3 mt-6 pt-6 border-t border-slate-200">
                                    <a href="{{ route('lumos.admin.readings.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                        Hủy
                                    </a>
                                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200" id="submitBtn">
                                        <i data-lucide="save" class="w-4 h-4"></i>
                                        <span id="submitText">Tạo Reading</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CKEditor CDN -->
    <script src="https://cdn.ckeditor.com/ckeditor5/41.0.0/classic/ckeditor.js"></script>
    
    <script>
        let readingContentEditor = null;

        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Initialize CKEditor for reading content
            // Create a div for CKEditor
            const editorDiv = document.createElement('div');
            editorDiv.innerHTML = '{{ old("reading_content", "") }}';
            document.getElementById('editorContainer').appendChild(editorDiv);
            
            ClassicEditor
                .create(editorDiv, {
                    toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'outdent', 'indent', '|', 'blockQuote', 'insertTable', 'undo', 'redo']
                })
                .then(editor => {
                    readingContentEditor = editor;
                    
                    // Set fixed height for editor container
                    const editorElement = editor.ui.getEditableElement().closest('.ck-editor');
                    if (editorElement) {
                        editorElement.style.height = '500px';
                    }
                    
                    // Set fixed height for editable element
                    const editableElement = editor.ui.view.editable.element;
                    editableElement.style.minHeight = '500px';
                    editableElement.style.height = '500px';
                    
                    // Set height for editor content area
                    const editorContent = editorElement.querySelector('.ck-content');
                    if (editorContent) {
                        editorContent.style.minHeight = '500px';
                        editorContent.style.height = '500px';
                    }
                })
                .catch(error => {
                    console.error('Error initializing CKEditor:', error);
                });
            
            // Handle form submit - sync content from CKEditor before submit
            const form = document.getElementById('createReadingForm');
            if (!form) {
                console.error('Form not found');
                return;
            }
            
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get content from CKEditor and put into textarea
                if (readingContentEditor) {
                    const editorData = readingContentEditor.getData();
                    document.getElementById('readingContent').value = editorData;
                    
                    // Validate content
                    if (!editorData || editorData.trim() === '') {
                        alert('Vui lòng nhập nội dung bài đọc');
                        return false;
                    }
                } else {
                    alert('Editor chưa sẵn sàng, vui lòng thử lại');
                    return false;
                }
                
                // Show loading state
                const submitBtn = document.getElementById('submitBtn');
                const submitText = document.getElementById('submitText');
                submitBtn.disabled = true;
                submitText.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 inline animate-spin"></i> Đang tạo...';
                
                // Re-initialize icons to show spinner
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                
                // Submit form
                this.submit();
            });
        });
    </script>
</x-lumos-app-layout>
