<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('AI Training') }}
        </h2>
    </x-slot>
 
    @include('chat_ai.case1.partials.styles')

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="d-flex align-items-center justify-content-between">
                        <h1 class="mb-0">AI Chat</h1>
                    </div>
                    <hr />
                    
                    <div class="chat-container">
                        <!-- Chat History Sidebar -->
                        <div class="chat-sidebar">
                            <button id="new-chat-btn" class="new-chat-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                New Chat
                            </button>
                            
                            <ul id="chat-history-list" class="chat-history-list">
                                <!-- Chat history items will be added here dynamically -->
                            </ul>
                        </div>
                        
                        <!-- Main Chat Area -->
                        <div class="chat-main">
                            <!-- Messages Container -->
                            <div id="messages-container" class="messages-container">
                                <!-- Empty state shown when no chat is selected -->
                                <div id="empty-state" class="empty-state">
                                    <h2>AI Chat Assistant</h2>
                                    <p>Start a new conversation or select a previous chat from the sidebar.</p>
                                    <p>Ask questions, get information, or just have a conversation!</p>
                                </div>
                                
                                <!-- Messages will be added here dynamically -->
                            </div>
                            
                            <!-- Input Area -->
                            <div class="input-container">
                                <div class="message-input-wrapper">
                                    <textarea 
                                        id="message-input" 
                                        class="message-input" 
                                        placeholder="Type a message..." 
                                        rows="1"
                                    ></textarea>
                                    <button id="send-button" class="send-button">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="22" y1="2" x2="11" y2="13"></line>
                                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('chat_ai.case1.partials.scripts')
</x-app-layout>
