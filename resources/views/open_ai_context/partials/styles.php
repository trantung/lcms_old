<style>
    /* Existing styles... */
    
    /* Context AI Editor Styles */
    .editor-height {
        height: 300px;
        transition: height 0.3s ease;
    }
    
    .editor-height.expanded {
        height: 600px;
    }
    
    .json-key {
        color: #0066cc;
    }
    
    .json-value {
        color: #008000;
    }
    
    .json-string {
        color: #a31515;
    }
    
    /* Chat Preview Styles */
    .chat-message {
        display: flex;
        padding: 10px;
        margin-bottom: 10px;
        border-radius: 5px;
    }
    
    .user-message {
        background-color: #f0f7ff;
    }
    
    .assistant-message {
        background-color: #f5f5f5;
    }
    
    .message-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        margin-right: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: white;
    }
    
    .user-avatar {
        background-color: #0066cc;
    }
    
    .assistant-avatar {
        background-color: #28a745;
    }
    
    .message-content {
        flex: 1;
    }
    
    .message-role {
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .message-text {
        white-space: pre-wrap;
    }
    
    pre.json-formatted {
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 5px;
        overflow: auto;
        font-family: monospace;
    }
</style>