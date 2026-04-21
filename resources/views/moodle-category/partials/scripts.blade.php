<script>
    let categories = [];
    let selectedCategoryId = null;
    let categoryToDelete = null;
    let courseToDelete = null;
    let expandedCategories = new Set(); // Track expanded categories

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        loadCategories();
        setupEventListeners();
    });

    function setupEventListeners() {
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            filterCategories(e.target.value);
        });

        // Add product button - direct create category
        document.getElementById('addProductBtn').addEventListener('click', function(e) {
            e.preventDefault();
            addProduct();
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            // Check if clicked element is a dropdown button
            if (e.target.closest('[onclick*="toggleCategoryDropdown"]')) {
                return; // Don't close if clicking the toggle button
            }
            
            // Close all category dropdowns
            document.querySelectorAll('.category-dropdown').forEach(dropdown => {
                if (!dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        });

        // Modal controls
        document.getElementById('closeModal').addEventListener('click', closeCategoryModal);
        document.getElementById('cancelBtn').addEventListener('click', closeCategoryModal);
        document.getElementById('categoryForm').addEventListener('submit', handleCategorySubmit);

        // Update modal controls
        document.getElementById('closeUpdateModal').addEventListener('click', closeUpdateCategoryModal);
        document.getElementById('cancelUpdateBtn').addEventListener('click', closeUpdateCategoryModal);
        document.getElementById('updateCategoryForm').addEventListener('submit', handleUpdateCategorySubmit);
        
        // Update Course Modal Event Listeners
        document.getElementById('closeUpdateCourseModal').addEventListener('click', closeUpdateCourseModal);
        document.getElementById('cancelUpdateCourseBtn').addEventListener('click', closeUpdateCourseModal);
        document.getElementById('updateCourseForm').addEventListener('submit', handleUpdateCourseSubmit);
        
        // Load course types when course update modal is opened (only if not already loaded)
        $('#updateCourseModal').on('show.bs.modal', function () {
            // Only load if custom multiselect is not initialized
            if (Object.keys(customMultiselectData.options).length === 0) {
                loadCourseTypesForModal().then((data) => {
                    if (data.success) {
                        initializeCustomMultiselect(data.data, []);
                    }
                });
            }
        });

        // Delete modal controls
        document.getElementById('cancelDeleteBtn').addEventListener('click', closeDeleteModal);
        document.getElementById('confirmDeleteBtn').addEventListener('click', confirmDelete);
        
        // Delete Course Modal Event Listeners
        document.getElementById('cancelDeleteCourseBtn').addEventListener('click', closeDeleteCourseModal);
        document.getElementById('confirmDeleteCourseBtn').addEventListener('click', confirmDeleteCourse);
    }

    function loadCategories() {
        fetch('/api/moodle-category/categories', {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    categories = data.data;
                    renderCategoryTree(categories);
                    const loadingElement = document.getElementById('loadingCategories');
                    if (loadingElement) {
                        loadingElement.style.display = 'none';
                    }

                    // Auto-expand and select the first category if available
                    autoExpandFirstCategory();

                } else {
                    showError('Failed to load categories: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Failed to load categories');
            });
    }

    function renderCategoryTree(categories, parentId = 0, level = 0) {
        const treeContainer = document.getElementById('categoryTree');
        
        if (level === 0) {
            treeContainer.innerHTML = '';
        }

        // Get direct children (categories and subcategories)
        const children = categories.filter(cat => cat.parent === parentId);
        
        children.forEach(category => {
            const categoryElement = createCategoryElement(category, level);
            treeContainer.appendChild(categoryElement);
            
            // Only render subcategories and courses if category is expanded
            if (expandedCategories.has(category.id)) {
                // Render courses directly under category first
                if (category.courses && category.courses.length > 0) {
                    category.courses.forEach(course => {
                        const courseElement = createCourseElement(course, level + 1);
                        treeContainer.appendChild(courseElement);
                    });
                }
                
                // Recursively render all nested subcategories and their children
                renderCategoryTree(categories, category.id, level + 1);
            }
        });
    }

    function createCategoryElement(category, level) {
        const div = document.createElement('div');
        div.className = 'category-item d-flex align-items-center justify-content-between border-bottom cursor-pointer';
        div.style.padding = '12px 16px';
        div.style.marginLeft = (level * 20) + 'px'; // Use margin for indentation
        div.dataset.categoryId = category.id;
        div.dataset.type = 'category';
        
        // Check for subcategories and courses
        const hasSubcategories = categories.some(cat => cat.parent === category.id);
        const hasCourses = category.courses && category.courses.length > 0;
        const isExpanded = expandedCategories.has(category.id);
        const canExpand = hasSubcategories || hasCourses;
        
        // Determine if this is a subcategory (has parent > 0)
        const isSubcategory = category.parent > 0;
        
        div.setAttribute('data-level', level);
        div.innerHTML = `
            <div class="flex items-center flex-1">
                <button onclick="toggleCategory(${category.id})" class="chevron-button mr-2 ${!canExpand ? 'invisible' : ''} text-slate-400 hover:text-slate-600 transition-colors" title="${isExpanded ? 'Collapse' : 'Expand'}">
                    <i data-lucide="${isExpanded ? 'chevron-down' : 'chevron-right'}" class="w-4 h-4"></i>
                </button>
                <div class="flex items-center flex-1 cursor-pointer" onclick="selectCategory(${category.id})">
                    <i data-lucide="folder" class="w-4 h-4 text-amber-500 mr-2"></i>
                    <span class="truncate flex-1" title="${category.name}">${category.name}</span>
                    <span class="text-slate-500 text-xs ml-2 flex-shrink-0">(${category.coursecount || 0} courses)</span>
                    ${isSubcategory ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-200 text-slate-700 ml-2">Sub</span>' : ''}
                </div>
            </div>
                <div class="flex items-center relative">
                    <button onclick="updateCategory(${category.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="Update Category">
                        <i data-lucide="settings" class="w-3.5 h-3.5"></i>
                    </button>
                    <button onclick="toggleCategoryDropdown(${category.id})" class="inline-flex items-center justify-center w-8 h-8 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors mr-1" title="Add Item">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    </button>
                    <button onclick="deleteCategory(${category.id})" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" title="Delete">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                <!-- Category Dropdown Menu -->
                <div id="categoryDropdown_${category.id}" class="category-dropdown absolute right-0 top-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg z-10 min-w-[200px] hidden">
                    <div class="bg-slate-50 border-b border-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">
                        Chọn loại sản phẩm
                    </div>
                    <button onclick="addSubCategoryToCategory(${category.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="folder" class="w-4 h-4 text-amber-500 mr-2"></i>
                        + Sản phẩm
                    </button>
                    <button onclick="addCourseToCategory(${category.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="file-text" class="w-4 h-4 text-amber-500 mr-2"></i>
                        + Khóa học
                    </button>
                </div>
            </div>
        `;
        
        // Initialize Lucide icons for this element
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(div);
            }
        }, 0);
        
        return div;
    }

    function createCourseElement(course, level) {
        const div = document.createElement('div');
        div.className = 'course-item flex items-center justify-between border-b border-slate-200 cursor-pointer';
        div.style.padding = '12px 16px';
        div.style.marginLeft = (level * 20) + 'px'; // Use margin for indentation
        div.dataset.courseId = course.id;
        div.dataset.type = 'course';
        
        div.innerHTML = `
            <div class="flex items-center flex-1">
                <div class="flex items-center flex-1 cursor-pointer" onclick="selectCourse(${course.id})">
                    <i data-lucide="file-text" class="w-4 h-4 text-amber-500 mr-2"></i>
                    <span class="truncate flex-1" title="${course.fullname}">${course.fullname}</span>
                    <span class="text-slate-500 text-xs ml-2 flex-shrink-0">(CMS ID: ${course.id})</span>
                </div>
            </div>
            <div class="flex items-center">
                <button onclick="updateCourse(${course.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="Update Course">
                    <i data-lucide="settings" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="syncCourseToEms(${course.id})" class="inline-flex items-center justify-center w-8 h-8 border border-emerald-300 text-emerald-600 rounded-lg text-xs font-medium hover:bg-emerald-50 transition-colors mr-1" title="Sync to EMS">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="viewCourseDetails(${course.id})" class="inline-flex items-center justify-center w-8 h-8 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors mr-1" title="View Details">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="deleteCourse(${course.id})" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" title="Delete">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        `;
        
        // Initialize Lucide icons for this element
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(div);
            }
        }, 0);
        
        return div;
    }

    function selectCategory(categoryId) {
        selectedCategoryId = categoryId;
        
        // Update visual selection
        document.querySelectorAll('.category-item, .course-item').forEach(item => {
            item.classList.remove('selected');
        });
        const selectedItem = document.querySelector(`[data-category-id="${categoryId}"]`);
        if (selectedItem) {
            selectedItem.classList.add('selected');
        }
        
        // Load courses for this category
        loadCourses(categoryId);
    }

    function selectCourse(courseId) {
        // Update visual selection
        document.querySelectorAll('.category-item, .course-item').forEach(item => {
            item.classList.remove('selected');
        });
        const selectedItem = document.querySelector(`[data-course-id="${courseId}"]`);
        if (selectedItem) {
            selectedItem.classList.add('selected');
        }
        
        // Load course details
        loadCourseDetails(courseId);
    }

    function loadCourses(categoryId) {
        const courseList = document.getElementById('courseList');
        courseList.innerHTML = '<div class="text-center py-8"><i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-slate-400"></i></div>';
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        fetch(`/api/moodle-category/courses/${categoryId}`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderCourses(data.data);
                } else {
                    showError('Failed to load courses: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Failed to load courses');
            });
    }

    function renderCourses(courses) {
        const courseList = document.getElementById('courseList');
        
        if (courses.length === 0) {
            courseList.innerHTML = `
                <div class="text-center py-12 text-slate-400">
                    <i data-lucide="book" class="w-12 h-12 inline mb-4 text-slate-300"></i>
                    <p class="text-sm">No courses found in this category</p>
                </div>
            `;
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            return;
        }
        
        courseList.innerHTML = courses.map(course => `
            <div class="flex items-center p-4 hover:bg-slate-50 rounded-lg cursor-pointer transition-colors border-b border-slate-100">
                <div class="flex-shrink-0 mr-4">
                    <i data-lucide="file-text" class="w-6 h-6 text-amber-500"></i>
                </div>
                <div class="flex-1 cursor-pointer" onclick="selectCourse(${course.id})">
                    <div class="font-semibold text-slate-900 text-base">${course.fullname}</div>
                    ${course.summary ? `<div class="text-sm text-slate-600 mt-2">${course.summary.replace(/<[^>]*>/g, '').substring(0, 100)}...</div>` : ''}
                </div>
                <div class="flex-shrink-0">
                    <button onclick="viewCourseDetails(${course.id})" class="p-2 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" title="View Details">
                        <i data-lucide="users" class="w-5 h-5 text-pink-500"></i>
                    </button>
                </div>
            </div>
        `).join('');
        
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function loadCourseDetails(courseId) {
        const courseList = document.getElementById('courseList');
        courseList.innerHTML = '<div class="text-center py-8"><i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-slate-400"></i></div>';
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        fetch(`/api/moodle-category/course/${courseId}`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderCourseDetails(data.data);
                } else {
                    showError('Failed to load course details: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Failed to load course details');
            });
    }

    function renderCourseDetails(course) {
        const courseList = document.getElementById('courseList');
        
        courseList.innerHTML = `
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0">
                        <i data-lucide="file-text" class="w-10 h-10 text-slate-400"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-2xl font-bold text-slate-900 mb-2">${course.fullname}</h3>
                        <div class="text-sm text-slate-500 mb-4">CMS ID: ${course.id} | Shortname: ${course.shortname}</div>
                        ${course.summary ? `<div class="text-slate-700 mb-4">${course.summary}</div>` : ''}
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div><strong class="text-slate-700">Category:</strong> <span class="text-slate-600">${course.categoryname}</span></div>
                            <div><strong class="text-slate-700">Format:</strong> <span class="text-slate-600">${course.format}</span></div>
                            <div><strong class="text-slate-700">Start Date:</strong> <span class="text-slate-600">${new Date(course.startdate * 1000).toLocaleDateString()}</span></div>
                            <div><strong class="text-slate-700">End Date:</strong> <span class="text-slate-600">${new Date(course.enddate * 1000).toLocaleDateString()}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function filterCategories(searchTerm) {
        const items = document.querySelectorAll('.category-item, .course-item');
        items.forEach(item => {
            const spanElement = item.querySelector('span');
            if (spanElement) {
                const itemName = spanElement.textContent.toLowerCase();
                if (itemName.includes(searchTerm.toLowerCase())) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            }
        });
    }

    function viewCourseDetails(courseId) {
        // Redirect to course detail page
        window.location.href = `/moodle-category/course/${courseId}/detail`;
    }

    function deleteCourse(courseId) {
        if (confirm('Are you sure you want to delete this course?')) {
            // Implement course deletion logic here
            showSuccess('Course deleted successfully');
        }
    }

    function openCategoryModal(categoryId = null, parentId = 0) {
        const modal = document.getElementById('categoryModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('categoryForm');
        
        if (categoryId) {
            // Edit mode
            const category = categories.find(cat => cat.id === categoryId);
            title.textContent = 'Edit Category';
            document.getElementById('categoryId').value = category.id;
            document.getElementById('categoryName').value = category.name;
            document.getElementById('categoryCode').value = category.idnumber || '';
            document.getElementById('categoryDescription').value = category.description || '';
            document.getElementById('parentId').value = category.parent;
        } else {
            // Add mode
            title.textContent = 'Add Category';
            form.reset();
            document.getElementById('parentId').value = parentId;
        }
        
        // Use Bootstrap modal
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }

    function closeCategoryModal() {
        const modal = document.getElementById('categoryModal');
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        }
    }

    function handleCategorySubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const categoryId = formData.get('id');
        const url = categoryId ? 
            `/api/moodle-category/category/${categoryId}` :
            '/api/moodle-category/category';
        const method = categoryId ? 'PUT' : 'POST';
        
        fetch(url, {
            method: method,
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: formData.get('name'),
                parent_id: formData.get('parent_id'),
                code: formData.get('code'),
                description: formData.get('description')
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCategoryModal();
                loadCategories(); // Reload the tree
                showSuccess(categoryId ? 'Category updated successfully' : 'Category created successfully');
            } else {
                showError('Failed to save category: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to save category');
        });
    }

    function addSubCategory(parentId) {
        openCategoryModal(null, parentId);
    }

    function updateCategory(categoryId) {
        // Show loading state
        showLoading('Loading category details...');
        
        const category = categories.find(cat => cat.id === categoryId);
        if (!category) {
            hideLoading();
            showError('Category not found');
            return;
        }

        // Simulate loading delay for better UX
        setTimeout(() => {
            hideLoading();
            
            // Fill form with category data
            document.getElementById('updateCategoryId').value = category.id;
            document.getElementById('updateCategoryName').value = category.name;
            document.getElementById('updateCategoryCode').value = category.idnumber || '';
            document.getElementById('updateCategoryDescription').value = category.description || '';
            
            // Fill readonly fields with mock data (since Moodle API doesn't provide these)
            // document.getElementById('updateCategoryCreator').value = '{{ auth()->user()->email }}';
            // document.getElementById('updateCategoryCreatedAt').value = new Date(category.timemodified * 1000).toISOString();
            // document.getElementById('updateCategoryUpdater').value = '{{ auth()->user()->email }}';
            // document.getElementById('updateCategoryUpdatedAt').value = new Date().toISOString();
            
            // Populate parent category dropdown
            populateCategoryDropdown('updateCategoryParent', category.parent);

            // Show modal using Bootstrap
            const modal = document.getElementById('updateCategoryModal');
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        }, 500);
    }

    function closeUpdateCategoryModal() {
        const modal = document.getElementById('updateCategoryModal');
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        }
    }

    function handleUpdateCategorySubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const categoryId = formData.get('id');
        
        fetch(`/api/moodle-category/category/${categoryId}`, {
            method: 'PUT',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: formData.get('name'),
                code: formData.get('code'),
                description: formData.get('description')
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeUpdateCategoryModal();
                loadCategories(); // Reload the tree
                showSuccess('Category updated successfully');
            } else {
                showError('Failed to update category: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to update category');
        });
    }

    // Update Course Functions
    function updateCourse(courseId) {
        // Show loading state
        showLoading('Loading course details...');
        
        // Fetch course details
        fetch(`/api/moodle-category/course/${courseId}`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                const course = data.data;
                
                // Fill form with course data
                document.getElementById('updateCourseId').value = course.id;
                document.getElementById('updateCourseFullname').value = course.fullname || '';
                document.getElementById('updateCourseShortname').value = course.shortname || '';
                document.getElementById('updateCourseIdnumber').value = course.idnumber || '';
                document.getElementById('updateCourseSummary').value = course.summary || '';
                document.getElementById('updateCourseVisible').value = course.visible || 0;
                document.getElementById('updateCourseFormat').value = course.format || 'topics';
                document.getElementById('updateCourseLang').value = course.lang || '';
                document.getElementById('updateCourseMaxbytes').value = course.maxbytes || 0;
                
                // Set allow_preview checkbox
                const allowPreviewCheckbox = document.getElementById('updateCourseAllowPreview');
                if (allowPreviewCheckbox) {
                    allowPreviewCheckbox.checked = (course.allow_preview == 1);
                }

                const studyHoursInput = document.getElementById('updateCourseStudyHours');
                if (studyHoursInput) {
                    studyHoursInput.value = course.study_hours !== null && course.study_hours !== undefined
                        ? course.study_hours
                        : '';
                }
                
                // Handle dates
                if (course.startdate) {
                    const startDate = new Date(course.startdate * 1000);
                    document.getElementById('updateCourseStartdate').value = startDate.toISOString().split('T')[0];
                    document.getElementById('updateCourseStarttime').value = startDate.toTimeString().slice(0, 5);
                }
                
                if (course.enddate) {
                    const endDate = new Date(course.enddate * 1000);
                    document.getElementById('updateCourseEnddate').value = endDate.toISOString().split('T')[0];
                    document.getElementById('updateCourseEndtime').value = endDate.toTimeString().slice(0, 5);
                }
                
                // Handle course image
                const courseImageContainer = document.getElementById('currentCourseImage');
                const courseImageInput = document.getElementById('updateCourseImage');
                
                if (course.courseimage || (course.overviewfiles && course.overviewfiles.length > 0)) {
                    const imageUrl = course.courseimage || course.overviewfiles[0].fileurl;
                    courseImageContainer.innerHTML = `
                        <div class="current-image-preview">
                            <img src="${imageUrl}" alt="Course Image" class="img-thumbnail" style="max-width: 200px; max-height: 150px;">
                            <div class="mt-2">
                                <small class="text-muted">Current image</small>
                            </div>
                        </div>
                    `;
                } else {
                    courseImageContainer.innerHTML = `
                        <div class="no-image">
                            <i class="fas fa-image text-muted" style="font-size: 3rem;"></i>
                            <div class="mt-2">
                                <small class="text-muted">No image</small>
                            </div>
                        </div>
                    `;
                }
                
                // Populate category dropdown
                populateCategoryDropdown('updateCourseCategory', course.categoryid);
                
                // Load course types and set selected values
                console.log('Loading course types for course:', course.type_course);
                loadCourseTypesForModal().then((data) => {
                    console.log('Course types loaded:', data);
                    if (data.success) {
                        // Convert type_course array to string array
                        const selectedTypes = Array.isArray(course.type_course) 
                            ? course.type_course.map(id => id.toString())
                            : [];
                        initializeCustomMultiselect(data.data, selectedTypes);
                        console.log('Course types selected:', selectedTypes);
                    }
                });
                
                // Show modal
                const modal = document.getElementById('updateCourseModal');
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
            } else {
                showError('Failed to load course details: ' + data.message);
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showError('Failed to load course details');
        });
    }

    function closeUpdateCourseModal() {
        // Reset custom multiselect
        customMultiselectData.selected = [];
        customMultiselectData.isOpen = false;
        
        // Close dropdown if open
        const dropdown = document.getElementById('multiselectDropdown');
        const input = document.querySelector('.multiselect-input');
        const arrow = document.querySelector('.multiselect-arrow');
        
        if (dropdown) dropdown.classList.remove('show');
        if (input) input.classList.remove('active');
        if (arrow) arrow.classList.remove('rotated');
        
        const modal = document.getElementById('updateCourseModal');
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        }
    }

    function handleUpdateCourseSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const courseId = formData.get('id');
        
        // Handle allow_preview checkbox - if not checked, set to 0
        const allowPreviewCheckbox = document.getElementById('updateCourseAllowPreview');
        if (allowPreviewCheckbox) {
            if (allowPreviewCheckbox.checked) {
                formData.set('allow_preview', '1');
            } else {
                formData.set('allow_preview', '0');
            }
        }

        const studyHoursInput = document.getElementById('updateCourseStudyHours');
        if (studyHoursInput) {
            if (studyHoursInput.value === '' || studyHoursInput.value === null) {
                formData.set('study_hours', '');
            }
        }
        
        // Debug: Log form data
        console.log('Form data being sent:');
        for (let [key, value] of formData.entries()) {
            console.log(key, value);
        }
        
        // Validate required fields
        const fullname = formData.get('fullname');
        const shortname = formData.get('shortname');
        const categoryid = formData.get('categoryid');
        
        if (!fullname || !shortname || !categoryid) {
            showError('Please fill in all required fields (Tên khóa học, Tên rút gọn, Thư mục cha)');
            return;
        }
        
        fetch(`/api/moodle-category/course/update/${courseId}`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                closeUpdateCourseModal();
                loadCategories(); // Reload the tree
                showSuccess('Course updated successfully');
            } else {
                showError('Failed to update course: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to update course: ' + error.message);
        });
    }

    function populateCategoryDropdown(selectId, selectedValue = null) {
        const select = document.getElementById(selectId);
        if (!select) return;
        
        // Clear existing options except the first one
        while (select.children.length > 1) {
            select.removeChild(select.lastChild);
        }
        
        // Add categories recursively
        function addCategories(categories, level = 0) {
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = '  '.repeat(level) + category.name;
                if (selectedValue && category.id == selectedValue) {
                    option.selected = true;
                }
                select.appendChild(option);
                
                // Add subcategories if any
                if (category.subcategories && category.subcategories.length > 0) {
                    addCategories(category.subcategories, level + 1);
                }
            });
        }
        
        addCategories(categories);
    }

    function deleteCategory(categoryId) {
        categoryToDelete = categoryId;
        const modal = document.getElementById('deleteModal');
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }

    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        }
        categoryToDelete = null;
    }

    function confirmDelete() {
        if (!categoryToDelete) return;
        
        fetch(`/api/moodle-category/category/${categoryToDelete}`, {
            method: 'DELETE',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeDeleteModal();
                loadCategories(); // Reload the tree
                showSuccess('Category deleted successfully');
            } else {
                showError('Failed to delete category: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to delete category');
        });
    }

    // Delete Course Functions
    function deleteCourse(courseId) {
        courseToDelete = courseId;
        const modal = document.getElementById('deleteCourseModal');
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }

    function closeDeleteCourseModal() {
        const modal = document.getElementById('deleteCourseModal');
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        }
        courseToDelete = null;
    }

    function confirmDeleteCourse() {
        if (!courseToDelete) return;
        
        fetch(`/api/moodle-category/course/${courseToDelete}`, {
            method: 'DELETE',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeDeleteCourseModal();
                loadCategories(); // Reload the tree
                showSuccess('Course deleted successfully');
            } else {
                showError('Failed to delete course: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to delete course');
        });
    }

    function showSuccess(message) {
        // You can implement a toast notification here
        alert(message);
    }

    function showError(message) {
        // You can implement a toast notification here
        alert('Error: ' + message);
    }

    // New functions for dropdown actions
    function addProduct() {
        // Call API to create category directly
        callCreateCategoryAPI('Sản phẩm mới', 0, 'PRODUCT_' + Date.now());
    }

    // Category dropdown functions
    function toggleCategoryDropdown(categoryId) {
        console.log('toggleCategoryDropdown called with:', categoryId);
        
        // Close all other dropdowns first
        document.querySelectorAll('.category-dropdown').forEach(dropdown => {
            if (dropdown.id !== `categoryDropdown_${categoryId}`) {
                dropdown.classList.add('hidden');
            }
        });
        
        // Toggle current dropdown
        const dropdown = document.getElementById(`categoryDropdown_${categoryId}`);
        console.log('Found dropdown:', dropdown);
        
        if (dropdown) {
            dropdown.classList.toggle('hidden');
            console.log('Dropdown visibility toggled');
        } else {
            console.error('Dropdown not found for category:', categoryId);
        }
    }

    function addSubCategoryToCategory(categoryId) {
        // Close dropdown
        const dropdown = document.getElementById(`categoryDropdown_${categoryId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
        // Call API to create subcategory directly (like addProductBtn)
        callCreateCategoryAPI('Sản phẩm mới', categoryId, 'SUBCATEGORY_' + Date.now());
    }

    function addCourseToCategory(categoryId) {
        // Close dropdown
        const dropdown = document.getElementById(`categoryDropdown_${categoryId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
        // Call API to create course in this category
        callCreateCourseAPI('Khóa học mới', categoryId, 'COURSE_' + Date.now());
    }

    function callCreateCategoryAPI(name, parentId, code) {
        fetch('/api/moodle-category/create-category', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: name,
                parent_id: parentId,
                code: code
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess('Category created successfully');
                loadCategories(); // Reload the tree
            } else {
                showError('Failed to create category: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to create category');
        });
    }

    function callCreateCourseAPI(name, categoryId, code) {
        fetch('/api/moodle-category/create-course', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: name,
                category_id: categoryId,
                code: code
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess('Course created successfully');
                loadCategories(); // Reload the tree
            } else {
                showError('Failed to create course: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Failed to create course');
        });
    }

    // New function to toggle category expand/collapse
    function toggleCategory(categoryId) {
        if (expandedCategories.has(categoryId)) {
            expandedCategories.delete(categoryId);
        } else {
            expandedCategories.add(categoryId);
        }
        renderCategoryTree(categories);
    }

    // Auto-expand first category on load
    function autoExpandFirstCategory() {
        if (categories.length > 0) {
            const firstCategory = categories[0];
            expandedCategories.add(firstCategory.id);
            
            // Auto-expand all subcategories for better visibility
            expandAllSubcategories(firstCategory.id);
            
            renderCategoryTree(categories);
            selectCategory(firstCategory.id);
        }
    }

    // Helper function to expand all subcategories recursively
    function expandAllSubcategories(categoryId) {
        const subcategories = categories.filter(cat => cat.parent === categoryId);
        subcategories.forEach(sub => {
            expandedCategories.add(sub.id);
            // Recursively expand nested subcategories
            expandAllSubcategories(sub.id);
        });
    }

    // Loading functions
    function showLoading(message = 'Loading...') {
        // Create or update loading overlay
        let loadingOverlay = document.getElementById('loadingOverlay');
        if (!loadingOverlay) {
            loadingOverlay = document.createElement('div');
            loadingOverlay.id = 'loadingOverlay';
            loadingOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
            loadingOverlay.innerHTML = `
                <div class="bg-white rounded-lg p-6 shadow-xl max-w-sm mx-4">
                    <div class="flex flex-col items-center">
                        <i data-lucide="loader-2" class="w-8 h-8 animate-spin text-blue-600 mb-3"></i>
                        <div class="loading-message text-sm text-slate-600"></div>
                    </div>
                </div>
            `;
            document.body.appendChild(loadingOverlay);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        
        const messageElement = loadingOverlay.querySelector('.loading-message');
        if (messageElement) {
            messageElement.textContent = message;
        }
        loadingOverlay.classList.remove('hidden');
        loadingOverlay.style.display = 'flex';
    }

    function hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'none';
            loadingOverlay.classList.add('hidden');
        }
    }

    // Sync Course to EMS function
    function syncCourseToEms(courseId) {
        if (confirm('Bạn có chắc chắn muốn đồng bộ khóa học này sang EMS?')) {
            showLoading('Đang đồng bộ khóa học sang EMS...');
            
            fetch(`/api/moodle-category/course/${courseId}/sync-ems`, {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showSuccess('Khóa học đã được đồng bộ sang EMS thành công');
                } else {
                    showError('Lỗi khi đồng bộ khóa học: ' + data.message);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showError('Lỗi khi đồng bộ khóa học: ' + error.message);
            });
        }
    }
</script>

<style>
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.loading-content {
    background: white;
    padding: 2rem;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.loading-message {
    color: #666;
    font-weight: 500;
}

/* Custom Select2 Styling for Course Types */
.course-type-select + .select2-container {
    width: 100% !important;
}

.course-type-select + .select2-container .select2-selection--multiple {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    min-height: 38px;
    padding: 2px 5px;
}

.course-type-select + .select2-container .select2-selection--multiple .select2-selection__choice {
    background-color: #ec4899;
    border: 1px solid #ec4899;
    color: white;
    border-radius: 0.25rem;
    padding: 2px 8px;
    margin: 2px;
    font-size: 0.875rem;
}

.course-type-select + .select2-container .select2-selection--multiple .select2-selection__choice__remove {
    color: white;
    margin-right: 5px;
}

.course-type-select + .select2-container .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fbbf24;
}

.course-type-select + .select2-container .select2-selection--multiple .select2-selection__placeholder {
    color: #6c757d;
    padding-left: 5px;
}

.course-type-dropdown {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.course-type-dropdown .select2-results__option--highlighted {
    background-color: #ec4899;
    color: white;
}

.course-type-dropdown .select2-results__option--selected {
    background-color: #f3f4f6;
    color: #374151;
}

.course-type-dropdown .select2-search__field {
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    padding: 4px 8px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .course-type-select + .select2-container .select2-selection--multiple .select2-selection__choice {
        font-size: 0.8rem;
        padding: 1px 6px;
    }
}

/* Fallback multiple select styling */
#updateCourseType[multiple] {
    min-height: 100px;
    padding: 8px;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    background-color: #fff;
}

#updateCourseType[multiple]:focus {
    border-color: #ec4899;
    box-shadow: 0 0 0 0.2rem rgba(236, 72, 153, 0.25);
}

#updateCourseType[multiple] option:checked {
    background-color: #ec4899;
    color: white;
}

#updateCourseType[multiple] option {
    padding: 4px 8px;
    margin: 2px 0;
}

/* Custom Multiselect Styling */
.custom-multiselect-container {
    position: relative;
    width: 100%;
    background-color: transparent !important;
}

.custom-multiselect {
    position: relative;
    width: 100%;
    background-color: transparent !important;
}

/* Force white background for all multiselect elements */
/* .custom-multiselect-container * {
    background-color: #fff !important;
} */

.custom-multiselect-container .multiselect-input {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-dropdown {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-search {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-search input {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-options {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-option {
    background-color: #fff !important;
}

.custom-multiselect-container .multiselect-option:hover {
    background-color: #f8f9fa !important;
}

.custom-multiselect-container .multiselect-option.selected {
    background-color: #ec4899 !important;
}

.multiselect-input {
    width: 100%;
    min-height: 38px;
    padding: 8px 12px;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    background-color: #fff;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    position: relative;
    overflow: hidden;
}

.multiselect-input:hover {
    border-color: #ec4899;
}

.multiselect-input:focus {
    border-color: #ec4899;
    box-shadow: 0 0 0 0.2rem rgba(236, 72, 153, 0.25);
    outline: none;
}

.multiselect-input.active {
    border-color: #ec4899;
    box-shadow: 0 0 0 0.2rem rgba(236, 72, 153, 0.25);
}

.multiselect-input .placeholder {
    color: #6c757d;
    flex: 1;
    text-align: left;
    background: transparent;
    border: none;
    outline: none;
    pointer-events: none;
}

.multiselect-arrow {
    transition: transform 0.3s ease;
    color: #6c757d;
}

.multiselect-arrow.rotated {
    transform: rotate(180deg);
}

.multiselect-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ced4da;
    border-top: none;
    border-radius: 0 0 0.375rem 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    z-index: 1000;
    max-height: 200px;
    overflow: hidden;
    display: none;
    background-color: #fff !important;
}

.multiselect-dropdown.show {
    display: block;
}

.multiselect-search {
    padding: 8px;
    border-bottom: 1px solid #e9ecef;
    background-color: #fff !important;
}

.multiselect-search input {
    width: 100%;
    padding: 6px 8px;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    background-color: #fff !important;
    color: #495057;
}

.multiselect-search input:focus {
    border-color: #ec4899;
    box-shadow: 0 0 0 0.2rem rgba(236, 72, 153, 0.25);
    outline: none;
}

.multiselect-options {
    max-height: 150px;
    overflow-y: auto;
    background-color: #fff !important;
}

.multiselect-option {
    padding: 8px 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    transition: background-color 0.15s ease;
    background-color: #fff !important;
    border: none;
    color: #495057 !important;
}

.multiselect-option span {
    color: #495057 !important;
}

.multiselect-option:hover {
    background-color: #f8f9fa !important;
    color: #495057 !important;
}

.multiselect-option:hover span {
    color: #495057 !important;
}

.multiselect-option.selected {
    background-color: #ec4899 !important;
    color: white !important;
}

.multiselect-option.selected span {
    color: white !important;
}

.multiselect-option.selected input[type="checkbox"] {
    background-color: white !important;
    border-color: white !important;
}

.multiselect-option input[type="checkbox"] {
    margin-right: 8px;
    accent-color: #ec4899;
    background-color: #fff !important;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    color: #495057 !important;
}

.multiselect-option input[type="checkbox"]:checked {
    background-color: #ec4899 !important;
    border-color: #ec4899;
    color: white !important;
}

.selected-items {
    margin-top: 8px;
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.selected-item {
    background-color: #ec4899;
    color: white;
    padding: 4px 8px;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

.selected-item span {
    color: white !important;
}

.selected-item .remove-btn {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    padding: 0;
    font-size: 0.75rem;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background-color 0.15s ease;
}

.selected-item .remove-btn:hover {
    background-color: rgba(255, 255, 255, 0.2);
}

/* Responsive */
@media (max-width: 768px) {
    .selected-item {
        font-size: 0.8rem;
        padding: 3px 6px;
    }
}
</style>

<!-- Course Type Management Scripts -->
<script src="/js/course-type-manager.js"></script>
<script src="/js/course-type-integration.js"></script>

<script>
// Load course types when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing custom multiselect...');
    
    // Wait for jQuery to be ready
    $(document).ready(function() {
        console.log('jQuery ready, initializing custom multiselect...');
        
        // Initialize custom multiselect
        initCustomMultiselect();
        
        // Wait a bit more for all scripts to load
        setTimeout(() => {
            console.log('Starting to load course types...');
            loadCourseTypesForModal();
        }, 1000);
    });
});

function loadCourseTypesForModal() {
    console.log('=== LOADING COURSE TYPES ===');
    console.log('API URL:', '/api/courses/course-type/list');
    
    return fetch('/api/courses/course-type/list', {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('API Response:', data);
        if (data.success) {
            console.log('Course types data:', data.data);
            initializeCustomMultiselect(data.data);
        } else {
            console.error('API returned error:', data.message);
        }
        return data;
    })
    .catch(error => {
        console.error('Error loading course types:', error);
        throw error;
    });
}

// Custom Multiselect Implementation
let customMultiselectData = {
    options: {},
    selected: [],
    isOpen: false
};

// Initialize custom multiselect
function initializeCustomMultiselect(courseTypes, selectedValues = []) {
    console.log('=== INITIALIZE CUSTOM MULTISELECT ===');
    console.log('Course types:', courseTypes);
    console.log('Selected values:', selectedValues);
    
    customMultiselectData.options = courseTypes;
    customMultiselectData.selected = selectedValues || [];
    
    populateCustomMultiselect();
    updateSelectedItems();
    updatePlaceholder();
}

// Populate options in dropdown
function populateCustomMultiselect() {
    const optionsContainer = document.getElementById('multiselectOptions');
    if (!optionsContainer) return;
    
    optionsContainer.innerHTML = '';
    
    Object.keys(customMultiselectData.options).forEach(id => {
        const option = document.createElement('div');
        option.className = 'multiselect-option';
        option.dataset.value = id;
        
        const isSelected = customMultiselectData.selected.includes(id);
        if (isSelected) {
            option.classList.add('selected');
        }
        
        option.innerHTML = `
            <input type="checkbox" ${isSelected ? 'checked' : ''} onchange="toggleOption('${id}')">
            <span>${customMultiselectData.options[id]}</span>
        `;
        
        option.onclick = (e) => {
            if (e.target.type !== 'checkbox') {
                toggleOption(id);
            }
        };
        
        optionsContainer.appendChild(option);
    });
}

// Toggle dropdown
function toggleMultiselect() {
    const dropdown = document.getElementById('multiselectDropdown');
    const input = document.querySelector('.multiselect-input');
    const arrow = document.querySelector('.multiselect-arrow');
    
    customMultiselectData.isOpen = !customMultiselectData.isOpen;
    
    if (customMultiselectData.isOpen) {
        dropdown.classList.add('show');
        input.classList.add('active');
        arrow.classList.add('rotated');
        
        // Focus search input
        setTimeout(() => {
            const searchInput = document.getElementById('multiselectSearch');
            if (searchInput) {
                searchInput.focus();
            }
        }, 100);
    } else {
        dropdown.classList.remove('show');
        input.classList.remove('active');
        arrow.classList.remove('rotated');
    }
}

// Toggle option selection
function toggleOption(value) {
    const index = customMultiselectData.selected.indexOf(value);
    
    if (index > -1) {
        customMultiselectData.selected.splice(index, 1);
    } else {
        customMultiselectData.selected.push(value);
    }
    
    updateSelectedItems();
    updatePlaceholder();
    populateCustomMultiselect();
    
    // Trigger change event for form
    triggerFormChange();
}

// Update selected items display
function updateSelectedItems() {
    const container = document.getElementById('selectedItems');
    if (!container) return;
    
    container.innerHTML = '';
    
    customMultiselectData.selected.forEach(value => {
        const item = document.createElement('div');
        item.className = 'selected-item';
        item.innerHTML = `
            <span>${customMultiselectData.options[value]}</span>
            <button type="button" class="remove-btn" onclick="removeSelectedItem('${value}')">
                <i class="fas fa-times"></i>
            </button>
        `;
        container.appendChild(item);
    });
}

// Remove selected item
function removeSelectedItem(value) {
    const index = customMultiselectData.selected.indexOf(value);
    if (index > -1) {
        customMultiselectData.selected.splice(index, 1);
        updateSelectedItems();
        updatePlaceholder();
        populateCustomMultiselect();
        triggerFormChange();
    }
}

// Update placeholder text
function updatePlaceholder() {
    const placeholder = document.querySelector('.multiselect-input .placeholder');
    if (!placeholder) return;
    
    if (customMultiselectData.selected.length === 0) {
        placeholder.textContent = 'Chọn loại khóa học';
    } else if (customMultiselectData.selected.length === 1) {
        const value = customMultiselectData.selected[0];
        placeholder.textContent = customMultiselectData.options[value];
    } else {
        placeholder.textContent = `${customMultiselectData.selected.length} loại đã chọn`;
    }
}

// Search functionality
function setupSearch() {
    const searchInput = document.getElementById('multiselectSearch');
    if (!searchInput) return;
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const options = document.querySelectorAll('.multiselect-option');
        
        options.forEach(option => {
            const text = option.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                option.style.display = 'flex';
            } else {
                option.style.display = 'none';
            }
        });
    });
}

// Trigger form change event
function triggerFormChange() {
    // Create hidden input for form submission
    let hiddenInput = document.getElementById('courseTypeHiddenInput');
    if (!hiddenInput) {
        hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'typeCourse[]';
        hiddenInput.id = 'courseTypeHiddenInput';
        document.getElementById('updateCourseForm').appendChild(hiddenInput);
    }
    
    hiddenInput.value = customMultiselectData.selected.join(',');
    
    // Trigger change event
    const event = new Event('change', { bubbles: true });
    hiddenInput.dispatchEvent(event);
}

// Close dropdown when clicking outside
function setupOutsideClick() {
    document.addEventListener('click', function(e) {
        const container = document.querySelector('.custom-multiselect-container');
        if (container && !container.contains(e.target) && customMultiselectData.isOpen) {
            toggleMultiselect();
        }
    });
}

// Initialize everything
function initCustomMultiselect() {
    setupSearch();
    setupOutsideClick();
    console.log('Custom multiselect initialized');
}

function getAuthToken() {
    // Get token from localStorage or meta tag
    return localStorage.getItem('auth_token') || $('meta[name="csrf-token"]').attr('content');
}
</script>