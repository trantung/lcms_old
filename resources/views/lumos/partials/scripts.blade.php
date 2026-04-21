<script>
    const importTypeSelect = document.getElementById('importType');
    const esForm = document.getElementById('esForm');
    const manualForm = document.getElementById('manualForm');
    const importForm = document.getElementById('importForm');
    const loading = document.getElementById('loading');
    const error = document.getElementById('error');
    const errorMessage = document.getElementById('errorMessage');
    const responseContainer = document.getElementById('responseContainer');
    const responseContent = document.getElementById('responseContent');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');
    
    let readingContentEditor = null;

    // Initialize CKEditor for reading content
    function initCKEditor() {
        if (readingContentEditor) {
            readingContentEditor.destroy();
            readingContentEditor = null;
        }
        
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
    }

    // Toggle form based on import type
    importTypeSelect.addEventListener('change', function() {
        const value = this.value;
        
        // Hide all forms
        esForm.style.display = 'none';
        manualForm.style.display = 'none';
        
        // Show selected form
        if (value === 'es') {
            esForm.style.display = 'block';
            // Destroy CKEditor when switching to ES form
            if (readingContentEditor) {
                readingContentEditor.destroy();
                readingContentEditor = null;
            }
        } else if (value === 'manual') {
            manualForm.style.display = 'block';
            // Initialize CKEditor when switching to manual form
            setTimeout(() => {
                initCKEditor();
            }, 100);
        }
    });

    // Handle form submission
    importForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const importType = importTypeSelect.value;
        
        if (!importType) {
            showError('Vui lòng chọn chế độ import');
            return;
        }

        // Reset error display
        error.style.display = 'none';

        // Hide previous responses
        error.style.display = 'none';
        responseContainer.style.display = 'none';
        
        // Show loading
        loading.style.display = 'block';
        submitBtn.disabled = true;
        submitText.textContent = 'Đang xử lý...';

        try {
            let url, data;

            if (importType === 'es') {
                const emsQuestionId = document.getElementById('emsQuestionId').value;
                if (!emsQuestionId) {
                    loading.style.display = 'none';
                    submitBtn.disabled = false;
                    submitText.textContent = 'Gửi';
                    showError('Vui lòng nhập EMS Question ID');
                    return;
                }
                url = '/api/lumos/import-es';
                data = {
                    ems_question_id: emsQuestionId
                };
            } else {
                const readingTitle = document.getElementById('readingTitle').value;
                let readingContent = '';
                
                // Get content from CKEditor if available
                if (readingContentEditor) {
                    readingContent = readingContentEditor.getData();
                } else {
                    readingContent = document.getElementById('readingContent').value;
                }
                
                if (!readingTitle || !readingContent) {
                    loading.style.display = 'none';
                    submitBtn.disabled = false;
                    submitText.textContent = 'Gửi';
                    showError('Vui lòng nhập đầy đủ tên bài đọc và nội dung bài đọc');
                    return;
                }
                
                url = '/api/lumos/manual-input';
                data = {
                    reading_title: readingTitle,
                    reading_content: readingContent
                };
            }

            // Get CSRF token
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            // Hide loading
            loading.style.display = 'none';
            submitBtn.disabled = false;
            submitText.textContent = 'Gửi';

            if (response.ok && result.code === 200) {
                // Show success response
                responseContent.textContent = JSON.stringify(result, null, 2);
                responseContainer.style.display = 'block';
            } else {
                // Show error
                showError(result.message || 'Có lỗi xảy ra');
            }
        } catch (err) {
            loading.style.display = 'none';
            submitBtn.disabled = false;
            submitText.textContent = 'Gửi';
            showError('Lỗi kết nối: ' + err.message);
        }
    });

    function showError(message) {
        errorMessage.textContent = message;
        error.style.display = 'block';
    }
</script>

