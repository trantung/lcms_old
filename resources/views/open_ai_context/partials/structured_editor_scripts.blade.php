<script>
document.addEventListener('DOMContentLoaded', function() {
    // Các phần tử DOM
    const rawContextAi = document.getElementById('raw-context-ai');
    const contextAiHidden = document.getElementById('context_ai');
    const expandEditor = document.getElementById('expand-editor');
    const formatJsonBtn = document.getElementById('format-json-btn');
    const previewTab = document.getElementById('preview-tab');
    
    // Các phần tử input
    const aiRole = document.getElementById('ai-role');
    const userRole = document.getElementById('user-role');
    const contextDescription = document.getElementById('context-description');
    const replyRules = document.getElementById('reply-rules');
    const statusFlow = document.getElementById('status-flow');
    const completionRules = document.getElementById('completion-rules');
    const replyFormat = document.getElementById('reply-format');
    const additionalNotes = document.getElementById('additional-notes');
    
    // Các nút thêm/xóa
    const addTaskBtn = document.getElementById('add-task');
    const addReferenceBtn = document.getElementById('add-reference');
    
    // Phân tích nội dung ban đầu
    parseInitialContent();
    
    // Sự kiện mở rộng editor
    expandEditor.addEventListener('change', function() {
        if (this.checked) {
            rawContextAi.classList.add('expanded');
        } else {
            rawContextAi.classList.remove('expanded');
        }
    });
    
    // Sự kiện định dạng JSON
    formatJsonBtn.addEventListener('click', function() {
        try {
            const content = rawContextAi.value;
            const formatted = JSON.stringify(JSON.parse(content), null, 4);
            rawContextAi.value = formatted;
            contextAiHidden.value = formatted;
        } catch (e) {
            alert('Nội dung không phải là JSON hợp lệ');
        }
    });
    
    // Sự kiện xem trước - handle both old and new tab systems
    if (previewTab) {
        previewTab.addEventListener('click', function() {
            updatePreview();
        });
    }
    
    // Also handle Tailwind tab button
    const previewTabButton = document.querySelector('[data-tab="preview"]');
    if (previewTabButton) {
        previewTabButton.addEventListener('click', function() {
            setTimeout(() => {
                updatePreview();
            }, 100);
        });
    }
    
    // Sự kiện thêm nhiệm vụ
    addTaskBtn.addEventListener('click', function() {
        const tasksContainer = document.getElementById('tasks-container');
        const taskItems = tasksContainer.querySelectorAll('.task-item');
        const newStatus = taskItems.length;
        
        const taskItem = document.createElement('div');
        taskItem.className = 'task-item mb-3';
        taskItem.innerHTML = `
            <div class="flex gap-2">
                <span class="inline-flex items-center px-3 py-2 bg-slate-100 border border-slate-300 border-r-0 rounded-l-lg text-sm font-medium text-slate-700">Status = ${newStatus}</span>
                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-r-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent task-input" placeholder="Nhiệm vụ...">
                <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-task">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        `;
        
        tasksContainer.appendChild(taskItem);
        
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Thêm sự kiện xóa
        const removeBtn = taskItem.querySelector('.remove-task');
        removeBtn.addEventListener('click', function() {
            taskItem.remove();
            updateTaskStatuses();
            updateRawContent();
        });
        
        // Thêm sự kiện thay đổi
        const input = taskItem.querySelector('.task-input');
        input.addEventListener('input', updateRawContent);
    });
    
    // Sự kiện thêm thông tin tham chiếu
    addReferenceBtn.addEventListener('click', function() {
        const referenceContainer = document.getElementById('reference-container');
        
        const referenceItem = document.createElement('div');
        referenceItem.className = 'reference-item mb-3';
        referenceItem.innerHTML = `
            <div class="flex gap-2">
                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-key" placeholder="Tên (Ví dụ: Sản phẩm)">
                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-value" placeholder="Giá trị (Ví dụ: Tai nghe không dây)">
                <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-reference">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        `;
        
        referenceContainer.appendChild(referenceItem);
        
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Thêm sự kiện xóa
        const removeBtn = referenceItem.querySelector('.remove-reference');
        removeBtn.addEventListener('click', function() {
            referenceItem.remove();
            updateRawContent();
        });
        
        // Thêm sự kiện thay đổi
        const inputs = referenceItem.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('input', updateRawContent);
        });
    });
    
    // Thêm sự kiện thay đổi cho tất cả các trường
    document.querySelectorAll('.context-field').forEach(field => {
        field.addEventListener('input', updateRawContent);
    });
    
    // Thêm sự kiện thay đổi cho raw content
    rawContextAi.addEventListener('input', function() {
        contextAiHidden.value = this.value;
    });
    
    // Cập nhật status cho các nhiệm vụ
    function updateTaskStatuses() {
        const taskItems = document.querySelectorAll('.task-item');
        taskItems.forEach((item, index) => {
            const statusSpan = item.querySelector('span.inline-flex');
            if (statusSpan) {
                statusSpan.textContent = `Status = ${index}`;
            }
        });
    }
    
    // Phân tích nội dung ban đầu
    function parseInitialContent() {
        const content = rawContextAi.value;
        
        try {
            // Phân tích vai trò
            const aiRoleMatch = content.match(/Bạn đóng vai trò là (.*?)\./) || 
                               content.match(/AI đóng vai trò là (.*?)\./) ||
                               content.match(/AI là (.*?)\./);
            if (aiRoleMatch && aiRoleMatch[1]) {
                aiRole.value = aiRoleMatch[1];
            }
            
            const userRoleMatch = content.match(/Khách hàng là (.*?)\./) || 
                                 content.match(/Người dùng là (.*?)\./) ||
                                 content.match(/User là (.*?)\./);
            if (userRoleMatch && userRoleMatch[1]) {
                userRole.value = userRoleMatch[1];
            }
            
            // Phân tích bối cảnh
            const contextMatch = content.match(/Bối cảnh:(.*?)(?=Nhiệm vụ của bạn:|Thông tin tham chiếu:|$)/s);
            if (contextMatch && contextMatch[1]) {
                contextDescription.value = contextMatch[1].trim();
            }
            
            // Phân tích nhiệm vụ
            const tasksMatch = content.match(/Nhiệm vụ của bạn:(.*?)(?=Thông tin tham chiếu:|Quy tắc trả lời:|$)/s);
            if (tasksMatch && tasksMatch[1]) {
                const tasksText = tasksMatch[1].trim();
                const taskLines = tasksText.split('\n').filter(line => line.trim().startsWith('-'));
                
                // Xóa các nhiệm vụ hiện tại
                document.getElementById('tasks-container').innerHTML = '';
                
                // Thêm các nhiệm vụ mới
                taskLines.forEach((line, index) => {
                    const taskText = line.replace(/^-\s*/, '').replace(/$$status = \d+$$/, '').trim();
                    
                    const taskItem = document.createElement('div');
                    taskItem.className = 'task-item mb-3';
                    taskItem.innerHTML = `
                        <div class="flex gap-2">
                            <span class="inline-flex items-center px-3 py-2 bg-slate-100 border border-slate-300 border-r-0 rounded-l-lg text-sm font-medium text-slate-700">Status = ${index}</span>
                            <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-r-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent task-input" value="${taskText.replace(/"/g, '&quot;')}" placeholder="Nhiệm vụ...">
                            <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-task">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    `;
                    
                    document.getElementById('tasks-container').appendChild(taskItem);
                    
                    // Initialize Lucide icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    
                    // Thêm sự kiện
                    const removeBtn = taskItem.querySelector('.remove-task');
                    removeBtn.addEventListener('click', function() {
                        taskItem.remove();
                        updateTaskStatuses();
                        updateRawContent();
                    });
                    
                    const input = taskItem.querySelector('.task-input');
                    input.addEventListener('input', updateRawContent);
                });
            }
            
            // Phân tích thông tin tham chiếu
            const referenceMatch = content.match(/Thông tin tham chiếu:(.*?)(?=Quy tắc trả lời:|Luồng xử lý status:|$)/s);
            if (referenceMatch && referenceMatch[1]) {
                const referenceText = referenceMatch[1].trim();
                const referenceLines = referenceText.split('\n').filter(line => line.trim().startsWith('-'));
                
                // Xóa các thông tin hiện tại
                document.getElementById('reference-container').innerHTML = '';
                
                // Thêm các thông tin mới
                referenceLines.forEach(line => {
                    const parts = line.replace(/^-\s*/, '').split(':');
                    if (parts.length >= 2) {
                        const key = parts[0].trim();
                        const value = parts.slice(1).join(':').trim();
                        
                        const referenceItem = document.createElement('div');
                        referenceItem.className = 'reference-item mb-3';
                        referenceItem.innerHTML = `
                            <div class="flex gap-2">
                                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-key" value="${key.replace(/"/g, '&quot;')}" placeholder="Tên">
                                <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent reference-value" value="${value.replace(/"/g, '&quot;')}" placeholder="Giá trị">
                                <button type="button" class="px-3 py-2 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors remove-reference">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        `;
                        
                        document.getElementById('reference-container').appendChild(referenceItem);
                        
                        // Initialize Lucide icons
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                        
                        // Thêm sự kiện
                        const removeBtn = referenceItem.querySelector('.remove-reference');
                        removeBtn.addEventListener('click', function() {
                            referenceItem.remove();
                            updateRawContent();
                        });
                        
                        const inputs = referenceItem.querySelectorAll('input');
                        inputs.forEach(input => {
                            input.addEventListener('input', updateRawContent);
                        });
                    }
                });
            }
            
            // Phân tích quy tắc trả lời
            const rulesMatch = content.match(/Quy tắc trả lời:(.*?)(?=Luồng xử lý status:|Quy định hoàn thành hội thoại:|$)/s);
            if (rulesMatch && rulesMatch[1]) {
                replyRules.value = rulesMatch[1].trim();
            }
            
            // Phân tích luồng xử lý status
            const statusFlowMatch = content.match(/Luồng xử lý status:(.*?)(?=Quy định hoàn thành hội thoại:|Định dạng trả lời:|$)/s);
            if (statusFlowMatch && statusFlowMatch[1]) {
                statusFlow.value = statusFlowMatch[1].trim();
            }
            
            // Phân tích quy định hoàn thành
            const completionMatch = content.match(/Quy định hoàn thành hội thoại:(.*?)(?=Định dạng trả lời:|$)/s);
            if (completionMatch && completionMatch[1]) {
                completionRules.value = completionMatch[1].trim();
            }
            
            // Phân tích định dạng trả lời
            const formatMatch = content.match(/Định dạng trả lời:(.*?)(?=Quan trọng:|$)/s);
            if (formatMatch && formatMatch[1]) {
                replyFormat.value = formatMatch[1].trim();
            }
            
            // Phân tích lưu ý bổ sung
            const notesMatch = content.match(/Quan trọng:(.*?)$/s);
            if (notesMatch && notesMatch[1]) {
                additionalNotes.value = notesMatch[1].trim();
            }
            
        } catch (e) {
            console.error('Lỗi khi phân tích nội dung:', e);
        }
    }
    
    // Cập nhật xem trước
    function updatePreview() {
        // Vai trò
        document.getElementById('preview-roles').textContent = 
            `Bạn đóng vai trò là ${aiRole.value || '[Chưa có]'}.
Khách hàng là ${userRole.value || '[Chưa có]'}.`;
        
        // Bối cảnh
        document.getElementById('preview-context').textContent = contextDescription.value || '[Chưa có bối cảnh]';
        
        // Nhiệm vụ
        let tasksPreview = '';
        const taskInputs = document.querySelectorAll('.task-input');
        taskInputs.forEach((input, index) => {
            tasksPreview += `- ${input.value} (status = ${index})\n`;
        });
        document.getElementById('preview-tasks').textContent = tasksPreview || '[Chưa có nhiệm vụ]';
        
        // Thông tin tham chiếu
        let referencePreview = '';
        const referenceItems = document.querySelectorAll('.reference-item');
        referenceItems.forEach(item => {
            const key = item.querySelector('.reference-key').value;
            const value = item.querySelector('.reference-value').value;
            if (key && value) {
                referencePreview += `- ${key}: ${value}\n`;
            }
        });
        document.getElementById('preview-reference').textContent = referencePreview || '[Chưa có thông tin tham chiếu]';
        
        // Quy tắc
        let rulesPreview = '';
        if (replyRules.value) {
            rulesPreview += `Quy tắc trả lời:\n${replyRules.value}\n\n`;
        }
        if (statusFlow.value) {
            rulesPreview += `Luồng xử lý status:\n${statusFlow.value}\n\n`;
        }
        if (completionRules.value) {
            rulesPreview += `Quy định hoàn thành hội thoại:\n${completionRules.value}`;
        }
        document.getElementById('preview-rules').textContent = rulesPreview || '[Chưa có quy tắc]';
        
        // Định dạng
        let formatPreview = '';
        if (replyFormat.value) {
            formatPreview += `Định dạng trả lời:\n${replyFormat.value}\n\n`;
        }
        if (additionalNotes.value) {
            formatPreview += `Quan trọng:\n${additionalNotes.value}`;
        }
        document.getElementById('preview-format').textContent = formatPreview || '[Chưa có định dạng]';
    }
    
    // Cập nhật nội dung raw
    function updateRawContent() {
        let content = '';
        
        // Vai trò
        if (aiRole.value && userRole.value) {
            content += `Bạn đóng vai trò là ${aiRole.value}.\n`;
            content += `Khách hàng là ${userRole.value}.\n\n`;
        }
        
        // Bối cảnh
        if (contextDescription.value) {
            content += `Bối cảnh: ${contextDescription.value}\n\n`;
        }
        
        // Nhiệm vụ
        const taskInputs = document.querySelectorAll('.task-input');
        if (taskInputs.length > 0) {
            content += `Nhiệm vụ của bạn:\n`;
            taskInputs.forEach((input, index) => {
                if (input.value) {
                    content += `- ${input.value} (status = ${index})\n`;
                }
            });
            content += '\n';
        }
        
        // Thông tin tham chiếu
        const referenceItems = document.querySelectorAll('.reference-item');
        if (referenceItems.length > 0) {
            content += `Thông tin tham chiếu:\n`;
            referenceItems.forEach(item => {
                const key = item.querySelector('.reference-key').value;
                const value = item.querySelector('.reference-value').value;
                if (key && value) {
                    content += `- ${key}: ${value}\n`;
                }
            });
            content += '\n';
        }
        
        // Quy tắc trả lời
        if (replyRules.value) {
            content += `Quy tắc trả lời:\n${replyRules.value}\n\n`;
        }
        
        // Luồng xử lý status
        if (statusFlow.value) {
            content += `Luồng xử lý status:\n${statusFlow.value}\n\n`;
        }
        
        // Quy định hoàn thành
        if (completionRules.value) {
            content += `Quy định hoàn thành hội thoại:\n${completionRules.value}\n\n`;
        }
        
        // Định dạng trả lời
        if (replyFormat.value) {
            content += `Định dạng trả lời:\n${replyFormat.value}\n\n`;
        }
        
        // Lưu ý bổ sung
        if (additionalNotes.value) {
            content += `Quan trọng: ${additionalNotes.value}\n`;
        }
        
        // Cập nhật textarea
        rawContextAi.value = content;
        contextAiHidden.value = content;
    }
});
</script>