<script>
    let sections = @json($sections);
    let course = @json($course);
    let selectedSectionId = null;
    let expandedSections = new Set(); // Track expanded sections
    
    // Quick Quiz Selection Management
    let selectedQuickQuizzes = new Map(); // Track selected quick quizzes across pages
    let currentQuickQuizPage = 1;
    let currentQuickQuizSearch = '';
    let currentQuickQuizFilters = {};

    // Reading Flow Selection Management
    let selectedReadingFlows = new Map(); // Track selected reading flows across pages
    let currentReadingFlowPage = 1;
    let currentReadingFlowSearch = '';

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        renderSectionTree(sections);
        setupEventListeners();
        // Initialize drag and drop after elements are created
        setTimeout(() => {
        initializeDragAndDrop();
        }, 100);
        
        // Add global debug listener
        document.addEventListener('dragstart', function(e) {
            // console.log('Global dragstart event:', e.target, e.target.closest('.section-item, .activity-item'));
        });
        
        document.addEventListener('dragover', function(e) {
            // console.log('Global dragover event:', e.target);
        });
        
        document.addEventListener('drop', function(e) {
            // console.log('Global drop event:', e.target);
        });
        
        // Add click handler to test if elements are working
        document.addEventListener('click', function(e) {
            if (e.target.closest('.drag-handle')) {
                // console.log('Drag handle clicked:', e.target);
                const item = e.target.closest('.section-item, .activity-item');
                // console.log('Parent item:', item);
                // console.log('Item draggable:', item ? item.draggable : 'N/A');
            }
        });
    });

    function setupEventListeners() {
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            filterSections(e.target.value);
        });
        
        // Add section button functionality
        document.getElementById('addSectionBtn').addEventListener('click', function() {
            createNewSection();
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            // Check if clicked element is a dropdown button
            if (e.target.closest('[onclick*="toggleSectionDropdown"]')) {
                return; // Don't close if clicking the toggle button
            }
            
            // Close all section dropdowns
            document.querySelectorAll('.section-dropdown').forEach(dropdown => {
                if (!dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        });
    }

    function renderSectionTree(sections, level = 0) {
        const treeContainer = document.getElementById('sectionTree');
        
        if (level === 0) {
            treeContainer.innerHTML = '';
        }

        sections.forEach(section => {
            const sectionElement = createSectionElement(section, level);
            treeContainer.appendChild(sectionElement);
        });
    }

    function createSectionElement(section, level) {
        const div = document.createElement('div');
        div.className = 'section-item flex items-center justify-between border-b border-slate-200 cursor-pointer';
        div.style.padding = '12px 16px';
        div.style.marginLeft = (level * 20) + 'px';
        
        // Set draggable and data attributes BEFORE innerHTML
        div.draggable = true;
        div.setAttribute('data-section-id', section.id);
        div.setAttribute('data-type', 'section');
        
        const hasActivities = section.modules && section.modules.length > 0;
        const activityCount = hasActivities ? section.modules.length : 0;
        
        div.innerHTML = `
            <div class="flex items-center flex-1">
                <div class="drag-handle mr-2 cursor-move" title="Drag to move">
                    <i data-lucide="grip-vertical" class="w-4 h-4 text-slate-400"></i>
                </div>
                <div class="flex items-center flex-1 cursor-pointer" onclick="selectSection(${section.id})">
                    <i data-lucide="folder" class="w-4 h-4 text-blue-600 mr-2"></i>
                    <span class="truncate flex-1" title="${section.name}">${section.name}</span>
                    <span class="text-slate-500 text-xs ml-2 flex-shrink-0">(${activityCount} activities)</span>
                    ${section.is_free ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-700 ml-2" title="Section miễn phí"><i data-lucide="gift" class="w-3 h-3 mr-1"></i></span>' : ''}
                </div>
            </div>
            <div class="flex items-center relative">
                ${hasActivities ? `
                    <button onclick="toggleSection(${section.id})" class="inline-flex items-center justify-center w-8 h-8 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors mr-1" title="Toggle Activities">
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5" id="toggleIcon_${section.id}"></i>
                    </button>
                ` : ''}
                <button onclick="toggleSectionDropdown(${section.id})" class="inline-flex items-center justify-center w-8 h-8 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors mr-1" title="Add Item">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="viewSectionDetails(${section.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="View Details">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="deleteSection(${section.id}, '${section.name}')" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" title="Delete Section">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
                <!-- Section Dropdown Menu -->
                <div id="sectionDropdown_${section.id}" class="section-dropdown absolute right-0 top-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg z-50 min-w-[200px] hidden">
                    <div class="bg-slate-50 border-b border-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">
                        Chọn loại thư mục
                    </div>
                    <button onclick="addQuizToSection(${section.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="plus" class="w-4 h-4 text-slate-400 mr-2"></i>
                        <i data-lucide="list" class="w-4 h-4 text-amber-500 mr-2"></i>
                        Quiz
                    </button>
                    <button onclick="showTestExamModal(${section.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="plus" class="w-4 h-4 text-slate-400 mr-2"></i>
                        <i data-lucide="file-text" class="w-4 h-4 text-emerald-500 mr-2"></i>
                        Test Exam
                    </button>
                    <button onclick="showQuickQuizModal(${section.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="plus" class="w-4 h-4 text-slate-400 mr-2"></i>
                        <i data-lucide="zap" class="w-4 h-4 text-amber-500 mr-2"></i>
                        Quick Quiz
                    </button>
                    <button onclick="showReadingFlowModal(${section.id})" class="flex items-center px-3 py-2 w-full text-left hover:bg-slate-50 transition-colors text-sm text-slate-700">
                        <i data-lucide="plus" class="w-4 h-4 text-slate-400 mr-2"></i>
                        <i data-lucide="book-open" class="w-4 h-4 text-blue-500 mr-2"></i>
                        Reading Flow
                    </button>
                    <!-- <button onclick="addFileToSection(${section.id})" class="dropdown-item d-flex align-items-center px-3 py-2">
                        <i class="fas fa-plus text-muted me-2"></i>
                        <i class="fas fa-file text-warning me-2"></i>
                        File
                    </button>
                    <button onclick="addAssignmentToSection(${section.id})" class="dropdown-item d-flex align-items-center px-3 py-2">
                        <i class="fas fa-plus text-muted me-2"></i>
                        <i class="fas fa-file-alt text-warning me-2"></i>
                        Bài tập
                    </button>
                    <button onclick="addUrlToSection(${section.id})" class="dropdown-item d-flex align-items-center px-3 py-2">
                        <i class="fas fa-plus text-muted me-2"></i>
                        <i class="fas fa-link text-warning me-2"></i>
                        URL
                    </button>
                    <button onclick="addH5PToSection(${section.id})" class="dropdown-item d-flex align-items-center px-3 py-2">
                        <i class="fas fa-plus text-muted me-2"></i>
                        <i class="fas fa-file-alt text-warning me-2"></i>
                        CMS H5P
                    </button>
                    <button onclick="addVideoToSection(${section.id})" class="dropdown-item d-flex align-items-center px-3 py-2">
                        <i class="fas fa-plus text-muted me-2"></i>
                        <i class="fas fa-video text-warning me-2"></i>
                        CMS Video
                    </button> -->
                </div>
            </div>
        `;
        
        // Initialize Lucide icons after creating the element
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(div);
            }
        }, 0);
        
        return div;
    }

    function createActivityElement(activity, level) {
        const div = document.createElement('div');
        div.className = 'activity-item flex items-center justify-between border-b border-slate-200 cursor-pointer';
        div.style.padding = '8px 16px';
        div.style.marginLeft = (level * 20) + 'px';
        
        // Set draggable and data attributes BEFORE innerHTML
        div.draggable = true;
        div.setAttribute('data-activity-id', activity.id);
        div.setAttribute('data-type', 'activity');
        
        // Get section ID from activity data or parent section
        const sectionId = activity.section || activity.sectionid || activity.sectionnum;
        div.setAttribute('data-section-id', sectionId);
        
        // Get activity icon based on modname (returns Lucide icon name now)
        const activityIcon = getActivityIcon(activity.modname);
        
        div.innerHTML = `
            <div class="flex items-center flex-1">
                <div class="drag-handle mr-2 cursor-move" title="Drag to move">
                    <i data-lucide="grip-vertical" class="w-4 h-4 text-slate-400"></i>
                </div>
                <div class="flex items-center flex-1 cursor-pointer" onclick="selectActivity(${activity.id})">
                    <i data-lucide="${activityIcon}" class="w-4 h-4 text-amber-500 mr-2"></i>
                    <span class="truncate flex-1" title="${activity.name}">${activity.name}</span>
                    <span class="text-slate-500 text-xs ml-2 flex-shrink-0">(${activity.modplural})</span>
                </div>
            </div>
            <div class="flex items-center">
                ${activity.modname === 'quiz' ? `
                <button onclick="viewActivityExercises(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-emerald-300 text-emerald-600 rounded-lg text-xs font-medium hover:bg-emerald-50 transition-colors mr-1" title="View Exercises">
                    <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="openQuizSettings(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-amber-300 text-amber-600 rounded-lg text-xs font-medium hover:bg-amber-50 transition-colors mr-1" title="Quiz Settings">
                    <i data-lucide="settings" class="w-3.5 h-3.5"></i>
                </button>
                ` : ''}
                ${activity.modname === 'testexam' ? `
                <button onclick="viewTestExamDetails(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="Test Exam Details">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                </button>
                ` : ''}
                ${activity.modname === 'quickquiz' ? `
                <button onclick="viewQuickQuizDetails(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="Quick Quiz Details">
                    <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                </button>
                ` : ''}
                ${activity.modname === 'readingflow' ? `
                <button onclick="viewReadingFlowDetails(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="Reading Flow Details">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                </button>
                ` : ''}
                ${['checkmatepdf', 'hvp', 'stepbystep'].includes(activity.modname) ? `
                <button onclick="viewActivityExercises(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-emerald-300 text-emerald-600 rounded-lg text-xs font-medium hover:bg-emerald-50 transition-colors mr-1" title="View Exercises">
                    <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
                </button>
                ` : ''}
                <button onclick="viewActivityDetails(${activity.id})" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors mr-1" title="View Details">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                </button>
                <button onclick="deleteActivity(${activity.id}, '${activity.name}')" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors mr-1" title="Delete Activity">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
                <a href="${activity.url}" target="_blank" class="inline-flex items-center justify-center w-8 h-8 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors" title="Open in Moodle">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        `;
        
        // Initialize Lucide icons after creating the element
        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(div);
            }
        }, 0);
        
        return div;
    }

    function getActivityIcon(modname) {
        // Returns Lucide icon name (not Font Awesome classes)
        const iconMap = {
            'forum': 'message-circle',
            'stepbystep': 'list-ordered',
            'quiz': 'help-circle',
            'testexam': 'file-text',
            'assign': 'clipboard-list',
            'resource': 'file',
            'url': 'link',
            'page': 'file-text',
            'book': 'book',
            'folder': 'folder',
            'glossary': 'list',
            'lesson': 'graduation-cap',
            'scorm': 'puzzle',
            'choice': 'circle-dot',
            'feedback': 'message-square',
            'survey': 'bar-chart-2',
            'wiki': 'file-text',
            'workshop': 'users',
            'checkmatepdf': 'file-text',
            'hvp': 'play-circle',
            'quickquiz': 'zap',
            'readingflow': 'book-open'
        };
        
        return iconMap[modname] || 'puzzle';
    }

    function selectSection(sectionId) {
        selectedSectionId = sectionId;
        
        // Remove previous selection
        document.querySelectorAll('.section-item, .activity-item').forEach(item => {
            item.classList.remove('selected');
        });
        
        // Add selection to current item
        const selectedItem = document.querySelector(`[data-section-id="${sectionId}"]`);
        if (selectedItem) {
            selectedItem.classList.add('selected');
        }
        
        // Show section details
        showSectionDetails(sectionId);
    }

    function selectActivity(activityId) {
        // Remove previous selection
        document.querySelectorAll('.section-item, .activity-item').forEach(item => {
            item.classList.remove('selected');
        });
        
        // Add selection to current item
        const selectedItem = document.querySelector(`[data-activity-id="${activityId}"]`);
        if (selectedItem) {
            selectedItem.classList.add('selected');
        }
        
        // Show activity details
        showActivityDetails(activityId);
    }

    function showSectionDetails(sectionId) {
        const section = sections.find(s => s.id == sectionId);
        if (!section) return;
        
        document.getElementById('sectionTitle').textContent = section.name;
        
        const content = document.getElementById('sectionContent');
        const activities = section.modules || [];
        
        // Get section is_free status from database
        fetch(`/api/moodle-category/section/${sectionId}/details?course_id=${course.id}`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            const isFree = data.success && data.data ? (data.data.is_free || 0) : 0;
            
            let sectionConfigHtml = `
                <div class="bg-white border border-slate-200 rounded-lg shadow-sm mb-4">
                    <div class="bg-blue-600 text-white px-4 py-3 rounded-t-lg">
                        <h6 class="text-sm font-semibold m-0 flex items-center">
                            <i data-lucide="settings" class="w-4 h-4 mr-2"></i>
                            Cấu hình Section
                        </h6>
                    </div>
                    <div class="p-4">
                        <div class="mb-4">
                            <div class="flex items-center mb-2">
                                <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                                       type="checkbox" 
                                       id="sectionIsFree_${sectionId}" 
                                       ${isFree == 1 ? 'checked' : ''} 
                                       onchange="updateSectionIsFree(${sectionId}, this.checked)">
                                <label class="ml-2 text-sm font-semibold text-slate-700" for="sectionIsFree_${sectionId}">
                                    Section miễn phí
                                </label>
                            </div>
                            <small class="block text-xs text-slate-500 mt-1">
                                Nếu bật, tất cả activities trong section này sẽ được dùng miễn phí mà không cần đăng ký khóa học
                            </small>
                        </div>
                        <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg">
                            <div class="flex items-start">
                                <i data-lucide="info" class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0"></i>
                                <div class="text-sm">
                                    <strong>Lưu ý:</strong> Khi section được set là miễn phí, học sinh có thể truy cập tất cả activities trong section này mà không cần đăng ký khóa học.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            if (activities.length === 0) {
                content.innerHTML = sectionConfigHtml + `
                    <div class="text-center text-slate-400 py-12">
                        <i data-lucide="folder-open" class="w-12 h-12 inline mb-4 text-slate-300"></i>
                        <p class="text-sm">Không có activities nào trong section này</p>
                    </div>
                `;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            } else {
            let activitiesHtml = '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
            
            activities.forEach(activity => {
                const activityIcon = getActivityIcon(activity.modname);
                const completionStatus = activity.completiondata ? 
                    (activity.completiondata.state === 1 ? 'completed' : 'incomplete') : 'no-completion';
                
                activitiesHtml += `
                    <div class="bg-white border border-slate-200 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                        <div class="p-4">
                            <div class="flex items-start">
                                <i data-lucide="${activityIcon}" class="w-5 h-5 text-amber-500 mr-3 mt-0.5 flex-shrink-0"></i>
                                <div class="flex-1 min-w-0">
                                    <h6 class="text-sm font-semibold text-slate-900 mb-2">${activity.name}</h6>
                                    <p class="text-xs text-slate-500 mb-2">${activity.modplural}</p>
                                    ${completionStatus !== 'no-completion' ? `
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${completionStatus === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                                            ${completionStatus === 'completed' ? 'Hoàn thành' : 'Chưa hoàn thành'}
                                        </span>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 rounded-b-lg">
                            <div class="flex justify-between items-center gap-2">
                                <a href="${activity.url}" target="_blank" class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors">
                                    <i data-lucide="external-link" class="w-3.5 h-3.5 mr-1.5"></i>
                                    Mở
                                </a>
                                <button onclick="viewActivityDetails(${activity.id})" class="inline-flex items-center px-3 py-1.5 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors">
                                    <i data-lucide="info" class="w-3.5 h-3.5 mr-1.5"></i>
                                    Chi tiết
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            activitiesHtml += '</div>';
                content.innerHTML = sectionConfigHtml + activitiesHtml;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        })
        .catch(error => {
            console.error('Error loading section details:', error);
            // Show default without config
            if (activities.length === 0) {
                content.innerHTML = `
                    <div class="text-center text-slate-400 py-12">
                        <i data-lucide="folder-open" class="w-12 h-12 inline mb-4 text-slate-300"></i>
                        <p class="text-sm">Không có activities nào trong section này</p>
                    </div>
                `;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            } else {
                let activitiesHtml = '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                activities.forEach(activity => {
                    const activityIcon = getActivityIcon(activity.modname);
                    const completionStatus = activity.completiondata ? 
                        (activity.completiondata.state === 1 ? 'completed' : 'incomplete') : 'no-completion';
                    
                    activitiesHtml += `
                        <div class="bg-white border border-slate-200 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                            <div class="p-4">
                                <div class="flex items-start">
                                    <i data-lucide="${activityIcon}" class="w-5 h-5 text-amber-500 mr-3 mt-0.5 flex-shrink-0"></i>
                                    <div class="flex-1 min-w-0">
                                        <h6 class="text-sm font-semibold text-slate-900 mb-2">${activity.name}</h6>
                                        <p class="text-xs text-slate-500 mb-2">${activity.modplural}</p>
                                        ${completionStatus !== 'no-completion' ? `
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${completionStatus === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                                                ${completionStatus === 'completed' ? 'Hoàn thành' : 'Chưa hoàn thành'}
                                            </span>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 rounded-b-lg">
                                <div class="flex justify-between items-center gap-2">
                                    <a href="${activity.url}" target="_blank" class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors">
                                        <i data-lucide="external-link" class="w-3.5 h-3.5 mr-1.5"></i>
                                        Mở
                                    </a>
                                    <button onclick="viewActivityDetails(${activity.id})" class="inline-flex items-center px-3 py-1.5 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors">
                                        <i data-lucide="info" class="w-3.5 h-3.5 mr-1.5"></i>
                                        Chi tiết
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                activitiesHtml += '</div>';
                content.innerHTML = activitiesHtml;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        });
    }
    
    // Function to update section is_free status
    function updateSectionIsFree(sectionId, isFree) {
        const isFreeValue = isFree ? 1 : 0;
        
        fetch(`/api/moodle-category/section/${sectionId}/update-free`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                is_free: isFreeValue,
                course_id: course.id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotificationModal('success', 
                    `Section đã được ${isFree ? 'set là miễn phí' : 'bỏ miễn phí'} thành công`, 
                    'Thành công');
            } else {
                showNotificationModal('error', 
                    'Lỗi khi cập nhật section: ' + (data.message || 'Unknown error'), 
                    'Lỗi');
                // Revert checkbox
                document.getElementById(`sectionIsFree_${sectionId}`).checked = !isFree;
            }
        })
        .catch(error => {
            console.error('Error updating section is_free:', error);
            showNotificationModal('error', 
                'Lỗi khi cập nhật section: ' + error.message, 
                'Lỗi');
            // Revert checkbox
            document.getElementById(`sectionIsFree_${sectionId}`).checked = !isFree;
        });
    }

    function showActivityDetails(activityId) {
        // Find activity in all sections
        let activity = null;
        let parentSection = null;
        
        for (let section of sections) {
            if (section.modules) {
                const foundActivity = section.modules.find(a => a.id == activityId);
                if (foundActivity) {
                    activity = foundActivity;
                    parentSection = section;
                    break;
                }
            }
        }
        
        if (!activity) return;
        
        document.getElementById('sectionTitle').textContent = `${parentSection.name} - ${activity.name}`;
        
        const content = document.getElementById('sectionContent');
        const completionData = activity.completiondata || {};
        
        const activityIcon = getActivityIcon(activity.modname);
        content.innerHTML = `
            <div class="bg-white border border-slate-200 rounded-lg shadow-sm">
                <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 rounded-t-lg">
                    <div class="flex items-center">
                        <i data-lucide="${activityIcon}" class="w-5 h-5 text-amber-500 mr-3"></i>
                        <div>
                            <h5 class="text-base font-semibold text-slate-900 m-0">${activity.name}</h5>
                            <small class="text-sm text-slate-500">${activity.modplural}</small>
                        </div>
                    </div>
                </div>
                <div class="p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">Thông tin cơ bản</h6>
                            <table class="min-w-full divide-y divide-slate-200">
                                <tbody class="bg-white divide-y divide-slate-200">
                                    <tr>
                                        <td class="px-3 py-2 text-sm font-semibold text-slate-700">ID:</td>
                                        <td class="px-3 py-2 text-sm text-slate-600">${activity.id}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2 text-sm font-semibold text-slate-700">Loại:</td>
                                        <td class="px-3 py-2 text-sm text-slate-600">${activity.modname}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2 text-sm font-semibold text-slate-700">Hiển thị:</td>
                                        <td class="px-3 py-2 text-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${activity.visible ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}">
                                                ${activity.visible ? 'Có' : 'Không'}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="px-3 py-2 text-sm font-semibold text-slate-700">Trạng thái:</td>
                                        <td class="px-3 py-2 text-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${activity.uservisible ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                                                ${activity.uservisible ? 'Có thể truy cập' : 'Không thể truy cập'}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div>
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">Thông tin hoàn thành</h6>
                            <table class="min-w-full divide-y divide-slate-200">
                                <tbody class="bg-white divide-y divide-slate-200">
                                    <tr>
                                        <td class="px-3 py-2 text-sm font-semibold text-slate-700">Yêu cầu hoàn thành:</td>
                                        <td class="px-3 py-2 text-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${completionData.hascompletion ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700'}">
                                                ${completionData.hascompletion ? 'Có' : 'Không'}
                                            </span>
                                        </td>
                                    </tr>
                                    ${completionData.hascompletion ? `
                                        <tr>
                                            <td class="px-3 py-2 text-sm font-semibold text-slate-700">Trạng thái:</td>
                                            <td class="px-3 py-2 text-sm">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${completionData.state === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                                                    ${completionData.state === 1 ? 'Đã hoàn thành' : 'Chưa hoàn thành'}
                                                </span>
                                            </td>
                                        </tr>
                                        ${completionData.timecompleted ? `
                                            <tr>
                                                <td class="px-3 py-2 text-sm font-semibold text-slate-700">Thời gian hoàn thành:</td>
                                                <td class="px-3 py-2 text-sm text-slate-600">${new Date(completionData.timecompleted * 1000).toLocaleString()}</td>
                                            </tr>
                                        ` : ''}
                                    ` : ''}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="${activity.url}" target="_blank" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                            <i data-lucide="external-link" class="w-4 h-4 mr-2"></i>
                            Mở trong Moodle
                        </a>
                    </div>
                </div>
            </div>
        `;
        
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function toggleSection(sectionId) {
        const section = sections.find(s => s.id == sectionId);
        if (!section || !section.modules || section.modules.length === 0) return;
        
        const toggleIcon = document.getElementById(`toggleIcon_${sectionId}`);
        const sectionElement = document.querySelector(`[data-section-id="${sectionId}"]`);
        
        if (expandedSections.has(sectionId)) {
            // Collapse
            expandedSections.delete(sectionId);
            if (toggleIcon) {
                toggleIcon.setAttribute('data-lucide', 'chevron-down');
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons(toggleIcon);
                }
            }
            
            // Remove activity elements
            const activities = sectionElement.parentNode.querySelectorAll(`[data-activity-id]`);
            activities.forEach(activity => {
                if (activity.dataset.sectionId == sectionId) {
                    activity.remove();
                }
            });
        } else {
            // Expand
            expandedSections.add(sectionId);
            if (toggleIcon) {
                toggleIcon.setAttribute('data-lucide', 'chevron-up');
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons(toggleIcon);
                }
            }
            
            // Add activity elements in correct order
            let insertAfter = sectionElement;
            section.modules.forEach((activity, index) => {
                // Ensure activity has the correct section ID
                activity.section = sectionId;
                const activityElement = createActivityElement(activity, 1);
                
                // Insert activities in order after the section element
                insertAfter.insertAdjacentElement('afterend', activityElement);
                insertAfter = activityElement; // Next activity will be inserted after this one
            });
        }
    }

    function viewSectionDetails(sectionId) {
        selectSection(sectionId);
    }

    function viewActivityDetails(activityId) {
        selectActivity(activityId);
    }

    function filterSections(searchTerm) {
        const items = document.querySelectorAll('.section-item, .activity-item');
        const term = searchTerm.toLowerCase();
        
        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            const shouldShow = text.includes(term);
            item.style.display = shouldShow ? 'flex' : 'none';
        });
    }

    function refreshCourseDetail(sectionId = null, highlightActivityId = null) {
        // Refresh course data without reloading the page
        fetch(`/api/moodle-category/course/${course.id}/refresh`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update course and sections data
                course = data.data.course;
                sections = data.data.sections;
                
                // Re-render section tree
                renderSectionTree(sections);
                
                // Re-initialize drag and drop
                setTimeout(() => {
                    initializeDragAndDrop();
                    
                    // If sectionId is provided, expand that section
                    if (sectionId) {
                        const section = sections.find(s => s.id == sectionId);
                        if (section && section.modules && section.modules.length > 0) {
                            const toggleIcon = document.getElementById(`toggleIcon_${sectionId}`);
                            const sectionElement = document.querySelector(`[data-section-id="${sectionId}"]`);
                            
                            if (toggleIcon && sectionElement) {
                                // Set expanded state
                                expandedSections.add(sectionId);
                                toggleIcon.className = 'fas fa-chevron-up';
                                
                                // Add activity elements in correct order
                                let insertAfter = sectionElement;
                                section.modules.forEach((activity, index) => {
                                    // Ensure activity has the correct section ID
                                    activity.section = sectionId;
                                    const activityElement = createActivityElement(activity, 1);
                                    
                                    // Insert activities in order after the section element
                                    insertAfter.insertAdjacentElement('afterend', activityElement);
                                    insertAfter = activityElement; // Next activity will be inserted after this one
                                });
                                
                                // Re-initialize drag and drop after adding activities
                                setTimeout(() => {
                                    initializeDragAndDrop();
                                    
                                    // Highlight new activity if provided
                                    if (highlightActivityId) {
                                        highlightActivity(highlightActivityId);
                                    }
                                }, 50);
                            }
                        }
                    }
                }, 100);
                
            } else {
                console.error('Failed to refresh course data:', data.message);
                // Fallback to page reload if API fails
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error refreshing course data:', error);
            // Fallback to page reload if API fails
            location.reload();
        });
    }

    // Refresh specific section data
    function refreshSection(sectionId, highlightActivityId = null) {
        // Keep the section expanded state
        const wasExpanded = expandedSections.has(sectionId);
        
        // Fetch updated course data
        fetch(`/api/moodle-category/course/${course.id}/refresh`, {
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update sections data
                sections = data.data.sections || [];
                
                // Re-render section tree
                renderSectionTree(sections);
                
                // Force expand the target section
                expandedSections.add(sectionId);
                
                // Re-render with expanded state
                renderSectionTree(sections);
                
                // Re-initialize drag and drop
                setTimeout(() => {
                    initializeDragAndDrop();
                    
                    // Force expand the section to show activities
                    const section = sections.find(s => s.id == sectionId);
                    if (section && section.modules && section.modules.length > 0) {
                        const toggleIcon = document.getElementById(`toggleIcon_${sectionId}`);
                        const sectionElement = document.querySelector(`[data-section-id="${sectionId}"]`);
                        
                        if (toggleIcon && sectionElement) {
                            // Set expanded state
                            expandedSections.add(sectionId);
                            toggleIcon.className = 'fas fa-chevron-up';
                            
                            // Add activity elements in correct order
                            let insertAfter = sectionElement;
                            section.modules.forEach((activity, index) => {
                                // Ensure activity has the correct section ID
                                activity.section = sectionId;
                                const activityElement = createActivityElement(activity, 1);
                                
                                // Insert activities in order after the section element
                                insertAfter.insertAdjacentElement('afterend', activityElement);
                                insertAfter = activityElement; // Next activity will be inserted after this one
                            });
                            
                            // Re-initialize drag and drop after adding activities
                            setTimeout(() => {
                                initializeDragAndDrop();
                                
                                // Highlight new activity if provided
                                if (highlightActivityId) {
                                    highlightActivity(highlightActivityId);
                                }
                            }, 50);
                        }
                    }
                }, 100);
                
            } else {
                console.error('Failed to refresh section:', data.message);
            }
        })
        .catch(error => {
            console.error('Error refreshing section:', error);
        });
    }

    // Highlight a specific activity
    function highlightActivity(activityId) {
        const activityElement = document.querySelector(`[data-activity-id="${activityId}"]`);
        if (activityElement) {
            // Add highlight class
            activityElement.classList.add('activity-highlight');
            
            // Scroll to activity
            activityElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Remove highlight after 3 seconds
            setTimeout(() => {
                activityElement.classList.remove('activity-highlight');
            }, 3000);
        }
    }

    // Helper function to get sectionId from activityId
    function getSectionIdFromActivityId(activityId) {
        // Find the activity in sections data
        for (const section of sections) {
            if (section.modules) {
                for (const activity of section.modules) {
                    if (activity.id == activityId) {
                        return section.id;
                    }
                }
            }
        }
        return null;
    }

    // Sync Course to EMS function
    function syncCourseToEms(courseId) {
        if (confirm('Bạn có chắc chắn muốn đồng bộ khóa học này sang EMS?')) {
            showLoadingModal('Đang đồng bộ khóa học sang EMS...', 'Đồng bộ EMS', 'Vui lòng chờ trong giây lát...');
            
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
                hideLoadingModal();
                if (data.success) {
                    showNotificationModal('success', 'Khóa học đã được đồng bộ sang EMS thành công', 'Thành công');
                } else {
                    showNotificationModal('error', 'Lỗi khi đồng bộ khóa học: ' + data.message, 'Lỗi');
                }
            })
            .catch(error => {
                hideLoadingModal();
                console.error('Error:', error);
                showNotificationModal('error', 'Lỗi khi đồng bộ khóa học: ' + error.message, 'Lỗi');
            });
        }
    }

    // Section dropdown functions
    function toggleSectionDropdown(sectionId) {
        // Close all other dropdowns first
        document.querySelectorAll('.section-dropdown').forEach(dropdown => {
            if (dropdown.id !== `sectionDropdown_${sectionId}`) {
                dropdown.classList.add('hidden');
            }
        });
        
        // Toggle current dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.toggle('hidden');
            // Initialize Lucide icons if dropdown is shown
            if (!dropdown.classList.contains('hidden') && typeof lucide !== 'undefined') {
                setTimeout(() => lucide.createIcons(dropdown), 0);
            }
        }
    }

    // Section content creation functions
    function addQuizToSection(sectionId) {
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
        
        // Show modal and load exercises
        showQuizSelectionModal(sectionId);
    }

    function showQuizSelectionModal(sectionId) {
        // Store current section ID for later use
        window.currentSectionId = sectionId;
        
        // Reset form
        document.getElementById('quizNameInput').value = '';
        document.getElementById('createQuizBtn').disabled = true;
        document.getElementById('selectAllCheckbox').checked = false;
        
        // Remove existing event listeners to avoid duplicates
        const quizNameInput = document.getElementById('quizNameInput');
        const newQuizNameInput = quizNameInput.cloneNode(true);
        quizNameInput.parentNode.replaceChild(newQuizNameInput, quizNameInput);
        
        // Add event listener for quiz name input
        newQuizNameInput.addEventListener('input', updateCreateQuizButton);
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('quizSelectionModal'));
        modal.show();
        
        // Load exercises
        loadExercises();
    }

    function loadExercises() {
        // Show loading state
        document.getElementById('quizLoading').style.display = 'block';
        document.getElementById('quizList').style.display = 'none';
        document.getElementById('quizError').style.display = 'none';
        
        // Make API call
        fetch('/api/moodle-category/exercises', {
            method: 'GET',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayExercises(data);
            } else {
                showQuizError(data.message);
            }
        })
        .catch(error => {
            // console.error('Error:', error);
            showQuizError('Có lỗi xảy ra khi tải danh sách quiz');
        });
    }

    function displayExercises(responseData) {
        const tbody = document.getElementById('quizTableBody');
        tbody.innerHTML = '';
        
        // Extract exercises from the nested structure
        const exercises = responseData.data?.data || [];
        
        if (!exercises || exercises.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                        <i data-lucide="inbox" class="w-12 h-12 inline mb-3 text-slate-300"></i>
                        <p class="text-sm">Không có exercise nào</p>
                    </td>
                </tr>
            `;
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        } else {
            exercises.forEach(exercise => {
                const roundsCount = exercise.rounds ? exercise.rounds.length : 0;
                const roundsInfo = exercise.rounds ? exercise.rounds.map(round => round.name).join(', ') : 'Không có rounds';
                
                const row = document.createElement('tr');
                row.className = 'bg-white hover:bg-slate-50 transition-colors';
                row.innerHTML = `
                    <td class="px-4 py-3">
                        <input type="checkbox" class="exercise-checkbox w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                               data-exercise-id="${exercise.idExercise || 0}" 
                               data-exercise-name="${(exercise.name || '').replace(/"/g, '&quot;')}"
                               data-exercise-data='${JSON.stringify(exercise)}'>
                    </td>
                    <td class="px-4 py-3 text-sm text-slate-600">${exercise.idExercise || '-'}</td>
                    <td class="px-4 py-3">
                        <div>
                            <strong class="text-sm font-semibold text-slate-900">${exercise.name || 'Không có tên'}</strong>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <small class="text-xs text-slate-500">${roundsCount} rounds</small>
                    </td>
                    <td class="px-4 py-3">
                        <small class="text-xs text-slate-500">${roundsInfo}</small>
                    </td>
                    <!-- <td>
                        <small class="text-xs text-slate-500">${exercise.timeAllow || 0} phút</small>
                    </td> -->
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${exercise.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                            ${exercise.isActive ? 'Hoạt động' : 'Không hoạt động'}
                        </span>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }
        
        // Hide loading, show list
        document.getElementById('quizLoading').style.display = 'none';
        document.getElementById('quizList').style.display = 'block';
        
        // Add event listeners to checkboxes
        const exerciseCheckboxes = document.querySelectorAll('.exercise-checkbox');
        exerciseCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateCreateQuizButton);
        });
    }

    function showQuizError(message) {
        document.getElementById('quizErrorMessage').textContent = message;
        document.getElementById('quizLoading').style.display = 'none';
        document.getElementById('quizList').style.display = 'none';
        document.getElementById('quizError').style.display = 'block';
    }

    // New functions for multiple exercise selection
    function toggleSelectAll() {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const exerciseCheckboxes = document.querySelectorAll('.exercise-checkbox');
        
        exerciseCheckboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
        
        updateCreateQuizButton();
    }
    
    function selectAllExercises() {
        const exerciseCheckboxes = document.querySelectorAll('.exercise-checkbox');
        exerciseCheckboxes.forEach(checkbox => {
            checkbox.checked = true;
        });
        document.getElementById('selectAllCheckbox').checked = true;
        updateCreateQuizButton();
    }
    
    function deselectAllExercises() {
        const exerciseCheckboxes = document.querySelectorAll('.exercise-checkbox');
        exerciseCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        document.getElementById('selectAllCheckbox').checked = false;
        updateCreateQuizButton();
    }
    
    function updateCreateQuizButton() {
        const selectedExercises = document.querySelectorAll('.exercise-checkbox:checked');
        const createQuizBtn = document.getElementById('createQuizBtn');
        const quizNameInput = document.getElementById('quizNameInput');
        
        const hasSelectedExercises = selectedExercises.length > 0;
        const hasQuizName = quizNameInput.value.trim() !== '';
        
        createQuizBtn.disabled = !(hasSelectedExercises && hasQuizName);
        
        if (hasSelectedExercises) {
            createQuizBtn.innerHTML = `<i data-lucide="plus" class="w-4 h-4 mr-1"></i> Tạo Quiz (${selectedExercises.length} exercises)`;
        } else {
            createQuizBtn.innerHTML = `<i data-lucide="plus" class="w-4 h-4 mr-1"></i> Tạo Quiz`;
        }
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(createQuizBtn);
        }
    }
    
    function createQuizFromSelectedExercises() {
        const selectedExercises = document.querySelectorAll('.exercise-checkbox:checked');
        const quizName = document.getElementById('quizNameInput').value.trim();
        
        if (selectedExercises.length === 0) {
            showErrorToast('Vui lòng chọn ít nhất một exercise');
            return;
        }
        
        if (!quizName) {
            showErrorToast('Vui lòng nhập tên quiz');
            return;
        }
        
        // Prepare exercises data
        const exercises = Array.from(selectedExercises).map(checkbox => {
            const exerciseData = JSON.parse(checkbox.dataset.exerciseData);
            return {
                id: parseInt(checkbox.dataset.exerciseId),
                name: checkbox.dataset.exerciseName,
                data: exerciseData
            };
        });
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('quizSelectionModal'));
        modal.hide();
        
        // Create quiz activity
        createQuizActivity(quizName, exercises);
    }

    function selectQuiz(exerciseId, exerciseName) {
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('quizSelectionModal'));
        modal.hide();
        
        // Create quiz activity
        createQuizActivity(exerciseId, exerciseName);
    }

    function createQuizActivity(quizName, exercises) {
        const courseId = course.id;
        const sectionId = window.currentSectionId;
        
        if (!courseId || !sectionId) {
            alert('Không thể xác định Course ID hoặc Section ID');
            return;
        }
        
        // Handle both old format (single exercise) and new format (multiple exercises)
        let exercisesData;
        let quizNameToUse;
        
        if (typeof exercises === 'string') {
            // Old format: exerciseId, exerciseName
            exercisesData = [{
                id: arguments[0], // exerciseId
                name: arguments[1], // exerciseName
                data: {}
            }];
            quizNameToUse = arguments[1]; // exerciseName
        } else {
            // New format: quizName, exercises array
            exercisesData = exercises;
            quizNameToUse = quizName;
        }
        
        // Show loading state
        const loadingToast = showLoadingToast('Đang tạo quiz...');
        
        // Make API call
        fetch('/api/moodle-category/create-activity-quiz', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                courseId: courseId,
                sectionId: sectionId,
                quizName: quizNameToUse,
                exercises: exercisesData
            })
        })
        .then(response => response.json())
        .then(data => {
            hideLoadingToast(loadingToast);
            
            if (data.success) {
                showSuccessToast(`Đã tạo quiz "${quizNameToUse}" với ${exercisesData.length} exercises thành công!`);
                // Refresh section to show new activity while keeping it expanded
                setTimeout(() => {
                    refreshSection(sectionId);
                }, 1000);
            } else {
                showErrorToast('Lỗi khi tạo quiz: ' + data.message);
            }
        })
        .catch(error => {
            hideLoadingToast(loadingToast);
            console.error('Error:', error);
            showErrorToast('Có lỗi xảy ra khi tạo quiz');
        });
    }

    function getExerciseDataById(exerciseId) {
        // This function should return the exercise data from the current exercise list
        // For now, return empty object
        return {};
    }

    function showLoadingToast(message) {
        // Create a simple loading indicator
        const toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.innerHTML = `
            <div class="bg-white border border-slate-200 rounded-lg shadow-lg p-4 flex items-center min-w-[300px]" role="alert">
                <i data-lucide="loader-2" class="w-5 h-5 mr-3 text-blue-600 animate-spin"></i>
                <span class="text-sm text-slate-700">${message}</span>
            </div>
        `;
        document.body.appendChild(toast);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(toast);
        }
        return toast;
    }

    function hideLoadingToast(toast) {
        if (toast) {
            toast.remove();
        }
    }

    function showSuccessToast(message) {
        const toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.innerHTML = `
            <div class="bg-white border border-emerald-200 rounded-lg shadow-lg p-4 flex items-center min-w-[300px]" role="alert">
                <i data-lucide="check-circle" class="w-5 h-5 mr-3 text-emerald-600"></i>
                <span class="text-sm text-emerald-700">${message}</span>
            </div>
        `;
        document.body.appendChild(toast);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(toast);
        }
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }

    function showErrorToast(message) {
        const toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.innerHTML = `
            <div class="bg-white border border-red-200 rounded-lg shadow-lg p-4 flex items-center min-w-[300px]" role="alert">
                <i data-lucide="alert-circle" class="w-5 h-5 mr-3 text-red-600"></i>
                <span class="text-sm text-red-700">${message}</span>
            </div>
        `;
        document.body.appendChild(toast);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(toast);
        }
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.remove();
        }, 5000);
    }

    // Drag and Drop functionality
    function initializeDragAndDrop() {
        // Use event delegation for dynamically created elements
        document.addEventListener('dragstart', function(e) {
            // Find the draggable item (could be triggered from any child element)
                const item = e.target.closest('.section-item, .activity-item');
            if (!item) {
                return;
            }
            
            // Check if this is from a drag handle or the item itself
            const isFromDragHandle = e.target.closest('.drag-handle');
            if (!isFromDragHandle && !item.contains(e.target)) {
                return;
            }
            
            const sectionId = item.getAttribute('data-section-id');
            const activityId = item.getAttribute('data-activity-id');
            const type = item.getAttribute('data-type');
            
            if (!type || (!sectionId && !activityId)) {
                // console.error('Invalid drag data - missing required attributes');
                e.preventDefault();
                return;
            }
                    
            const dragData = {
                id: type === 'section' ? sectionId : activityId,
                    type: type
                };
                    
            try {
                e.dataTransfer.setData('text/plain', JSON.stringify(dragData));
                e.dataTransfer.effectAllowed = 'move';
                item.classList.add('dragging');
            } catch (error) {
                console.error('Error setting drag data:', error);
                e.preventDefault();
            }
        });

        document.addEventListener('dragend', function(e) {
            const item = e.target.closest('.section-item, .activity-item');
            if (item) {
                item.classList.remove('dragging');
            }
        });

        document.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            
            // Find the closest draggable item, not just any section/activity
            const item = e.target.closest('.section-item, .activity-item');
            if (item) {
                // Only add drag-over if this is a valid drop target
                const isDragging = document.querySelector('.section-item.dragging, .activity-item.dragging');
                if (isDragging && isDragging !== item) {
                    item.classList.add('drag-over');
                }
            }
        });

        document.addEventListener('dragleave', function(e) {
            const item = e.target.closest('.section-item, .activity-item');
            if (item) {
                item.classList.remove('drag-over');
            }
        });

        document.addEventListener('drop', function(e) {
            e.preventDefault();
            
            const item = e.target.closest('.section-item, .activity-item');
            if (!item) {
                console.warn('No valid drop target found');
                return;
            }
            
            item.classList.remove('drag-over');
            
            try {
                const dragDataString = e.dataTransfer.getData('text/plain');
            
                if (!dragDataString || dragDataString.trim() === '') {
                    console.warn('No drag data found');
                    return;
                }
                
                const dragData = JSON.parse(dragDataString);
                
                if (!dragData || !dragData.id || !dragData.type) {
                    console.error('Invalid drag data structure:', dragData);
                    return;
                }
                
                handleDrop(dragData, item);
            } catch (error) {
                console.error('Error parsing drag data:', error);
                console.log('Raw drag data:', e.dataTransfer.getData('text/plain'));
            }
        });
        
        // console.log('Drag and drop initialized');
        
        // Test if elements are draggable
        setTimeout(() => {
            testDragAndDrop();
            setupDirectDragHandlers();
        }, 500);
    }
    
    function testDragAndDrop() {
        const sections = document.querySelectorAll('.section-item');
        const activities = document.querySelectorAll('.activity-item');
        
        sections.forEach((section, index) => {
            const draggable = section.draggable;
            const sectionId = section.getAttribute('data-section-id');
            const type = section.getAttribute('data-type');
        });
        
        activities.forEach((activity, index) => {
            const draggable = activity.draggable;
            const activityId = activity.getAttribute('data-activity-id');
            const type = activity.getAttribute('data-type');
        });
    }
    
    function setupDirectDragHandlers() {
        // Add direct event listeners to each draggable element
        const allDraggableElements = document.querySelectorAll('.section-item, .activity-item');
        
        allDraggableElements.forEach(element => {
            // Make sure element is draggable
            element.draggable = true;
            
            // Add mousedown event to drag handle for better control
            const dragHandle = element.querySelector('.drag-handle');
            if (dragHandle) {
                dragHandle.addEventListener('mousedown', function(e) {
                    element.style.cursor = 'grabbing';
                    
                    // Start drag operation manually
                    element.draggable = true;
                    
                    // Add a small delay to ensure drag starts
                    setTimeout(() => {
                        // Try to trigger dragstart manually
                        const dragEvent = new DragEvent('dragstart', {
                            bubbles: true,
                            cancelable: true,
                            dataTransfer: new DataTransfer()
                        });
                        element.dispatchEvent(dragEvent);
                    }, 10);
                });
                
                dragHandle.addEventListener('mouseup', function(e) {
                    element.style.cursor = 'grab';
                });
            }
            
            // Add visual feedback
            element.addEventListener('dragstart', function(e) {
                element.classList.add('dragging');
                
                // Set drag data
                const sectionId = element.getAttribute('data-section-id');
                const activityId = element.getAttribute('data-activity-id');
                const type = element.getAttribute('data-type');
                
                if (type && (sectionId || activityId)) {
                    const dragData = {
                        id: type === 'section' ? sectionId : activityId,
                        type: type
                    };
                    
                    e.dataTransfer.setData('text/plain', JSON.stringify(dragData));
                    e.dataTransfer.effectAllowed = 'move';
                }
            });
            
            element.addEventListener('dragend', function(e) {
                element.classList.remove('dragging');
                element.style.cursor = 'grab';
            });
        });
    }

    function handleDrop(dragData, targetItem) {
        // Validate drag data
        if (!dragData || !dragData.id || !dragData.type) {
            console.error('Invalid drag data:', dragData);
            return;
        }

        const draggedId = dragData.id;
        const draggedType = dragData.type;
        
        // Get target ID based on target type
        const targetType = targetItem.getAttribute('data-type');
        let targetId;
        
        if (targetType === 'section') {
            targetId = targetItem.getAttribute('data-section-id');
        } else if (targetType === 'activity') {
            targetId = targetItem.getAttribute('data-activity-id');
        } else {
            console.error('Unknown target type:', targetType);
            showErrorToast('Không thể xác định loại item đích');
            return;
        }

        // Don't allow dropping on the same item
        if (draggedId === targetId) {
            showErrorToast('Không thể di chuyển item vào chính nó');
            return;
        }

        // Validate target
        if (!targetId || !targetType) {
            showErrorToast('Không thể xác định vị trí đích');
            return;
        }

        // Handle section to section movement
        if (draggedType === 'section' && targetType === 'section') {
            moveSection(draggedId, targetId);
        }
        // Handle activity to activity movement
        else if (draggedType === 'activity' && targetType === 'activity') {
            moveActivity(draggedId, targetId);
        }
        // Handle activity to section movement
        else if (draggedType === 'activity' && targetType === 'section') {
            moveActivityToSection(draggedId, targetId);
        }
        else {
            showErrorToast(`Không thể di chuyển ${draggedType} vào ${targetType}`);
        }
    }

    function moveSection(sectionId, targetSectionId) {
        const courseId = course.id;
        
        // Calculate new position based on target section
        const allSections = document.querySelectorAll('.section-item');
        let newPosition = 0;
        
        for (let i = 0; i < allSections.length; i++) {
            if (allSections[i].dataset.sectionId === targetSectionId) {
                newPosition = i;
                break;
            }
        }

        const loadingToast = showLoadingToast('Đang di chuyển section...');

        const requestData = {
            sectionId: parseInt(sectionId),
            courseId: parseInt(courseId),
            newPosition: newPosition
        };

        fetch('/api/moodle-category/move-section', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(requestData)
            })
        .then(response => {
            return response.json();
        })
        .then(data => {
            hideLoadingToast(loadingToast);
            
            if (data.success) {
                showSuccessToast('Section đã được di chuyển thành công!');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showErrorToast('Lỗi khi di chuyển section: ' + data.message);
            }
        })
        .catch(error => {
            hideLoadingToast(loadingToast);
            // console.error('Error:', error);
            showErrorToast('Có lỗi xảy ra khi di chuyển section');
        });
    }

    function moveActivity(activityId, targetActivityId) {
        const courseId = course.id;
        
        // Find the section ID of the target activity
        const targetActivity = document.querySelector(`[data-activity-id="${targetActivityId}"]`);
        
        if (!targetActivity) {
            console.error('Target activity not found:', targetActivityId);
            showErrorToast('Không tìm thấy activity đích');
            return;
        }
        
        const targetSectionId = targetActivity.getAttribute('data-section-id');
        
        if (!targetSectionId) {
            console.error('Target section ID not found for activity:', targetActivityId);
            showErrorToast('Không thể xác định section đích');
            return;
        }

        const loadingToast = showLoadingToast('Đang di chuyển activity...');

        const requestData = {
            activityId: parseInt(activityId),
            targetActivityId: parseInt(targetActivityId),
            courseId: parseInt(courseId),
            newSectionId: parseInt(targetSectionId)
        };

        fetch('/api/moodle-category/move-activity', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(requestData)
        })
        .then(response => {
            return response.json();
        })
        .then(data => {
            hideLoadingToast(loadingToast);
            
            if (data.success) {
                showSuccessToast('Activity đã được di chuyển thành công!');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showErrorToast('Lỗi khi di chuyển activity: ' + data.message);
            }
        })
        .catch(error => {
            hideLoadingToast(loadingToast);
            console.error('Error:', error);
            showErrorToast('Có lỗi xảy ra khi di chuyển activity');
        });
    }

    function moveActivityToSection(activityId, sectionId) {
        const courseId = course.id;
        
        // Find the section to get its activities
        const section = sections.find(s => s.id == sectionId);
        if (!section) {
            showErrorToast('Không tìm thấy section đích');
            return;
        }
        
        // If section has activities, move to the first one
        if (section.modules && section.modules.length > 0) {
            const firstActivity = section.modules[0];
            moveActivity(activityId, firstActivity.id);
        } else {
            // If section is empty, we need to create a placeholder or handle differently
            // For now, show an error message
            showErrorToast('Không thể di chuyển activity vào section trống. Section phải có ít nhất một activity.');
        }
    }

    function addFileToSection(sectionId) {
        alert('Tính năng thêm File sẽ được phát triển');
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }

    function addAssignmentToSection(sectionId) {
        alert('Tính năng thêm Bài tập sẽ được phát triển');
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }

    function addUrlToSection(sectionId) {
        alert('Tính năng thêm URL sẽ được phát triển');
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }

    function addH5PToSection(sectionId) {
        alert('Tính năng thêm CMS H5P sẽ được phát triển');
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }

    function addVideoToSection(sectionId) {
        alert('Tính năng thêm CMS Video sẽ được phát triển');
        // Close dropdown
        const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }

    function createNewSection() {
        const courseId = course.id;
        
        if (!courseId) {
            alert('Không thể xác định Course ID');
            return;
        }
        
        // Show loading state
        const addButton = document.getElementById('addSectionBtn');
        const originalText = addButton.innerHTML;
        addButton.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 mr-2 animate-spin inline"></i> Đang tạo...';
        addButton.disabled = true;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Make API call
        fetch('/api/moodle-category/create-section', {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                courseId: courseId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                showSuccessToast('Tạo section thành công');
                
                // Refresh course data to show new section
                setTimeout(() => {
                    refreshCourseDetail();
                }, 1500);
            } else {
                showErrorToast('Lỗi khi tạo section: ' + data.message);
            }
        })
        .catch(error => {
            // console.error('Error:', error);
            showErrorToast('Có lỗi xảy ra khi tạo section');
        })
        .finally(() => {
            // Restore button state
            addButton.innerHTML = originalText;
            addButton.disabled = false;
        });
    }
</script>

<style>
/* Activity highlight effect */
.activity-highlight {
    background-color: #fff3cd !important;
    border: 2px solid #ffc107 !important;
    border-radius: 8px !important;
    animation: highlightPulse 1s ease-in-out;
}

@keyframes highlightPulse {
    0% { 
        background-color: #fff3cd;
        transform: scale(1);
    }
    50% { 
        background-color: #ffeaa7;
        transform: scale(1.02);
    }
    100% { 
        background-color: #fff3cd;
        transform: scale(1);
    }
}

/* Ensure smooth transitions */
.activity-item {
    transition: all 0.3s ease;
}

.section-item {
    transition: all 0.3s ease;
}
</style>

<style>
.section-item, .activity-item {
    transition: background-color 0.2s;
}

.section-item:hover, .activity-item:hover {
    background-color: #f8f9fa;
}

.section-item.selected, .activity-item.selected {
    background-color: #e3f2fd;
    border-left: 3px solid #2196f3;
}

/* Delete button styles */
.btn-outline-danger:hover {
    background-color: #dc3545;
    border-color: #dc3545;
    color: white;
}

.btn-outline-danger:focus {
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

/* Notification Modal Styles */
.notification-success {
    color: #28a745;
}

.notification-error {
    color: #dc3545;
}

.notification-warning {
    color: #ffc107;
}

.notification-info {
    color: #17a2b8;
}

.notification-loading {
    color: #6c757d;
}

#notificationModal .modal-header.notification-success {
    background-color: #d4edda;
    border-bottom-color: #c3e6cb;
}

#notificationModal .modal-header.notification-error {
    background-color: #f8d7da;
    border-bottom-color: #f5c6cb;
}

#notificationModal .modal-header.notification-warning {
    background-color: #fff3cd;
    border-bottom-color: #ffeaa7;
}

#notificationModal .modal-header.notification-info {
    background-color: #d1ecf1;
    border-bottom-color: #bee5eb;
}

#notificationModal .modal-header.notification-loading {
    background-color: #e2e3e5;
    border-bottom-color: #d6d8db;
}

.section-tree-container {
    background-color: #f8f9fa;
}

.card {
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-2px);
}

/* Section dropdown styling - removed display: none because we use Tailwind's hidden class */
.section-dropdown {
    position: absolute !important;
    right: 0 !important;
    top: 100% !important;
    z-index: 999999 !important;
    min-width: 200px !important;
}

.dropdown-item {
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    transition: background-color 0.2s ease;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-header {
    font-weight: 600;
    color: #495057;
}

/* Quiz Modal Styling */
#quizSelectionModal .modal-dialog {
    max-width: 800px;
}

#quizSelectionModal .table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
    color: #495057;
}

#quizSelectionModal .table td {
    vertical-align: middle;
}

#quizSelectionModal .btn-primary {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

#quizSelectionModal .btn-primary:hover {
    background-color: #0b5ed7;
    border-color: #0a58ca;
}

#quizSelectionModal .alert-danger {
    background-color: #f8d7da;
    border-color: #f5c2c7;
    color: #842029;
}

#quizSelectionModal .text-muted {
    color: #6c757d !important;
}

/* Drag and Drop Styling */
.drag-handle {
    cursor: grab !important;
    opacity: 0.6;
    transition: opacity 0.2s ease;
    padding: 4px;
    border-radius: 3px;
    user-select: none;
}

.drag-handle:hover {
    opacity: 1;
    background-color: rgba(0, 0, 0, 0.1);
    cursor: grab !important;
}

.drag-handle:active {
    cursor: grabbing !important;
}

.section-item, .activity-item {
    transition: all 0.2s ease;
    position: relative;
}

.section-item.dragging, .activity-item.dragging {
    opacity: 0.5;
    transform: rotate(2deg);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    z-index: 1000;
}

.section-item.drag-over, .activity-item.drag-over {
    background-color: #e3f2fd !important;
    border-left: 3px solid #2196f3 !important;
    transform: scale(1.02);
    box-shadow: 0 2px 4px rgba(33, 150, 243, 0.3);
}

.section-item.drag-over::before, .activity-item.drag-over::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border: 2px dashed #2196f3;
    pointer-events: none;
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0% { opacity: 0.5; }
    50% { opacity: 1; }
    100% { opacity: 0.5; }
}

.cursor-move {
    cursor: move !important;
}

/* Prevent text selection during drag */
.section-item.dragging *, .activity-item.dragging * {
    user-select: none;
    pointer-events: none;
}
</style>

<script>
// View exercises for a specific activity
function viewActivityExercises(activityId) {
    // Store current activity ID
    window.currentActivityId = activityId;
    
    // Reset modal
    document.getElementById('activityExercisesList').style.display = 'none';
    document.getElementById('activityExercisesError').style.display = 'none';
    document.getElementById('activityExercisesLoading').style.display = 'block';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('activityExercisesModal'));
    modal.show();
    
    // Load exercises
    loadActivityExercises(activityId);
}

// Load exercises for an activity
function loadActivityExercises(activityId) {
    fetch(`/api/moodle-category/activity/${activityId}/exercises`, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayActivityExercises(data.data);
        } else {
            showActivityExercisesError(data.message || 'Có lỗi xảy ra khi tải exercises');
        }
    })
    .catch(error => {
        console.error('Error loading activity exercises:', error);
        showActivityExercisesError('Có lỗi xảy ra khi tải exercises');
    });
}

// Display exercises in the modal
function displayActivityExercises(exercises) {
    const tbody = document.getElementById('activityExercisesTableBody');
    tbody.innerHTML = '';
    
    if (exercises.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Activity này chưa có exercises nào
                </td>
            </tr>
        `;
    } else {
        exercises.forEach((exercise, index) => {
            const exerciseData = exercise.ems_exercise_data || {};
            const roundsCount = exerciseData.rounds ? exerciseData.rounds.length : 0;
            const roundsInfo = exerciseData.rounds ? exerciseData.rounds.map(round => round.name).join(', ') : 'Không có rounds';
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.setAttribute('data-exercise-id', exercise.id);
            row.innerHTML = `
                <td class="px-4 py-3 text-sm text-slate-600">${index + 1}</td>
                <td class="px-4 py-3">
                    <input type="number" class="w-16 px-2 py-1 border border-slate-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent order-input" 
                           value="${exercise.order}" min="0">
                </td>
                <td class="px-4 py-3 text-sm text-slate-600">${exercise.ems_exercise_id || '-'}</td>
                <td class="px-4 py-3">
                    <div>
                        <strong class="text-sm font-semibold text-slate-900">${exercise.ems_exercise_name || 'Không có tên'}</strong>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <small class="text-xs text-slate-500 block">${roundsCount} rounds</small>
                    <small class="text-xs text-blue-600">${roundsInfo}</small>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-700">Active</span>
                </td>
                <td class="px-4 py-3">
                    <button class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" onclick="removeExerciseFromActivity(${exercise.id})" title="Xóa exercise">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    // Hide loading, show list
    document.getElementById('activityExercisesLoading').style.display = 'none';
    document.getElementById('activityExercisesList').style.display = 'block';
    
    // Update exercise count
    document.getElementById('exerciseCount').textContent = `${exercises.length} exercises`;
}

// Show error message
function showActivityExercisesError(message) {
    document.getElementById('activityExercisesErrorMessage').textContent = message;
    document.getElementById('activityExercisesLoading').style.display = 'none';
    document.getElementById('activityExercisesError').style.display = 'block';
}

// Save exercise order
function saveExerciseOrder() {
    const activityId = window.currentActivityId;
    const orderInputs = document.querySelectorAll('.order-input');
    
    const exerciseOrders = Array.from(orderInputs).map((input, index) => ({
        id: parseInt(input.closest('tr').getAttribute('data-exercise-id')),
        order: parseInt(input.value) || index
    }));
    
    fetch('/api/moodle-category/activity/exercises/update-order', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activityId: activityId,
            exerciseOrders: exerciseOrders
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã lưu thứ tự exercises thành công', 'success');
            // Reload exercises to show updated order
            loadActivityExercises(activityId);
        } else {
            showSuccessToast(data.message || 'Có lỗi xảy ra khi lưu thứ tự', 'error');
        }
    })
    .catch(error => {
        console.error('Error saving exercise order:', error);
        showSuccessToast('Có lỗi xảy ra khi lưu thứ tự', 'error');
    });
}

// Remove exercise from activity
function removeExerciseFromActivity(relationId) {
    if (!confirm('Bạn có chắc chắn muốn xóa exercise này khỏi activity?')) {
        return;
    }
    
    const activityId = window.currentActivityId;
    
    fetch('/api/moodle-category/activity/exercises/remove', {
        method: 'DELETE',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activityId: activityId,
            relationId: relationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã xóa exercise thành công', 'success');
            // Reload exercises to show updated list
            loadActivityExercises(activityId);
        } else {
            showSuccessToast(data.message || 'Có lỗi xảy ra khi xóa exercise', 'error');
        }
    })
    .catch(error => {
        console.error('Error removing exercise:', error);
        showSuccessToast('Có lỗi xảy ra khi xóa exercise', 'error');
    });
}

// Show add exercises modal
function showAddExercisesModal() {
    // Reset modal
    document.getElementById('addExercisesList').style.display = 'none';
    document.getElementById('addExercisesError').style.display = 'none';
    document.getElementById('addExercisesLoading').style.display = 'block';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('addExercisesModal'));
    modal.show();
    
    // Load available exercises
    loadAvailableExercises();
}

// Load available exercises (not already in activity)
function loadAvailableExercises() {
    const activityId = window.currentActivityId;
    
    // First get current exercises in activity
    fetch(`/api/moodle-category/activity/${activityId}/exercises`, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(activityData => {
        if (activityData.success) {
            // Get all exercises from EMS
            return fetch('/api/moodle-category/exercises', {
                method: 'GET',
                headers: {
                    'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(allExercisesData => {
                if (allExercisesData.success) {
                    // Filter out exercises that are already in the activity
                    const currentExerciseIds = activityData.data.map(ex => ex.ems_exercise_id);
                    const availableExercises = allExercisesData.data.data.filter(ex => 
                        !currentExerciseIds.includes(ex.idExercise)
                    );
                    
                    displayAvailableExercises(availableExercises);
                } else {
                    showAddExercisesError(allExercisesData.message || 'Có lỗi xảy ra khi tải exercises');
                }
            });
        } else {
            showAddExercisesError(activityData.message || 'Có lỗi xảy ra khi tải exercises hiện tại');
        }
    })
    .catch(error => {
        console.error('Error loading available exercises:', error);
        showAddExercisesError('Có lỗi xảy ra khi tải exercises');
    });
}

// Display available exercises
function displayAvailableExercises(exercises) {
    const tbody = document.getElementById('availableExercisesTableBody');
    tbody.innerHTML = '';
    
    if (exercises.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Tất cả exercises đã được thêm vào activity này
                </td>
            </tr>
        `;
    } else {
        exercises.forEach((exercise, index) => {
            const roundsCount = exercise.rounds ? exercise.rounds.length : 0;
            const roundsInfo = exercise.rounds ? exercise.rounds.map(round => round.name).join(', ') : 'Không có rounds';
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="checkbox" class="available-exercise-checkbox w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                           data-exercise-id="${exercise.idExercise || 0}" 
                           data-exercise-name="${(exercise.name || '').replace(/"/g, '&quot;')}"
                           data-exercise-data='${JSON.stringify(exercise)}'
                           onchange="updateAddExercisesButton()">
                </td>
                <td class="px-4 py-3 text-sm text-slate-600">${exercise.idExercise || '-'}</td>
                <td class="px-4 py-3">
                    <div>
                        <strong class="text-sm font-semibold text-slate-900">${exercise.name || 'Không có tên'}</strong>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <small class="text-xs text-slate-500 block">${roundsCount} rounds</small>
                    <small class="text-xs text-blue-600">${roundsInfo}</small>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-700">Available</span>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Hide loading, show list
    document.getElementById('addExercisesLoading').style.display = 'none';
    document.getElementById('addExercisesList').style.display = 'block';
    
    // Update selected count
    updateAddExercisesButton();
}

// Show error message for add exercises
function showAddExercisesError(message) {
    document.getElementById('addExercisesErrorMessage').textContent = message;
    document.getElementById('addExercisesLoading').style.display = 'none';
    document.getElementById('addExercisesError').style.display = 'block';
}

// Update add exercises button state
function updateAddExercisesButton() {
    const selectedExercises = document.querySelectorAll('.available-exercise-checkbox:checked');
    const addBtn = document.getElementById('addSelectedExercisesBtn');
    const countSpan = document.getElementById('selectedExercisesCount');
    
    const hasSelected = selectedExercises.length > 0;
    addBtn.disabled = !hasSelected;
    
    countSpan.textContent = `${selectedExercises.length} exercises được chọn`;
}

// Toggle select all available exercises
function toggleSelectAllAvailable() {
    const selectAllCheckbox = document.getElementById('selectAllAvailableCheckbox');
    const checkboxes = document.querySelectorAll('.available-exercise-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateAddExercisesButton();
}

// Select all available exercises
function selectAllAvailableExercises() {
    const checkboxes = document.querySelectorAll('.available-exercise-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    document.getElementById('selectAllAvailableCheckbox').checked = true;
    updateAddExercisesButton();
}

// Deselect all available exercises
function deselectAllAvailableExercises() {
    const checkboxes = document.querySelectorAll('.available-exercise-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    document.getElementById('selectAllAvailableCheckbox').checked = false;
    updateAddExercisesButton();
}

// Add selected exercises to activity
function addSelectedExercisesToActivity() {
    const selectedExercises = document.querySelectorAll('.available-exercise-checkbox:checked');
    const activityId = window.currentActivityId;
    
    if (selectedExercises.length === 0) {
        showSuccessToast('Vui lòng chọn ít nhất một exercise', 'warning');
        return;
    }
    
    const exercises = Array.from(selectedExercises).map(checkbox => ({
        id: parseInt(checkbox.getAttribute('data-exercise-id')),
        name: checkbox.getAttribute('data-exercise-name'),
        data: JSON.parse(checkbox.getAttribute('data-exercise-data'))
    }));
    
    fetch('/api/moodle-category/activity/exercises/add', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activityId: activityId,
            exercises: exercises
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast(data.message, 'success');
            // Close add exercises modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('addExercisesModal'));
            modal.hide();
            // Reload activity exercises
            loadActivityExercises(activityId);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi thêm exercises', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding exercises:', error);
        showErrorToast('Có lỗi xảy ra khi thêm exercises', 'error');
    });
}

// Open quiz settings modal
function openQuizSettings(activityId) {
    // Store current activity ID
    window.currentQuizActivityId = activityId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('quizSettingsModal'));
    modal.show();
    
    // Load quiz settings
    loadQuizSettings(activityId);
}

// Load quiz settings
function loadQuizSettings(activityId) {
    // Show loading state
    showGlobalLoading();
    
    fetch('/api/moodle-category/activity/detail', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            currentUserEmail: '{{ auth()->user()->email }}',
            activity_id: activityId,
            activity_type: 'quiz'
        })
    })
    .then(response => response.json())
    .then(data => {
        hideGlobalLoading();
        if (data.success) {
            renderQuizSettingsForm(data.data);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi tải cấu hình quiz', 'error');
        }
    })
    .catch(error => {
        hideGlobalLoading();
        console.error('Error loading quiz settings:', error);
        showErrorToast('Có lỗi xảy ra khi tải cấu hình quiz', 'error');
    });
}

// Render quiz settings form based on API data
function renderQuizSettingsForm(responseData) {
    const response = responseData.data.cm;
    const sectionData = responseData.sectionData;
    const examContestsData = responseData.examContestsData;
    const selectedParentId = responseData.selectedParentId;
    const str_availability_cmid = responseData.str_availability_cmid;
    
    // Populate basic fields
    document.getElementById('quiz_name').value = response.name || '';
    document.getElementById('quiz_status').value = response.visible || 0;
    document.getElementById('attempts').value = response.attempts || 3;
    document.getElementById('grademethod').value = response.grademethod || 1;
    document.getElementById('preferredbehaviour').value = response.preferredbehaviour || 'deferredfeedback';
    document.getElementById('quiz_completion').value = response.completion || 2;
    document.getElementById('quiz_completionview').checked = response.completionview == 1;
    document.getElementById('quiz_completionminattempts').checked = response.completionminattempts == 1;
    document.getElementById('quiz_completionpass').checked = response.completionpassgrade == 1;
    document.getElementById('quiz_grade_pass').value = response.gradepass || 0;
    // document.getElementById('submitearly').value = response.quiz_submitearly || 1;
    // document.getElementById('submitbuttontime').value = response.quiz_submitbuttontime || 0;
    // document.getElementById('quiz_allquestions').checked = response.quiz_allquestions == 1;
    // document.getElementById('quiz_requiredquestions').checked = response.quiz_requiredquestions == 1;
    // document.getElementById('requiredquestionsPass').value = response.quiz_requiredquestionsPass || 0;
    // document.getElementById('created_by').value = response.creator || 'System';
    // document.getElementById('created_at').value = response.created_at || '';
    // document.getElementById('modifier').value = response.modifier || 'System';
    // document.getElementById('updated_at').value = response.updated_at || '';
    document.getElementById('activity-cmid').value = response.id;
    document.getElementById('availability-item').value = str_availability_cmid;
    
    // Populate parent folder dropdown
    const parentSelect = document.getElementById('quiz-parent');
    parentSelect.innerHTML = '';
    sectionData.forEach(section => {
        const option = document.createElement('option');
        option.value = section.id;
        option.textContent = section.moodle_name;
        if (section.id === selectedParentId) {
            option.selected = true;
        }
        parentSelect.appendChild(option);
    });
    
    // Populate exam contests dropdown
    // const examSelect = document.getElementById('quiz_settings_type');
    // examSelect.innerHTML = '';
    // if (examContestsData && examContestsData.length > 0) {
    //     examContestsData.forEach(subArray => {
    //         subArray.forEach(exam => {
    //             const option = document.createElement('option');
    //             option.value = exam.contest_type;
    //             option.textContent = exam.name;
    //             if (exam.contest_type === response.quiz_settings_type) {
    //                 option.selected = true;
    //             }
    //             examSelect.appendChild(option);
    //         });
    //     });
    // }
    
    // Handle component points logic
    // handleComponentPointsLogic(response.quiz_settings_type, response);
    
    // Set initial visibility of grade pass input
    const completionValue = response.completion || 2;
    const completionPassChecked = response.completionpassgrade == 1;
    
    if (completionValue == 2 && completionPassChecked) {
        document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = 'block';
    } else {
        document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = 'none';
    }
    
    // Setup event listeners
    setupQuizSettingsEventListeners();
}

// Handle component points logic based on exam type
function handleComponentPointsLogic(selectedExamContests, response) {
    const firstFiveContestTypes = [1, 2, 3, 4, 5]; // Exclude type 29
    
    // Show/hide component points checkbox
    // if (firstFiveContestTypes.includes(selectedExamContests)) {
    //     document.querySelector('.form-check-component-points').style.display = 'block';
    //     document.getElementById('quiz_component_points_pass').checked = response.is_component_points == 1;
    // } else {
    //     document.querySelector('.form-check-component-points').style.display = 'none';
    // }
    
    // Show/hide percent points checkbox for type 29
    // if (selectedExamContests == 29) {
    //     document.querySelector('.form-check-percent-points').style.display = 'block';
    //     document.getElementById('quiz_percent_points_pass').checked = response.score_percent != '';
    // } else {
    //     document.querySelector('.form-check-percent-points').style.display = 'none';
    // }
    
    // Populate component scores
    document.getElementById('listening_score').value = response.listening_score || 0;
    document.getElementById('reading_score').value = response.reading_score || 0;
    document.getElementById('writing_score').value = response.writing_score || 0;
    document.getElementById('speaking_score').value = response.speaking_score || 0;
    document.getElementById('score_percent').value = response.score_percent || 0;
}

// Setup event listeners for quiz settings
function setupQuizSettingsEventListeners() {
    // Completion tracking change
    document.getElementById('quiz_completion').addEventListener('change', function() {
        const isCompletion = this.value == 2;
        document.querySelector('.form-check-completionview').style.display = isCompletion ? 'block' : 'none';
        document.querySelector('.form-check-completionminattempts').style.display = isCompletion ? 'block' : 'none';
        document.querySelector('.form-check-completionpass').style.display = isCompletion ? 'block' : 'none';
        
        // Hide grade pass input if completion is disabled
        if (!isCompletion) {
            document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = 'none';
        } else {
            // Show grade pass input if completion pass is checked
            const completionPassChecked = document.getElementById('quiz_completionpass').checked;
            document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = completionPassChecked ? 'block' : 'none';
        }
    });
    
    // Completion pass change
    document.getElementById('quiz_completionpass').addEventListener('change', function() {
        const isChecked = this.checked;
        const completionValue = document.getElementById('quiz_completion').value;
        
        // Show/hide grade pass input based on both completion and completion pass
        if (isChecked && completionValue == 2) {
            document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = 'block';
        } else {
            document.getElementById('quiz_grade_pass').closest('.mt-3').style.display = 'none';
        }
        
        document.querySelector('.grade-box').style.display = isChecked ? 'block' : 'none';
        // document.querySelector('.form-check-component-points').style.display = isChecked ? 'block' : 'none';
        // document.querySelector('.form-check-percent-points').style.display = isChecked ? 'block' : 'none';
        
        // if (!isChecked) {
        //     document.getElementById('quiz_component_points_pass').checked = false;
        //     document.getElementById('quiz_percent_points_pass').checked = false;
        //     document.querySelector('.component-points-box').style.display = 'none';
        //     document.querySelector('.percent-points-box').style.display = 'none';
        // }
    });
    
    // Component points change
    // document.getElementById('quiz_component_points_pass').addEventListener('change', function() {
    //     document.querySelector('.component-points-box').style.display = this.checked ? 'block' : 'none';
    // });
    
    // Percent points change
    // document.getElementById('quiz_percent_points_pass').addEventListener('change', function() {
    //     document.querySelector('.percent-points-box').style.display = this.checked ? 'block' : 'none';
    // });
    
    // All questions vs required questions
    document.querySelectorAll('input[name="allquestions"], input[name="requiredquestions"]').forEach(input => {
        input.addEventListener('change', function() {
            if (this.checked) {
                // Uncheck the other one
                document.querySelectorAll('input[name="allquestions"], input[name="requiredquestions"]')
                    .forEach(other => {
                        if (other !== this) other.checked = false;
                    });
                
                // Show/hide number question box
                if (this.id === 'quiz_requiredquestions') {
                    document.querySelector('.numberquestion-box').style.display = 'block';
                } else {
                    document.querySelector('.numberquestion-box').style.display = 'none';
                }
            } else {
                if (this.id === 'quiz_requiredquestions') {
                    document.querySelector('.numberquestion-box').style.display = 'none';
                }
            }
        });
    });
}

// Save quiz settings
function saveQuizSettings() {
    const formData = new FormData(document.getElementById('quizSettingsForm'));
    const settings = {};
    
    for (let [key, value] of formData.entries()) {
        settings[key] = value;
    }
    
    // Add current activity ID
    settings.activity_id = window.currentQuizActivityId;
    
    // Call update quiz API
    updateQuizSettings(settings);
}

// Update quiz settings via API
function updateQuizSettings(settings) {
    showGlobalLoading();
    
    fetch('/api/moodle-category/activity/update-quiz', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(settings)
    })
    .then(response => response.json())
    .then(data => {
        hideGlobalLoading();
        if (data.success) {
            showSuccessToast('Đã cập nhật cài đặt quiz thành công', 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('quizSettingsModal'));
            modal.hide();
            
            // Refresh course data to show updated quiz settings
            setTimeout(() => {
                const activityId = window.currentQuizActivityId;
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi cập nhật quiz', 'error');
        }
    })
    .catch(error => {
        hideGlobalLoading();
        console.error('Error updating quiz settings:', error);
        showErrorToast('Có lỗi xảy ra khi cập nhật quiz', 'error');
    });
}

// Open activity completion modal
function openActivityCompletionModal() {
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('activityCompletionModal'));
    modal.show();
    
    // Load availability data
    loadAvailabilityData();
}

// Load availability data
function loadAvailabilityData() {
    const activityId = window.currentQuizActivityId;
    const sectionId = getCurrentSectionId();
    
    document.getElementById('activityCompletionLoading').style.display = 'block';
    document.getElementById('activityCompletionList').style.display = 'none';
    document.getElementById('activityCompletionError').style.display = 'none';
    
    fetch('/api/moodle-category/availability/detail', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            currentUserEmail: '{{ auth()->user()->email }}',
            section_id: sectionId,
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayAvailabilityResources(data.data.array_csr_info, data.data.str_availability_cmid);
        } else {
            showActivityCompletionError(data.message || 'Có lỗi xảy ra khi tải dữ liệu');
        }
    })
    .catch(error => {
        console.error('Error loading availability data:', error);
        showActivityCompletionError('Có lỗi xảy ra khi tải dữ liệu');
    });
}

// Display availability resources
function displayAvailabilityResources(resources, strAvailabilityCmid) {
    const container = document.getElementById('completionResourcesList');
    container.innerHTML = '';
    
    // Parse the comma-separated string into an array of IDs
    const selectedIds = strAvailabilityCmid ? strAvailabilityCmid.split(',').map(id => id.trim()) : [];
    
    let currentSection = null;
    
    resources.forEach(resource => {
        if (resource.level === 1) {
            // Section
            currentSection = resource;
            const sectionDiv = document.createElement('div');
            sectionDiv.className = 'mb-3';
            sectionDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-folder me-2 text-primary"></i>
                    <strong>${resource.moodle_name || 'Section'}</strong>
                </div>
            `;
            container.appendChild(sectionDiv);
        } else if (resource.level === 2) {
            // Activity
            const isChecked = selectedIds.includes(resource.moodle_id.toString());
            
            const activityDiv = document.createElement('div');
            activityDiv.className = 'ms-3 mb-2';
            activityDiv.innerHTML = `
                <div class="form-check">
                    <input class="completion-resource-checkbox" type="checkbox" 
                           value="${resource.moodle_id}" 
                           id="resource_${resource.moodle_id}"
                           ${isChecked ? 'checked' : ''}>
                    <label class="form-check-label" for="resource_${resource.moodle_id}">
                        <i class="fas fa-file me-1 text-warning"></i>
                        ${resource.moodle_name || 'Activity'}
                    </label>
                </div>
            `;
            container.appendChild(activityDiv);
        }
    });
    
    // Hide loading, show list
    document.getElementById('activityCompletionLoading').style.display = 'none';
    document.getElementById('activityCompletionList').style.display = 'block';
}

// Show error message for activity completion
function showActivityCompletionError(message) {
    document.getElementById('activityCompletionErrorMessage').textContent = message;
    document.getElementById('activityCompletionLoading').style.display = 'none';
    document.getElementById('activityCompletionError').style.display = 'block';
}

// Save activity completion
function saveActivityCompletion() {
    const selectedResources = document.querySelectorAll('.completion-resource-checkbox:checked');
    const selectedIds = Array.from(selectedResources).map(checkbox => checkbox.value);
    
    // Store selected resources globally for later use
    window.selectedCompletionResources = selectedIds;
    
    // Update the availability item input with selected resource IDs in the correct format
    const availabilityValue = selectedIds.length > 0 ? selectedIds.join(',') : '';
    document.getElementById('availability-item').value = availabilityValue;
    
    showSuccessToast('Đã lưu cấu hình completion thành công', 'success');
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('activityCompletionModal'));
    modal.hide();
}

// Get current section ID
function getCurrentSectionId() {
    // Get the current quiz activity ID
    const activityId = window.currentQuizActivityId;
    
    if (!activityId) {
        console.warn('No current quiz activity ID found');
        return 1; // fallback
    }
    
    // Find the section ID from the current activity
    for (let section of sections) {
        if (section.modules) {
            const activity = section.modules.find(a => a.id == activityId);
            if (activity) {
                return section.id;
            }
        }
    }
    
    console.warn('Could not find section for activity:', activityId);
    return 1; // fallback
}

// Show global loading
function showGlobalLoading() {
    // You can implement a global loading indicator here
    console.log('Loading...');
}

// Hide global loading
function hideGlobalLoading() {
    // You can implement hiding global loading indicator here
    console.log('Loading complete');
}

// Show test exam modal
function showTestExamModal(sectionId) {
    // Close dropdown
    const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
    if (dropdown) {
        dropdown.classList.add('hidden');
    }
    
    // Store current section ID
    window.currentTestExamSectionId = sectionId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('testExamModal'));
    modal.show();
    
    // Load test exam list
    loadTestExamList();
}

// Load test exam list from EMS API
function loadTestExamList() {
    // Show loading state
    document.getElementById('testExamLoading').style.display = 'block';
    document.getElementById('testExamError').style.display = 'none';
    document.getElementById('testExamList').style.display = 'none';
    
    fetch('/api/moodle-category/test-exam/list', {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayTestExamList(data.data.data);
        } else {
            showTestExamError(data.message || 'Có lỗi xảy ra khi tải danh sách test exam');
        }
    })
    .catch(error => {
        console.error('Error loading test exam list:', error);
        showTestExamError('Có lỗi xảy ra khi tải danh sách test exam');
    });
}

// Display test exam list
function displayTestExamList(testExams) {
    const tbody = document.getElementById('testExamTableBody');
    tbody.innerHTML = '';
    
    if (!testExams || testExams.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có test exam nào
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } else {
        testExams.forEach((testExam, index) => {
            // Calculate duration in minutes from seconds
            const durationMinutes = testExam.timeAllow ? Math.round(testExam.timeAllow / 60) : 0;
            
            // Count total rounds
            const totalRounds = testExam.rounds ? testExam.rounds.length : 0;
            
            // Format rounds info
            const roundsInfo = testExam.rounds ? 
                testExam.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            
            // Determine test exam type
            const testExamTypeText = testExam.testExamType === 1 ? 'IELTS' : 'General';
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3 text-sm text-slate-600">${index + 1}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900">${testExam.name || 'N/A'}</div>
                    <small class="text-xs text-slate-500">ID: ${testExam.idTestExam || 'N/A'}</small>
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-slate-600">
                        <div><strong>Rounds:</strong> ${roundsInfo}</div>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                        ${totalRounds} rounds
                    </span>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${testExam.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                        ${testExam.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <button onclick="selectTestExam(${testExam.idTestExam}, '${testExam.name || ''}')" 
                            class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                            title="Chọn test exam này"
                            ${!testExam.isActive ? 'disabled' : ''}>
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    // Hide loading, show list
    document.getElementById('testExamLoading').style.display = 'none';
    document.getElementById('testExamList').style.display = 'block';
}

// Show error message for test exam
function showTestExamError(message) {
    document.getElementById('testExamErrorMessage').textContent = message;
    document.getElementById('testExamLoading').style.display = 'none';
    document.getElementById('testExamError').style.display = 'block';
}

// Select test exam and create activity
function selectTestExam(testExamId, testExamName) {
    const sectionId = window.currentTestExamSectionId;
    const courseId = course.id;
    
    if (!sectionId) {
        showErrorToast('Không tìm thấy section ID');
        return;
    }
    
    // Show loading
    showGlobalLoading();
    
    fetch('/api/moodle-category/test-exam/create-activity', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            section_id: sectionId,
            test_exam_id: testExamId,
            test_exam_name: testExamName,
            course_id: courseId
        })
    })
    .then(response => response.json())
    .then(data => {
        hideGlobalLoading();
        if (data.success) {
            showSuccessToast('Tạo test exam activity thành công');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('testExamModal'));
            modal.hide();
            
            // Refresh section to show new activity while keeping it expanded
            setTimeout(() => {
                refreshSection(sectionId);
            }, 500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi tạo test exam activity');
        }
    })
    .catch(error => {
        hideGlobalLoading();
        console.error('Error creating test exam activity:', error);
        showErrorToast('Có lỗi xảy ra khi tạo test exam activity');
    });
}

// View test exam details
function viewTestExamDetails(activityId) {
    // Store current activity ID
    window.currentTestExamActivityId = activityId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('testExamDetailsModal'));
    modal.show();
    
    // Load test exam details
    loadTestExamDetails(activityId);
}

// Load test exam details
function loadTestExamDetails(activityId) {
    // Show loading state
    document.getElementById('testExamDetailsLoading').style.display = 'block';
    document.getElementById('testExamDetailsError').style.display = 'none';
    document.getElementById('testExamDetailsContent').style.display = 'none';
    
    fetch('/api/moodle-category/test-exam/details', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayTestExamDetails(data.data);
        } else {
            showTestExamDetailsError(data.message || 'Có lỗi xảy ra khi tải chi tiết test exam');
        }
    })
    .catch(error => {
        console.error('Error loading test exam details:', error);
        showTestExamDetailsError('Có lỗi xảy ra khi tải chi tiết test exam');
    });
}

// Display test exam details
function displayTestExamDetails(data) {
    const currentTestExam = data.current_test_exam;
    const availableTestExams = data.available_test_exams;
    
    // Display current test exam
    displayCurrentTestExam(currentTestExam);
    
    // Display available test exams
    displayAvailableTestExams(availableTestExams, currentTestExam?.id);
    
    // Show/hide remove button
    const removeBtn = document.getElementById('removeTestExamBtn');
    if (currentTestExam) {
        removeBtn.style.display = 'inline-flex';
    } else {
        removeBtn.style.display = 'none';
    }
    
    // Hide loading, show content
    document.getElementById('testExamDetailsLoading').style.display = 'none';
    document.getElementById('testExamDetailsContent').style.display = 'block';
}

// Display current test exam
function displayCurrentTestExam(currentTestExam) {
    const tbody = document.getElementById('currentTestExamTableBody');
    tbody.innerHTML = '';
    
    if (!currentTestExam) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Chưa có test exam nào được gán cho activity này
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    const testExamData = currentTestExam.data;
    const durationMinutes = testExamData?.timeAllow ? Math.round(testExamData.timeAllow / 60) : 0;
    const testExamTypeText = testExamData?.testExamType === 1 ? 'IELTS' : 'General';
    const roundsInfo = testExamData?.rounds ? 
        testExamData.rounds.map(round => round.name).join(', ') : 
        'Không có rounds';
    
    const row = document.createElement('tr');
    row.className = 'bg-white hover:bg-slate-50 transition-colors';
    row.innerHTML = `
        <td class="px-4 py-3">
            <div class="font-semibold text-sm text-slate-900">${currentTestExam.name}</div>
            <small class="text-xs text-slate-500">ID: ${currentTestExam.id}</small>
        </td>
        <td class="px-4 py-3">
            <div class="text-xs text-slate-600">${roundsInfo}</div>
        </td>
        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${testExamData?.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                ${testExamData?.isActive ? 'Hoạt động' : 'Không hoạt động'}
            </span>
        </td>
        <td class="px-4 py-3">
            <button onclick="removeTestExamFromActivity()" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" title="Xóa test exam">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
        </td>
    `;
    tbody.appendChild(row);
    if (typeof lucide !== 'undefined') {
        lucide.createIcons(row);
    }
}

// Display available test exams
function displayAvailableTestExams(availableTestExams, currentTestExamId) {
    const tbody = document.getElementById('availableTestExamTableBody');
    tbody.innerHTML = '';
    
    if (!availableTestExams || availableTestExams.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có test exam nào khả dụng
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    let rowIndex = 0;
    availableTestExams.forEach((testExam) => {
        // Skip current test exam
        if (testExam.idTestExam == currentTestExamId) {
            return;
        }
        
        const durationMinutes = testExam.timeAllow ? Math.round(testExam.timeAllow / 60) : 0;
        const testExamTypeText = testExam.testExamType === 1 ? 'IELTS' : 'General';
        const roundsInfo = testExam.rounds ? 
            testExam.rounds.map(round => round.name).join(', ') : 
            'Không có rounds';
        
        const row = document.createElement('tr');
        row.className = 'bg-white hover:bg-slate-50 transition-colors';
        row.innerHTML = `
            <td class="px-4 py-3 text-sm text-slate-600">${++rowIndex}</td>
            <td class="px-4 py-3">
                <div class="font-semibold text-sm text-slate-900">${testExam.name}</div>
                <small class="text-xs text-slate-500">ID: ${testExam.idTestExam}</small>
            </td>
            <td class="px-4 py-3">
                <div class="text-xs text-slate-600">${roundsInfo}</div>
            </td>
            <td class="px-4 py-3">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${testExam.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                    ${testExam.isActive ? 'Hoạt động' : 'Không hoạt động'}
                </span>
            </td>
            <td class="px-4 py-3">
                <button onclick="changeTestExam(${testExam.idTestExam}, '${testExam.name}')" 
                        class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                        title="Chọn test exam này"
                        ${!testExam.isActive ? 'disabled' : ''}>
                    <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(row);
        }
    });
}

// Show error message for test exam details
function showTestExamDetailsError(message) {
    document.getElementById('testExamDetailsErrorMessage').textContent = message;
    document.getElementById('testExamDetailsLoading').style.display = 'none';
    document.getElementById('testExamDetailsError').style.display = 'block';
}

// Remove test exam from activity
function removeTestExamFromActivity() {
    const activityId = window.currentTestExamActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm('Bạn có chắc chắn muốn xóa test exam khỏi activity này?')) {
        return;
    }
    
    fetch('/api/moodle-category/test-exam/remove', {
        method: 'DELETE',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã xóa test exam khỏi activity thành công');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('testExamDetailsModal'));
            modal.hide();
            
            // Refresh course data to show updated test exam
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi xóa test exam');
        }
    })
    .catch(error => {
        console.error('Error removing test exam:', error);
        showErrorToast('Có lỗi xảy ra khi xóa test exam');
    });
}

// Change test exam for activity
function changeTestExam(testExamId, testExamName) {
    const activityId = window.currentTestExamActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm(`Bạn có chắc chắn muốn thay đổi test exam thành "${testExamName}"?`)) {
        return;
    }
    
    fetch('/api/moodle-category/test-exam/change', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId,
            test_exam_id: testExamId,
            test_exam_name: testExamName
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã thay đổi test exam thành công');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('testExamDetailsModal'));
            modal.hide();
            
            // Refresh course data to show updated test exam
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi thay đổi test exam');
        }
    })
    .catch(error => {
        console.error('Error changing test exam:', error);
        showErrorToast('Có lỗi xảy ra khi thay đổi test exam');
    });
}

// ==================== QUICK QUIZ SELECTION MANAGEMENT ====================

// Toggle select all quick quizzes
function toggleSelectAllQuickQuizzes(checkbox) {
    const isChecked = checkbox.checked;
    const tableBody = document.getElementById('quickQuizTableBody');
    const rows = tableBody.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowCheckbox = row.querySelector('input[type="checkbox"][data-quickquiz-id]');
        if (rowCheckbox) {
            rowCheckbox.checked = isChecked;
            const quickQuizId = rowCheckbox.getAttribute('data-quickquiz-id');
            if (isChecked) {
                // Add to selection
                const quickQuizData = JSON.parse(rowCheckbox.getAttribute('data-quickquiz-data'));
                selectedQuickQuizzes.set(quickQuizId, quickQuizData);
            } else {
                // Remove from selection
                selectedQuickQuizzes.delete(quickQuizId);
            }
        }
    });
    
    updateQuickQuizSelectionUI();
}

// Select all quick quizzes on current page
function selectAllQuickQuizzes() {
    const selectAllCheckbox = document.getElementById('selectAllQuickQuizzes');
    selectAllCheckbox.checked = true;
    toggleSelectAllQuickQuizzes(selectAllCheckbox);
}

// Deselect all quick quizzes on current page
function deselectAllQuickQuizzes() {
    const selectAllCheckbox = document.getElementById('selectAllQuickQuizzes');
    selectAllCheckbox.checked = false;
    toggleSelectAllQuickQuizzes(selectAllCheckbox);
}

// Toggle individual quick quiz selection
function toggleQuickQuizSelection(checkbox) {
    const quickQuizId = checkbox.getAttribute('data-quickquiz-id');
    const quickQuizData = JSON.parse(checkbox.getAttribute('data-quickquiz-data'));
    
    if (checkbox.checked) {
        selectedQuickQuizzes.set(quickQuizId, quickQuizData);
    } else {
        selectedQuickQuizzes.delete(quickQuizId);
    }
    
    updateQuickQuizSelectionUI();
    updateSelectAllCheckbox();
}

// Update select all checkbox state
function updateSelectAllCheckbox() {
    const selectAllCheckbox = document.getElementById('selectAllQuickQuizzes');
    const tableBody = document.getElementById('quickQuizTableBody');
    const rows = tableBody.querySelectorAll('tr');
    
    if (rows.length === 0) {
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.checked = false;
        return;
    }
    
    let checkedCount = 0;
    rows.forEach(row => {
        const rowCheckbox = row.querySelector('input[type="checkbox"][data-quickquiz-id]');
        if (rowCheckbox && rowCheckbox.checked) {
            checkedCount++;
        }
    });
    
    if (checkedCount === 0) {
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.checked = false;
    } else if (checkedCount === rows.length) {
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.checked = true;
    } else {
        selectAllCheckbox.indeterminate = true;
        selectAllCheckbox.checked = false;
    }
}

// Update selection UI
function updateQuickQuizSelectionUI() {
    const selectedCount = selectedQuickQuizzes.size;
    const countElement = document.getElementById('selectedQuickQuizCount');
    const countInButton = document.getElementById('selectedCount');
    const createBtn = document.getElementById('createQuickQuizBtn');
    
    if (countElement) {
        countElement.textContent = `Đã chọn: ${selectedCount}`;
    }
    
    if (countInButton) {
        countInButton.textContent = selectedCount;
    }
    
    if (createBtn) {
        createBtn.disabled = selectedCount === 0;
    }
}

// Create a single quick quiz activity (called from button click)
function createSingleQuickQuizActivity(quickQuizId, quickQuizName, quickQuizData) {
    console.log('createSingleQuickQuizActivity called:', { quickQuizId, quickQuizName, quickQuizData });
    
    if (!selectedSectionId) {
        showErrorToast('Không tìm thấy section ID');
        return;
    }
    
    if (!quickQuizData) {
        showErrorToast('Thiếu dữ liệu Quick Quiz');
        return;
    }
    
    // Show confirmation
    const confirmationMessage = `Bạn có chắc chắn muốn tạo Quick Quiz activity "${quickQuizName}"?`;
    if (!confirm(confirmationMessage)) {
        return;
    }
    
    // Prepare data for API
    const requestData = {
        section_id: selectedSectionId,
        course_id: course.id,
        quickquizzes: [{
            id: quickQuizId,
            name: quickQuizName,
            description: quickQuizData.description || '',
            rounds: quickQuizData.rounds ? JSON.stringify(quickQuizData.rounds) : ''
        }]
    };
    
    console.log('API Request Data:', requestData);
    
    // Show loading
    showLoadingToast(`Đang tạo Quick Quiz activity "${quickQuizName}"...`);
    
    console.log('Calling API: /api/moodle-category/quickquiz/create-activity');
    
    fetch('/api/moodle-category/quickquiz/create-activity', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(requestData)
    })
    .then(response => {
        console.log('API Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('API Response data:', data);
        if (data.success) {
            const totalCreated = data.data.total_created;
            const totalRequested = data.data.total_requested;
            const errors = data.data.errors || [];
            
            if (totalCreated === totalRequested) {
                // Success - close modal and refresh
                const modal = bootstrap.Modal.getInstance(document.getElementById('quickQuizModal'));
                if (modal) {
                    modal.hide();
                }
                
                showSuccessToast(`✅ Đã tạo thành công Quick Quiz activity "${quickQuizName}"`);
                
                setTimeout(() => {
                    refreshCourseDetail(selectedSectionId);
                }, 1500);
            } else {
                // Failed - show error
                const errorMsg = errors.length > 0 ? errors[0].message : 'Có lỗi xảy ra khi tạo Quick Quiz activity';
                showErrorToast(errorMsg);
            }
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi tạo Quick Quiz activity');
        }
    })
    .catch(error => {
        console.error('Error creating Quick Quiz activity:', error);
        showErrorToast('Có lỗi xảy ra khi tạo Quick Quiz activity');
    });
}

// Create selected quick quizzes
function createSelectedQuickQuizzes() {
    if (selectedQuickQuizzes.size === 0) {
        showErrorToast('Vui lòng chọn ít nhất một Quick Quiz');
        return;
    }
    
    if (!selectedSectionId) {
        showErrorToast('Không tìm thấy section ID');
        return;
    }
    
    const quickQuizzes = Array.from(selectedQuickQuizzes.values());
    
    // Show detailed confirmation
    const quickQuizNames = quickQuizzes.map((q, index) => `${index + 1}. ${q.name}`).join('\n');
    const confirmationMessage = `Bạn có chắc chắn muốn tạo ${quickQuizzes.length} Quick Quiz activities?\n\nDanh sách Quick Quiz sẽ được tạo:\n${quickQuizNames}\n\n⚠️ Lưu ý: Một số Quick Quiz có thể tạo thành công, một số có thể thất bại.`;
    
    if (!confirm(confirmationMessage)) {
        return;
    }
    
    // Prepare data for API
    const requestData = {
        section_id: selectedSectionId,
        course_id: course.id,
        quickquizzes: quickQuizzes.map(q => ({
            id: q.idQuickQuiz,
            name: q.name,
            description: q.description || '',
            rounds: q.rounds ? JSON.stringify(q.rounds) : ''
        }))
    };
    
    // Show loading
    showLoadingToast(`Đang tạo ${quickQuizzes.length} Quick Quiz activities...`);
    
    fetch('/api/moodle-category/quickquiz/create-activity', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(requestData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message with details
            const totalCreated = data.data.total_created;
            const totalRequested = data.data.total_requested;
            const errors = data.data.errors || [];
            
            if (totalCreated === totalRequested) {
                // All successful - close modal and refresh
                selectedQuickQuizzes.clear();
                updateQuickQuizSelectionUI();
                
                const modal = bootstrap.Modal.getInstance(document.getElementById('quickQuizModal'));
                modal.hide();
                
                showSuccessToast(`✅ Đã tạo thành công ${totalCreated} Quick Quiz activities`);
                
                setTimeout(() => {
                    refreshCourseDetail(selectedSectionId);
                }, 1500);
            } else if (totalCreated > 0) {
                // Partial success - show detailed result modal
                showQuickQuizResultModal(data.data);
            } else {
                // All failed - show result modal with error details
                showQuickQuizResultModal(data.data);
            }
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi tạo Quick Quiz activities');
        }
    })
    .catch(error => {
        console.error('Error creating Quick Quiz activities:', error);
        showErrorToast('Có lỗi xảy ra khi tạo Quick Quiz activities');
    });
}

// Clear all selections when modal is closed
function clearQuickQuizSelections() {
    selectedQuickQuizzes.clear();
    updateQuickQuizSelectionUI();
    
    // Reset select all checkbox
    const selectAllCheckbox = document.getElementById('selectAllQuickQuizzes');
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = false;
        selectAllCheckbox.indeterminate = false;
    }
}

// Show Quick Quiz result modal
function showQuickQuizResultModal(data) {
    const totalCreated = data.total_created;
    const totalRequested = data.total_requested;
    const createdActivities = data.created_activities || [];
    const errors = data.errors || [];
    
    // Create modal HTML
    const modalHtml = `
        <div class="modal fade" id="quickQuizResultModal" tabindex="-1" aria-labelledby="quickQuizResultModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="quickQuizResultModalLabel">
                            <i class="fas fa-clipboard-list me-2"></i>Kết quả tạo Quick Quiz Activities
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="quick-quiz-result">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card border-success">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-success">
                                                <i class="fas fa-check-circle"></i> Thành công
                                            </h5>
                                            <h3 class="text-success">${totalCreated}</h3>
                                            <small class="text-muted">Quick Quiz Activities</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-danger">
                                        <div class="card-body text-center">
                                            <h5 class="card-title text-danger">
                                                <i class="fas fa-times-circle"></i> Thất bại
                                            </h5>
                                            <h3 class="text-danger">${errors.length}</h3>
                                            <small class="text-muted">Quick Quiz Activities</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            ${createdActivities.length > 0 ? `
                            <div class="mb-4">
                                <h6 class="fw-bold text-success">
                                    <i class="fas fa-list me-2"></i>Danh sách đã tạo thành công:
                                </h6>
                                <div class="list-group" style="max-height: 200px; overflow-y: auto;">
                                    ${createdActivities.map((activity, index) => `
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">${index + 1}. ${activity.quickquiz_name}</h6>
                                                <small class="text-muted">ID: ${activity.activity_id}</small>
                                            </div>
                                            <small class="text-muted">Quick Quiz ID: ${activity.quickquiz_id}</small>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            ` : ''}
                            
                            ${errors.length > 0 ? `
                            <div class="mb-3">
                                <h6 class="fw-bold text-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Chi tiết lỗi:
                                </h6>
                                <div class="alert alert-danger" style="max-height: 200px; overflow-y: auto;">
                                    ${errors.map((error, index) => `
                                        <div class="mb-1">
                                            <strong>${index + 1}.</strong> ${error}
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button type="button" class="btn btn-primary" onclick="closeQuickQuizModalAndRefresh()">
                            <i class="fas fa-sync me-2"></i>Đóng và làm mới
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('quickQuizResultModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('quickQuizResultModal'));
    modal.show();
    
    // Clear selections when modal is shown
    selectedQuickQuizzes.clear();
    updateQuickQuizSelectionUI();
    
    // Add event listener to cleanup modal when hidden
    document.getElementById('quickQuizResultModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

// Close Quick Quiz modal and refresh
function closeQuickQuizModalAndRefresh() {
    // Close result modal
    const resultModal = bootstrap.Modal.getInstance(document.getElementById('quickQuizResultModal'));
    if (resultModal) {
        resultModal.hide();
    }
    
    // Close Quick Quiz selection modal
    const quickQuizModal = bootstrap.Modal.getInstance(document.getElementById('quickQuizModal'));
    if (quickQuizModal) {
        quickQuizModal.hide();
    }
    
    // Refresh course data
    setTimeout(() => {
        refreshCourseDetail(selectedSectionId);
    }, 500);
}

// ==================== QUICK QUIZ FUNCTIONS ====================

// Show Quick Quiz modal
function showQuickQuizModal(sectionId) {
    // Close dropdown
    const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
    if (dropdown) {
        dropdown.classList.add('hidden');
    }
    
    // Store current section ID
    selectedSectionId = sectionId;
    
    // Clear previous selections
    clearQuickQuizSelections();
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('quickQuizModal'));
    modal.show();
    
    // Add event listener to clear selections when modal is hidden
    document.getElementById('quickQuizModal').addEventListener('hidden.bs.modal', function () {
        clearQuickQuizSelections();
    });
    
    // Load Quick Quiz list
    loadQuickQuizList();
}

// Load Quick Quiz list
function loadQuickQuizList(page = 1, search = '') {
    // Show loading state
    document.getElementById('quickQuizLoading').style.display = 'block';
    document.getElementById('quickQuizError').style.display = 'none';
    document.getElementById('quickQuizContent').style.display = 'none';
    
    // Store current page and search
    currentQuickQuizPage = page;
    currentQuickQuizSearch = search;
    
    fetch('/api/moodle-category/quickquiz/list', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            page: page,
            limit: 10,
            search: search
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickQuizList(data.data);
        } else {
            showQuickQuizError(data.message || 'Có lỗi xảy ra khi tải danh sách Quick Quiz');
        }
    })
    .catch(error => {
        console.error('Error loading Quick Quiz list:', error);
        showQuickQuizError('Có lỗi xảy ra khi tải danh sách Quick Quiz');
    });
}

// Display Quick Quiz list
function displayQuickQuizList(data) {
    const quickQuizzes = data.data || [];
    const pagination = data.pagination || {};
    
    const tbody = document.getElementById('quickQuizTableBody');
    tbody.innerHTML = '';
    
    if (quickQuizzes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có Quick Quiz nào
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } else {
        quickQuizzes.forEach((quickQuiz, index) => {
            const roundsInfo = quickQuiz.rounds ? 
                quickQuiz.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            const roundsCount = quickQuiz.rounds ? quickQuiz.rounds.length : 0;
            
            // Check if this quick quiz is selected
            const isSelected = selectedQuickQuizzes.has(quickQuiz.idQuickQuiz.toString());
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="checkbox" 
                           class="checkbox-quickquiz w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                           data-quickquiz-id="${quickQuiz.idQuickQuiz}"
                           data-quickquiz-data='${JSON.stringify(quickQuiz)}'
                           ${isSelected ? 'checked' : ''}
                           onchange="toggleQuickQuizSelection(this)"
                           ${!quickQuiz.isActive ? 'disabled' : ''}>
                </td>
                <td class="px-4 py-3 text-sm text-slate-600">${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900">${quickQuiz.name}</div>
                    <small class="text-xs text-slate-500">ID: ${quickQuiz.idQuickQuiz}</small>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-700">${roundsCount} rounds</span>
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-slate-600">
                        <div><strong>Rounds:</strong> ${roundsInfo}</div>
                        <div><strong>Thời gian bắt đầu:</strong> ${quickQuiz.timeStart || 'Không có'}</div>
                        <div><strong>Thời gian kết thúc:</strong> ${quickQuiz.timeEnd || 'Không có'}</div>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${quickQuiz.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                        ${quickQuiz.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td>
                    <button class="btn-create-single-quickquiz btn btn-sm btn-primary" 
                            data-quickquiz-id="${quickQuiz.idQuickQuiz}"
                            data-quickquiz-name="${quickQuiz.name.replace(/"/g, '&quot;')}"
                            data-quickquiz-data="${JSON.stringify(quickQuiz).replace(/"/g, '&quot;')}"
                            title="Chọn Quick Quiz này"
                            ${!quickQuiz.isActive ? 'disabled' : ''}>
                        <i class="fas fa-check"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            
            // Attach event listener to the button to call API
            const createButton = row.querySelector('.btn-create-single-quickquiz');
            if (createButton && !createButton.disabled) {
                createButton.addEventListener('click', function() {
                    const quickQuizId = this.getAttribute('data-quickquiz-id');
                    const quickQuizName = this.getAttribute('data-quickquiz-name');
                    const quickQuizDataStr = this.getAttribute('data-quickquiz-data');
                    try {
                        // Decode HTML entities and parse JSON
                        const decodedStr = quickQuizDataStr.replace(/&quot;/g, '"');
                        const quickQuizData = JSON.parse(decodedStr);
                        createSingleQuickQuizActivity(quickQuizId, quickQuizName, quickQuizData);
                    } catch (e) {
                        console.error('Error parsing quick quiz data:', e);
                        showErrorToast('Có lỗi xảy ra khi chọn Quick Quiz');
                    }
                });
            }
        });
    }
    
    // Update select all checkbox state after rendering
    updateSelectAllCheckbox();
    
    // Display pagination
    displayQuickQuizPagination(pagination);
    
    // Hide loading, show content
    document.getElementById('quickQuizLoading').style.display = 'none';
    document.getElementById('quickQuizContent').style.display = 'block';
}

// Display Quick Quiz pagination
function displayQuickQuizPagination(pagination) {
    const paginationContainer = document.getElementById('quickQuizPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${pagination.current_page <= 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `
        <a class="page-link" href="#" onclick="loadQuickQuizList(${pagination.current_page - 1}, '${currentQuickQuizSearch}')">
            <i class="fas fa-chevron-left"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
        pageLi.innerHTML = `
            <a class="page-link" href="#" onclick="loadQuickQuizList(${i}, '${currentQuickQuizSearch}')">${i}</a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${pagination.current_page >= pagination.last_page ? 'disabled' : ''}`;
    nextLi.innerHTML = `
        <a class="page-link" href="#" onclick="loadQuickQuizList(${pagination.current_page + 1}, '${currentQuickQuizSearch}')">
            <i class="fas fa-chevron-right"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
}

// Show Quick Quiz error
function showQuickQuizError(message) {
    document.getElementById('quickQuizErrorMessage').textContent = message;
    document.getElementById('quickQuizLoading').style.display = 'none';
    document.getElementById('quickQuizError').style.display = 'block';
}

// Select Quick Quiz
function selectQuickQuiz(quickQuizId, quickQuizName) {
    // Find the checkbox for this quick quiz and toggle it
    const checkbox = document.querySelector(`input[data-quickquiz-id="${quickQuizId}"]`);
    if (checkbox) {
        checkbox.checked = true;
        toggleQuickQuizSelection(checkbox);
        showSuccessToast(`Đã chọn Quick Quiz: ${quickQuizName}`);
    } else {
        showErrorToast('Không tìm thấy Quick Quiz trong danh sách hiện tại');
    }
}

// View Quick Quiz details
function viewQuickQuizDetails(activityId) {
    // Store current activity ID
    window.currentQuickQuizActivityId = activityId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('quickQuizDetailsModal'));
    modal.show();
    
    // Load Quick Quiz details
    loadQuickQuizDetails(activityId);
}

// Load Quick Quiz details
function loadQuickQuizDetails(activityId) {
    // Show loading state
    document.getElementById('quickQuizDetailsLoading').style.display = 'block';
    document.getElementById('quickQuizDetailsError').style.display = 'none';
    document.getElementById('quickQuizDetailsContent').style.display = 'none';
    
    fetch('/api/moodle-category/quickquiz/details', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickQuizDetails(data.data);
        } else {
            showQuickQuizDetailsError(data.message || 'Có lỗi xảy ra khi tải chi tiết Quick Quiz');
        }
    })
    .catch(error => {
        console.error('Error loading Quick Quiz details:', error);
        showQuickQuizDetailsError('Có lỗi xảy ra khi tải chi tiết Quick Quiz');
    });
}

// Display Quick Quiz details
function displayQuickQuizDetails(data) {
    const currentQuickQuiz = data.current_quickquiz;
    const availableQuickQuizzes = data.available_quickquizzes;
    
    // Display current Quick Quiz
    displayCurrentQuickQuiz(currentQuickQuiz);
    
    // Display available Quick Quizzes
    displayAvailableQuickQuizzes(availableQuickQuizzes, currentQuickQuiz?.id);
    
    // Show/hide remove button
    const removeBtn = document.getElementById('removeQuickQuizBtn');
    if (currentQuickQuiz) {
        removeBtn.style.display = 'inline-flex';
    } else {
        removeBtn.style.display = 'none';
    }
    
    // Hide loading, show content
    document.getElementById('quickQuizDetailsLoading').style.display = 'none';
    document.getElementById('quickQuizDetailsContent').style.display = 'block';
}

// Display current Quick Quiz
function displayCurrentQuickQuiz(currentQuickQuiz) {
    const tbody = document.getElementById('currentQuickQuizTableBody');
    tbody.innerHTML = '';
    
    if (!currentQuickQuiz) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Chưa có Quick Quiz nào được gán cho activity này
                </td>
            </tr>
        `;
        return;
    }
    
    const quickQuizData = currentQuickQuiz.data;
    const roundsInfo = quickQuizData?.rounds ? 
        quickQuizData.rounds.map(round => round.name).join(', ') : 
        'Không có rounds';
    const roundsCount = quickQuizData?.rounds ? quickQuizData.rounds.length : 0;
    
    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <div class="fw-bold">${currentQuickQuiz.name}</div>
            <small class="text-muted">ID: ${currentQuickQuiz.id}</small>
        </td>
        <td>
            <span class="badge bg-info">${roundsCount} rounds</span>
        </td>
        <!-- <td>
            <span class="badge bg-warning">
                ${quickQuizData?.timeStart ? new Date(quickQuizData.timeStart).toLocaleDateString() : 'Không có'}
            </span>
        </td> -->
        <td>
            <div class="small">
                <div><strong>Rounds:</strong> ${roundsInfo}</div>
                <div><strong>Thời gian bắt đầu:</strong> ${quickQuizData?.timeStart || 'Không có'}</div>
                <div><strong>Thời gian kết thúc:</strong> ${quickQuizData?.timeEnd || 'Không có'}</div>
            </div>
        </td>
        <td>
            <span class="badge bg-${quickQuizData?.isActive ? 'success' : 'secondary'}">
                ${quickQuizData?.isActive ? 'Hoạt động' : 'Không hoạt động'}
            </span>
        </td>
        <td class="px-4 py-3">
            <button onclick="removeQuickQuizFromActivity()" class="inline-flex items-center justify-center w-8 h-8 border border-red-300 text-red-600 rounded-lg text-xs font-medium hover:bg-red-50 transition-colors" title="Xóa Quick Quiz">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
        </td>
    `;
    tbody.appendChild(row);
    if (typeof lucide !== 'undefined') {
        lucide.createIcons(row);
    }
}

// Display available Quick Quizzes
function displayAvailableQuickQuizzes(availableQuickQuizzes, currentQuickQuizId) {
    const tbody = document.getElementById('availableQuickQuizTableBody');
    tbody.innerHTML = '';
    
    if (!availableQuickQuizzes || availableQuickQuizzes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có Quick Quiz nào khả dụng
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    let rowIndex = 0;
    availableQuickQuizzes.forEach((quickQuiz) => {
        // Skip current Quick Quiz
        if (quickQuiz.idQuickQuiz == currentQuickQuizId) {
            return;
        }
        
        const roundsInfo = quickQuiz.rounds ? 
            quickQuiz.rounds.map(round => round.name).join(', ') : 
            'Không có rounds';
        const roundsCount = quickQuiz.rounds ? quickQuiz.rounds.length : 0;
        
        const row = document.createElement('tr');
        row.className = 'bg-white hover:bg-slate-50 transition-colors';
        row.innerHTML = `
            <td class="px-4 py-3 text-sm text-slate-600">${++rowIndex}</td>
            <td class="px-4 py-3">
                <div class="font-semibold text-sm text-slate-900">${quickQuiz.name}</div>
                <small class="text-xs text-slate-500">ID: ${quickQuiz.idQuickQuiz}</small>
            </td>
            <td class="px-4 py-3">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-700">${roundsCount} rounds</span>
            </td>
            <td class="px-4 py-3">
                <div class="text-xs text-slate-600">
                    <div><strong>Rounds:</strong> ${roundsInfo}</div>
                    <div><strong>Thời gian bắt đầu:</strong> ${quickQuiz.timeStart || 'Không có'}</div>
                    <div><strong>Thời gian kết thúc:</strong> ${quickQuiz.timeEnd || 'Không có'}</div>
                </div>
            </td>
            <td class="px-4 py-3">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${quickQuiz.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                    ${quickQuiz.isActive ? 'Hoạt động' : 'Không hoạt động'}
                </span>
            </td>
            <td class="px-4 py-3">
                <button onclick="changeQuickQuiz(${quickQuiz.idQuickQuiz}, '${quickQuiz.name}')" 
                        class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                        title="Chọn Quick Quiz này"
                        ${!quickQuiz.isActive ? 'disabled' : ''}>
                    <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
        if (typeof lucide !== 'undefined') {
            lucide.createIcons(row);
        }
    });
}

// Show error message for Quick Quiz details
function showQuickQuizDetailsError(message) {
    document.getElementById('quickQuizDetailsErrorMessage').textContent = message;
    document.getElementById('quickQuizDetailsLoading').style.display = 'none';
    document.getElementById('quickQuizDetailsError').style.display = 'block';
}

// Remove Quick Quiz from activity
function removeQuickQuizFromActivity() {
    const activityId = window.currentQuickQuizActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm('Bạn có chắc chắn muốn xóa Quick Quiz khỏi activity này?')) {
        return;
    }
    
    fetch('/api/moodle-category/quickquiz/remove', {
        method: 'DELETE',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã xóa Quick Quiz khỏi activity thành công');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('quickQuizDetailsModal'));
            modal.hide();
            
            // Refresh course data to show updated Quick Quiz
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi xóa Quick Quiz');
        }
    })
    .catch(error => {
        console.error('Error removing Quick Quiz:', error);
        showErrorToast('Có lỗi xảy ra khi xóa Quick Quiz');
    });
}

// Change Quick Quiz for activity
function changeQuickQuiz(quickQuizId, quickQuizName) {
    const activityId = window.currentQuickQuizActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm(`Bạn có chắc chắn muốn thay đổi Quick Quiz thành "${quickQuizName}"?`)) {
        return;
    }
    
    fetch('/api/moodle-category/quickquiz/change', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId,
            quickquiz_id: quickQuizId,
            quickquiz_name: quickQuizName
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã thay đổi Quick Quiz thành công');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('quickQuizDetailsModal'));
            modal.hide();
            
            // Refresh course data to show updated Quick Quiz
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi thay đổi Quick Quiz');
        }
    })
    .catch(error => {
        console.error('Error changing Quick Quiz:', error);
        showErrorToast('Có lỗi xảy ra khi thay đổi Quick Quiz');
    });
}

// ==================== SEARCH AND FILTER FUNCTIONS ====================

// Search exercises
function searchExercises() {
    const searchInput = document.getElementById('exerciseSearchInput');
    // const statusFilter = document.getElementById('exerciseStatusFilter');
    // const typeFilter = document.getElementById('exerciseTypeFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const type = typeFilter.value ?? '';
    const status = '';
    const type = '';
    
    // Reset to page 1 when searching
    loadExercisesWithFilters(1, search, status, type);
}

// Load exercises with filters
function loadExercisesWithFilters(page = 1, search = '', status = '', type = '') {
    // Show loading state
    document.getElementById('quizLoading').style.display = 'block';
    document.getElementById('quizList').style.display = 'none';
    document.getElementById('quizError').style.display = 'none';
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (search) params.append('name', search);
    if (status) params.append('status', status);
    if (type) params.append('type', type);

    fetch('/api/moodle-category/exercises?' + params, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayExercisesWithPagination(data);
        } else {
            showQuizError(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showQuizError('Có lỗi xảy ra khi tải danh sách quiz');
    });
}

// Display exercises with pagination
function displayExercisesWithPagination(responseData) {
    const exercises = responseData.data || [];
    const pagination = responseData.pagination || {
        current_page: 1,
        per_page: 10,
        total: exercises.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('quizTableBody');
    tbody.innerHTML = '';
    
    if (exercises.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có exercise nào
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } else {
        exercises.forEach((exercise, index) => {
            const durationMinutes = exercise.timeAllow ? Math.round(exercise.timeAllow / 60) : 0;
            const exerciseTypeText = exercise.exerciseType === 1 ? 'IELTS' : 'General';
            const roundsInfo = exercise.rounds ? 
                exercise.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="checkbox" class="exercise-checkbox w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                           data-exercise-id="${exercise.idExercise || 0}" 
                           data-exercise-name="${(exercise.name || '').replace(/"/g, '&quot;')}"
                           data-exercise-data='${JSON.stringify(exercise)}'>
                </td>
                <td class="px-4 py-3 text-sm text-slate-600">${exercise.idExercise || 0}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900">${exercise.name || 'N/A'}</div>
                    <small class="text-xs text-slate-500">${exercise.description || ''}</small>
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-slate-600">${roundsInfo}</div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${exercise.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                        ${exercise.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
            `;
            tbody.appendChild(row);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    // Display pagination
    displayExercisePagination(pagination);
    
    // Hide loading, show content
    document.getElementById('quizLoading').style.display = 'none';
    document.getElementById('quizList').style.display = 'block';
}

// Display exercise pagination
function displayExercisePagination(pagination) {
    const paginationContainer = document.getElementById('exercisePagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadExercisesWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-left" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadExercisesWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadExercisesWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Search test exams
function searchTestExams() {
    const searchInput = document.getElementById('testExamSearchInput');
    // const statusFilter = document.getElementById('testExamStatusFilter');
    // const typeFilter = document.getElementById('testExamTypeFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const type = typeFilter.value ?? '';
    const status = '';
    const type = '';
    
    loadTestExamListWithFilters(1, search, status, type);
}

// Load test exams with filters
function loadTestExamListWithFilters(page = 1, search = '', status = '', type = '') {
    // Show loading state
    document.getElementById('testExamLoading').style.display = 'block';
    document.getElementById('testExamList').style.display = 'none';
    document.getElementById('testExamError').style.display = 'none';
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (search) params.append('name', search);
    if (status) params.append('status', status);
    if (type) params.append('type', type);

    fetch('/api/moodle-category/test-exam/list?' + params, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayTestExamListWithPagination(data.data);
        } else {
            showTestExamError(data.message || 'Có lỗi xảy ra khi tải danh sách test exam');
        }
    })
    .catch(error => {
        console.error('Error loading test exam list:', error);
        showTestExamError('Có lỗi xảy ra khi tải danh sách test exam');
    });
}

// Display test exams with pagination
function displayTestExamListWithPagination(data) {
    const testExams = data.data || [];
    const pagination = data.pagination || {
        current_page: 1,
        per_page: 10,
        total: testExams.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('testExamTableBody');
    tbody.innerHTML = '';
    
    if (testExams.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có test exam nào
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } else {
        testExams.forEach((testExam, index) => {
            const durationMinutes = testExam.timeAllow ? Math.round(testExam.timeAllow / 60) : 0;
            const totalRounds = testExam.rounds ? testExam.rounds.length : 0;
            const roundsInfo = testExam.rounds ? testExam.rounds.map(round => round.name).join(', ') : 'Không có rounds';
            const testExamTypeText = testExam.testExamType === 1 ? 'IELTS' : 'General';
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3 text-sm text-slate-600">${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900">${testExam.name}</div>
                    <small class="text-xs text-slate-500">ID: ${testExam.idTestExam}</small>
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-slate-600">
                        <div><strong>Thời gian bắt đầu:</strong> ${testExam.timeStart || 'Không có'}</div>
                        <div><strong>Thời gian kết thúc:</strong> ${testExam.timeEnd || 'Không có'}</div>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-700">${totalRounds} rounds</span>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${testExam.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                        ${testExam.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <button onclick="selectTestExam(${testExam.idTestExam}, '${testExam.name}')" 
                            class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                            title="Chọn test exam này"
                            ${!testExam.isActive ? 'disabled' : ''}>
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    // Display pagination
    displayTestExamPagination(pagination);
    
    // Hide loading, show content
    document.getElementById('testExamLoading').style.display = 'none';
    document.getElementById('testExamList').style.display = 'block';
}

// Display test exam pagination
function displayTestExamPagination(pagination) {
    const paginationContainer = document.getElementById('testExamPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadTestExamListWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-left" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadTestExamListWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadTestExamListWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Search quick quizzes
function searchQuickQuizzes() {
    const searchInput = document.getElementById('quickQuizSearchInput');
    const search = searchInput.value.trim();
    
    loadQuickQuizList(1, search);
}

// Load quick quizzes with filters
function loadQuickQuizListWithFilters(page = 1, search = '', status = '', rounds = '') {
    // Show loading state
    document.getElementById('quickQuizLoading').style.display = 'block';
    document.getElementById('quickQuizContent').style.display = 'none';
    document.getElementById('quickQuizError').style.display = 'none';
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (search) params.append('search', search);
    if (status) params.append('status', status);
    if (rounds) params.append('rounds', rounds);

    fetch('/api/moodle-category/quickquiz/list?' + params, {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            page: page,
            limit: 10,
            search: search,
            status: status,
            rounds: rounds
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickQuizListWithPagination(data.data);
        } else {
            showQuickQuizError(data.message || 'Có lỗi xảy ra khi tải danh sách Quick Quiz');
        }
    })
    .catch(error => {
        console.error('Error loading Quick Quiz list:', error);
        showQuickQuizError('Có lỗi xảy ra khi tải danh sách Quick Quiz');
    });
}

// Display quick quizzes with pagination
function displayQuickQuizListWithPagination(data) {
    const quickQuizzes = data.data || [];
    const pagination = data.pagination || {
        current_page: 1,
        per_page: 10,
        total: quickQuizzes.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('quickQuizTableBody');
    tbody.innerHTML = '';
    
    if (quickQuizzes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
                    <i data-lucide="info" class="w-5 h-5 inline mr-2 text-slate-300"></i>
                    Không có Quick Quiz nào
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    } else {
        quickQuizzes.forEach((quickQuiz, index) => {
            const roundsInfo = quickQuiz.rounds ? 
                quickQuiz.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            const roundsCount = quickQuiz.rounds ? quickQuiz.rounds.length : 0;
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3 text-sm text-slate-600">${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900">${quickQuiz.name}</div>
                    <small class="text-xs text-slate-500">ID: ${quickQuiz.idQuickQuiz}</small>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-700">${roundsCount} rounds</span>
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-slate-600">
                        <div><strong>Rounds:</strong> ${roundsInfo}</div>
                        <div><strong>Thời gian bắt đầu:</strong> ${quickQuiz.timeStart || 'Không có'}</div>
                        <div><strong>Thời gian kết thúc:</strong> ${quickQuiz.timeEnd || 'Không có'}</div>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${quickQuiz.isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}">
                        ${quickQuiz.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <button class="btn-create-single-quickquiz inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                            data-quickquiz-id="${quickQuiz.idQuickQuiz}"
                            data-quickquiz-name="${quickQuiz.name.replace(/"/g, '&quot;')}"
                            data-quickquiz-data="${JSON.stringify(quickQuiz).replace(/"/g, '&quot;')}"
                            title="Chọn Quick Quiz này"
                            ${!quickQuiz.isActive ? 'disabled' : ''}>
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            
            // Attach event listener to the button to call API
            const createButton = row.querySelector('.btn-create-single-quickquiz');
            if (createButton && !createButton.disabled) {
                createButton.addEventListener('click', function() {
                    const quickQuizId = this.getAttribute('data-quickquiz-id');
                    const quickQuizName = this.getAttribute('data-quickquiz-name');
                    const quickQuizDataStr = this.getAttribute('data-quickquiz-data');
                    try {
                        // Decode HTML entities and parse JSON
                        const decodedStr = quickQuizDataStr.replace(/&quot;/g, '"');
                        const quickQuizData = JSON.parse(decodedStr);
                        createSingleQuickQuizActivity(quickQuizId, quickQuizName, quickQuizData);
                    } catch (e) {
                        console.error('Error parsing quick quiz data:', e);
                        showErrorToast('Có lỗi xảy ra khi chọn Quick Quiz');
                    }
                });
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    // Display pagination
    displayQuickQuizPaginationWithFilters(pagination);
    
    // Hide loading, show content
    document.getElementById('quickQuizLoading').style.display = 'none';
    document.getElementById('quickQuizContent').style.display = 'block';
}

// Display quick quiz pagination with filters
function displayQuickQuizPaginationWithFilters(pagination) {
    const paginationContainer = document.getElementById('quickQuizPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadQuickQuizListWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-left" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadQuickQuizListWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadQuickQuizListWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// ==================== ADDITIONAL MODAL SEARCH AND FILTER FUNCTIONS ====================

// Search Activity Exercises
function searchActivityExercises() {
    const searchInput = document.getElementById('activityExerciseSearchInput');
    // const statusFilter = document.getElementById('activityExerciseStatusFilter');
    // const typeFilter = document.getElementById('activityExerciseTypeFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const type = typeFilter.value ?? '';
    const status = '';
    const type = '';
    
    // Load activity exercises with filters
    loadActivityExercisesWithFilters(1, search, status, type);
}

// Load Activity Exercises with filters
function loadActivityExercisesWithFilters(page = 1, search = '', status = '', type = '') {
    const activityId = window.currentActivityId;
    if (!activityId) return;
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (search) params.append('search', search);
    if (status) params.append('status', status);
    if (type) params.append('type', type);

    fetch(`/api/moodle-category/activity/${activityId}/exercises?${params}`, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayActivityExercisesWithPagination(data);
        } else {
            console.error('Error loading activity exercises:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading activity exercises:', error);
    });
}

// Display Activity Exercises with pagination
function displayActivityExercisesWithPagination(responseData) {
    const exercises = responseData.data || [];
    const pagination = responseData.pagination || {
        current_page: 1,
        per_page: 10,
        total: exercises.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('activityExercisesTableBody');
    tbody.innerHTML = '';
    
    if (exercises.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Không có exercise nào
                </td>
            </tr>
        `;
    } else {
        exercises.forEach((exercise, index) => {
            const durationMinutes = exercise.timeAllow ? Math.round(exercise.timeAllow / 60) : 0;
            const exerciseTypeText = exercise.exerciseType === 1 ? 'IELTS' : 'General';
            const roundsInfo = exercise.rounds ? 
                exercise.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td>
                    <input type="number" class="form-control form-control-sm" 
                           value="${exercise.order}" 
                           min="1" 
                           style="width: 60px;"
                           onchange="updateExerciseOrder(${exercise.id}, this.value)">
                </td>
                <td>${exercise.ems_exercise_id || 0}</td>
                <td>
                    <div class="fw-bold">${exercise.ems_exercise_name || 'N/A'}</div>
                </td>
                <td>
                    <div class="small">${roundsInfo}</div>
                </td>
                <td>
                    <span class="badge bg-${exercise.isActive ? 'success' : 'secondary'}">
                        ${exercise.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td>
                    <button onclick="removeExerciseFromActivity(${exercise.id})" class="btn btn-sm btn-outline-danger" title="Xóa Exercise">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Update exercise count
    document.getElementById('exerciseCount').textContent = `${pagination.total} exercises`;
    
    // Display pagination
    displayActivityExercisePagination(pagination);
}

// Display Activity Exercise pagination
function displayActivityExercisePagination(pagination) {
    const paginationContainer = document.getElementById('activityExercisePagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadActivityExercisesWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-left" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadActivityExercisesWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadActivityExercisesWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Search Add Exercises
function searchAddExercises() {
    const searchInput = document.getElementById('addExerciseSearchInput');
    // const statusFilter = document.getElementById('addExerciseStatusFilter');
    // const typeFilter = document.getElementById('addExerciseTypeFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const type = typeFilter.value ?? '';
    const status = '';
    const type = '';
    
    loadAvailableExercisesWithFilters(1, search, status, type);
}

// Load Available Exercises with filters
function loadAvailableExercisesWithFilters(page = 1, search = '', status = '', type = '') {
    const activityId = window.currentActivityId;
    if (!activityId) return;
    
    const params = new URLSearchParams({
        page: page,
        limit: 10,
        activity_id: activityId
    });
    
    if (search) params.append('search', search);
    if (status) params.append('status', status);
    if (type) params.append('type', type);

    fetch(`/api/moodle-category/exercises?${params}`, {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayAvailableExercisesWithPagination(data);
        } else {
            console.error('Error loading available exercises:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading available exercises:', error);
    });
}

// Display Available Exercises with pagination
function displayAvailableExercisesWithPagination(responseData) {
    const exercises = responseData.data.data || [];
    const pagination = responseData.data.pagination || {
        current_page: 1,
        per_page: 10,
        total: exercises.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('availableExercisesTableBody');
    tbody.innerHTML = '';
    
    if (exercises.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Không có exercise nào
                </td>
            </tr>
        `;
    } else {
        exercises.forEach((exercise, index) => {
            const durationMinutes = exercise.timeAllow ? Math.round(exercise.timeAllow / 60) : 0;
            const exerciseTypeText = exercise.exerciseType === 1 ? 'IELTS' : 'General';
            const roundsInfo = exercise.rounds ? 
                exercise.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <input type="checkbox" class="available-exercise-checkbox" 
                           data-exercise-id="${exercise.idExercise || 0}" 
                           data-exercise-name="${(exercise.name || '').replace(/"/g, '&quot;')}"
                           data-exercise-data='${JSON.stringify(exercise)}'
                           onchange="updateSelectedExercisesCount()">
                </td>
                <td>${exercise.idExercise || 0}</td>
                <td>
                    <div class="fw-bold">${exercise.name || 'N/A'}</div>
                    <small class="text-muted">${exercise.description || ''}</small>
                </td>
                <td>
                    <div class="small">${roundsInfo}</div>
                </td>
                <td>
                    <span class="badge bg-${exercise.isActive ? 'success' : 'secondary'}">
                        ${exercise.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Display pagination
    displayAddExercisePagination(pagination);
}

// Display Add Exercise pagination
function displayAddExercisePagination(pagination) {
    const paginationContainer = document.getElementById('addExercisePagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadAvailableExercisesWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-left"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadAvailableExercisesWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadAvailableExercisesWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-right"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
}

// Search Test Exam Details
function searchTestExamDetails() {
    const searchInput = document.getElementById('testExamDetailsSearchInput');
    // const statusFilter = document.getElementById('testExamDetailsStatusFilter');
    // const typeFilter = document.getElementById('testExamDetailsTypeFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const type = typeFilter.value ?? '';
    const status = '';
    const type = '';
    
    loadTestExamDetailsWithFilters(1, search, status, type);
}

// Load Test Exam Details with filters
function loadTestExamDetailsWithFilters(page = 1, search = '', status = '', type = '') {
    const activityId = window.currentTestExamActivityId;
    if (!activityId) return;
    
    const params = new URLSearchParams({
        page: page,
        limit: 10,
        activity_id: activityId
    });
    
    if (search) params.append('search', search);
    if (status) params.append('status', status);
    if (type) params.append('type', type);

    fetch(`/api/moodle-category/test-exam/details?${params}`, {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId,
            page: page,
            limit: 10,
            search: search,
            status: status,
            type: type
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayTestExamDetailsWithPagination(data);
        } else {
            console.error('Error loading test exam details:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading test exam details:', error);
    });
}

// Display Test Exam Details with pagination
function displayTestExamDetailsWithPagination(responseData) {
    const availableTestExams = responseData.data.available_test_exams || [];

    const pagination = responseData.data.pagination || {
        current_page: 1,
        per_page: 10,
        total: availableTestExams.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('availableTestExamTableBody');
    tbody.innerHTML = '';
    
    if (availableTestExams.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-slate-500 py-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    Không có test exam nào
                </td>
            </tr>
        `;
    } else {
        availableTestExams.forEach((testExam, index) => {
            const durationMinutes = testExam.timeAllow ? Math.round(testExam.timeAllow / 60) : 0;
            const totalRounds = testExam.rounds ? testExam.rounds.length : 0;
            const roundsInfo = testExam.rounds ? testExam.rounds.map(round => round.name).join(', ') : 'Không có rounds';
            const testExamTypeText = testExam.testExamType === 1 ? 'IELTS' : 'General';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td>
                    <div class="font-bold">${testExam.name}</div>
                    <small class="text-slate-500">ID: ${testExam.idTestExam}</small>
                </td>
                <td>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">${totalRounds} rounds</span>
                </td>
                <td>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${testExam.isActive ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-800'}">
                        ${testExam.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td>
                    <button onclick="changeTestExam(${testExam.idTestExam}, '${testExam.name}')" 
                            class="px-3 py-1.5 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                            title="Chọn test exam này"
                            ${!testExam.isActive ? 'disabled' : ''}>
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Display pagination
    displayTestExamDetailsPagination(pagination);
}

// Display Test Exam Details pagination
function displayTestExamDetailsPagination(pagination) {
    const paginationContainer = document.getElementById('testExamDetailsPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadTestExamDetailsWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-left"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadTestExamDetailsWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadTestExamDetailsWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-right"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
}

// Search Quick Quiz Details
function searchQuickQuizDetails() {
    const searchInput = document.getElementById('quickQuizDetailsSearchInput');
    // const statusFilter = document.getElementById('quickQuizDetailsStatusFilter');
    // const roundsFilter = document.getElementById('quickQuizDetailsRoundsFilter');
    
    const search = searchInput.value.trim();
    // const status = statusFilter.value ?? '';
    // const rounds = roundsFilter.value ?? '';
    const status = '';
    const rounds = '';
    
    loadQuickQuizDetailsWithFilters(1, search, status, rounds);
}

// Load Quick Quiz Details with filters
function loadQuickQuizDetailsWithFilters(page = 1, search = '', status = '', rounds = '') {
    const activityId = window.currentQuickQuizActivityId;
    if (!activityId) return;
    
    const params = new URLSearchParams({
        page: page,
        limit: 10,
        activity_id: activityId
    });
    
    if (search) params.append('search', search);
    if (status) params.append('status', status);
    if (rounds) params.append('rounds', rounds);

    fetch(`/api/moodle-category/quickquiz/details?${params}`, {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId,
            page: page,
            limit: 10,
            search: search,
            status: status,
            rounds: rounds
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayQuickQuizDetailsWithPagination(data);
        } else {
            console.error('Error loading quick quiz details:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading quick quiz details:', error);
    });
}

// Display Quick Quiz Details with pagination
function displayQuickQuizDetailsWithPagination(responseData) {
    const availableQuickQuizzes = responseData.data.availableQuickQuizzes || [];
    const pagination = responseData.data.pagination || {
        current_page: 1,
        per_page: 10,
        total: availableQuickQuizzes.length,
        last_page: 1
    };
    
    const tbody = document.getElementById('availableQuickQuizTableBody');
    tbody.innerHTML = '';
    
    if (availableQuickQuizzes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-slate-500 py-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    Không có Quick Quiz nào
                </td>
            </tr>
        `;
    } else {
        availableQuickQuizzes.forEach((quickQuiz, index) => {
            const roundsInfo = quickQuiz.rounds ? 
                quickQuiz.rounds.map(round => round.name).join(', ') : 
                'Không có rounds';
            const roundsCount = quickQuiz.rounds ? quickQuiz.rounds.length : 0;
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${(pagination.current_page - 1) * pagination.per_page + index + 1}</td>
                <td>
                    <div class="font-bold">${quickQuiz.name}</div>
                    <small class="text-slate-500">ID: ${quickQuiz.idQuickQuiz}</small>
                </td>
                <td>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">${roundsCount} rounds 1123</span>
                </td>
                <td>
                    <div class="text-sm">
                        <div><strong>Rounds:</strong> ${roundsInfo}</div>
                        <div><strong>Thời gian bắt đầu:</strong> ${quickQuiz.timeStart || 'Không có'}</div>
                        <div><strong>Thời gian kết thúc:</strong> ${quickQuiz.timeEnd || 'Không có'}</div>
                    </div>
                </td>
                <td>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${quickQuiz.isActive ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-800'}">
                        ${quickQuiz.isActive ? 'Hoạt động' : 'Không hoạt động'}
                    </span>
                </td>
                <td>
                    <button onclick="changeQuickQuiz(${quickQuiz.idQuickQuiz}, '${quickQuiz.name}')" 
                            class="px-3 py-1.5 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed" 
                            title="Chọn Quick Quiz này"
                            ${!quickQuiz.isActive ? 'disabled' : ''}>
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Display pagination
    displayQuickQuizDetailsPagination(pagination);
}

// Display Quick Quiz Details pagination
function displayQuickQuizDetailsPagination(pagination) {
    const paginationContainer = document.getElementById('quickQuizDetailsPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    // Previous button
    const prevLi = document.createElement('li');
    prevLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadQuickQuizDetailsWithFilters(${pagination.current_page - 1}); return false;"
           ${pagination.current_page <= 1 ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-left"></i>
        </a>
    `;
    paginationContainer.appendChild(prevLi);
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.last_page, pagination.current_page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const pageLi = document.createElement('li');
        pageLi.innerHTML = `
            <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
               href="#" 
               onclick="loadQuickQuizDetailsWithFilters(${i}); return false;">
                ${i}
            </a>
        `;
        paginationContainer.appendChild(pageLi);
    }
    
    // Next button
    const nextLi = document.createElement('li');
    nextLi.innerHTML = `
        <a class="px-3 py-2 text-sm ${pagination.current_page >= pagination.last_page ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
           href="#" 
           onclick="loadQuickQuizDetailsWithFilters(${pagination.current_page + 1}); return false;"
           ${pagination.current_page >= pagination.last_page ? 'onclick="return false;"' : ''}>
            <i class="fas fa-chevron-right"></i>
        </a>
    `;
    paginationContainer.appendChild(nextLi);
}

// ==================== DELETE FUNCTIONS ====================

// Delete Section Function
function deleteSection(sectionId, sectionName) {
    showWarningNotification(
        `Bạn có chắc chắn muốn xóa section "<strong>${sectionName}</strong>"?<br><br>
        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg mb-0">
            <i class="fas fa-exclamation-triangle mr-2 text-yellow-600"></i>
            <span class="text-yellow-800">Hành động này sẽ xóa tất cả activities trong section và không thể hoàn tác.</span>
        </div>`,
        'Xác nhận xóa Section',
        null,
        function() {
            // User confirmed deletion
            const courseId = course.id;
            
            // Show dedicated loading modal
            showLoadingModal(
                'Đang xóa section...', 
                'Đang xử lý', 
                'Đang kết nối với Moodle server...'
            );

            fetch('/api/moodle-category/section/delete', {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    course_id: courseId,
                    section_id: sectionId
                })
            })
            .then(response => response.json())
            .then(data => {
                // Hide loading modal first
                hideLoadingModal();
                
                // Small delay before showing result
                setTimeout(() => {
                    if (data.success) {
                        showSuccessNotification(
                            data.message || 'Section đã được xóa thành công',
                            'Xóa Section Thành công',
                            null, // details
                            true, // autoHide
                            4000  // delay 4 seconds for user to read
                        );
                        // Reload course data to reflect changes
                        setTimeout(() => {
                            refreshCourseDetail();
                        }, 1000); // Reload after 1 second
                    } else {
                        showErrorNotification(
                            data.message || 'Có lỗi xảy ra khi xóa section',
                            'Lỗi Xóa Section',
                            null, // details
                            true, // autoHide
                            5000  // delay 5 seconds for error messages
                        );
                    }
                }, 300); // 300ms delay between loading and result
            })
            .catch(error => {
                console.error('Error deleting section:', error);
                // Hide loading modal first
                hideLoadingModal();
                
                // Small delay before showing error
                setTimeout(() => {
                    showErrorNotification(
                        'Có lỗi xảy ra khi xóa section',
                        'Lỗi Kết Nối',
                        null, // details
                        true, // autoHide
                        5000  // delay 5 seconds for error messages
                    );
                }, 300); // 300ms delay between loading and error
            });
        },
        true // Show confirm button
    );
}

// Delete Activity Function
function deleteActivity(activityId, activityName) {
    showWarningNotification(
        `Bạn có chắc chắn muốn xóa activity "<strong>${activityName}</strong>"?<br><br>
        <div class="p-4 bg-red-50 border border-red-200 rounded-lg mb-0">
            <i class="fas fa-exclamation-triangle mr-2 text-red-600"></i>
            <div class="text-red-800">
                Hành động này sẽ xóa:<br>
                • Activity từ Moodle<br>
                • Tất cả dữ liệu liên quan (exercises, test exams, quick quizzes)<br>
                • Không thể hoàn tác
            </div>
        </div>`,
        'Xác nhận xóa Activity',
        null,
        function() {
            // User confirmed deletion
            // Show dedicated loading modal
            showLoadingModal(
                'Đang xóa activity và dữ liệu liên quan...', 
                'Đang xử lý', 
                'Đang kết nối với Moodle server và xóa dữ liệu...'
            );

            fetch('/api/moodle-category/activity/delete', {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    cmid: activityId
                })
            })
            .then(response => response.json())
            .then(data => {
                // Hide loading modal first
                hideLoadingModal();
                
                // Small delay before showing result
                setTimeout(() => {
                    if (data.success) {
                        let message = data.message || 'Activity đã được xóa thành công';
                        let details = [];
                        
                        // Add detailed information about deleted relations
                        if (data.data && data.data.deleted_relations && data.data.deleted_relations.length > 0) {
                            details = data.data.deleted_relations;
                        }
                        
                        if (data.data && data.data.activity_type) {
                            details.push(`Activity type: ${data.data.activity_type}`);
                        }
                        
                        showSuccessNotification(
                            message,
                            'Xóa Activity Thành công',
                            details.length > 0 ? details : null,
                            true, // autoHide
                            5000  // delay 5 seconds for detailed success message
                        );
                        // Reload course data to reflect changes
                        setTimeout(() => {
                            refreshCourseDetail();
                        }, 1000); // Reload after 1 second
                    } else {
                        showErrorNotification(
                            data.message || 'Có lỗi xảy ra khi xóa activity',
                            'Lỗi Xóa Activity',
                            null, // details
                            true, // autoHide
                            5000  // delay 5 seconds for error messages
                        );
                    }
                }, 300); // 300ms delay between loading and result
            })
            .catch(error => {
                console.error('Error deleting activity:', error);
                // Hide loading modal first
                hideLoadingModal();
                
                // Small delay before showing error
                setTimeout(() => {
                    showErrorNotification(
                        'Có lỗi xảy ra khi xóa activity',
                        'Lỗi Kết Nối',
                        null, // details
                        true, // autoHide
                        5000  // delay 5 seconds for error messages
                    );
                }, 300); // 300ms delay between loading and error
            });
        },
        true // Show confirm button
    );
}

// ==================== SHARED NOTIFICATION MODAL ====================

/**
 * Show notification modal with different types
 * @param {string} type - success, error, warning, info, loading
 * @param {string} message - Main message
 * @param {string} title - Optional title (defaults based on type)
 * @param {array} details - Optional details array
 * @param {function} onConfirm - Optional callback for confirm button
 * @param {boolean} showConfirm - Whether to show confirm button
 */
// Global variable to store modal instance
let currentNotificationModal = null;
let currentLoadingModal = null;
let notificationTimeout = null;

function showNotificationModal(type, message, title = null, details = null, onConfirm = null, showConfirm = false) {
    const modal = document.getElementById('notificationModal');
    const modalHeader = document.getElementById('notificationModalHeader');
    const modalTitle = document.getElementById('notificationModalTitleText');
    const modalIcon = document.getElementById('notificationModalIcon');
    const modalMessage = document.getElementById('notificationModalMessage');
    const modalDetails = document.getElementById('notificationModalDetails');
    const modalDetailsContent = document.getElementById('notificationModalDetailsContent');
    const confirmBtn = document.getElementById('notificationModalConfirmBtn');
    const modalProgress = document.getElementById('notificationModalProgress');
    const progressBar = document.getElementById('notificationProgressBar');
    const countdownElement = document.getElementById('countdownNumber');
    
    // Clear any existing timeout
    if (notificationTimeout) {
        clearTimeout(notificationTimeout);
        notificationTimeout = null;
    }
    
    // Hide progress bar initially
    modalProgress.style.display = 'none';
    
    // Remove existing classes
    modalHeader.className = 'modal-header';
    modalIcon.className = '';
    
    // Set type-specific styles and content
    switch (type) {
        case 'success':
            modalHeader.classList.add('notification-success');
            modalIcon.className = 'fas fa-check-circle mr-2 notification-success';
            modalTitle.textContent = title || 'Thành công';
            break;
        case 'error':
            modalHeader.classList.add('notification-error');
            modalIcon.className = 'fas fa-exclamation-triangle mr-2 notification-error';
            modalTitle.textContent = title || 'Lỗi';
            break;
        case 'warning':
            modalHeader.classList.add('notification-warning');
            modalIcon.className = 'fas fa-exclamation-circle mr-2 notification-warning';
            modalTitle.textContent = title || 'Cảnh báo';
            break;
        case 'info':
            modalHeader.classList.add('notification-info');
            modalIcon.className = 'fas fa-info-circle mr-2 notification-info';
            modalTitle.textContent = title || 'Thông tin';
            break;
        case 'loading':
            modalHeader.classList.add('notification-loading');
            modalIcon.className = 'fas fa-spinner fa-spin mr-2 notification-loading';
            modalTitle.textContent = title || 'Đang xử lý...';
            break;
        default:
            modalHeader.classList.add('notification-info');
            modalIcon.className = 'fas fa-info-circle mr-2 notification-info';
            modalTitle.textContent = title || 'Thông báo';
    }
    
    // Set message
    modalMessage.innerHTML = message;
    
    // Handle details
    if (details && details.length > 0) {
        modalDetails.style.display = 'block';
        modalDetailsContent.innerHTML = details.map(detail => `<div class="mb-1">• ${detail}</div>`).join('');
    } else {
        modalDetails.style.display = 'none';
    }
    
    // Handle confirm button
    if (showConfirm && onConfirm) {
        confirmBtn.style.display = 'inline-flex';
        confirmBtn.onclick = function() {
            if (currentNotificationModal) {
                currentNotificationModal.hide();
            }
            onConfirm();
        };
    } else {
        confirmBtn.style.display = 'none';
    }
    
    // Create or get existing modal instance
    currentNotificationModal = bootstrap.Modal.getInstance(modal);
    if (!currentNotificationModal) {
        currentNotificationModal = new bootstrap.Modal(modal);
    }
    currentNotificationModal.show();
}

// Helper function to start countdown with progress bar
function startNotificationCountdown(delay) {
    const modalProgress = document.getElementById('notificationModalProgress');
    const progressBar = document.getElementById('notificationProgressBar');
    const countdownElement = document.getElementById('countdownNumber');
    
    modalProgress.style.display = 'block';
    
    let remainingTime = delay / 1000; // Convert to seconds
    const interval = 100; // Update every 100ms
    const totalSteps = delay / interval;
    let currentStep = 0;
    
    // Clear any existing countdown
    if (notificationTimeout) {
        clearTimeout(notificationTimeout);
    }
    
    const countdownInterval = setInterval(() => {
        currentStep++;
        remainingTime = Math.max(0, remainingTime - (interval / 1000));
        
        // Update progress bar
        const progress = ((totalSteps - currentStep) / totalSteps) * 100;
        progressBar.style.width = progress + '%';
        
        // Update countdown text
        countdownElement.textContent = Math.ceil(remainingTime);
        
        if (remainingTime <= 0.1) { // Use 0.1 to account for timing precision
            clearInterval(countdownInterval);
            // Use setTimeout to ensure modal hides exactly when countdown reaches 0
            notificationTimeout = setTimeout(() => {
                if (currentNotificationModal) {
                    currentNotificationModal.hide();
                }
            }, 100); // Small delay to ensure countdown shows 0
        }
    }, interval);
    
    return countdownInterval;
}

// Convenience functions for different notification types
function showSuccessNotification(message, title = null, details = null, autoHide = true, delay = 3000) {
    showNotificationModal('success', message, title, details);
    
    // Auto hide success notifications after delay
    if (autoHide && currentNotificationModal) {
        startNotificationCountdown(delay);
    }
}

function showErrorNotification(message, title = null, details = null, autoHide = true, delay = 4000) {
    showNotificationModal('error', message, title, details);
    
    // Auto hide error notifications after delay
    if (autoHide && currentNotificationModal) {
        startNotificationCountdown(delay);
    }
}

function showWarningNotification(message, title = null, details = null, onConfirm = null, showConfirm = false) {
    showNotificationModal('warning', message, title, details, onConfirm, showConfirm);
}

function showInfoNotification(message, title = null, details = null, autoHide = true, delay = 3000) {
    showNotificationModal('info', message, title, details);
    
    // Auto hide info notifications after delay
    if (autoHide && currentNotificationModal) {
        startNotificationCountdown(delay);
    }
}

function showLoadingNotification(message, title = null) {
    showNotificationModal('loading', message, title);
}

// ==================== LOADING MODAL FUNCTIONS ====================

/**
 * Show dedicated loading modal
 * @param {string} message - Main loading message
 * @param {string} title - Modal title
 * @param {string} subMessage - Optional sub message
 */
function showLoadingModal(message, title = 'Đang xử lý...', subMessage = 'Vui lòng chờ trong giây lát...') {
    const modal = document.getElementById('loadingModal');
    const modalTitle = document.getElementById('loadingModalTitleText');
    const modalMessage = document.getElementById('loadingModalMessage');
    const modalSubMessage = document.getElementById('loadingModalSubMessage');
    
    // Set content
    modalTitle.textContent = title;
    modalMessage.textContent = message;
    modalSubMessage.textContent = subMessage;
    
    // Create or get existing modal instance
    currentLoadingModal = bootstrap.Modal.getInstance(modal);
    if (!currentLoadingModal) {
        currentLoadingModal = new bootstrap.Modal(modal, {
            backdrop: 'static',
            keyboard: false
        });
    }
    currentLoadingModal.show();
}

/**
 * Hide loading modal
 */
function hideLoadingModal() {
    if (currentLoadingModal) {
        currentLoadingModal.hide();
        currentLoadingModal = null;
    }
}

// Legacy functions for backward compatibility
function showSuccessToast(message) {
    showSuccessNotification(message);
}

function showErrorToast(message) {
    showErrorNotification(message);
}

function showLoadingToast(message) {
    showLoadingNotification(message);
}

// ==================== READING FLOW FUNCTIONS ====================

function toggleSelectAllReadingFlows(checkbox) {
    const tableBody = document.getElementById('readingFlowTableBody');
    const rows = tableBody.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowCheckbox = row.querySelector('input[type="checkbox"][data-reading-id]');
        if (rowCheckbox && !rowCheckbox.disabled) {
            rowCheckbox.checked = checkbox.checked;
            const readingId = rowCheckbox.getAttribute('data-reading-id');
            const readingData = JSON.parse(rowCheckbox.getAttribute('data-reading-data'));
            
            if (checkbox.checked) {
                selectedReadingFlows.set(readingId, readingData);
            } else {
                selectedReadingFlows.delete(readingId);
            }
        }
    });
    
    updateReadingFlowSelectionUI();
}

function selectAllReadingFlows() {
    const selectAllCheckbox = document.getElementById('selectAllReadingFlows');
    selectAllCheckbox.checked = true;
    toggleSelectAllReadingFlows(selectAllCheckbox);
}

function deselectAllReadingFlows() {
    const selectAllCheckbox = document.getElementById('selectAllReadingFlows');
    selectAllCheckbox.checked = false;
    toggleSelectAllReadingFlows(selectAllCheckbox);
}

function toggleReadingFlowSelection(checkbox) {
    const readingId = checkbox.getAttribute('data-reading-id');
    const readingData = JSON.parse(checkbox.getAttribute('data-reading-data'));
    
    if (checkbox.checked) {
        selectedReadingFlows.set(readingId, readingData);
    } else {
        selectedReadingFlows.delete(readingId);
    }
    
    updateReadingFlowSelectionUI();
}

function updateReadingFlowSelectionUI() {
    const selectedCount = selectedReadingFlows.size;
    const countElement = document.getElementById('selectedReadingFlowCount');
    if (countElement) countElement.textContent = `Đã chọn: ${selectedCount}`;
    
    const createBtn = document.getElementById('createReadingFlowBtn');
    if (createBtn) {
        createBtn.disabled = selectedCount === 0;
        const countSpan = createBtn.querySelector('#selectedReadingFlowCount');
        if (countSpan) countSpan.textContent = selectedCount;
    }
    
    const selectAllCheckbox = document.getElementById('selectAllReadingFlows');
    const tableBody = document.getElementById('readingFlowTableBody');
    if (selectAllCheckbox && tableBody) {
        const rows = tableBody.querySelectorAll('tr');
        const checkedRows = Array.from(rows).filter(row => {
            const rowCheckbox = row.querySelector('input[type="checkbox"][data-reading-id]');
            return rowCheckbox && rowCheckbox.checked && !rowCheckbox.disabled;
        });
        selectAllCheckbox.checked = checkedRows.length > 0 && checkedRows.length === rows.length;
    }
}

function createSelectedReadingFlows() {
    if (selectedReadingFlows.size === 0) {
        showErrorToast('Vui lòng chọn ít nhất một Reading Flow');
        return;
    }
    
    if (!selectedSectionId) {
        showErrorToast('Không tìm thấy section ID');
        return;
    }
    
    const readingFlows = Array.from(selectedReadingFlows.values());
    const readingFlowNames = readingFlows.map((r, index) => `${index + 1}. ${r.title}`).join('\n');
    const confirmationMessage = `Bạn có chắc chắn muốn tạo ${readingFlows.length} Reading Flow activities?\n\nDanh sách Reading Flow sẽ được tạo:\n${readingFlowNames}\n\n⚠️ Lưu ý: Một số Reading Flow có thể tạo thành công, một số có thể thất bại.`;
    
    if (!confirm(confirmationMessage)) {
        return;
    }
    
    const courseId = course.id;
    
    showLoadingToast(`Đang tạo ${readingFlows.length} Reading Flow activities...`);
    
    fetch('/api/moodle-category/readingflow/create-activity', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            section_id: selectedSectionId,
            course_id: courseId,
            readingflows: readingFlows.map(r => ({
                id: r.id
            }))
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const totalCreated = data.data.total_created || 0;
            
            selectedReadingFlows.clear();
            updateReadingFlowSelectionUI();
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('readingFlowModal'));
            modal.hide();
            
            showSuccessToast(`✅ Đã tạo thành công ${totalCreated} Reading Flow activities`);
            
            setTimeout(() => {
                refreshCourseDetail(selectedSectionId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi tạo Reading Flow activities');
        }
    })
    .catch(error => {
        console.error('Error creating Reading Flow activities:', error);
        showErrorToast('Có lỗi xảy ra khi tạo Reading Flow activities');
    });
}

function clearReadingFlowSelections() {
    selectedReadingFlows.clear();
    updateReadingFlowSelectionUI();
    
    const selectAllCheckbox = document.getElementById('selectAllReadingFlows');
    if (selectAllCheckbox) selectAllCheckbox.checked = false;
}

function showReadingFlowModal(sectionId) {
    // Close dropdown
    const dropdown = document.getElementById(`sectionDropdown_${sectionId}`);
    if (dropdown) {
        dropdown.classList.add('hidden');
    }

    
    selectedSectionId = sectionId;
    
    clearReadingFlowSelections();
    
    const modal = new bootstrap.Modal(document.getElementById('readingFlowModal'));
    modal.show();
    
    document.getElementById('readingFlowModal').addEventListener('hidden.bs.modal', function () {
        clearReadingFlowSelections();
    });
    
    loadReadingFlowList();
}

function loadReadingFlowList(page = 1, search = '') {
    document.getElementById('readingFlowLoading').style.display = 'block';
    document.getElementById('readingFlowError').style.display = 'none';
    document.getElementById('readingFlowContent').style.display = 'none';
    
    currentReadingFlowPage = page;
    currentReadingFlowSearch = search;
    
    const params = new URLSearchParams({
        page: page,
        limit: 10
    });
    
    if (search) {
        params.append('search', search);
    }
    
    fetch('/api/moodle-category/readingflow/list?' + params.toString(), {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayReadingFlowList(data.data);
        } else {
            showReadingFlowError(data.message || 'Có lỗi xảy ra khi tải danh sách Reading Flow');
        }
    })
    .catch(error => {
        console.error('Error loading Reading Flow list:', error);
        showReadingFlowError('Có lỗi xảy ra khi tải danh sách Reading Flow');
    });
}

function displayReadingFlowList(data) {
    const readings = data.data || [];
    const pagination = data.pagination || {};
    
    const tbody = document.getElementById('readingFlowTableBody');
    tbody.innerHTML = '';
    
    if (readings.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-slate-400 text-sm">Không có Reading Flow nào</td></tr>';
    } else {
        readings.forEach((reading, index) => {
            const isSelected = selectedReadingFlows.has(reading.id.toString());
            
            // Format date
            let formattedDate = 'N/A';
            if (reading.created_at) {
                try {
                    const date = new Date(reading.created_at);
                    formattedDate = date.toLocaleDateString('vi-VN', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                } catch (e) {
                    formattedDate = reading.created_at;
                }
            }
            
            // Truncate title if too long
            const title = reading.title || 'N/A';
            const truncatedTitle = title.length > 100 ? title.substring(0, 100) + '...' : title;
            
            // Escape HTML to prevent XSS
            const escapeHtml = (text) => {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            };
            
            // Escape JSON data for data attribute
            const readingDataJson = JSON.stringify(reading).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            
            const row = document.createElement('tr');
            row.className = 'bg-white hover:bg-slate-50 transition-colors';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="checkbox" 
                           class="checkbox-readingflow w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                           data-reading-id="${reading.id}"
                           data-reading-data="${readingDataJson}"
                           ${isSelected ? 'checked' : ''}
                           onchange="toggleReadingFlowSelection(this)">
                </td>
                <td class="px-4 py-3 text-sm text-slate-600">${(currentReadingFlowPage - 1) * 10 + index + 1}</td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-sm text-slate-900 truncate" style="max-width: 300px;" title="${escapeHtml(title)}">${escapeHtml(truncatedTitle)}</div>
                    <small class="text-xs text-slate-500">ID: ${reading.id}</small>
                </td>
                <td class="px-4 py-3">
                    <small class="text-xs text-slate-500 truncate block" style="max-width: 200px;" title="${escapeHtml(reading.slug || 'N/A')}">${escapeHtml(reading.slug || 'N/A')}</small>
                </td>
                <td class="px-4 py-3">
                    <small class="text-xs text-slate-500">${formattedDate}</small>
                </td>
                <td class="px-4 py-3">
                    <button onclick="selectReadingFlow(${reading.id}, '${(reading.title || '').replace(/'/g, "\\'").replace(/"/g, '&quot;')}')" 
                            class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors">
                        <i data-lucide="check" class="w-3.5 h-3.5 mr-1.5"></i>Chọn
                    </button>
                </td>
            `;
            tbody.appendChild(row);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons(row);
            }
        });
    }
    
    displayReadingFlowPagination(pagination);
    
    document.getElementById('readingFlowLoading').style.display = 'none';
    document.getElementById('readingFlowContent').style.display = 'block';
}

function displayReadingFlowPagination(pagination) {
    const paginationContainer = document.getElementById('readingFlowPagination');
    paginationContainer.innerHTML = '';
    
    if (pagination.last_page <= 1) return;
    
    let paginationHtml = '';
    
    if (pagination.current_page > 1) {
        paginationHtml += `
            <li>
                <a class="px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 rounded-lg transition-colors" 
                   href="#" 
                   onclick="loadReadingFlowList(${pagination.current_page - 1}, '${currentReadingFlowSearch}'); return false;">
                    <i data-lucide="chevron-left" class="w-4 h-4 inline"></i>
                </a>
            </li>
        `;
    }
    
    for (let i = 1; i <= pagination.last_page; i++) {
        if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
            paginationHtml += `
                <li>
                    <a class="px-3 py-2 text-sm ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'} rounded-lg transition-colors" 
                       href="#" 
                       onclick="loadReadingFlowList(${i}, '${currentReadingFlowSearch}'); return false;">
                        ${i}
                    </a>
                </li>
            `;
        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
            paginationHtml += `<li><span class="px-3 py-2 text-sm text-slate-400">...</span></li>`;
        }
    }
    
    if (pagination.current_page < pagination.last_page) {
        paginationHtml += `
            <li>
                <a class="px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 rounded-lg transition-colors" 
                   href="#" 
                   onclick="loadReadingFlowList(${pagination.current_page + 1}, '${currentReadingFlowSearch}'); return false;">
                    <i data-lucide="chevron-right" class="w-4 h-4 inline"></i>
                </a>
            </li>
        `;
    }
    
    paginationContainer.innerHTML = paginationHtml;
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function showReadingFlowError(message) {
    document.getElementById('readingFlowErrorMessage').textContent = message;
    document.getElementById('readingFlowLoading').style.display = 'none';
    document.getElementById('readingFlowError').style.display = 'block';
}

function searchReadingFlows() {
    const searchInput = document.getElementById('readingFlowSearchInput');
    const searchTerm = searchInput.value.trim();
    loadReadingFlowList(1, searchTerm);
}

function selectReadingFlow(readingId, readingTitle) {
    const checkbox = document.querySelector(`input[data-reading-id="${readingId}"]`);
    if (checkbox) {
        checkbox.checked = true;
        toggleReadingFlowSelection(checkbox);
        showSuccessToast(`Đã chọn Reading Flow: ${readingTitle}`);
    }
}

function viewReadingFlowDetails(activityId) {
    window.currentReadingFlowActivityId = activityId;
    
    const modal = new bootstrap.Modal(document.getElementById('readingFlowDetailsModal'));
    modal.show();
    
    loadReadingFlowDetails(activityId);
}

function loadReadingFlowDetails(activityId) {
    document.getElementById('readingFlowDetailsLoading').style.display = 'block';
    document.getElementById('readingFlowDetailsError').style.display = 'none';
    document.getElementById('readingFlowDetailsContent').style.display = 'none';
    
    fetch('/api/moodle-category/readingflow/details?' + new URLSearchParams({
        activity_id: activityId
    }), {
        method: 'GET',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayReadingFlowDetails(data.data);
        } else {
            showReadingFlowDetailsError(data.message || 'Có lỗi xảy ra khi tải chi tiết Reading Flow');
        }
    })
    .catch(error => {
        console.error('Error loading Reading Flow details:', error);
        showReadingFlowDetailsError('Có lỗi xảy ra khi tải chi tiết Reading Flow');
    });
}

function displayReadingFlowDetails(data) {
    const currentReadingFlow = data.current_readingflow;
    const availableReadingFlows = data.available_readingflows || [];
    
    const currentTbody = document.getElementById('currentReadingFlowTableBody');
    currentTbody.innerHTML = '';
    
    if (currentReadingFlow) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${currentReadingFlow.title || 'N/A'}</td>
            <td><small class="text-muted">${currentReadingFlow.slug || 'N/A'}</small></td>
            <td><small class="text-muted">ID: ${currentReadingFlow.id}</small></td>
            <td>
                <span class="badge bg-success">Đã gán</span>
            </td>
            <td>
                <button onclick="changeReadingFlow(${currentReadingFlow.id}, '${(currentReadingFlow.title || '').replace(/'/g, "\\'")}')" 
                        class="btn btn-sm btn-warning">
                    <i class="fas fa-edit me-1"></i>Thay đổi
                </button>
            </td>
        `;
        currentTbody.appendChild(row);
        
        document.getElementById('removeReadingFlowBtn').style.display = 'block';
    } else {
        currentTbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-400 text-sm">Chưa có Reading Flow được gán</td></tr>';
        document.getElementById('removeReadingFlowBtn').style.display = 'none';
    }
    
    const availableTbody = document.getElementById('availableReadingFlowTableBody');
    availableTbody.innerHTML = '';
    
    if (availableReadingFlows.length === 0) {
        availableTbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-400 text-sm">Không có Reading Flow nào khác</td></tr>';
    } else {
        availableReadingFlows.forEach((reading, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${reading.title || 'N/A'}</td>
                <td><small class="text-muted">${reading.slug || 'N/A'}</small></td>
                <td><small class="text-muted">ID: ${reading.id}</small></td>
                <td>
                    <button onclick="changeReadingFlow(${reading.id}, '${(reading.title || '').replace(/'/g, "\\'")}')" 
                            class="btn btn-sm btn-primary">
                        <i class="fas fa-check me-1"></i>Chọn
                    </button>
                </td>
            `;
            availableTbody.appendChild(row);
        });
    }
    
    document.getElementById('readingFlowDetailsLoading').style.display = 'none';
    document.getElementById('readingFlowDetailsContent').style.display = 'block';
}

function showReadingFlowDetailsError(message) {
    document.getElementById('readingFlowDetailsErrorMessage').textContent = message;
    document.getElementById('readingFlowDetailsLoading').style.display = 'none';
    document.getElementById('readingFlowDetailsError').style.display = 'block';
}

function removeReadingFlowFromActivity() {
    const activityId = window.currentReadingFlowActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm('Bạn có chắc chắn muốn xóa Reading Flow khỏi activity này?')) {
        return;
    }
    
    fetch('/api/moodle-category/readingflow/remove', {
        method: 'DELETE',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã xóa Reading Flow khỏi activity thành công');
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('readingFlowDetailsModal'));
            modal.hide();
            
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi xóa Reading Flow');
        }
    })
    .catch(error => {
        console.error('Error removing Reading Flow:', error);
        showErrorToast('Có lỗi xảy ra khi xóa Reading Flow');
    });
}

function changeReadingFlow(readingId, readingTitle) {
    const activityId = window.currentReadingFlowActivityId;
    
    if (!activityId) {
        showErrorToast('Không tìm thấy activity ID');
        return;
    }
    
    if (!confirm(`Bạn có chắc chắn muốn thay đổi Reading Flow thành "${readingTitle}"?`)) {
        return;
    }
    
    showLoadingToast('Đang thay đổi Reading Flow...');
    
    fetch('/api/moodle-category/readingflow/change', {
        method: 'POST',
        headers: {
            'Authorization': 'Bearer {{ auth()->user()->createToken("api-token")->plainTextToken }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            activity_id: activityId,
            reading_id: readingId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessToast('Đã thay đổi Reading Flow thành công');
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('readingFlowDetailsModal'));
            modal.hide();
            
            setTimeout(() => {
                const sectionId = getSectionIdFromActivityId(activityId);
                refreshCourseDetail(sectionId, activityId);
            }, 1500);
        } else {
            showErrorToast(data.message || 'Có lỗi xảy ra khi thay đổi Reading Flow');
        }
    })
    .catch(error => {
        console.error('Error changing Reading Flow:', error);
        showErrorToast('Có lỗi xảy ra khi thay đổi Reading Flow');
    });
}

</script>