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
        
        // Variables
        let currentChatId = null;
        let isWaitingForResponse = false;
        
        // Initialize
        loadChatHistory();
        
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
        
        // Function to send message
        function sendMessage() {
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
            $.ajax({
                url: '/api/chat/case1/send',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: JSON.stringify({
                    message: message,
                    chat_id: currentChatId
                }),
                success: function(data) {
                    // Remove typing indicator
                    hideTypingIndicator();
                    
                    // Add AI response to UI
                    addMessageToUI('ai', data.response);
                    
                    // Update chat history
                    loadChatHistory();
                    
                    // Reset waiting flag
                    isWaitingForResponse = false;
                },
                error: function(error) {
                    console.error('Error:', error);
                    hideTypingIndicator();
                    addMessageToUI('ai', 'Sorry, there was an error processing your request.');
                    isWaitingForResponse = false;
                }
            });
        }
        
        // Function to create a new chat
        function createNewChat() {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: '/api/chat/case1/create',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: JSON.stringify({}),
                    success: function(data) {
                        currentChatId = data.chat_id;
                        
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
            $.ajax({
                url: '/api/chat/case1/history',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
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
            $.ajax({
                url: `/api/chat/case1/${chatId}`,
                type: 'GET',
                dataType: 'json',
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
    });
</script>
