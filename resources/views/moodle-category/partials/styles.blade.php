<style>
    .category-item, .course-item {
        transition: background-color 0.2s ease;
        border-left: 3px solid transparent;
    }
    
    .category-item:hover, .course-item:hover {
        background-color: #f8f9fa;
    }
    
    .category-item.selected, .course-item.selected {
        background-color: #e3f2fd;
        border-left-color: #2196f3;
    }
    
    .category-item[data-level="0"] {
        font-weight: 600;
        background-color: #f5f5f5;
    }
    
    .category-item[data-level="1"] {
        font-weight: 500;
    }
    
    .category-item[data-level="2"] {
        font-weight: 400;
    }
    
    .category-item[data-level="3"] {
        font-weight: 400;
        opacity: 0.9;
    }
    
    .tree-indent {
        display: inline-block;
        width: 20px;
        height: 1px;
    }
    
    .chevron-button {
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        background: none;
        cursor: pointer;
        border-radius: 4px;
        transition: background-color 0.2s ease;
    }
    
    .chevron-button:hover {
        background-color: #e9ecef;
    }
    
    .chevron-button.invisible {
        visibility: hidden;
    }
    
    /* Update button styling */
    .btn-outline-info {
        color: #0dcaf0;
        border-color: #0dcaf0;
    }
    
    .btn-outline-info:hover {
        color: #fff;
        background-color: #0dcaf0;
        border-color: #0dcaf0;
    }
    
    /* Update modal styling */
    #updateCategoryModal .btn-primary {
        background-color: #ec4899 !important;
        border-color: #ec4899 !important;
    }
    
    #updateCategoryModal .btn-primary:hover {
        background-color: #db2777 !important;
        border-color: #db2777 !important;
    }
    
    /* Form styling */
    .form-readonly {
        background-color: #f8f9fa;
        color: #6c757d;
    }
    
    /* Bootstrap modal fixes */
    .modal {
        z-index: 1055;
    }
    
    .modal-backdrop {
        z-index: 1050;
    }
    
    /* Custom modal styling */
    .modal-lg {
        max-width: 800px;
    }
    
    .modal-header .btn-close {
        background: none;
        border: none;
        font-size: 1.25rem;
        padding: 0.5rem;
    }
    
    .modal-header .btn-close:hover {
        background-color: rgba(0, 0, 0, 0.1);
        border-radius: 0.25rem;
    }
    
    /* Fix dropdown z-index issues - removed display: none because we use Tailwind's hidden class */
    /* Fix dropdown z-index issues - removed display: none because we use Tailwind's hidden class */
    .category-dropdown {
        position: absolute !important;
        right: 0 !important;
        top: 100% !important;
        z-index: 999999 !important;
        min-width: 200px !important;
    }
    
    /* Section dropdown styling - removed display: none because we use Tailwind's hidden class */
    .section-dropdown {
        position: absolute !important;
        right: 0 !important;
        top: 100% !important;
        z-index: 999999 !important;
        min-width: 200px !important;
    }
    
    /* Section dropdown styling */
    .section-dropdown {
        position: absolute !important;
        right: 0 !important;
        top: 100% !important;
        z-index: 999999 !important;
        min-width: 200px !important;
    }
    
    /* Ensure dropdown is above all other elements */
    .left-panel {
        position: relative;
        z-index: 1;
    }
    
    .right-panel {
        position: relative;
        z-index: 1;
    }
    
    /* Fix for Bootstrap column conflicts */
    .category-tree-container {
        position: relative;
        overflow: visible;
    }
    
    .category-tree-container .category-item {
        position: relative;
    }
    
    .category-tree-container .category-item .position-relative {
        position: relative !important;
        z-index: 10;
    }
</style>