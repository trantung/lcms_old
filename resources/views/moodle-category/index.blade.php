<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Danh sách sản phẩm</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Danh sách sản phẩm</h1>
            <p class="text-slate-500 mt-1">Quản lý danh mục và khóa học</p>
        </div>
    </x-slot>

    @include('moodle-category.partials.styles')

    <div class="p-8">
        <div class="w-full mx-auto">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <!-- Header with back button and settings -->
                    <div class="flex justify-between items-center mb-6">
                        <div class="flex items-center">
                            <button onclick="history.back()" class="mr-4 p-2 hover:bg-slate-100 rounded-lg transition-colors">
                                <i data-lucide="arrow-left" class="w-5 h-5 text-slate-600"></i>
                            </button>
                            <h2 class="text-2xl font-bold text-slate-900">Danh sách sản phẩm</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" 
                                    class="inline-flex items-center gap-2 px-4 py-2 border border-blue-300 text-blue-600 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors" 
                                    onclick="openCourseTypeManagement()">
                                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                                Quản lý loại khóa học
                            </button>
                        </div>
                    </div>

                    <!-- Search and Add Product Section -->
                    <div class="mb-6">
                        <div class="flex items-end gap-4">
                            <div class="flex-1">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tên sản phẩm
                                </label>
                                <input type="text" 
                                       id="searchInput"
                                       placeholder="Nhập tên/ Mã sản phẩm" 
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <button id="addProductBtn" 
                                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    Sản Phẩm
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content Area -->
                    <div class="flex border border-slate-200 rounded-lg overflow-hidden shadow-sm" style="height: 600px;">
                        <!-- Left Panel - Category Tree -->
                        <div class="left-panel border-r border-slate-200 bg-slate-50 category-tree-container" style="width: 600px; min-width: 400px; max-width: 600px;">
                            <div class="h-full overflow-auto">
                                <div id="categoryTree" style="padding: 8px 0;">
                                    <!-- Loading indicator -->
                                    <div id="loadingCategories" class="text-center py-5">
                                        <i data-lucide="loader-2" class="w-6 h-6 inline animate-spin text-slate-400"></i>
                                        <p class="text-slate-500 mt-2 text-sm">Loading categories...</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Panel - Course List -->
                        <div class="right-panel flex-1 bg-white" style="min-width: 0;">
                            <div class="p-3 h-full overflow-auto">
                                <div id="courseList">
                                    <div class="text-center py-12 text-slate-400">
                                        <i data-lucide="folder-open" class="w-16 h-16 mx-auto mb-3 text-slate-300"></i>
                                        <p class="text-sm">Select a category to view courses</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('moodle-category.partials.modals')
    @include('moodle-category.partials.course-type-modals')
    @include('moodle-category.partials.scripts')

    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</x-app-layout>
