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

    .input-actions {
        position: absolute;
        right: 10px;
        bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .send-button, .video-upload-button {
        background-color: transparent;
        border: none;
        color: #acacbe;
        cursor: pointer;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .send-button:hover, .video-upload-button:hover {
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

    /* Video upload modal */
    .video-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }

    .video-modal-content {
        background-color: #343541;
        padding: 20px;
        border-radius: 8px;
        width: 90%;
        max-width: 600px;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
    }

    .video-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .video-modal-title {
        color: white;
        font-size: 1.2rem;
        font-weight: bold;
    }

    .video-modal-close {
        background: transparent;
        border: none;
        color: #acacbe;
        font-size: 1.5rem;
        cursor: pointer;
    }

    .video-modal-close:hover {
        color: white;
    }

    .video-preview {
        width: 100%;
        max-height: 300px;
        border-radius: 4px;
        margin-bottom: 15px;
        display: none;
    }

    .video-upload-area {
        border: 2px dashed #4d4d4f;
        border-radius: 8px;
        padding: 30px;
        text-align: center;
        margin-bottom: 15px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .video-upload-area:hover {
        background-color: #40414f;
    }

    .video-upload-icon {
        font-size: 2rem;
        color: #acacbe;
        margin-bottom: 10px;
    }

    .video-upload-text {
        color: #acacbe;
    }

    .upload-progress {
        width: 100%;
        height: 4px;
        background-color: #40414f;
        border-radius: 2px;
        margin-top: 10px;
        overflow: hidden;
        display: none;
    }

    .upload-progress-bar {
        height: 100%;
        background-color: #10a37f;
        width: 0%;
        transition: width 0.3s;
    }

    .video-upload-status {
        margin-top: 10px;
        font-size: 0.9rem;
        color: #acacbe;
        display: none;
    }

    .video-upload-btn {
        background-color: #10a37f;
        color: white;
        border: none;
        border-radius: 4px;
        padding: 8px 16px;
        cursor: pointer;
        margin-top: 15px;
        transition: background-color 0.3s;
    }

    .video-upload-btn:hover {
        background-color: #0d8c6d;
    }

    .video-upload-btn:disabled {
        background-color: #4d4d4f;
        cursor: not-allowed;
    }

    /* JSON file selector */
    .json-file-selector {
        margin-top: 15px;
        width: 100%;
    }

    .json-file-label {
        display: block;
        margin-bottom: 5px;
        color: white;
        font-size: 0.9rem;
    }

    .json-file-select {
        width: 100%;
        padding: 8px 12px;
        background-color: #40414f;
        color: white;
        border: 1px solid #4d4d4f;
        border-radius: 4px;
        outline: none;
    }

    .json-file-select option {
        background-color: #40414f;
        color: white;
    }

    /* File selector in input area */
    .file-selector-container {
        display: flex;
        align-items: center;
        padding: 8px 0;
        max-width: 800px;
        margin: 0 auto 10px;
    }

    .file-selector-label {
        color: #acacbe;
        margin-right: 10px;
        font-size: 0.9rem;
    }

    .file-selector {
        flex: 1;
        padding: 6px 10px;
        background-color: #40414f;
        color: white;
        border: 1px solid #4d4d4f;
        border-radius: 4px;
        outline: none;
    }

    .file-selector option {
        background-color: #40414f;
        color: white;
    }

    /* JSON Response Styling */
    .json-response {
        background-color: #2d2d30;
        border-radius: 5px;
        padding: 12px;
        margin-top: 5px;
        font-family: monospace;
    }

    .json-answer {
        margin-bottom: 10px;
        font-size: 1.1em;
    }

    .json-time {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #4d4d4f;
        font-size: 0.9em;
        color: #acacbe;
    }

    /* Message limit display */
    .message-limit-display {
        text-align: center;
        padding: 8px 0;
        color: #acacbe;
        font-size: 0.9rem;
        border-bottom: 1px solid #4d4d4f;
        margin-bottom: 10px;
    }

    .message-limit-count {
        font-weight: bold;
    }

    .limit-reached {
        color: #e74c3c;
    }

    .limit-warning {
        margin-top: 5px;
        color: #e74c3c;
        font-weight: bold;
    }

</style>
