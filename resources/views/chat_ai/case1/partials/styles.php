<style>
    /* Main chat container */
    .chat-container {
        display: flex;
        height: calc(100vh - 200px);
        min-height: 500px;
    }

    /* Chat history sidebar */
    .chat-sidebar {
        width: 260px;
        background-color: #202123;
        color: white;
        overflow-y: auto;
        border-right: 1px solid #4d4d4f;
    }

    /* New chat button */
    .new-chat-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 10px;
        padding: 10px;
        border: 1px solid #4d4d4f;
        border-radius: 5px;
        background-color: transparent;
        color: white;
        cursor: pointer;
        transition: background-color 0.3s;
        width: calc(100% - 20px);
    }

    .new-chat-btn:hover {
        background-color: #2d2d30;
    }

    /* Chat history items */
    .chat-history-list {
        list-style: none;
        padding: 0;
        margin: 10px 0;
    }

    .chat-history-item {
        padding: 10px 15px;
        cursor: pointer;
        border-radius: 5px;
        margin: 2px 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .chat-history-item:hover {
        background-color: #2d2d30;
    }

    .chat-history-item.active {
        background-color: #343541;
    }

    /* Main chat area */
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background-color: #343541;
    }

    /* Messages container */
    .messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
    }

    /* Message styles */
    .message {
        display: flex;
        padding: 20px;
        margin-bottom: 10px;
    }

    .user-message {
        background-color: #444654;
    }

    .ai-message {
        background-color: #343541;
    }

    .message-avatar {
        width: 30px;
        height: 30px;
        border-radius: 2px;
        margin-right: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    .user-avatar {
        background-color: #9b5de5;
    }

    .ai-avatar {
        background-color: #10a37f;
    }

    .message-content {
        flex: 1;
        color: white;
        line-height: 1.5;
    }

    /* Input area */
    .input-container {
        padding: 15px 20px;
        background-color: #343541;
        border-top: 1px solid #4d4d4f;
        position: relative;
    }

    .message-input-wrapper {
        display: flex;
        position: relative;
        max-width: 800px;
        margin: 0 auto;
    }

    .message-input {
        flex: 1;
        padding: 12px 45px 12px 15px;
        border-radius: 5px;
        border: 1px solid #4d4d4f;
        background-color: #40414f;
        color: white;
        resize: none;
        min-height: 24px;
        max-height: 200px;
        outline: none;
    }

    .send-button {
        position: absolute;
        right: 10px;
        bottom: 10px;
        background-color: transparent;
        border: none;
        color: #acacbe;
        cursor: pointer;
    }

    .send-button:hover {
        color: white;
    }

    /* Loading indicator */
    .typing-indicator {
        display: flex;
        padding: 20px;
        background-color: #343541;
    }

    .typing-indicator span {
        height: 8px;
        width: 8px;
        background-color: #acacbe;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
        animation: bounce 1.5s infinite ease-in-out;
    }

    .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes bounce {
        0%, 80%, 100% { transform: translateY(0); }
        40% { transform: translateY(-10px); }
    }

    /* Empty state */
    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #acacbe;
        text-align: center;
        padding: 20px;
    }

    .empty-state h2 {
        margin-bottom: 20px;
        font-size: 1.5rem;
    }

    .empty-state p {
        max-width: 500px;
        margin-bottom: 10px;
    }
</style>
