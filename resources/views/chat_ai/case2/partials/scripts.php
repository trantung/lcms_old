<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // DOM Elements
        const messageInput = document.getElementById('message-input');
        const sendButton = document.getElementById('send-button');
        const messagesContainer = document.getElementById('messages-container');
        const newChatButton = document.getElementById('new-chat-btn');
        const chatHistoryList = document.getElementById('chat-history-list');
        const emptyState = document.getElementById('empty-state');
        const videoUploadButton = document.getElementById('video-upload-button');
        const videoModal = document.getElementById('video-modal');
        const videoModalClose = document.getElementById('video-modal-close');
        const videoUploadInput = document.getElementById('video-upload');
        const videoPreview = document.getElementById('video-preview');
        const uploadProgress = document.getElementById('upload-progress');
        const uploadProgressBar = document.getElementById('upload-progress-bar');
        const videoUploadStatus = document.getElementById('video-upload-status');
        const videoUploadArea = document.getElementById('video-upload-area');
        const videoUploadBtn = document.getElementById('video-upload-btn');
        const jsonFileSelect = document.getElementById('json-file-select');
        const fileSelector = document.getElementById('file-selector');
        
        // Variables
        let currentChatId = null;
        let isWaitingForResponse = false;
        let selectedVideoFile = null;
        let selectedJsonFile = null;

        let remainingMessages = 20; // Default value
        let maxMessages = 20; // Default value
        
        // Initialize
        loadChatHistory();
        loadJsonFiles();
        
        // Auto-resize textarea
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        // Send message on Enter (but allow Shift+Enter for new line)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
        
        // Send message on button click
        sendButton.addEventListener('click', sendMessage);
        
        // Create new chat
        newChatButton.addEventListener('click', createNewChat);

        // Open video modal
        videoUploadButton.addEventListener('click', function() {
            videoModal.style.display = 'flex';
            loadJsonFiles('modal');
        });
        
        // Close video modal
        videoModalClose.addEventListener('click', function() {
            videoModal.style.display = 'none';
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target === videoModal) {
                videoModal.style.display = 'none';
            }
        });
        
        // Video upload area click
        videoUploadArea.addEventListener('click', function() {
            videoUploadInput.click();
        });
        
        // Video upload change event
        videoUploadInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // if (file.type !== 'video/mp4') {
                //     alert('Please select an MP4 video file.');
                //     return;
                // }

                const validTypes = ['video/mp4', 'audio/mp3', 'audio/mpeg'];
                if (!validTypes.includes(file.type)) {
                    alert('Please select an MP4 video or MP3 audio file.');
                    return;
                }
                
                selectedVideoFile = file;
                
                // Show video preview
                // const url = URL.createObjectURL(file);
                // videoPreview.src = url;
                // videoPreview.style.display = 'block';

                if (file.type.startsWith('audio/')) {
                    videoPreview.src = URL.createObjectURL(file);
                    videoPreview.load();
                    videoPreview.style.display = 'block';
                } else if (file.type.startsWith('video/')) {
                    videoPreview.src = URL.createObjectURL(file);
                    videoPreview.load();
                    videoPreview.style.display = 'block';
                }

                
                // Enable upload button
                videoUploadBtn.disabled = false;
                
                // Update upload area text
                document.getElementById('video-upload-text').textContent = file.name;
            }
        });
        
        // Upload button click
        videoUploadBtn.addEventListener('click', function() {
            if (selectedVideoFile) {
                uploadVideo(selectedVideoFile);
            }
        });
        
        // JSON file select change
        if (jsonFileSelect) {
            jsonFileSelect.addEventListener('change', function() {
                selectedJsonFile = this.value;
            });
        }
        
        // File selector change
        if (fileSelector) {
            fileSelector.addEventListener('change', function() {
                selectedJsonFile = this.value;
            });
        }
        
        // Function to load JSON files
        function loadJsonFiles(target = 'main') {
            let userId = document.getElementById('user-data').dataset.userId;
            $.ajax({
                url: '/api/chat/case2/json-files',
                type: 'GET',
                dataType: 'json',
                data: {
                    user_id: userId // Thêm user_id vào data gửi đi
                },
                success: function(data) {
                    // Update both selectors
                    updateJsonFileSelector(data.files, target);
                },
                error: function(error) {
                    console.error('Error loading JSON files:', error);
                }
            });
        }
        
        // Function to update JSON file selectors
        function updateJsonFileSelector(files, target) {
            // Clear existing options
            if (target === 'main' || target === 'both') {
                fileSelector.innerHTML = '<option value="">Select a JSON file</option>';
                
                // Add new options
                files.forEach(file => {
                    const option = document.createElement('option');
                    option.value = file;
                    option.textContent = file;
                    if (selectedJsonFile && file === selectedJsonFile) {
                        option.selected = true;
                    }
                    fileSelector.appendChild(option);
                });
            }
            
            if (target === 'modal' || target === 'both') {
                jsonFileSelect.innerHTML = '<option value="">Select a JSON file</option>';
                
                // Add new options
                files.forEach(file => {
                    const option = document.createElement('option');
                    option.value = file;
                    option.textContent = file;
                    if (selectedJsonFile && file === selectedJsonFile) {
                        option.selected = true;
                    }
                    jsonFileSelect.appendChild(option);
                });
            }
        }
        
        // Function to upload video
        function uploadVideo(file) {
            // Show progress bar
            uploadProgress.style.display = 'block';
            uploadProgressBar.style.width = '0%';
            videoUploadStatus.style.display = 'block';
            videoUploadStatus.textContent = 'Uploading video...';
            
            // Disable upload button
            videoUploadBtn.disabled = true;
            let userId = document.getElementById('user-data').dataset.userId;

            const formData = new FormData();
            formData.append('file', file);
            formData.append('user_id', userId);
            formData.append('token', 'YOUR_TOKEN_HERE'); // Replace with your actual token
            //todo
            $.ajax({
                url: '/api/chat/case2/video-import',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                xhr: function() {
                    const xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            const percentComplete = (e.loaded / e.total) * 100;
                            uploadProgressBar.style.width = percentComplete + '%';
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    videoUploadStatus.textContent = 'Video processed successfully!';
                    
                    // If we have a JSON file name in the response, select it
                    if (response.data && response.data.json_file_name) {
                        selectedJsonFile = response.data.json_file_name;
                        
                        // Reload JSON files to update selectors
                        loadJsonFiles('both');
                    }
                    
                    // Close the modal after a delay
                    setTimeout(function() {
                        videoModal.style.display = 'none';
                        
                        // Reset the upload form
                        resetVideoUpload();
                        
                        // Removed: Don't add messages to chat after upload
                    }, 1500);
                },
                error: function(error) {
                    console.error('Error uploading video:', error);
                    videoUploadStatus.textContent = 'Error uploading video. Please try again.';
                    uploadProgressBar.style.width = '0%';
                    videoUploadBtn.disabled = false;
                }
            });
        }
        
        // Function to reset video upload form
        function resetVideoUpload() {
            videoUploadInput.value = '';
            videoPreview.style.display = 'none';
            uploadProgress.style.display = 'none';
            uploadProgressBar.style.width = '0%';
            videoUploadStatus.style.display = 'none';
            videoUploadBtn.disabled = true;
            selectedVideoFile = null;
            document.getElementById('video-upload-text').textContent = 'Click to select or drop an MP4 video file';
        }
        
        // Function to send message
        function sendMessage() {
            let userId = document.getElementById('user-data').dataset.userId;
            const message = messageInput.value.trim();
            if (message === '' || isWaitingForResponse) return;
            
            // If no current chat, create one first
            if (!currentChatId) {
                createNewChat().then(() => {
                    sendMessageToServer(message);
                });
            } else {
                sendMessageToServer(message);
            }
        }
        
        // Function to send message to server
        function sendMessageToServer(message) {
            // Add user message to UI
            addMessageToUI('user', message);
            
            // Clear input
            messageInput.value = '';
            messageInput.style.height = 'auto';
            
            // Show typing indicator
            showTypingIndicator();
            
            // Set waiting flag
            isWaitingForResponse = true;
            
            // Send to server using AJAX
            let userId = document.getElementById('user-data').dataset.userId;

            $.ajax({
                url: '/api/chat/case2/send',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: JSON.stringify({
                    message: message,
                    chat_id: currentChatId,
                    json_file: selectedJsonFile,
                    user_id: userId
                }),
                success: function(data) {
                    // Remove typing indicator
                    hideTypingIndicator();
                    
                    // Add AI response to UI
                    addMessageToUI('ai', data.response);
                    
                    // Update remaining messages info
                    if (data.remaining_messages !== undefined) {
                        remainingMessages = data.remaining_messages;
                        maxMessages = data.max_messages || 20;
                        updateMessageLimitDisplay();
                    }
                    
                    // Update chat history
                    loadChatHistory();
                    
                    // Reset waiting flag
                    isWaitingForResponse = false;
                },
                error: function(error) {
                    console.error('Error:', error);
                    hideTypingIndicator();
                    
                    // Handle limit reached error
                    if (error.responseJSON && error.responseJSON.limit_reached) {
                        remainingMessages = 0;
                        maxMessages = error.responseJSON.max_messages || 20;
                        updateMessageLimitDisplay();
                        
                        addMessageToUI('ai', 'Daily message limit reached. Please try again tomorrow.');
                    } else {
                        addMessageToUI('ai', 'Sorry, there was an error processing your request.');
                    }
                    
                    isWaitingForResponse = false;
                }
            });
        }

        // Update the function name to reflect we're tracking messages, not chats
        function updateMessageLimitDisplay() {
            // Check if the element exists, if not create it
            let limitDisplay = document.getElementById('message-limit-display');
            if (!limitDisplay) {
                limitDisplay = document.createElement('div');
                limitDisplay.id = 'message-limit-display';
                limitDisplay.className = 'message-limit-display';
                
                // Insert it before the message input wrapper
                const inputContainer = document.querySelector('.input-container');
                inputContainer.insertBefore(limitDisplay, document.querySelector('.message-input-wrapper'));
            }
            
            // Update the content
            limitDisplay.innerHTML = `
                <div class="message-limit-info">
                    <span class="message-limit-count">${remainingMessages}</span> / <span class="message-limit-max">${maxMessages}</span> messages remaining today
                </div>
            `;
            
            // Update styling based on remaining messages
            if (remainingMessages <= 0) {
                limitDisplay.classList.add('limit-reached');
                // Disable send button but keep new chat button enabled
                if (sendButton) sendButton.disabled = true;
                
                // Show warning message
                if (!document.getElementById('limit-warning')) {
                    const warningMsg = document.createElement('div');
                    warningMsg.id = 'limit-warning';
                    warningMsg.className = 'limit-warning';
                    warningMsg.textContent = 'You have reached your daily message limit. Please try again tomorrow.';
                    limitDisplay.appendChild(warningMsg);
                }
            } else {
                limitDisplay.classList.remove('limit-reached');
                // Enable send button
                if (sendButton) sendButton.disabled = false;
                
                // Remove warning if exists
                const warning = document.getElementById('limit-warning');
                if (warning) warning.remove();
            }
        }
        
        // Function to create a new chat
        function createNewChat() {
            let userId = document.getElementById('user-data').dataset.userId;
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: '/api/chat/case2/create',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: JSON.stringify({
                        user_id: userId
                    }),
                    success: function(data) {
                        currentChatId = data.chat_id;
                        
                        // Update remaining messages info
                        if (data.remaining_messages !== undefined) {
                            remainingMessages = data.remaining_messages;
                            maxMessages = data.max_messages || 20;
                            updateMessageLimitDisplay();
                        }
                        
                        // Clear messages
                        messagesContainer.innerHTML = '';
                        
                        // Hide empty state if visible
                        if (emptyState) {
                            emptyState.style.display = 'none';
                        }
                        
                        // Update chat history
                        loadChatHistory();
                        
                        resolve();
                    },
                    error: function(error) {
                        console.error('Error creating new chat:', error);
                        reject(error);
                    }
                });
            });
        }
        
        // Function to load chat history
        function loadChatHistory() {
            let userId = document.getElementById('user-data').dataset.userId;
            $.ajax({
                url: '/api/chat/case2/history',
                type: 'GET',
                dataType: 'json',
                data: {
                    user_id: userId // Thêm user_id vào data gửi đi
                },
                success: function(data) {
                    // Update remaining messages info
                    if (data.remaining_messages !== undefined) {
                        remainingMessages = data.remaining_messages;
                        maxMessages = data.max_messages || 20;
                        updateMessageLimitDisplay();
                    }

                    // Clear current list
                    chatHistoryList.innerHTML = '';
                    
                    // Add each chat to the list
                    data.chats.forEach(chat => {
                        const li = document.createElement('li');
                        li.className = 'chat-history-item';
                        if (chat.id === currentChatId) {
                            li.classList.add('active');
                        }
                        li.textContent = chat.title || 'New Chat';
                        li.dataset.chatId = chat.id;
                        
                        li.addEventListener('click', function() {
                            loadChat(chat.id);
                        });
                        
                        chatHistoryList.appendChild(li);
                    });
                },
                error: function(error) {
                    console.error('Error loading chat history:', error);
                }
            });
        }
        
        // Function to load a specific chat
        function loadChat(chatId) {
            let userId = document.getElementById('user-data').dataset.userId;
            $.ajax({
                url: `/api/chat/case2/${chatId}`,
                type: 'GET',
                dataType: 'json',
                data: {
                    user_id: userId // Thêm user_id vào data gửi đi
                },
                success: function(data) {
                    // Set current chat ID
                    currentChatId = chatId;
                    
                    // Update active state in sidebar
                    document.querySelectorAll('.chat-history-item').forEach(item => {
                        item.classList.remove('active');
                        if (item.dataset.chatId === chatId) {
                            item.classList.add('active');
                        }
                    });
                    
                    // Clear messages
                    messagesContainer.innerHTML = '';
                    
                    // Hide empty state if visible
                    if (emptyState) {
                        emptyState.style.display = 'none';
                    }
                    
                    // Add messages to UI
                    data.messages.forEach(msg => {
                        addMessageToUI(msg.role, msg.content);
                    });
                },
                error: function(error) {
                    console.error('Error loading chat:', error);
                }
            });
        }
        
        // Function to add message to UI
        function addMessageToUI(role, content) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${role}-message`;
            
            const avatarDiv = document.createElement('div');
            avatarDiv.className = `message-avatar ${role}-avatar`;
            avatarDiv.textContent = role === 'user' ? 'U' : 'AI';
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            
            if (role === 'ai') {
                // Format AI response with proper HTML
                const formattedContent = formatAIResponse(content);
                contentDiv.innerHTML = formattedContent;
            } else {
                // For user messages, just use text content
                contentDiv.textContent = content;
            }
            
            messageDiv.appendChild(avatarDiv);
            messageDiv.appendChild(contentDiv);
            
            messagesContainer.appendChild(messageDiv);
            
            // Scroll to bottom
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Function to format AI response with proper HTML
        function formatAIResponse(text) {
            if (!text) return '';
            
            // Try to parse as JSON first
            try {
                const jsonData = JSON.parse(text);
                
                // Create a formatted display of the JSON data
                let formattedHtml = '<div class="json-response">';
                
                // Add answer with special formatting
                if (jsonData.answer) {
                    formattedHtml += '<div class="json-answer"><strong>Answer:</strong> ' + jsonData.answer + '</div>';
                }
                
                // Add time information if available
                if ('time_start' in jsonData || 'time_end' in jsonData) {
                    formattedHtml += '<div class="json-time">';
                    if ('time_start' in jsonData) {
                        formattedHtml += '<div><strong>Time Start:</strong> ' + (jsonData.time_start !== null ? jsonData.time_start : 'null') + '</div>';
                    }
                    if ('time_end' in jsonData) {
                        formattedHtml += '<div><strong>Time End:</strong> ' + (jsonData.time_end !== null ? jsonData.time_end : 'null') + '</div>';
                    }
                    formattedHtml += '</div>';
                }
                
                // Add any other fields that might be in the JSON
                for (const key in jsonData) {
                    if (key !== 'answer' && key !== 'time_start' && key !== 'time_end') {
                        formattedHtml += '<div><strong>' + key + ':</strong> ' + JSON.stringify(jsonData[key]) + '</div>';
                    }
                }
                
                formattedHtml += '</div>';
                return formattedHtml;
            } catch (e) {
                // If not valid JSON, format as regular text
                
                // Replace line breaks with <br>
                let formatted = text.replace(/\n\n/g, '<br><br>').replace(/\n/g, '<br>');
                
                // Format bold text
                formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
                
                // Format numbered lists (looking for patterns like "1. ", "2. ", etc.)
                formatted = formatted.replace(/(\d+\.\s)([^\n]+)/g, function(match, number, item) {
                    return '<div class="list-item"><span class="list-number">' + number + '</span>' + item + '</div>';
                });
                
                // Format bullet points
                formatted = formatted.replace(/(\s*-\s+)([^\n]+)/g, '<div class="list-item bullet-item">$2</div>');
                
                return formatted;
            }
        }

        
        // Function to show typing indicator
        function showTypingIndicator() {
            const indicatorDiv = document.createElement('div');
            indicatorDiv.className = 'typing-indicator';
            indicatorDiv.id = 'typing-indicator';
            
            const avatarDiv = document.createElement('div');
            avatarDiv.className = 'message-avatar ai-avatar';
            avatarDiv.textContent = 'AI';
            
            const dotsDiv = document.createElement('div');
            dotsDiv.className = 'dots';
            
            for (let i = 0; i < 3; i++) {
                const span = document.createElement('span');
                dotsDiv.appendChild(span);
            }
            
            indicatorDiv.appendChild(avatarDiv);
            indicatorDiv.appendChild(dotsDiv);
            
            messagesContainer.appendChild(indicatorDiv);
            
            // Scroll to bottom
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Function to hide typing indicator
        function hideTypingIndicator() {
            const indicator = document.getElementById('typing-indicator');
            if (indicator) {
                indicator.remove();
            }
        }

        // Initialize chat limit display
        updateMessageLimitDisplay();
    });
</script>
