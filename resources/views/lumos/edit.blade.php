<x-lumos-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Lumos - Sửa Bài Đọc') }}
            </h2>
            <a href="{{ route('lumos.admin.readings.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                ← Quay lại
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fa fa-edit me-2"></i>Sửa Bài Đọc</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('lumos.admin.readings.update', $question->id) }}">
                                @csrf
                                @method('PUT')
                                
                                <div class="mb-3">
                                    <label for="readingTitle" class="form-label fw-bold">Tên bài đọc:</label>
                                    <input type="text" 
                                           id="readingTitle" 
                                           name="reading_title" 
                                           class="form-control form-control-lg @error('reading_title') is-invalid @enderror" 
                                           value="{{ old('reading_title', $question->reading_title) }}"
                                           placeholder="Nhập tên bài đọc..."
                                           required>
                                    @error('reading_title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label for="readingContent" class="form-label fw-bold">Nội dung bài đọc:</label>
                                    <textarea id="readingContent" 
                                              name="reading_content" 
                                              class="form-control @error('reading_content') is-invalid @enderror" 
                                              rows="15"
                                              style="min-height: 500px; height: 500px;"
                                              placeholder="Nhập nội dung bài đọc..."
                                              required>{{ old('reading_content', $question->content) }}</textarea>
                                    @error('reading_content')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <style>
                                    /* Ensure CKEditor maintains fixed height */
                                    .ck-editor {
                                        height: 500px !important;
                                    }
                                    .ck-editor__editable {
                                        min-height: 500px !important;
                                        height: 500px !important;
                                    }
                                    .ck-content {
                                        min-height: 500px !important;
                                        height: 500px !important;
                                    }
                                </style>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('lumos.admin.readings.index') }}" class="btn btn-secondary btn-lg">
                                        <i class="fa fa-times me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fa fa-save me-2"></i>Cập nhật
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

        // Initialize CKEditor for reading content
        document.addEventListener('DOMContentLoaded', function() {
            ClassicEditor
                .create(document.querySelector('#readingContent'), {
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
        });
    </script>
</x-lumos-app-layout>

