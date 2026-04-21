<style>
    /* Context AI Structured Editor Styles */
    .context-ai-editor .card {
        border: 1px solid rgba(0, 0, 0, 0.125);
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .context-ai-editor .nav-tabs .nav-link {
        color: #495057;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 0.75rem 1rem;
        font-weight: 500;
        font-size: 0.9rem;
    }
    
    .context-ai-editor .nav-tabs .nav-link.active {
        color: #0d6efd;
        border-bottom: 2px solid #0d6efd;
        background-color: transparent;
    }
    
    .context-ai-editor .tab-content {
        padding: 1.25rem;
    }
    
    /* Preview Styles */
    .preview-section {
        background-color: #f8f9fa;
        border-radius: 0.375rem;
        padding: 1rem;
    }
    
    .preview-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #495057;
    }
    
    .preview-content {
        white-space: pre-wrap;
        font-family: var(--bs-font-monospace);
        font-size: 0.875rem;
    }
    
    /* Task and Reference Items */
    .task-item, .reference-item {
        transition: all 0.2s ease;
    }
    
    .task-item:hover, .reference-item:hover {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    /* Raw Editor */
    #raw-context-ai {
        font-family: monospace;
        font-size: 0.875rem;
        transition: height 0.3s ease;
    }
    
    #raw-context-ai.expanded {
        height: 500px !important;
    }
    
    /* JSON Formatting */
    .json-key {
        color: #0066cc;
    }
    
    .json-value {
        color: #008000;
    }
    
    .json-string {
        color: #a31515;
    }
    
    /* Highlight active tab */
    .context-ai-editor .nav-tabs .nav-link:hover {
        background-color: rgba(13, 110, 253, 0.05);
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .context-ai-editor .nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
        }
        
        .context-ai-editor .nav-tabs .nav-link {
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
        }
    }
</style>