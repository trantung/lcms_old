// Course Type Integration Script
$(document).ready(function() {
    // Load course types when page loads
    loadCourseTypes();
    
    // Add course type management button to the page
    addCourseTypeManagementButton();
});

function loadCourseTypes() {
    // Load course types for the course update modal
    fetch('/api/courses/course-type/list', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            populateCourseTypeSelect(data.data);
        }
    })
    .catch(error => {
        console.error('Error loading course types:', error);
    });
}

function populateCourseTypeSelect(courseTypes) {
    const select = $('#updateCourseType');
    select.empty();
    select.append('<option value="">Chọn loại khóa học</option>');
    
    Object.keys(courseTypes).forEach(id => {
        select.append(`<option value="${id}">${courseTypes[id]}</option>`);
    });
}

function addCourseTypeManagementButton() {
    // Add button to manage course types
    const button = `
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="openCourseTypeManagement()">
            <i class="fas fa-cog"></i> Quản lý loại khóa học
        </button>
    `;
    
    // Add button to the page header or toolbar
    $('.page-header').append(button);
}

function getAuthToken() {
    // Get token from localStorage or meta tag
    return localStorage.getItem('auth_token') || $('meta[name="csrf-token"]').attr('content');
}

// Include course type modals in the page
function includeCourseTypeModals() {
    // This function should be called to include the course type modals
    // You can add this to your main layout or include it dynamically
    if ($('#courseTypeModal').length === 0) {
        // Load the course type modals
        $.get('/resources/views/moodle-category/partials/course-type-modals.blade.php', function(data) {
            $('body').append(data);
        });
    }
}

// Initialize course type manager when modals are loaded
function initializeCourseTypeManager() {
    if (typeof courseTypeManager === 'undefined') {
        // Load the course type manager script
        $.getScript('/js/course-type-manager.js', function() {
            console.log('Course type manager loaded');
        });
    }
}
