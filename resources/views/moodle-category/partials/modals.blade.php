<!-- Add/Edit Category Modal -->
<div id="categoryModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <h5 class="modal-title text-lg font-semibold text-slate-900" id="modalTitle">Add Category</h5>
                <button type="button" id="closeModal" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-4">
            
            <form id="categoryForm">
                <input type="hidden" id="categoryId" name="id">
                <input type="hidden" id="parentId" name="parent_id" value="0">
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Category Name
                    </label>
                    <input type="text" 
                           id="categoryName" 
                           name="name" 
                           required
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Category Code
                    </label>
                    <input type="text" 
                           id="categoryCode" 
                           name="code"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Description
                    </label>
                    <textarea id="categoryDescription" 
                              name="description"
                              rows="3"
                              class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                </div>
                
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3 -mx-6 -mb-4 mt-6">
                    <button type="button" 
                            id="cancelBtn"
                            class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Save
                    </button>
                </div>
            </form>
            </div>
        </div>
    </div>
</div>

<!-- Update Category Modal -->
<div id="updateCategoryModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="updateCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <div class="flex items-center">
                    <i data-lucide="settings" class="w-5 h-5 text-slate-600 mr-3"></i>
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="updateModalTitle">Cập nhật sản phẩm</h5>
                </div>
                <button type="button" id="closeUpdateModal" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-4">
            
            <form id="updateCategoryForm">
                <input type="hidden" id="updateCategoryId" name="id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Tên sản phẩm <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   id="updateCategoryName" 
                                   name="name" 
                                   required
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Mã sản phẩm
                            </label>
                            <input type="text" 
                                   id="updateCategoryCode" 
                                   name="code"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Thư mục cha
                            </label>
                            <select id="updateCategoryParent" 
                                    name="parent_id"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                <option value="0">Thư mục gốc</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Mô tả sản phẩm
                            </label>
                            <textarea id="updateCategoryDescription" 
                                      name="description"
                                      rows="4"
                                      class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div class="space-y-4">
                        <!-- Commented out readonly fields -->
                    </div>
                </div>
                
                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3 -mx-6 -mb-4 mt-6">
                    <button type="button" 
                            id="cancelUpdateBtn"
                            class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                        Hủy
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-pink-600 hover:bg-pink-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Cập Nhật
                    </button>
                </div>
            </form>
            </div>
        </div>
    </div>
</div>

<!-- Update Course Modal -->
<div id="updateCourseModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="updateCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <div class="flex items-center">
                    <i data-lucide="book" class="w-5 h-5 text-blue-600 mr-3"></i>
                    <h5 class="modal-title text-lg font-semibold text-slate-900" id="updateCourseModalTitle">Cập nhật khóa học</h5>
                </div>
                <button type="button" id="closeUpdateCourseModal" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-4">
                <form id="updateCourseForm" enctype="multipart/form-data">
                    <input type="hidden" id="updateCourseId" name="id">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Left Column -->
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tên khóa học <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="updateCourseFullname" 
                                       name="fullname" 
                                       required
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Mã khóa học
                                </label>
                                <input type="text" 
                                       id="updateCourseIdnumber" 
                                       name="idnumber"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tên rút gọn <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="updateCourseShortname" 
                                       name="shortname" 
                                       required
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Thư mục cha <span class="text-red-500">*</span>
                                </label>
                                <select id="updateCourseCategory" 
                                        name="categoryid" 
                                        required
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="">Chọn thư mục cha</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Loại khóa học
                                </label>
                                <div class="custom-multiselect-container">
                                    <div class="custom-multiselect" id="updateCourseTypeCustom">
                                        <div class="multiselect-input" onclick="toggleMultiselect()">
                                            <span class="placeholder">Chọn loại khóa học</span>
                                            <i data-lucide="chevron-down" class="multiselect-arrow w-4 h-4"></i>
                                        </div>
                                        <div class="multiselect-dropdown" id="multiselectDropdown">
                                            <div class="multiselect-search">
                                                <input type="text" placeholder="Tìm kiếm..." id="multiselectSearch">
                                            </div>
                                            <div class="multiselect-options" id="multiselectOptions">
                                                <!-- Options will be populated by JavaScript -->
                                            </div>
                                        </div>
                                    </div>
                                    <div class="selected-items" id="selectedItems">
                                        <!-- Selected items will be displayed here -->
                                    </div>
                                </div>
                                <small class="block text-xs text-slate-500 mt-1">
                                    Có thể chọn nhiều loại khóa học cho một khóa học
                                </small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Phiên bản
                                </label>
                                <input type="text" 
                                       id="updateCourseVersion" 
                                       name="version"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Mô tả khóa học
                                </label>
                                <textarea id="updateCourseSummary" 
                                          name="summary"
                                          rows="4"
                                          class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Hình ảnh khóa học
                                </label>
                                
                                <!-- Current Image Display -->
                                <div class="mb-4" id="currentCourseImage">
                                    <!-- Will be populated by JavaScript -->
                                </div>
                                
                                <!-- File Upload -->
                                <div class="border border-slate-200 rounded-lg p-4 text-center bg-slate-50" id="courseImagePreview">
                                    <div class="mb-2">
                                        <i data-lucide="upload-cloud" class="w-8 h-8 inline text-slate-400"></i>
                                    </div>
                                    <p class="text-slate-500 text-sm mb-2">Thêm các tập tin bằng cách kéo thả</p>
                                    <input type="file" 
                                           id="updateCourseImage" 
                                           name="courseImage" 
                                           accept="image/*"
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <small class="block text-xs text-slate-500 mt-2">
                                        Accepted file types: .gif, .jpg, .png<br>
                                        Kích thước tối đa: 250MB
                                    </small>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Trạng thái
                                </label>
                                <select id="updateCourseVisible" 
                                        name="visible"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="1">Hiển thị</option>
                                    <option value="0">Ẩn</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Cho phép xem trước
                                </label>
                                <div class="flex items-center">
                                    <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" 
                                           type="checkbox" 
                                           id="updateCourseAllowPreview" 
                                           name="allow_preview" 
                                           value="1">
                                    <label class="ml-2 text-sm text-slate-700" for="updateCourseAllowPreview">
                                        Cho phép học sinh xem khóa học dù chưa đăng ký
                                    </label>
                                </div>
                                <small class="block text-xs text-slate-500 mt-1">
                                    Nếu bật, học sinh có thể xem khóa học mà không cần đăng ký
                                </small>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Số giờ học dự kiến
                                </label>
                                <input type="number"
                                       min="0"
                                       id="updateCourseStudyHours"
                                       name="study_hours"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Nhập tổng số giờ học (ví dụ: 40)">
                                <small class="block text-xs text-slate-500 mt-1">
                                    Để trống nếu khóa học không có quy định số giờ cụ thể
                                </small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Ngày bắt đầu khóa học
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="col-span-2">
                                        <input type="date" 
                                               id="updateCourseStartdate" 
                                               name="startdate"
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <input type="time" 
                                               id="updateCourseStarttime" 
                                               name="starttime"
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Ngày kết thúc khóa học
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="col-span-2">
                                        <input type="date" 
                                               id="updateCourseEnddate" 
                                               name="enddate"
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <input type="time" 
                                               id="updateCourseEndtime" 
                                               name="endtime"
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Định dạng
                                </label>
                                <select id="updateCourseFormat" 
                                        name="format"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="topics">Định dạng chủ đề</option>
                                    <option value="weeks">Định dạng tuần</option>
                                    <option value="social">Định dạng xã hội</option>
                                    <option value="singleactivity">Hoạt động đơn</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Bắt buộc ngôn ngữ
                                </label>
                                <select id="updateCourseLang" 
                                        name="lang"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="">Không bắt buộc</option>
                                    <option value="vi">Tiếng Việt</option>
                                    <option value="en">English</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Dung lượng tối đa được tải lên
                                </label>
                                <select id="updateCourseMaxbytes" 
                                        name="maxbytes"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                                    <option value="0">Hệ thống giới hạn đăng tải (250MB)</option>
                                    <option value="1048576">1MB</option>
                                    <option value="2097152">2MB</option>
                                    <option value="5242880">5MB</option>
                                    <option value="10485760">10MB</option>
                                    <option value="20971520">20MB</option>
                                    <option value="52428800">50MB</option>
                                    <option value="104857600">100MB</option>
                                    <option value="262144000">250MB</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3 -mx-6 -mb-4 mt-6">
                        <button type="button" 
                                id="cancelUpdateCourseBtn"
                                class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                            Hủy
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-pink-600 hover:bg-pink-700 text-white rounded-lg text-sm font-medium transition-colors">
                            Cập Nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Category Confirmation Modal -->
<div id="deleteModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <h5 class="modal-title text-lg font-semibold text-slate-900" id="deleteModalLabel">Xóa thư mục</h5>
                <button type="button" id="cancelDeleteBtn" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-6 text-center">
                <div class="mb-4">
                    <i data-lucide="alert-triangle" class="w-12 h-12 inline text-red-500"></i>
                </div>
                <p class="text-slate-600">
                    Bạn có chắc chắn muốn xóa thư mục này? Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" id="cancelDeleteBtn" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                    Hủy
                </button>
                <button type="button" id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Xóa
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Course Confirmation Modal -->
<div id="deleteCourseModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="deleteCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-slate-50 border-b border-slate-200 px-6 py-4">
                <h5 class="modal-title text-lg font-semibold text-slate-900" id="deleteCourseModalLabel">Xóa khóa học</h5>
                <button type="button" id="cancelDeleteCourseBtn" class="btn-close text-slate-400 hover:text-slate-600 transition-colors" aria-label="Close">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body px-6 py-6 text-center">
                <div class="mb-4">
                    <i data-lucide="alert-triangle" class="w-12 h-12 inline text-red-500"></i>
                </div>
                <p class="text-slate-600">
                    Bạn có chắc chắn muốn xóa khóa học này? Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" id="cancelDeleteCourseBtn" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-100 transition-colors">
                    Hủy
                </button>
                <button type="button" id="confirmDeleteCourseBtn" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Xóa
                </button>
            </div>
        </div>
    </div>
</div>