<script>
    // Existing scripts...
    
    document.addEventListener('DOMContentLoaded', function() {
        const contextAiEditor = document.getElementById('context_ai_editor');
        const contextAiHidden = document.getElementById('context_ai');
        const expandEditor = document.getElementById('expand-editor');
        const formatJsonBtn = document.getElementById('format-json-btn');
        const previewContainer = document.getElementById('preview-container');
        const previewTab = document.getElementById('preview-tab');
        
        // Sync editor content with hidden textarea
        contextAiEditor.addEventListener('input', function() {
            contextAiHidden.value = this.value;
            checkIfJson(this.value);
        });
        
        // Toggle editor height
        if (expandEditor) {
            expandEditor.addEventListener('change', function() {
                const editorElements = document.querySelectorAll('.editor-height, #raw-context-ai');
                editorElements.forEach(el => {
                    if (this.checked) {
                        el.style.height = '500px';
                        el.classList.add('expanded');
                    } else {
                        el.style.height = 'auto';
                        el.classList.remove('expanded');
                    }
                });
            });
        }
        
        // Format JSON button
        if (formatJsonBtn) {
            formatJsonBtn.addEventListener('click', function() {
                try {
                    const jsonObj = JSON.parse(contextAiEditor.value);
                    const formatted = JSON.stringify(jsonObj, null, 4);
                    contextAiEditor.value = formatted;
                    contextAiHidden.value = formatted;
                } catch (e) {
                    alert('Nội dung không phải là JSON hợp lệ');
                }
            });
        }
        
        // Preview tab click - handle both old Bootstrap and new Tailwind tabs
        if (previewTab) {
            previewTab.addEventListener('click', function() {
                renderPreview(contextAiEditor.value);
            });
        }
        
        // Also handle Tailwind tab buttons
        const previewTabButton = document.querySelector('[data-tab="preview"]');
        if (previewTabButton) {
            previewTabButton.addEventListener('click', function() {
                setTimeout(() => {
                    renderPreview(contextAiEditor.value);
                }, 100);
            });
        }
        
        // Check if content is valid JSON
        function checkIfJson(content) {
            try {
                JSON.parse(content);
                if (formatJsonBtn) {
                    formatJsonBtn.classList.remove('hidden');
                }
                return true;
            } catch (e) {
                if (formatJsonBtn) {
                    formatJsonBtn.classList.add('hidden');
                }
                return false;
            }
        }
        
        // Render preview based on content
        function renderPreview(content) {
            previewContainer.innerHTML = '';
            
            try {
                // Try to parse as JSON
                const jsonObj = JSON.parse(content);
                
                // Check if it's an array of messages
                if (Array.isArray(jsonObj) && jsonObj.length > 0 && jsonObj[0].role) {
                    renderChatPreview(jsonObj);
                } else {
                    // Just display formatted JSON
                    const pre = document.createElement('pre');
                    pre.className = 'text-sm font-mono text-slate-700 bg-slate-50 p-4 rounded-lg border border-slate-200 overflow-x-auto';
                    pre.textContent = JSON.stringify(jsonObj, null, 4);
                    previewContainer.appendChild(pre);
                }
            } catch (e) {
                // Not JSON, try to parse as conversation format
                const lines = content.split('\n');
                const messages = [];
                let currentRole = null;
                let currentContent = '';
                
                for (const line of lines) {
                    if (line.startsWith('User:')) {
                        if (currentRole) {
                            messages.push({ role: currentRole, content: currentContent.trim() });
                        }
                        currentRole = 'user';
                        currentContent = line.substring(5).trim();
                    } else if (line.startsWith('Assistant:')) {
                        if (currentRole) {
                            messages.push({ role: currentRole, content: currentContent.trim() });
                        }
                        currentRole = 'assistant';
                        currentContent = line.substring(10).trim();
                    } else {
                        currentContent += '\n' + line;
                    }
                }
                
                if (currentRole) {
                    messages.push({ role: currentRole, content: currentContent.trim() });
                }
                
                if (messages.length > 0) {
                    renderChatPreview(messages);
                } else {
                    // Just display as text
                    const div = document.createElement('div');
                    div.className = 'text-sm text-slate-700 whitespace-pre-wrap font-mono';
                    div.textContent = content;
                    previewContainer.appendChild(div);
                }
            }
        }
        
        // Render chat preview with Tailwind styling
        function renderChatPreview(messages) {
            messages.forEach(message => {
                const role = message.role === 'user' ? 'user' : 'assistant';
                const isUser = role === 'user';
                
                const messageDiv = document.createElement('div');
                messageDiv.className = `flex gap-3 mb-4 ${isUser ? 'flex-row-reverse' : ''}`;
                
                const avatarDiv = document.createElement('div');
                avatarDiv.className = `flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-white font-semibold text-sm ${isUser ? 'bg-blue-600' : 'bg-slate-600'}`;
                avatarDiv.textContent = isUser ? 'U' : 'A';
                
                const contentDiv = document.createElement('div');
                contentDiv.className = `flex-1 ${isUser ? 'text-right' : ''}`;
                
                const roleDiv = document.createElement('div');
                roleDiv.className = `text-xs font-semibold mb-1 ${isUser ? 'text-blue-600' : 'text-slate-600'}`;
                roleDiv.textContent = isUser ? 'Người dùng' : 'Trợ lý';
                
                const textDiv = document.createElement('div');
                textDiv.className = 'text-sm text-slate-700 bg-white border border-slate-200 rounded-lg p-3 inline-block max-w-full whitespace-pre-wrap';
                textDiv.textContent = message.content;
                
                contentDiv.appendChild(roleDiv);
                contentDiv.appendChild(textDiv);
                
                messageDiv.appendChild(avatarDiv);
                messageDiv.appendChild(contentDiv);
                
                previewContainer.appendChild(messageDiv);
            });
        }
        
        // Initialize
        if (contextAiEditor) {
            checkIfJson(contextAiEditor.value);
        }
    });
</script>