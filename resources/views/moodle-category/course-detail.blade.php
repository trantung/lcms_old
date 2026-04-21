<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('moodle_category.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Danh sách sản phẩm</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Course Detail</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">{{ $course['fullname'] ?? 'Course Detail' }}</h1>
            <p class="text-slate-500 mt-1">{{ $course['shortname'] ?? '' }} | <span class="text-emerald-600">{{ count($sections) }} sections</span></p>
        </div>
    </x-slot>

    @include('moodle-category.partials.styles')

    <div class="p-8">
        <div class="w-full mx-auto">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <!-- Header with back button and course info -->
                    <div class="flex justify-between items-center mb-6">
                        <div class="flex items-center">
                            <button onclick="history.back()" class="mr-4 p-2 hover:bg-slate-100 rounded-lg transition-colors">
                                <i data-lucide="arrow-left" class="w-5 h-5 text-slate-600"></i>
                            </button>
                            <div>
                                <h2 class="text-2xl font-bold text-slate-900">{{ $course['fullname'] ?? 'Course Detail' }}</h2>
                                <p class="text-sm text-slate-600">
                                    {{ $course['shortname'] ?? '' }} | 
                                    <span class="text-emerald-600 font-medium">{{ count($sections) }} sections</span>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button onclick="syncCourseToEms({{ $course['id'] ?? 0 }})" class="inline-flex items-center gap-2 px-4 py-2 border border-emerald-300 text-emerald-600 rounded-lg text-sm font-medium hover:bg-emerald-50 transition-colors">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                Đồng bộ EMS
                            </button>
                            <button onclick="refreshCourseDetail()" class="inline-flex items-center gap-2 px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Search Section -->
                    <div class="mb-6">
                        <div class="flex items-end gap-4">
                            <div class="flex-1">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tìm kiếm sections và activities
                                </label>
                                <input type="text" 
                                       id="searchInput"
                                       placeholder="Nhập tên section hoặc activity..." 
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <button id="addSectionBtn" 
                                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    Sản Phẩm
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content Area -->
                    <div class="flex border border-slate-200 rounded-lg overflow-hidden shadow-sm" style="height: 600px;">
                        <!-- Left Panel - Sections Tree -->
                        <div class="left-panel border-r border-slate-200 bg-slate-50 section-tree-container" style="width: 600px; min-width: 400px; max-width: 600px;">
                            <div class="h-full overflow-auto">
                                <div id="sectionTree" style="padding: 8px 0;">
                                    <!-- Sections will be rendered here -->
                                </div>
                            </div>
                        </div>

                        <!-- Right Panel - Section Details -->
                        <div class="right-panel flex-1 bg-white">
                            <div class="h-full flex flex-col">
                                <!-- Section Header -->
                                <div class="border-b border-slate-200 p-3 bg-slate-50">
                                    <h5 class="text-sm font-semibold text-slate-900 mb-0" id="sectionTitle">Chọn một section để xem chi tiết</h5>
                                </div>
                                
                                <!-- Section Content -->
                                <div class="flex-1 overflow-auto p-3" id="sectionContent">
                                    <div class="text-center text-slate-400 py-12">
                                        <i data-lucide="info" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                        <p class="text-sm">Chọn một section từ danh sách bên trái để xem các activities</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('moodle-category.partials.course-detail-scripts')

    <!-- Quiz Selection Modal -->
    <div class="modal fade" id="quizSelectionModal" tabindex="-1" aria-labelledby="quizSelectionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="quizSelectionModalLabel">Tạo Quiz từ Exercises</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Quiz Name Input -->
                    <div class="mb-4">
                        <label for="quizNameInput" class="block text-sm font-semibold text-slate-700 mb-2">Tên Quiz</label>
                        <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="quizNameInput" placeholder="Nhập tên quiz...">
                    </div>
                    
                    <div id="quizLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-slate-400"></i>
                        <p class="text-slate-500 mt-2 text-sm">Đang tải danh sách exercises...</p>
                    </div>
                    <div id="quizList" style="display: none;">
                        <div class="flex justify-between items-center mb-4">
                            <h6 class="text-sm font-semibold text-slate-900">Chọn Exercises (có thể chọn nhiều)</h6>
                            <div class="flex gap-2">
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors" onclick="selectAllExercises()">
                                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                    Chọn tất cả
                                </button>
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="deselectAllExercises()">
                                    <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                    Bỏ chọn tất cả
                                </button>
                            </div>
                        </div>
                        
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="exerciseSearchInput" placeholder="Tìm kiếm exercise...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchExercises()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="50">
                                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider">Tên Exercise</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider">Mô tả</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider">Rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody id="quizTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Exercise data will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Exercise pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="exercisePagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                    <div id="quizError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="quizErrorMessage" class="text-sm">Có lỗi xảy ra khi tải danh sách exercises</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" id="createQuizBtn" onclick="createQuizFromSelectedExercises()" disabled>
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tạo Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Exercises Modal -->
    <div class="modal fade" id="activityExercisesModal" tabindex="-1" aria-labelledby="activityExercisesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900 flex items-center gap-2" id="activityExercisesModalLabel">
                        <i data-lucide="list" class="w-5 h-5"></i>
                        Exercises trong Activity
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <div id="activityExercisesLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải exercises...</p>
                    </div>
                    <div id="activityExercisesList" style="display: none;">
                        <div class="mb-4 flex justify-between items-center">
                            <div class="flex gap-2">
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium transition-colors" onclick="saveExerciseOrder()">
                                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                                    Lưu thứ tự
                                </button>
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors" onclick="showAddExercisesModal()">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                    Thêm Exercises
                                </button>
                            </div>
                            <div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700" id="exerciseCount">0 exercises</span>
                            </div>
                        </div>
                        
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="activityExerciseSearchInput" placeholder="Tìm kiếm exercise...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchActivityExercises()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">Thứ tự</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="35%">Tên Exercise</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="activityExercisesTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Exercises will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Activity Exercise pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="activityExercisePagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                    <div id="activityExercisesError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="activityExercisesErrorMessage" class="text-sm">Có lỗi xảy ra khi tải exercises</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Exercises to Activity Modal -->
    <div class="modal fade" id="addExercisesModal" tabindex="-1" aria-labelledby="addExercisesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900 flex items-center gap-2" id="addExercisesModalLabel">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i>
                        Thêm Exercises vào Activity
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <div id="addExercisesLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải danh sách exercises...</p>
                    </div>
                    <div id="addExercisesList" style="display: none;">
                        <div class="mb-4 flex justify-between items-center">
                            <div class="flex gap-2">
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-blue-300 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-50 transition-colors" onclick="selectAllAvailableExercises()">
                                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                    Chọn tất cả
                                </button>
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="deselectAllAvailableExercises()">
                                    <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                    Bỏ chọn tất cả
                                </button>
                            </div>
                            <div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700" id="selectedExercisesCount">0 exercises được chọn</span>
                            </div>
                        </div>
                        
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="addExerciseSearchInput" placeholder="Tìm kiếm exercise...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchAddExercises()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">
                                            <input type="checkbox" id="selectAllAvailableCheckbox" onchange="toggleSelectAllAvailable()" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="40%">Tên Exercise</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody id="availableExercisesTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Available exercises will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Add Exercise pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="addExercisePagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                    <div id="addExercisesError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="addExercisesErrorMessage" class="text-sm">Có lỗi xảy ra khi tải danh sách exercises</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" id="addSelectedExercisesBtn" onclick="addSelectedExercisesToActivity()" disabled>
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Thêm Exercises
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quiz Settings Modal -->
    <div class="modal fade" id="quizSettingsModal" tabindex="-1" aria-labelledby="quizSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900 flex items-center gap-2" id="quizSettingsModalLabel">
                        <i data-lucide="settings" class="w-5 h-5"></i>
                        Cấu hình Quiz
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <form id="quizSettingsForm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Thông tin chung -->
                            <div>
                                <h6 class="font-bold text-blue-600 mb-4 text-sm">Thông tin chung</h6>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Tên bài quiz</label>
                                    <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="quiz_name" name="quiz_name" placeholder="Nhập tên sản phẩm">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Thư mục cha</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="quiz-parent" name="quiz-parent">
                                        <!-- Will be populated dynamically -->
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Trạng thái</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="quiz_status" name="quiz_status">
                                        <option value="0">Ẩn</option>
                                        <option value="1">Hiện</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Điểm -->
                            <div>
                                <h6 class="font-bold text-blue-600 mb-4 text-sm">Điểm</h6>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Số lần làm bài</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="attempts" name="attempts">
                                        <option value="0">Không giới hạn</option>
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                        <option value="4">4</option>
                                        <option value="5">5</option>
                                        <option value="6">6</option>
                                        <option value="7">7</option>
                                        <option value="8">8</option>
                                        <option value="9">9</option>
                                        <option value="10">10</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Cách tính điểm</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="grademethod" name="grademethod">
                                        <option value="1">Lần cao nhất</option>
                                        <option value="2">Điểm trung bình</option>
                                        <option value="3">Thử nghiệm lần đầu</option>
                                        <option value="4">Kiểm tra lần cuối</option>
                                    </select>
                                </div>
                                
                                <h6 class="font-bold text-blue-600 mb-4 mt-6 text-sm">Hành vi câu hỏi</h6>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Hành vi của các câu hỏi như thế nào</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="preferredbehaviour" name="preferredbehaviour">
                                        <option value="adaptive">Adaptive mode</option>
                                        <option value="deferredfeedback">Deferred feedback</option>
                                        <option value="immediatefeedback">Immediate feedback</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                            <!-- Không cho phép truy cập -->
                            <div>
                                <h6 class="font-bold text-blue-600 mb-4 text-sm">Không cho phép truy cập</h6>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Activity completion</label>
                                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" onclick="openActivityCompletionModal()">
                                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                                        Chọn
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Hoạt động hoàn thành -->
                            <div>
                                <h6 class="font-bold text-blue-600 mb-4 text-sm">Hoạt động hoàn thành</h6>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Completion tracking</label>
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white" id="quiz_completion" name="completion">
                                        <option value="0">Không chỉ rõ việc hoàn thành hoạt động</option>
                                        <option value="2" selected>Khi các điều kiện được thỏa mãn, đánh dấu hoạt động như là đã hoàn thành</option>
                                    </select>
                                </div>
                                
                                <div class="flex items-center mb-3 form-check-completionview">
                                    <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" type="checkbox" id="quiz_completionview" name="completionview" value="1" checked>
                                    <label class="ml-2 text-sm text-slate-700" for="quiz_completionview">
                                        Học viên phải xem hoạt động này để hoàn thành nó
                                    </label>
                                </div>
                                
                                <div class="flex items-center mb-3 form-check-completionminattempts">
                                    <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" type="checkbox" id="quiz_completionminattempts" name="completionminattempts" value="1" checked>
                                    <label class="ml-2 text-sm text-slate-700" for="quiz_completionminattempts">
                                        Học sinh cần nộp bài
                                    </label>
                                </div>
                                
                                <div class="flex items-center mb-3 form-check-completionpass">
                                    <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" type="checkbox" id="quiz_completionpass" name="completionpass" value="1">
                                    <label class="ml-2 text-sm text-slate-700" for="quiz_completionpass">
                                        Yêu cầu điểm qua môn
                                    </label>
                                </div>

                                <div class="mt-4">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Điểm để qua</label>
                                    <input type="number" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" name="quiz_grade_pass" id="quiz_grade_pass" value="0.00">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hidden fields -->
                        <input type="hidden" name="availability_item" id="availability-item" class="cmid-must-complete" value="">
                        <input type="hidden" name="availability_folder" id="availability-folder" class="folfer-must-complete" value="">
                        <input type="hidden" name="change_availability" id="change-availability" value="0">
                        <input type="hidden" name="activity_cmid" id="activity-cmid" value="">
                    </form>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="saveQuizSettings()">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Lưu cấu hình
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Completion Modal -->
    <div class="modal fade" id="activityCompletionModal" tabindex="-1" aria-labelledby="activityCompletionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900 flex items-center gap-2" id="activityCompletionModalLabel">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        Chọn tài nguyên cần hoàn thành
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <div id="activityCompletionLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải danh sách activities...</p>
                    </div>
                    <div id="activityCompletionList" style="display: none;">
                        <div>
                            <div>
                                <h6 class="font-bold text-slate-900 mb-3 text-sm">Chọn tài nguyên</h6>
                                <div id="completionResourcesList" class="border border-slate-200 rounded-lg p-4 bg-slate-50" style="max-height: 400px; overflow-y: auto;">
                                    <!-- Resources will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="activityCompletionError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="activityCompletionErrorMessage" class="text-sm">Có lỗi xảy ra khi tải danh sách activities</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="saveActivityCompletion()">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Lưu
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Exam Selection Modal -->
    <div class="modal fade" id="testExamModal" tabindex="-1" aria-labelledby="testExamModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="testExamModalLabel">Chọn Test Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="testExamLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải danh sách test exam...</p>
                    </div>

                    <!-- Error State -->
                    <div id="testExamError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="testExamErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Test Exam List -->
                    <div id="testExamList" style="display: none;">
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="testExamSearchInput" placeholder="Tìm kiếm test exam...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchTestExams()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Tên Test Exam</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Thông tin</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Số rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="testExamTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Test exams will be populated here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Test Exam pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="testExamPagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Exam Details Modal -->
    <div class="modal fade" id="testExamDetailsModal" tabindex="-1" aria-labelledby="testExamDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="testExamDetailsModalLabel">Chi tiết Test Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="testExamDetailsLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải chi tiết test exam...</p>
                    </div>

                    <!-- Error State -->
                    <div id="testExamDetailsError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="testExamDetailsErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Test Exam Details -->
                    <div id="testExamDetailsContent" style="display: none;">
                        <div class="mb-4">
                            <h6 class="font-bold text-blue-600 text-sm">Thông tin Test Exam hiện tại</h6>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Tên Test Exam</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="currentTestExamTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Current test exam will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <h6 class="font-bold text-blue-600 mb-2 text-sm">Thay đổi Test Exam</h6>
                            <p class="text-slate-500 text-xs mb-4">Chọn test exam mới từ danh sách bên dưới:</p>
                            
                            <!-- Search and Filter -->
                            <div class="flex gap-4 mb-4">
                                <div class="flex-1">
                                    <div class="flex">
                                        <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="testExamDetailsSearchInput" placeholder="Tìm kiếm test exam...">
                                        <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchTestExamDetails()">
                                            <i data-lucide="search" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Tên Test Exam</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="availableTestExamTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Available test exams will be populated here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Test Exam Details pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="testExamDetailsPagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="removeTestExamFromActivity()" id="removeTestExamBtn" style="display: none;">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Xóa Test Exam
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Quiz Selection Modal -->
    <div class="modal fade" id="quickQuizModal" tabindex="-1" aria-labelledby="quickQuizModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="quickQuizModalLabel">Chọn Quick Quiz</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="quickQuizLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải danh sách Quick Quiz...</p>
                    </div>

                    <!-- Error State -->
                    <div id="quickQuizError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="quickQuizErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Quick Quiz List -->
                    <div id="quickQuizContent" style="display: none;">
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="quickQuizSearchInput" placeholder="Tìm kiếm quick quiz...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchQuickQuizzes()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Selection Controls -->
                        <div class="flex justify-between items-center mb-4">
                            <div class="flex gap-2">
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="selectAllQuickQuizzes()">
                                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                    Chọn tất cả
                                </button>
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="deselectAllQuickQuizzes()">
                                    <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                    Bỏ chọn tất cả
                                </button>
                            </div>
                            <div>
                                <span id="selectedQuickQuizCount" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">Đã chọn: 0</span>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">
                                            <input type="checkbox" id="selectAllQuickQuizzes" onchange="toggleSelectAllQuickQuizzes(this)" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Tên Quick Quiz</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Số rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Thông tin</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="quickQuizTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Quick Quiz list will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <nav aria-label="Quick Quiz pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="quickQuizPagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" onclick="createSelectedQuickQuizzes()" id="createQuickQuizBtn" disabled>
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tạo Quick Quiz (<span id="selectedCount">0</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Quiz Details Modal -->
    <div class="modal fade" id="quickQuizDetailsModal" tabindex="-1" aria-labelledby="quickQuizDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="quickQuizDetailsModalLabel">Chi tiết Quick Quiz</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="quickQuizDetailsLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải chi tiết Quick Quiz...</p>
                    </div>

                    <!-- Error State -->
                    <div id="quickQuizDetailsError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="quickQuizDetailsErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Quick Quiz Details -->
                    <div id="quickQuizDetailsContent" style="display: none;">
                        <div class="mb-4">
                            <h6 class="font-bold text-blue-600 text-sm">Thông tin Quick Quiz hiện tại</h6>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Tên Quick Quiz</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Số rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Thông tin</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="currentQuickQuizTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Current Quick Quiz will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <h6 class="font-bold text-blue-600 mb-2 text-sm">Thay đổi Quick Quiz</h6>
                            <p class="text-slate-500 text-xs mb-4">Chọn Quick Quiz mới từ danh sách bên dưới:</p>
                            
                            <!-- Search and Filter -->
                            <div class="flex gap-4 mb-4">
                                <div class="flex-1">
                                    <div class="flex">
                                        <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="quickQuizDetailsSearchInput" placeholder="Tìm kiếm quick quiz...">
                                        <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchQuickQuizDetails()">
                                            <i data-lucide="search" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Tên Quick Quiz</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Số rounds</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Thông tin</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="10%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="availableQuickQuizTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Available Quick Quiz will be populated here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Quick Quiz Details pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="quickQuizDetailsPagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="removeQuickQuizFromActivity()" id="removeQuickQuizBtn" style="display: none;">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Xóa Quick Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reading Flow Selection Modal -->
    <div class="modal fade" id="readingFlowModal" tabindex="-1" aria-labelledby="readingFlowModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="readingFlowModalLabel">Chọn Reading Flow</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="readingFlowLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải danh sách Reading Flow...</p>
                    </div>

                    <!-- Error State -->
                    <div id="readingFlowError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="readingFlowErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Reading Flow List -->
                    <div id="readingFlowContent" style="display: none;">
                        <!-- Search and Filter -->
                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <div class="flex">
                                    <input type="text" class="flex-1 px-3 py-2 border border-slate-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="readingFlowSearchInput" placeholder="Tìm kiếm reading flow...">
                                    <button class="px-4 py-2 bg-slate-100 border border-l-0 border-slate-300 rounded-r-lg text-slate-700 hover:bg-slate-200 transition-colors" type="button" onclick="searchReadingFlows()">
                                        <i data-lucide="search" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Selection Controls -->
                        <div class="flex justify-between items-center mb-4">
                            <div class="flex gap-2">
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="selectAllReadingFlows()">
                                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                    Chọn tất cả
                                </button>
                                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 transition-colors" onclick="deselectAllReadingFlows()">
                                    <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                    Bỏ chọn tất cả
                                </button>
                            </div>
                            <div>
                                <span id="selectedReadingFlowCount" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">Đã chọn: 0</span>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">
                                            <input type="checkbox" id="selectAllReadingFlows" onchange="toggleSelectAllReadingFlows(this)" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="30%">Tên Reading Flow</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Slug</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Ngày tạo</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="readingFlowTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Reading Flow list will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <nav aria-label="Reading Flow pagination" class="mt-4">
                            <ul class="pagination justify-center flex gap-1" id="readingFlowPagination">
                                <!-- Pagination will be populated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed" onclick="createSelectedReadingFlows()" id="createReadingFlowBtn" disabled>
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tạo Reading Flow (<span id="selectedReadingFlowCount">0</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reading Flow Details Modal -->
    <div class="modal fade" id="readingFlowDetailsModal" tabindex="-1" aria-labelledby="readingFlowDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="readingFlowDetailsModalLabel">Chi tiết Reading Flow</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <!-- Loading State -->
                    <div id="readingFlowDetailsLoading" class="text-center py-8">
                        <i data-lucide="loader-2" class="w-8 h-8 inline animate-spin text-blue-600"></i>
                        <p class="mt-2 text-slate-600 text-sm">Đang tải chi tiết Reading Flow...</p>
                    </div>

                    <!-- Error State -->
                    <div id="readingFlowDetailsError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" style="display: none;">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            <span id="readingFlowDetailsErrorMessage" class="text-sm"></span>
                        </div>
                    </div>

                    <!-- Reading Flow Details -->
                    <div id="readingFlowDetailsContent" style="display: none;">
                        <div class="mb-4">
                            <h6 class="font-bold text-blue-600 text-sm">Thông tin Reading Flow hiện tại</h6>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Tên Reading Flow</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Slug</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="25%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="currentReadingFlowTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Current Reading Flow will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <h6 class="font-bold text-blue-600 mb-2 text-sm">Thay đổi Reading Flow</h6>
                            <p class="text-slate-500 text-xs">Chọn Reading Flow mới từ danh sách bên dưới:</p>
                        </div>

                        <div class="overflow-x-auto mt-4">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="5%">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="30%">Tên Reading Flow</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="20%">Slug</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="15%">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-700 uppercase tracking-wider" width="30%">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="availableReadingFlowTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Available Reading Flow will be populated here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="removeReadingFlowFromActivity()" id="removeReadingFlowBtn" style="display: none;">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Xóa Reading Flow
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Modal -->
    <div class="modal fade" id="loadingModal" tabindex="-1" aria-labelledby="loadingModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-blue-600 text-white px-6 py-4">
                    <h5 class="modal-title text-lg font-semibold flex items-center gap-2" id="loadingModalTitle">
                        <i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i>
                        <span id="loadingModalTitleText">Đang xử lý...</span>
                    </h5>
                </div>
                <div class="modal-body px-6 py-8 text-center">
                    <i data-lucide="loader-2" class="w-12 h-12 inline animate-spin text-blue-600 mb-4"></i>
                    <div id="loadingModalMessage" class="text-lg font-semibold text-slate-900 mb-2">Đang xóa activity...</div>
                    <div id="loadingModalSubMessage" class="text-sm text-slate-500">Vui lòng chờ trong giây lát...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Shared Notification Modal -->
    <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4" id="notificationModalHeader">
                    <h5 class="modal-title text-lg font-semibold text-slate-900 flex items-center gap-2" id="notificationModalTitle">
                        <i id="notificationModalIcon"></i>
                        <span id="notificationModalTitleText">Thông báo</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-6 py-4">
                    <div id="notificationModalMessage" class="mb-4 text-slate-700"></div>
                    <div id="notificationModalDetails" class="mt-4" style="display: none;">
                        <div class="bg-slate-50 border border-slate-200 rounded-lg">
                            <div class="px-4 py-3 border-b border-slate-200">
                                <h6 class="text-sm font-semibold text-slate-900 mb-0">Chi tiết:</h6>
                            </div>
                            <div class="px-4 py-4">
                                <div id="notificationModalDetailsContent" class="text-sm text-slate-700"></div>
                            </div>
                        </div>
                    </div>
                    <div id="notificationModalProgress" class="mt-4" style="display: none;">
                        <div class="w-full bg-slate-200 rounded-full h-1">
                            <div class="bg-blue-600 h-1 rounded-full transition-all duration-300" id="notificationProgressBar" style="width: 100%;"></div>
                        </div>
                        <small class="text-slate-500 text-xs mt-2 block" id="notificationCountdown">Tự động đóng sau <span id="countdownNumber">3</span> giây</small>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors" id="notificationModalConfirmBtn" style="display: none;">Xác nhận</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons after DOM is loaded and when modals are shown
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        // Reinitialize Lucide icons when Bootstrap modals are shown
        document.addEventListener('shown.bs.modal', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</x-app-layout>