<div class="context-ai-editor mb-6">
    <label class="block text-sm font-semibold text-slate-700 mb-2">
        Context AI <span class="text-red-500">*</span>
    </label>
    
    <!-- Tabs cho các phần khác nhau của Context AI -->
    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <!-- Tab Navigation -->
        <div class="bg-slate-50 border-b border-slate-200">
            <div class="flex overflow-x-auto">
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-blue-500 text-blue-600 bg-white" data-tab="roles">
                    <i data-lucide="users" class="w-4 h-4 inline"></i> Vai trò
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="context">
                    <i data-lucide="info" class="w-4 h-4 inline"></i> Bối cảnh
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="tasks">
                    <i data-lucide="list-checks" class="w-4 h-4 inline"></i> Nhiệm vụ
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="reference">
                    <i data-lucide="book" class="w-4 h-4 inline"></i> Thông tin tham chiếu
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="rules">
                    <i data-lucide="gavel" class="w-4 h-4 inline"></i> Quy tắc
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="format">
                    <i data-lucide="code" class="w-4 h-4 inline"></i> Định dạng
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="preview">
                    <i data-lucide="eye" class="w-4 h-4 inline"></i> Xem trước
                </button>
                <button type="button" class="tab-button px-4 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="raw">
                    <i data-lucide="file-code" class="w-4 h-4 inline"></i> Raw
                </button>
            </div>
        </div>
        
        <!-- Tab Content -->
        <div class="p-5">
            <!-- Tab Vai trò -->
            <div class="tab-content hidden" id="roles-content" data-tab-content="roles">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Vai trò của AI</label>
                        <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent context-field" id="ai-role" placeholder="Ví dụ: Nhân viên cửa hàng">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Vai trò của người dùng</label>
                        <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent context-field" id="user-role" placeholder="Ví dụ: Khách hàng">
                    </div>
                </div>
            </div>
            
            <!-- Tab Bối cảnh -->
            <div class="tab-content hidden" id="context-content" data-tab-content="context">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Mô tả bối cảnh</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="context-description" rows="5" placeholder="Mô tả chi tiết về bối cảnh..."></textarea>
                </div>
            </div>
            
            <!-- Tab Nhiệm vụ -->
            <div class="tab-content hidden" id="tasks-content" data-tab-content="tasks">
                <div id="tasks-container">
                    <div class="task-item mb-3">
                        <div class="flex gap-2">
                            <span class="inline-flex items-center px-3 py-2 bg-slate-100 border border-slate-300 border-r-0 rounded-l-lg text-sm font-medium text-slate-700">Status = 0</span>
                            <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-r-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent task-input" placeholder="Nhiệm vụ...">
                            <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-task">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button type="button" class="mt-3 flex items-center gap-2 px-4 py-2 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" id="add-task">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Thêm nhiệm vụ
                </button>
            </div>
            
            <!-- Tab Thông tin tham chiếu -->
            <div class="tab-content hidden" id="reference-content" data-tab-content="reference">
                <div id="reference-container">
                    <div class="reference-item mb-3">
                        <div class="flex gap-2">
                            <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-key" placeholder="Tên (Ví dụ: Sản phẩm)">
                            <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-value" placeholder="Giá trị (Ví dụ: Tai nghe không dây)">
                            <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-reference">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button type="button" class="mt-3 flex items-center gap-2 px-4 py-2 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" id="add-reference">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Thêm thông tin
                </button>
            </div>
            
            <!-- Tab Quy tắc -->
            <div class="tab-content hidden" id="rules-content" data-tab-content="rules">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Quy tắc trả lời</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="reply-rules" rows="3" placeholder="Quy tắc trả lời..."></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Luồng xử lý status</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="status-flow" rows="3" placeholder="Luồng xử lý status..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Quy định hoàn thành hội thoại</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="completion-rules" rows="3" placeholder="Quy định hoàn thành..."></textarea>
                </div>
            </div>
            
            <!-- Tab Định dạng -->
            <div class="tab-content hidden" id="format-content" data-tab-content="format">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Định dạng trả lời</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="reply-format" rows="6" placeholder="Định dạng trả lời..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Lưu ý bổ sung</label>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none context-field" id="additional-notes" rows="2" placeholder="Lưu ý bổ sung..."></textarea>
                </div>
            </div>
            
            <!-- Tab Xem trước -->
            <div class="tab-content hidden" id="preview-content" data-tab-content="preview">
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Vai trò</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-roles"></div>
                </div>
                
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Bối cảnh</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-context"></div>
                </div>
                
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Nhiệm vụ</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-tasks"></div>
                </div>
                
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Thông tin tham chiếu</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-reference"></div>
                </div>
                
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Quy tắc</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-rules"></div>
                </div>
                
                <div class="mb-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h5 class="text-sm font-semibold text-slate-700 mb-2">Định dạng</h5>
                    <div class="text-sm text-slate-600 whitespace-pre-wrap font-mono" id="preview-format"></div>
                </div>
            </div>
            
            <!-- Tab Raw -->
            <div class="tab-content hidden" id="raw-content" data-tab-content="raw">
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-sm font-medium text-slate-700">Raw Context AI</label>
                        <div class="flex items-center gap-3">
                            <button type="button" class="px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors" id="format-json-btn">
                                <i data-lucide="code" class="w-4 h-4 inline"></i>
                                Format JSON
                            </button>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" id="expand-editor">
                                <span class="text-sm text-slate-700">Mở rộng</span>
                            </label>
                        </div>
                    </div>
                    <textarea class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none" id="raw-context-ai" rows="10">{{ old('context_ai', $openAiContext->context_ai ?? '') }}</textarea>
                </div>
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
    // Tab switching functionality
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Hide all tabs
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active styles from all buttons
            tabButtons.forEach(btn => {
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
    
    // Show first tab by default
    if (tabButtons.length > 0) {
        tabButtons[0].click();
    }
    
    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    // Expand editor functionality
    const expandEditor = document.getElementById('expand-editor');
    const rawContextAi = document.getElementById('raw-context-ai');
    
    if (expandEditor && rawContextAi) {
        expandEditor.addEventListener('change', function() {
            if (this.checked) {
                rawContextAi.style.height = '500px';
            } else {
                rawContextAi.style.height = 'auto';
            }
        });
    }
});
</script>
