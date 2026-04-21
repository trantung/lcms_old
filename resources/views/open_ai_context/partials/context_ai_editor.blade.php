<div class="context-ai-editor mb-6">
    <div class="flex justify-between items-center mb-2">
        <label for="context_ai_editor" class="block text-sm font-semibold text-slate-700">
            Context AI <span class="text-red-500">*</span>
        </label>
        <div class="flex items-center gap-3">
            <button type="button" id="format-json-btn" class="px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors hidden">
                <i data-lucide="code" class="w-4 h-4 inline"></i>
                Format JSON
            </button>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" id="expand-editor">
                <span class="text-sm text-slate-700">Mở rộng</span>
            </label>
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <!-- Tab Navigation -->
        <div class="bg-slate-50 border-b border-slate-200">
            <div class="flex">
                <button type="button" class="editor-tab-button px-4 py-3 text-sm font-medium border-b-2 border-blue-500 text-blue-600 bg-white" data-tab="edit">
                    <i data-lucide="edit" class="w-4 h-4 inline"></i>
                    Chỉnh sửa
                </button>
                <button type="button" class="editor-tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="preview">
                    <i data-lucide="eye" class="w-4 h-4 inline"></i>
                    Xem trước
                </button>
            </div>
        </div>
        
        <!-- Tab Content -->
        <div>
            <div class="editor-tab-content" id="edit-content" data-tab-content="edit">
                <textarea id="context_ai_editor" class="w-full px-3 py-2 border-0 rounded-none text-sm font-mono focus:outline-none resize-none editor-height"
                    style="font-family: monospace; min-height: 300px;">{{ old('context_ai', $openAiContext->context_ai ?? '') }}</textarea>
            </div>
            <div class="editor-tab-content hidden p-3 overflow-auto editor-height" id="preview-content" data-tab-content="preview" style="min-height: 300px;">
                <div id="preview-container"></div>
            </div>
        </div>
    </div>

    <!-- Hidden textarea that will be submitted with the form -->
    <textarea class="hidden" 
              id="context_ai" 
              name="context_ai">{{ old('context_ai', $openAiContext->context_ai ?? '') }}</textarea>
    
    @error('context_ai')
        <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
    @enderror
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching for editor
    const editorTabButtons = document.querySelectorAll('.editor-tab-button');
    const editorTabContents = document.querySelectorAll('.editor-tab-content');
    
    editorTabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Hide all tabs
            editorTabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active styles from all buttons
            editorTabButtons.forEach(btn => {
                btn.classList.remove('border-blue-500', 'text-blue-600', 'bg-white');
                btn.classList.add('border-transparent', 'text-slate-600');
            });
            
            // Show target tab
            const targetContent = document.querySelector(`[data-tab-content="${targetTab}"]`);
            if (targetContent) {
                targetContent.classList.remove('hidden');
            }
            
            // Add active styles to clicked button
            this.classList.remove('border-transparent', 'text-slate-600');
            this.classList.add('border-blue-500', 'text-blue-600', 'bg-white');
            
            // Initialize icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    });
    
    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>

<style>
.editor-height {
    min-height: 300px;
}

.editor-height.expanded {
    height: 500px !important;
}
</style>
