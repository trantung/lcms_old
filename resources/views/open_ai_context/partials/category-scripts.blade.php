<script>
// Global variables
let categories = [];

// openCategoryModal is now defined in index.blade.php
// This function just loads categories when modal is opened

// Load categories
function loadCategories() {
    $.ajax({
        url: '/categories',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                categories = response.data;
                renderCategoriesTable();
            } else {
                showAlert('error', 'Error loading category list');
            }
        },
        error: function() {
            showAlert('error', 'Server connection error');
        }
    });
}

// Render categories table
function renderCategoriesTable() {
    const tbody = $('#categoriesTableBody');
    tbody.empty();

    if (categories.length === 0) {
        tbody.append('<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No data available</td></tr>');
        return;
    }

    categories.forEach(category => {
        const statusBadge = category.status == 1 
            ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>' 
            : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">Inactive</span>';
        
        const createdAt = new Date(category.created_at).toLocaleDateString('en-GB');
        const categoryNameEscaped = category.name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
        
        const row = `
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-600">${category.id}</td>
                <td class="px-4 py-3 text-sm">
                    <a href="#" onclick="viewCategoryContexts(${category.id}, '${categoryNameEscaped}'); return false;" 
                       class="text-blue-600 hover:text-blue-800 font-semibold">
                        ${category.name}
                    </a>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">${statusBadge}</td>
                <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-600">${createdAt}</td>
                <td class="px-4 py-3 whitespace-nowrap text-sm">
                    <div class="flex items-center gap-2">
                        <button class="px-2 py-1.5 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" onclick="editCategory(${category.id})">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                        <button class="px-2 py-1.5 border border-red-300 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors" onclick="deleteCategory(${category.id})">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
    
    // Initialize Lucide icons for new elements
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Add category form submit
$('#addCategoryForm').on('submit', function(e) {
    e.preventDefault();
    
    const name = $('#categoryName').val().trim();
    const status = $('#categoryStatus').val();
    
    if (!name) {
        showAlert('warning', 'Please enter category name');
        return;
    }
    
    $.ajax({
        url: '/categories',
        method: 'POST',
        data: {
            name: name,
            status: status,
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                $('#categoryName').val('');
                $('#categoryStatus').val('1');
                loadCategories();
            } else {
                showAlert('error', response.message);
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            showAlert('error', response?.message || 'Error adding category');
        }
    });
});

// Edit category
function editCategory(id) {
    const category = categories.find(c => c.id === id);
    if (!category) return;
    
    $('#editCategoryId').val(category.id);
    $('#editCategoryName').val(category.name);
    $('#editCategoryStatus').val(category.status);
    
    // Use Tailwind modal instead of Bootstrap
    const modal = document.getElementById('editCategoryModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
}

// Update category
function updateCategory() {
    const id = $('#editCategoryId').val();
    const name = $('#editCategoryName').val().trim();
    const status = $('#editCategoryStatus').val();
    
    if (!name) {
        showAlert('warning', 'Please enter category name');
        return;
    }
    
    $.ajax({
        url: `/categories/${id}`,
        method: 'PUT',
        data: {
            name: name,
            status: status,
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                // Close Tailwind modal
                const modal = document.getElementById('editCategoryModal');
                if (modal) {
                    modal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }
                loadCategories();
            } else {
                showAlert('error', response.message);
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            showAlert('error', response?.message || 'Error updating category');
        }
    });
}

// Delete category
function deleteCategory(id) {
    if (!confirm('Are you sure you want to delete this category?')) {
        return;
    }
    
    $.ajax({
        url: `/categories/${id}`,
        method: 'DELETE',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                loadCategories();
            } else {
                showAlert('error', response.message);
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            showAlert('error', response?.message || 'Error deleting category');
        }
    });
}

// View category contexts
function viewCategoryContexts(categoryId, categoryName) {
    $('#categoryContextsModalLabel').text(`Context List - ${categoryName}`);
    
    // Use Tailwind modal instead of Bootstrap
    const modal = document.getElementById('categoryContextsModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
    
    // Show loading
    $('#categoryContextsContent').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</div>');
    
    $.ajax({
        url: `/categories/${categoryId}/contexts`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                renderCategoryContexts(response.data.contexts);
            } else {
                $('#categoryContextsContent').html('<div class="alert alert-danger">Error loading data</div>');
            }
        },
        error: function() {
            $('#categoryContextsContent').html('<div class="alert alert-danger">Server connection error</div>');
        }
    });
}

// Render category contexts
function renderCategoryContexts(contexts) {
    if (contexts.length === 0) {
        $('#categoryContextsContent').html('<div class="alert alert-info">There are no contexts in this category</div>');
        return;
    }
    
    let html = `
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Prompt</th>
                        <th>System Role</th>
                        <th>User Role</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    contexts.forEach(context => {
        const createdAt = new Date(context.created_at).toLocaleDateString('en-GB');
        html += `
            <tr>
                <td>${context.id}</td>
                <td>${context.name || 'N/A'}</td>
                <td>${context.prompt ? context.prompt.substring(0, 50) + '...' : 'N/A'}</td>
                <td>${context.system_role ? context.system_role.substring(0, 30) + '...' : 'N/A'}</td>
                <td>${context.user_role ? context.user_role.substring(0, 30) + '...' : 'N/A'}</td>
                <td>${createdAt}</td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    $('#categoryContextsContent').html(html);
}

// View context detail (placeholder function)
function viewContextDetail(contextId) {
    // Implement context detail view logic here
    console.log('View context detail:', contextId);
}

// Show alert function with Tailwind styling
function showAlert(type, message) {
    const alertClasses = {
        'success': 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'error': 'bg-red-50 border-red-200 text-red-800',
        'warning': 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'info': 'bg-blue-50 border-blue-200 text-blue-800'
    };
    
    const icons = {
        'success': 'check-circle',
        'error': 'alert-circle',
        'warning': 'alert-triangle',
        'info': 'info'
    };
    
    const alert = `
        <div class="mb-4 p-4 ${alertClasses[type] || alertClasses.info} border rounded-lg flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2">
                <i data-lucide="${icons[type] || icons.info}" class="w-5 h-5"></i>
                <span>${message}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-current opacity-70 hover:opacity-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    `;
    
    // Remove existing alerts
    document.querySelectorAll('[role="alert"]').forEach(el => el.remove());
    
    // Add new alert at the top of the first modal content area
    const modalContent = document.querySelector('#categoryModal .bg-white.px-6, #editCategoryModal .bg-white.px-6');
    if (modalContent) {
        modalContent.insertAdjacentHTML('afterbegin', alert);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Auto dismiss after 5 seconds
        setTimeout(() => {
            const newAlert = modalContent.querySelector('[role="alert"]');
            if (newAlert) {
                newAlert.style.transition = 'opacity 0.3s';
                newAlert.style.opacity = '0';
                setTimeout(() => newAlert.remove(), 300);
            }
        }, 5000);
    }
}

// Initialize when document is ready
$(document).ready(function() {
    // Add CSRF token to all AJAX requests
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
});
</script>
