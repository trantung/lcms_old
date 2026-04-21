<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>AI Training</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">OpenAI Context</h1>
            <p class="text-slate-500 mt-1">Quản lý danh sách AI Training contexts</p>
        </div>
    </x-slot>
 
    @include('open_ai_context.partials.styles')
    @php
        $user_id = Auth::user()->id ?? null;
    @endphp
    <div id="user-data" data-user-id="{{ $user_id }}"></div>
    
    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-slate-800">OpenAI Context</h2>
                    <div class="flex items-center gap-3">
                        <button type="button" onclick="openCategoryModal()" class="flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm">
                            <i data-lucide="tags" class="w-4 h-4"></i>
                            Quản lý Category
                        </button>
                        <a href="{{ route('open_ai_context.create') }}" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            Thêm mới
                        </a>
                    </div>
                </div>
                
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Prompt</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">System role</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">User role</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Ngày tạo</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($openAiContexts as $context)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">{{ $context->id }}</td>
                                        <td class="px-6 py-4 text-sm text-slate-900">{{ $context->prompt }}</td>
                                        <td class="px-6 py-4 text-sm text-slate-900">{{ $context->system_role }}</td>
                                        <td class="px-6 py-4 text-sm text-slate-900">{{ $context->user_role }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">{{ $context->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('open_ai_context.edit', $context->id) }}" class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg text-sm font-medium transition-colors">
                                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                    Sửa
                                                </a>
                                                <form action="{{ route('open_ai_context.destroy', $context->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa?')" style="display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="flex items-center gap-1.5 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-sm font-medium transition-colors">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                        Xóa
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center">
                                            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                            <p class="text-slate-500">Không có dữ liệu</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    @if($openAiContexts->hasPages())
                        <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                            <div class="flex justify-center">
                                {{ $openAiContexts->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Category Management Modal -->
    <div id="categoryModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="categoryModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeCategoryModal()"></div>
            <!-- Modal content -->
            <div class="relative inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full z-50">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h5 class="text-lg font-bold text-slate-900" id="categoryModalLabel">Quản lý Category</h5>
                        <button type="button" onclick="closeCategoryModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    
                    <!-- Add Category Form -->
                    <div class="bg-slate-50 rounded-lg p-4 mb-4">
                        <h6 class="text-sm font-semibold text-slate-700 mb-3">Thêm Category Mới</h6>
                        <form id="addCategoryForm">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="md:col-span-5">
                                    <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="categoryName" placeholder="Tên category" required>
                                </div>
                                <div class="md:col-span-3">
                                    <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="categoryStatus">
                                        <option value="1">Hoạt động</option>
                                        <option value="0">Không hoạt động</option>
                                    </select>
                                </div>
                                <div class="md:col-span-4">
                                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center justify-center gap-2">
                                        <i data-lucide="plus" class="w-4 h-4"></i>
                                        Thêm
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Categories List -->
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="bg-slate-50 px-4 py-3 border-b border-slate-200">
                            <h6 class="text-sm font-semibold text-slate-700">Danh sách Category</h6>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tên</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Ngày tạo</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="categoriesTableBody" class="bg-white divide-y divide-slate-200">
                                    <!-- Categories will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="editCategoryModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeEditCategoryModal()"></div>
            <!-- Modal content -->
            <div class="relative inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full z-50">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h5 class="text-lg font-bold text-slate-900" id="editCategoryModalLabel">Sửa Category</h5>
                        <button type="button" onclick="closeEditCategoryModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <form id="editCategoryForm">
                        <input type="hidden" id="editCategoryId">
                        <div class="mb-4">
                            <label for="editCategoryName" class="block text-sm font-semibold text-slate-700 mb-2">Tên Category</label>
                            <input type="text" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="editCategoryName" required>
                        </div>
                        <div class="mb-4">
                            <label for="editCategoryStatus" class="block text-sm font-semibold text-slate-700 mb-2">Trạng thái</label>
                            <select class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="editCategoryStatus">
                                <option value="1">Hoạt động</option>
                                <option value="0">Không hoạt động</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="bg-slate-50 px-6 py-4 flex justify-end gap-3">
                    <button type="button" onclick="closeEditCategoryModal()" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                        Hủy
                    </button>
                    <button type="button" onclick="updateCategory()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Cập nhật
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Contexts Modal -->
    <div id="categoryContextsModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="categoryContextsModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeCategoryContextsModal()"></div>
            <!-- Modal content -->
            <div class="relative inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-7xl sm:w-full z-50">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h5 class="text-lg font-bold text-slate-900" id="categoryContextsModalLabel">Danh sách Context theo Category</h5>
                        <button type="button" onclick="closeCategoryContextsModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <div id="categoryContextsContent">
                        <!-- Contexts will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        // Modal functions for Tailwind CSS modals
        function openCategoryModal() {
            document.getElementById('categoryModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof loadCategories === 'function') {
                loadCategories();
            }
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeCategoryModal() {
            document.getElementById('categoryModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function closeEditCategoryModal() {
            document.getElementById('editCategoryModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function closeCategoryContextsModal() {
            document.getElementById('categoryContextsModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        // Close modals on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCategoryModal();
                closeEditCategoryModal();
                closeCategoryContextsModal();
            }
        });
    </script>

    @include('open_ai_context.partials.scripts')
    @include('open_ai_context.partials.category-scripts')
</x-app-layout>
