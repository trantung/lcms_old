<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Students List</span>
            </nav>
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Students List</h1>
                    <p class="text-slate-500 mt-1">Quản lý danh sách học sinh</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        {{ Auth::guard('lumos')->user()->name }}
                    </span>
                    <a href="{{ route('lumos.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                        Dashboard
                    </a>
                    <form method="POST" action="{{ route('lumos.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="w-full mx-auto">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h3 class="text-xl font-bold text-slate-800 mb-6">Students</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">#</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Code</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Email</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Phone</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Birthday</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Gender</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($students as $student)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-900">{{ $student->name }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->code }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->email }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->phone }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->birthday ? \Carbon\Carbon::parse($student->birthday)->format('d/m/Y') : '-' }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm">
                                        @if($student->gender)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                {{ ucfirst($student->gender) }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm">
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg text-sm font-medium transition-colors" onclick="openAssignActivityModal({{ $student->id }}, '{{ addslashes($student->name) }}')">
                                            <i data-lucide="list-checks" class="w-4 h-4"></i>
                                            Giao bài tập
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center">
                                        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                        <p class="text-slate-500">No students found</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    @if(method_exists($students, 'links'))
                        <div class="mt-6 pt-4 border-t border-slate-200">
                            <div class="flex justify-center">
                                {{ $students->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Assign Activity -->
    <div id="assignActivityModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="assignActivityModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeAssignActivityModal()"></div>
            
            <!-- Modal content -->
            <div class="relative inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full z-50">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h5 class="text-lg font-bold text-slate-900" id="assignActivityModalLabel">
                            Giao bài tập cho <span id="studentNameDisplay"></span>
                        </h5>
                        <button type="button" onclick="closeAssignActivityModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    
                    <div class="modal-body">
                        <!-- Step 1: Choose assignment type -->
                        <div id="assignmentTypeSection">
                            <h6 class="text-sm font-semibold text-slate-700 mb-4">Chọn loại bài tập:</h6>
                            <div class="grid grid-cols-2 gap-4">
                                <button type="button" onclick="selectAssignmentType('reading')" class="p-6 border-2 border-slate-300 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors text-left">
                                    <i data-lucide="book-open" class="w-8 h-8 text-blue-600 mb-2"></i>
                                    <h6 class="font-semibold text-slate-900 mb-1">Giao bài tập Reading</h6>
                                    <p class="text-xs text-slate-500">Chọn bài đọc từ danh sách có sẵn</p>
                                </button>
                                <button type="button" onclick="selectAssignmentType('mock')" class="p-6 border-2 border-slate-300 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors text-left">
                                    <i data-lucide="clipboard-list" class="w-8 h-8 text-blue-600 mb-2"></i>
                                    <h6 class="font-semibold text-slate-900 mb-1">Giao bài tập Phòng luyện</h6>
                                    <p class="text-xs text-slate-500">Chọn bài thi từ phòng luyện IELTS</p>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Step 2: Reading Assignment -->
                        <div id="readingSection" class="hidden">
                            <button class="inline-flex items-center gap-2 px-3 py-2 mb-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors" onclick="showAssignmentType()">
                                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                                Quay lại
                            </button>
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">Chọn bài Reading:</h6>
                            <div id="readingsList" class="max-h-96 overflow-y-auto border border-slate-300 rounded-lg p-4 bg-slate-50 space-y-2">
                                <!-- Readings will be loaded here -->
                            </div>
                        </div>
                        
                        <!-- Step 2: Mock Contest Assignment -->
                        <div id="mockContestSection" class="hidden">
                            <button class="inline-flex items-center gap-2 px-3 py-2 mb-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors" onclick="showAssignmentType()">
                                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                                Quay lại
                            </button>
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Lọc theo loại:</label>
                                <select id="contestTypeFilter" onchange="loadMockContests()" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="2,3">Tất cả (Practice & Full Test)</option>
                                    <option value="2">Practice (2)</option>
                                    <option value="3">Full Test (3)</option>
                                </select>
                            </div>
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">Chọn bài thi:</h6>
                            <div id="mockContestsList" class="max-h-96 overflow-y-auto border border-slate-300 rounded-lg p-4 bg-slate-50 space-y-2">
                                <!-- Mock contests will be loaded here -->
                            </div>
                        </div>
                        
                        <!-- Old sections for backward compatibility (Phòng luyện - old way) -->
                        <div id="coursesSection" class="hidden">
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">Chọn khóa học:</h6>
                            <div id="coursesList" class="space-y-2">
                                <!-- Courses will be loaded here -->
                            </div>
                        </div>
                        
                        <div id="activitiesSection" class="hidden">
                            <button class="inline-flex items-center gap-2 px-3 py-2 mb-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors" onclick="showCourses()">
                                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                                Quay lại danh sách khóa học
                            </button>
                            <h6 class="text-sm font-semibold text-slate-700 mb-3">
                                Chọn bài tập từ khóa học: <span id="courseNameDisplay"></span>
                            </h6>
                            <form id="assignActivityForm">
                                <input type="hidden" id="selectedStudentId" name="student_id">
                                <input type="hidden" id="selectedCourseId" name="course_id">
                                <input type="hidden" id="teacherId" name="teacher_id" value="{{ Auth::guard('lumos')->user()->id }}">
                                
                                <div id="activitiesList" class="max-h-96 overflow-y-auto border border-slate-300 rounded-lg p-4 bg-slate-50">
                                    <!-- Activities will be loaded here -->
                                </div>
                                
                                <div class="mt-4 flex justify-between items-center">
                                    <div>
                                        <small class="text-slate-500">Đã chọn: <span id="selectedCount" class="font-semibold">0</span> bài tập</small>
                                    </div>
                                    <button type="button" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors" onclick="submitAssignments()">
                                        <i data-lucide="save" class="w-4 h-4"></i>
                                        Lưu
                                    </button>
                                </div>
                            </form>
                        </div>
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

        let currentStudentId = null;
        let currentStudentName = '';
        let currentEmsCourseId = null;
        
        function openAssignActivityModal(studentId, studentName) {
            currentStudentId = studentId;
            currentStudentName = studentName;
            currentEmsCourseId = null;
            
            document.getElementById('studentNameDisplay').textContent = studentName;
            document.getElementById('selectedStudentId').value = studentId;
            
            // Show assignment type selection, hide all other sections
            showAssignmentType();
            
            // Show modal
            const modal = document.getElementById('assignActivityModal');
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            
            // Re-initialize icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        
        function showAssignmentType() {
            document.getElementById('assignmentTypeSection').classList.remove('hidden');
            document.getElementById('readingSection').classList.add('hidden');
            document.getElementById('mockContestSection').classList.add('hidden');
            document.getElementById('coursesSection').classList.add('hidden');
            document.getElementById('activitiesSection').classList.add('hidden');
        }
        
        function selectAssignmentType(type) {
            if (type === 'reading') {
                document.getElementById('assignmentTypeSection').classList.add('hidden');
                document.getElementById('readingSection').classList.remove('hidden');
                loadReadings();
            } else if (type === 'mock') {
                document.getElementById('assignmentTypeSection').classList.add('hidden');
                document.getElementById('mockContestSection').classList.remove('hidden');
                loadMockContests();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        
        function loadReadings() {
            document.getElementById('readingsList').innerHTML = '<div class="text-center p-3"><i data-lucide="loader-2" class="w-5 h-5 inline animate-spin text-slate-400"></i> <span class="text-slate-500">Đang tải danh sách bài Reading...</span></div>';
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            fetch(`{{ route('lumos.readings') }}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200 && result.data && result.data.length > 0) {
                    let html = '';
                    result.data.forEach(reading => {
                        html += `
                            <div class="p-4 border border-slate-300 rounded-lg bg-white hover:bg-blue-50 transition-colors">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h6 class="font-semibold text-slate-900 mb-1">${reading.title || 'N/A'}</h6>
                                        <p class="text-xs text-slate-500">ID: ${reading.id} | Tạo: ${reading.created_at || 'N/A'}</p>
                                        <div class="mt-3">
                                            <label class="flex items-center gap-2 mb-2">
                                                <input type="checkbox" id="has_deadline_reading_${reading.id}" onchange="toggleDeadlineInput('reading', ${reading.id})" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                                <span class="text-xs font-medium text-slate-700">Có deadline</span>
                                            </label>
                                            <div id="deadline_container_reading_${reading.id}" class="hidden">
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Deadline (Y-m-d):</label>
                                                <input type="date" id="deadline_reading_${reading.id}" class="w-full px-2 py-1 border border-slate-300 rounded text-sm">
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="assignReading(${reading.id})" class="ml-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                        Giao bài
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    document.getElementById('readingsList').innerHTML = html;
                    
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                } else {
                    document.getElementById('readingsList').innerHTML = '<div class="text-center p-3 text-slate-400">Không có bài Reading nào</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('readingsList').innerHTML = '<div class="text-center p-3 text-red-600">Có lỗi xảy ra khi tải danh sách bài Reading</div>';
            });
        }
        
        function loadMockContests() {
            const contestType = document.getElementById('contestTypeFilter').value;
            document.getElementById('mockContestsList').innerHTML = '<div class="text-center p-3"><i data-lucide="loader-2" class="w-5 h-5 inline animate-spin text-slate-400"></i> <span class="text-slate-500">Đang tải danh sách bài thi...</span></div>';
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            fetch(`{{ route('lumos.mock-contests') }}?contestType=${contestType}&page=1&limit=50`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200 && result.data && result.data.length > 0) {
                    let html = '';
                    result.data.forEach(contest => {
                        const contestTypeLabel = contest.contestType === 2 ? 'Practice' : contest.contestType === 3 ? 'Full Test' : 'Unknown';
                        const contestIdEscaped = contest._id.replace(/'/g, "\\'");
                        const contestIdSafe = contest._id.replace(/[^a-zA-Z0-9]/g, '_');
                        html += `
                            <div class="p-4 border border-slate-300 rounded-lg bg-white hover:bg-blue-50 transition-colors">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h6 class="font-semibold text-slate-900 mb-1">${contest.name || 'N/A'}</h6>
                                        <p class="text-xs text-slate-500">Loại: ${contestTypeLabel} (${contest.contestType})</p>
                                        <div class="mt-3">
                                            <label class="flex items-center gap-2 mb-2">
                                                <input type="checkbox" id="has_deadline_mock_${contestIdSafe}" onchange="toggleDeadlineInput('mock', '${contestIdSafe}')" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                                <span class="text-xs font-medium text-slate-700">Có deadline</span>
                                            </label>
                                            <div id="deadline_container_mock_${contestIdSafe}" class="hidden">
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Deadline (Y-m-d):</label>
                                                <input type="date" id="deadline_mock_${contestIdSafe}" class="w-full px-2 py-1 border border-slate-300 rounded text-sm">
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="assignMockContest('${contestIdEscaped}', '${contest.name.replace(/'/g, "\\'")}', ${contest.contestType})" class="ml-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                        Giao bài
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    document.getElementById('mockContestsList').innerHTML = html;
                    
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                } else {
                    document.getElementById('mockContestsList').innerHTML = '<div class="text-center p-3 text-slate-400">Không có bài thi nào</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('mockContestsList').innerHTML = '<div class="text-center p-3 text-red-600">Có lỗi xảy ra khi tải danh sách bài thi</div>';
            });
        }
        
        function toggleDeadlineInput(type, id) {
            const checkbox = document.getElementById(`has_deadline_${type}_${id}`);
            const container = document.getElementById(`deadline_container_${type}_${id}`);
            
            // Nếu vì lý do gì đó không tìm thấy elements thì thoát sớm để tránh lỗi JS
            if (!checkbox || !container) {
                return;
            }
            
            if (checkbox.checked) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                // Clear deadline input when unchecked
                const deadlineInput = document.getElementById(`deadline_${type}_${id}`);
                if (deadlineInput) {
                    deadlineInput.value = '';
                }
            }
        }
        
        function assignReading(readingId) {
            const checkbox = document.getElementById(`has_deadline_reading_${readingId}`);
            const deadlineInput = document.getElementById(`deadline_reading_${readingId}`);
            const deadline = (checkbox && checkbox.checked && deadlineInput) ? deadlineInput.value : null;
            
            const formData = {
                student_id: currentStudentId,
                reading_id: readingId,
                deadline: deadline
            };
            
            fetch(`{{ route('lumos.assign-reading') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200) {
                    alert('Giao bài Reading thành công!');
                    closeAssignActivityModal();
                    location.reload();
                } else {
                    alert('Lỗi: ' + (result.message || 'Có lỗi xảy ra'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi giao bài Reading');
            });
        }
        
        function assignMockContest(contestId, contestName, contestType) {
            // Get the sanitized ID for DOM element
            const sanitizedId = contestId.replace(/[^a-zA-Z0-9]/g, '_');
            const checkbox = document.getElementById(`has_deadline_mock_${sanitizedId}`);
            const deadlineInput = document.getElementById(`deadline_mock_${sanitizedId}`);
            const deadline = (checkbox && checkbox.checked && deadlineInput) ? deadlineInput.value : null;
            
            const formData = {
                student_id: currentStudentId,
                contest_id: contestId,
                contest_name: contestName,
                contest_type: contestType,
                deadline: deadline
            };
            
            fetch(`{{ route('lumos.assign-mock-contest') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200) {
                    alert('Giao bài Phòng luyện thành công!');
                    closeAssignActivityModal();
                    location.reload();
                } else {
                    alert('Lỗi: ' + (result.message || 'Có lỗi xảy ra'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi giao bài Phòng luyện');
            });
        }

        function closeAssignActivityModal() {
            const modal = document.getElementById('assignActivityModal');
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        
        function showCourses() {
            document.getElementById('coursesSection').classList.remove('hidden');
            document.getElementById('activitiesSection').classList.add('hidden');
        }
        
        function showActivities() {
            document.getElementById('coursesSection').classList.add('hidden');
            document.getElementById('activitiesSection').classList.remove('hidden');
        }
        
        function loadStudentCourses(studentId) {
            // Show loading
            document.getElementById('coursesList').innerHTML = '<div class="text-center p-3"><i data-lucide="loader-2" class="w-5 h-5 inline animate-spin text-slate-400"></i> <span class="text-slate-500">Đang tải danh sách khóa học...</span></div>';
            
            // Re-initialize icons to show spinner
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Call API to get student courses
            fetch(`{{ route('lumos.student-courses') }}?student_id=${studentId}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200 && result.data && result.data.length > 0) {
                    let html = '';
                    result.data.forEach(course => {
                        const courseNameEscaped = course.name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        html += `
                            <button type="button" class="w-full text-left p-4 border border-slate-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 transition-colors" 
                                    onclick="selectCourse(${course.id}, '${courseNameEscaped}', ${course.ems_course_id})">
                                <div class="flex items-center gap-3">
                                    ${course.thumbnail ? `<img src="${course.thumbnail}" alt="${course.name}" class="w-12 h-12 object-cover rounded-lg">` : '<i data-lucide="book" class="w-8 h-8 text-slate-400"></i>'}
                                    <div class="flex-1">
                                        <strong class="text-slate-900 block">${course.name}</strong>
                                        ${course.description ? `<small class="text-slate-500 block mt-1">${course.description.substring(0, 100)}${course.description.length > 100 ? '...' : ''}</small>` : ''}
                                    </div>
                                </div>
                            </button>
                        `;
                    });
                    document.getElementById('coursesList').innerHTML = html;
                    
                    // Re-initialize icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                } else {
                    document.getElementById('coursesList').innerHTML = '<div class="text-center p-3 text-slate-400">Không có khóa học nào</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('coursesList').innerHTML = '<div class="text-center p-3 text-red-600">Có lỗi xảy ra khi tải danh sách khóa học</div>';
            });
        }
        
        function selectCourse(courseId, courseName, emsCourseId) {
            document.getElementById('selectedCourseId').value = courseId;
            document.getElementById('courseNameDisplay').textContent = courseName;
            currentEmsCourseId = emsCourseId;
            
            showActivities();
            loadCourseActivities(currentStudentId, emsCourseId);
            
            // Re-initialize icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        
        function loadCourseActivities(studentId, courseId) {
            // Show loading
            document.getElementById('activitiesList').innerHTML = '<div class="text-center p-3"><i data-lucide="loader-2" class="w-5 h-5 inline animate-spin text-slate-400"></i> <span class="text-slate-500">Đang tải danh sách bài tập...</span></div>';
            
            // Re-initialize icons to show spinner
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Call API to get course activities
            fetch(`{{ route('lumos.course-activities') }}?student_id=${studentId}&course_id=${courseId}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200 && result.data && result.data.activities && result.data.activities.length > 0) {
                    let html = '';
                    
                    // Group activities by section
                    const activitiesBySection = {};
                    result.data.activities.forEach(activity => {
                        const sectionKey = activity.section_id || 'other';
                        if (!activitiesBySection[sectionKey]) {
                            activitiesBySection[sectionKey] = {
                                section_id: activity.section_id,
                                section_name: activity.section_name || 'Khác',
                                activities: []
                            };
                        }
                        activitiesBySection[sectionKey].activities.push(activity);
                    });
                    
                    // Display activities grouped by section
                    Object.values(activitiesBySection).forEach((section, sectionIndex) => {
                        html += `
                            <div class="mb-4 border border-slate-200 rounded-lg overflow-hidden">
                                <div class="bg-slate-100 px-4 py-3 border-b border-slate-200">
                                    <strong class="text-slate-700">${section.section_name}</strong>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-200 text-slate-700 ml-2">
                                        ${section.activities.length} bài tập
                                    </span>
                                </div>
                                <div class="p-4 space-y-3">
                        `;
                        
                        section.activities.forEach(activity => {
                            const activityType = activity.modname || 'unknown';
                            const typeBadgeClass = {
                                'stepbystep': 'bg-blue-100 text-blue-800',
                                'quickquiz': 'bg-green-100 text-green-800',
                                'testexam': 'bg-amber-100 text-amber-800',
                                'hvp': 'bg-blue-100 text-blue-800',
                                'checkmatepdf': 'bg-slate-100 text-slate-800',
                                'readingflow': 'bg-red-100 text-red-800'
                            }[activityType] || 'bg-slate-100 text-slate-800';
                            
                            const checked = activity.is_assigned ? 'checked' : '';
                            const assignedBadge = activity.is_assigned ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 ml-2">Đã giao</span>' : '';
                            const deadlineValue = activity.deadline || '';
                            
                            // Format deadline for display
                            let deadlineDisplay = '';
                            if (activity.deadline) {
                                try {
                                    const deadlineDate = new Date(activity.deadline);
                                    const now = new Date();
                                    const isOverdue = deadlineDate < now;
                                    const dateStr = deadlineDate.toLocaleDateString('vi-VN', {
                                        day: '2-digit',
                                        month: '2-digit',
                                        year: 'numeric',
                                        hour: '2-digit',
                                        minute: '2-digit'
                                    });
                                    const badgeClass = isOverdue ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800';
                                    deadlineDisplay = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${badgeClass} ml-2" title="Deadline: ${dateStr}">
                                        <i data-lucide="clock" class="w-3 h-3 mr-1"></i> ${dateStr}
                                    </span>`;
                                } catch (e) {
                                    deadlineDisplay = '';
                                }
                            }
                            
                            html += `
                                <div class="border border-slate-200 rounded-lg p-3 bg-white">
                                    <div class="flex items-start">
                                        <input class="activity-checkbox w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500 mt-1" 
                                               type="checkbox" name="activities[]" 
                                               value="${activity.id}" id="activity_${activity.id}" ${checked}
                                               onchange="toggleActivityDeadline(${activity.id})">
                                        <label class="ml-3 flex-1 cursor-pointer" for="activity_${activity.id}">
                                            <strong class="text-slate-900 block">${activity.name}</strong>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${typeBadgeClass}">${activityType}</span>
                                                ${assignedBadge}
                                                ${deadlineDisplay}
                                            </div>
                                        </label>
                                    </div>
                                    <div class="deadline-input ml-7 mt-3" id="deadline_${activity.id}" style="display: ${checked ? 'block' : 'none'};">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Thời hạn hoàn thành:</label>
                                        <input type="datetime-local" 
                                               class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                               name="deadline_${activity.id}" 
                                               id="deadline_input_${activity.id}"
                                               value="${deadlineValue}"
                                               style="max-width: 300px;">
                                        <small class="text-slate-400 block mt-1">Để trống nếu không có deadline</small>
                                    </div>
                                </div>
                            `;
                        });
                        
                        html += `
                                </div>
                            </div>
                        `;
                    });
                    
                    document.getElementById('activitiesList').innerHTML = html;
                    updateSelectedCount();
                    
                    // Re-initialize icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                } else {
                    document.getElementById('activitiesList').innerHTML = '<div class="text-center p-3 text-slate-400">Không có bài tập nào trong khóa học này</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('activitiesList').innerHTML = '<div class="text-center p-3 text-red-600">Có lỗi xảy ra khi tải danh sách bài tập</div>';
            });
        }
        
        function toggleActivityDeadline(activityId) {
            const checkbox = document.getElementById(`activity_${activityId}`);
            const deadlineDiv = document.getElementById(`deadline_${activityId}`);
            
            if (checkbox && deadlineDiv) {
                if (checkbox.checked) {
                    deadlineDiv.style.display = 'block';
                } else {
                    deadlineDiv.style.display = 'none';
                }
            }
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.activity-checkbox:checked');
            document.getElementById('selectedCount').textContent = checkboxes.length;
        }
        
        function submitAssignments() {
            const form = document.getElementById('assignActivityForm');
            const formData = new FormData(form);
            
            const studentId = formData.get('student_id');
            const courseId = formData.get('course_id');
            const teacherId = formData.get('teacher_id');
            const activityIds = formData.getAll('activities[]');
            
            if (activityIds.length === 0) {
                alert('Vui lòng chọn ít nhất một bài tập');
                return;
            }
            
            // Prepare activities array with deadline
            const activities = activityIds.map(activityId => {
                const deadlineInput = document.getElementById(`deadline_input_${activityId}`);
                return {
                    activity_id: parseInt(activityId),
                    deadline: deadlineInput ? deadlineInput.value : null
                };
            });
            
            // Prepare data
            const data = {
                student_id: studentId,
                course_id: courseId,
                teacher_id: teacherId,
                activities: activities
            };
            
            // Call API to save
            fetch('{{ route("lumos.assign-activities") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.code === 200) {
                    alert('Giao bài tập thành công!');
                    // Reload activities to show updated status
                    if (currentEmsCourseId) {
                        loadCourseActivities(currentStudentId, currentEmsCourseId);
                    }
                } else {
                    alert('Có lỗi xảy ra: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi giao bài tập');
            });
        }

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAssignActivityModal();
            }
        });
    </script>
</x-lumos-app-layout>
