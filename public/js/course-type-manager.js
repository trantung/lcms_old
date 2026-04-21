// Course Type Management JavaScript
class CourseTypeManager {
    constructor() {
        this.courseTypes = [];
        this.currentCourseType = null;
        this.isEditMode = false;
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadCourseTypes();
    }

    bindEvents() {
        // Modal events
        $('#courseTypeModal').on('show.bs.modal', () => {
            this.showCourseTypeList();
        });

        $('#closeCourseTypeModal').on('click', () => {
            this.closeModal();
        });

        $('#cancelCourseTypeBtn').on('click', () => {
            this.closeModal();
        });

        // Form events
        $('#courseTypeForm').on('submit', (e) => {
            e.preventDefault();
            this.saveCourseType();
        });

        $('#addNewCourseTypeBtn').on('click', () => {
            this.showAddForm();
        });

        // Delete modal events
        $('#cancelDeleteCourseTypeBtn').on('click', () => {
            $('#deleteCourseTypeModal').modal('hide');
        });

        $('#confirmDeleteCourseTypeBtn').on('click', () => {
            this.deleteCourseType();
        });
    }

    async loadCourseTypes() {
        try {
            const response = await fetch('/api/course-types', {
                method: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.courseTypes = data.data.data || [];
                this.populateCourseTypeTable();
                this.populateCourseTypeSelect();
            } else {
                this.showError('Không thể tải danh sách loại khóa học');
            }
        } catch (error) {
            console.error('Error loading course types:', error);
            this.showError('Có lỗi xảy ra khi tải danh sách loại khóa học');
        }
    }

    populateCourseTypeTable() {
        const tbody = $('#courseTypeTableBody');
        tbody.empty();

        this.courseTypes.forEach(courseType => {
            const statusBadgeClass = courseType.is_active 
                ? 'bg-green-100 text-green-800' 
                : 'bg-red-100 text-red-800';
            
            const toggleButtonClass = courseType.is_active
                ? 'px-3 py-1.5 text-sm font-medium border border-yellow-600 text-yellow-600 hover:bg-yellow-600 hover:text-white rounded-lg transition-colors'
                : 'px-3 py-1.5 text-sm font-medium border border-green-600 text-green-600 hover:bg-green-600 hover:text-white rounded-lg transition-colors';
            
            const row = `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4">${courseType.name}</td>
                    <td class="px-6 py-4"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">${courseType.code}</span></td>
                    <td class="px-6 py-4 whitespace-nowrap">${courseType.sort_order}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusBadgeClass}">
                            ${courseType.is_active ? 'Hoạt động' : 'Không hoạt động'}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex gap-2">
                            <button class="px-3 py-1.5 text-sm font-medium border border-blue-600 text-blue-600 hover:bg-blue-600 hover:text-white rounded-lg transition-colors" onclick="courseTypeManager.editCourseType(${courseType.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="${toggleButtonClass}" 
                                    onclick="courseTypeManager.toggleStatus(${courseType.id})">
                                <i class="fas fa-${courseType.is_active ? 'pause' : 'play'}"></i>
                            </button>
                            <button class="px-3 py-1.5 text-sm font-medium border border-red-600 text-red-600 hover:bg-red-600 hover:text-white rounded-lg transition-colors" onclick="courseTypeManager.showDeleteModal(${courseType.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            tbody.append(row);
        });
    }

    populateCourseTypeSelect() {
        const select = $('#updateCourseType');
        select.empty();
        select.append('<option value="">Chọn loại khóa học</option>');

        this.courseTypes
            .filter(ct => ct.is_active)
            .sort((a, b) => a.sort_order - b.sort_order)
            .forEach(courseType => {
                select.append(`<option value="${courseType.id}">${courseType.name}</option>`);
            });
    }

    showCourseTypeList() {
        $('#courseTypeForm').hide();
        $('#courseTypeList').show();
        $('#courseTypeModalTitle').text('Quản lý loại khóa học');
    }

    showAddForm() {
        this.isEditMode = false;
        this.currentCourseType = null;
        this.resetForm();
        $('#courseTypeForm').show();
        $('#courseTypeList').hide();
        $('#courseTypeModalTitle').text('Thêm loại khóa học mới');
        $('#courseTypeSubmitText').text('Lưu');
    }

    editCourseType(id) {
        const courseType = this.courseTypes.find(ct => ct.id === id);
        if (!courseType) return;

        this.isEditMode = true;
        this.currentCourseType = courseType;
        this.populateForm(courseType);
        $('#courseTypeForm').show();
        $('#courseTypeList').hide();
        $('#courseTypeModalTitle').text('Chỉnh sửa loại khóa học');
        $('#courseTypeSubmitText').text('Cập nhật');
    }

    populateForm(courseType) {
        $('#courseTypeId').val(courseType.id);
        $('#courseTypeName').val(courseType.name);
        $('#courseTypeCode').val(courseType.code);
        $('#courseTypeDescription').val(courseType.description);
        $('#courseTypeSortOrder').val(courseType.sort_order);
        $('#courseTypeIsActive').val(courseType.is_active ? '1' : '0');
    }

    resetForm() {
        $('#courseTypeForm')[0].reset();
        $('#courseTypeId').val('');
    }

    async saveCourseType() {
        const formData = {
            name: $('#courseTypeName').val(),
            code: $('#courseTypeCode').val(),
            description: $('#courseTypeDescription').val(),
            sort_order: parseInt($('#courseTypeSortOrder').val()) || 0,
            is_active: $('#courseTypeIsActive').val() === '1'
        };

        try {
            const url = this.isEditMode 
                ? `/api/course-types/${this.currentCourseType.id}`
                : '/api/course-types';
            
            const method = this.isEditMode ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess(data.message);
                this.loadCourseTypes();
                this.showCourseTypeList();
            } else {
                const errorData = await response.json();
                this.showError(errorData.message || 'Có lỗi xảy ra khi lưu loại khóa học');
            }
        } catch (error) {
            console.error('Error saving course type:', error);
            this.showError('Có lỗi xảy ra khi lưu loại khóa học');
        }
    }

    async toggleStatus(id) {
        try {
            const response = await fetch(`/api/course-types/${id}/toggle-status`, {
                method: 'PATCH',
                headers: {
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess(data.message);
                this.loadCourseTypes();
            } else {
                this.showError('Có lỗi xảy ra khi cập nhật trạng thái');
            }
        } catch (error) {
            console.error('Error toggling status:', error);
            this.showError('Có lỗi xảy ra khi cập nhật trạng thái');
        }
    }

    showDeleteModal(id) {
        this.currentCourseType = this.courseTypes.find(ct => ct.id === id);
        if (this.currentCourseType) {
            $('#deleteCourseTypeModal').modal('show');
        }
    }

    async deleteCourseType() {
        if (!this.currentCourseType) return;

        try {
            const response = await fetch(`/api/course-types/${this.currentCourseType.id}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess(data.message);
                $('#deleteCourseTypeModal').modal('hide');
                this.loadCourseTypes();
            } else {
                this.showError('Có lỗi xảy ra khi xóa loại khóa học');
            }
        } catch (error) {
            console.error('Error deleting course type:', error);
            this.showError('Có lỗi xảy ra khi xóa loại khóa học');
        }
    }

    closeModal() {
        $('#courseTypeModal').modal('hide');
        this.resetForm();
    }

    getAuthToken() {
        // Get token from localStorage or meta tag
        return localStorage.getItem('auth_token') || $('meta[name="csrf-token"]').attr('content');
    }

    showSuccess(message) {
        // You can replace this with your preferred notification system
        alert('Thành công: ' + message);
    }

    showError(message) {
        // You can replace this with your preferred notification system
        alert('Lỗi: ' + message);
    }
}

// Initialize course type manager when document is ready
let courseTypeManager;
$(document).ready(function() {
    courseTypeManager = new CourseTypeManager();
});

// Function to open course type management modal
function openCourseTypeManagement() {
    $('#courseTypeModal').modal('show');
}
