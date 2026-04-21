<!-- Course Type Management Modal -->
<div id="courseTypeModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="courseTypeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <div class="flex items-center">
                    <i data-lucide="graduation-cap" class="w-5 h-5 text-blue-600 mr-3"></i>
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="courseTypeModalTitle">Quản lý loại khóa học</h5>
                </div>
                <button type="button" id="closeCourseTypeModal" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-4">
                <!-- Add/Edit Form -->
                <form id="courseTypeForm">
                    <input type="hidden" id="courseTypeId" name="id">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tên loại khóa học <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="courseTypeName" 
                                       name="name" 
                                       required
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Nhập tên loại khóa học">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Mã loại khóa học <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="courseTypeCode" 
                                       name="code" 
                                       required
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Nhập mã loại khóa học">
                            </div>
                        </div>
                        
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Thứ tự sắp xếp
                                </label>
                                <input type="number" 
                                       id="courseTypeSortOrder" 
                                       name="sort_order"
                                       min="0"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Nhập thứ tự sắp xếp">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Trạng thái
                                </label>
                                <select id="courseTypeIsActive" 
                                        name="is_active"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="1">Hoạt động</option>
                                    <option value="0">Không hoạt động</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Mô tả
                        </label>
                        <textarea id="courseTypeDescription" 
                                  name="description"
                                  rows="3"
                                  class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Nhập mô tả loại khóa học"></textarea>
                    </div>
                    
                    <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3 -mx-6 -mb-4 mt-6">
                        <button type="button" 
                                id="cancelCourseTypeBtn"
                                class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                            Hủy
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-pink-600 hover:bg-pink-700 text-white rounded-lg text-sm font-medium transition-colors">
                            <span id="courseTypeSubmitText">Lưu</span>
                        </button>
                    </div>
                </form>
                
                <!-- Course Types List -->
                <div id="courseTypeList" class="mt-6" style="display: none;">
                    <div class="flex justify-between items-center mb-4">
                        <h6 class="text-sm font-semibold text-slate-900">Danh sách loại khóa học</h6>
                        <button type="button" id="addNewCourseTypeBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-medium transition-colors">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            Thêm mới
                        </button>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tên</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Mã</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thứ tự</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="courseTypeTableBody" class="bg-white divide-y divide-slate-200">
                                <!-- Data will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Course Type Confirmation Modal -->
<div id="deleteCourseTypeModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="deleteCourseTypeModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <h5 class="modal-title text-lg font-semibold text-slate-900" id="deleteCourseTypeModalLabel">Xóa loại khóa học</h5>
                <button type="button" id="cancelDeleteCourseTypeBtn" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-6 text-center">
                <div class="mb-4">
                    <i data-lucide="alert-triangle" class="w-12 h-12 inline text-red-500"></i>
                </div>
                <p class="text-slate-600">
                    Bạn có chắc chắn muốn xóa loại khóa học này? Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" id="cancelDeleteCourseTypeBtn" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                    Hủy
                </button>
                <button type="button" id="confirmDeleteCourseTypeBtn" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Xóa
                </button>
            </div>
        </div>
    </div>
</div>
