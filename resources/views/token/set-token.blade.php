<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Set Token cho User</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Set Token cho User</h1>
            <p class="text-slate-500 mt-1">Cấp phát token cho học sinh</p>
        </div>
    </x-slot>

    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @if (session()->has('success'))
                    <div id="successAlert" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('successAlert')" class="text-emerald-600 hover:text-emerald-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if (session()->has('warning'))
                    <div id="warningAlert" class="mb-6 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600"></i>
                            <span>{{ session('warning') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('warningAlert')" class="text-amber-600 hover:text-amber-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if (session()->has('error'))
                    <div id="errorAlert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center justify-between" role="alert">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="closeAlert('errorAlert')" class="text-red-600 hover:text-red-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div id="errorAlert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg" role="alert">
                        <div class="flex items-center gap-2 mb-2">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                            <span class="font-semibold">Có lỗi xảy ra:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1 ml-7">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session()->has('wallet_info'))
                    <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg overflow-hidden">
                        <div class="bg-blue-600 px-6 py-3">
                            <h3 class="text-white font-semibold flex items-center gap-2">
                                <i data-lucide="wallet" class="w-5 h-5"></i>
                                Thông tin Wallet sau khi set token
                            </h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-slate-600 mb-1">User ID (EMS ID)</p>
                                    <p class="text-base font-semibold text-slate-900">{{ session('wallet_info.user_id') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-600 mb-1">Balance hiện tại</p>
                                    <p class="text-base font-semibold text-emerald-600">{{ number_format(session('wallet_info.balance', 0)) }} tokens</p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-600 mb-1">Lifetime Earned</p>
                                    <p class="text-base font-semibold text-slate-900">{{ number_format(session('wallet_info.lifetime_earned', 0)) }} tokens</p>
                                </div>
                                @if (session('wallet_info.transaction_id'))
                                    <div>
                                        <p class="text-sm text-slate-600 mb-1">Transaction ID</p>
                                        <p class="text-base font-semibold text-slate-900">#{{ session('wallet_info.transaction_id') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <form action="{{ route('token.set') }}" method="POST" class="space-y-6">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Student Selection with Search -->
                        <div>
                            <label for="student_search" class="block text-sm font-semibold text-slate-700 mb-2">
                                Chọn Học sinh <span class="text-red-500">*</span>
                            </label>
                            <div class="custom-select-container relative">
                                <input 
                                    type="hidden" 
                                    id="student_id_hidden"
                                    name="user_id" 
                                    value="{{ old('user_id') }}"
                                    required
                                >
                                <div 
                                    id="studentSelect" 
                                    class="custom-select-input w-full px-3 py-2.5 border border-slate-300 rounded-lg text-sm cursor-pointer bg-white flex items-center justify-between @error('user_id') border-red-300 @enderror"
                                    onclick="toggleStudentDropdown()"
                                >
                                    <span id="studentSelectText" class="text-slate-500">-- Chọn học sinh --</span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" id="studentSelectArrow"></i>
                                </div>
                                <div id="studentDropdown" class="custom-select-dropdown hidden absolute z-50 w-full mt-1 bg-white border border-slate-300 rounded-lg shadow-lg max-h-80 overflow-hidden">
                                    <div class="p-2 border-b border-slate-200">
                                        <input 
                                            type="text" 
                                            id="studentSearchInput"
                                            placeholder="Tìm kiếm học sinh..."
                                            class="w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            onkeyup="filterStudents(this.value)"
                                        >
                                    </div>
                                    <div id="studentOptions" class="overflow-y-auto max-h-64">
                                        @foreach($students as $student)
                                            <div 
                                                class="custom-select-option px-3 py-2.5 cursor-pointer hover:bg-blue-50 transition-colors border-b border-slate-100 last:border-b-0"
                                                data-value="{{ $student->ems_student_id }}"
                                                data-name="{{ $student->name ?: 'N/A' }}"
                                                data-code="{{ $student->code }}"
                                                data-email="{{ $student->email }}"
                                                onclick="selectStudent('{{ $student->ems_student_id }}', '{{ addslashes($student->name ?: 'N/A') }}', '{{ $student->code }}', '{{ $student->email }}')"
                                            >
                                                <div class="font-medium text-slate-900">
                                                    {{ $student->name ?: 'N/A' }}
                                                    @if($student->code)
                                                        <span class="text-slate-500 font-normal">({{ $student->code }})</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5">
                                                    {{ $student->ems_student_id }}
                                                    @if($student->email)
                                                        • {{ $student->email }}
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @error('user_id')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                            <p class="mt-1 text-xs text-slate-500">Tìm kiếm và chọn học sinh từ danh sách</p>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label for="amount" class="block text-sm font-semibold text-slate-700 mb-2">
                                Số lượng Token <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="number" 
                                id="amount"
                                name="amount" 
                                required
                                min="1"
                                value="{{ old('amount') }}"
                                placeholder="Nhập số lượng token"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('amount') border-red-300 @enderror"
                            >
                            @error('amount')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                            <p class="mt-1 text-xs text-slate-500">Số token phải lớn hơn 0</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Reason Code -->
                        <div>
                            <label for="reason" class="block text-sm font-semibold text-slate-700 mb-2">
                                Lý do (Reason Code)
                            </label>
                            <input 
                                type="text" 
                                id="reason"
                                name="reason" 
                                value="{{ old('reason', 'manual_set') }}"
                                placeholder="manual_set, bonus, promotion, etc."
                                maxlength="60"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('reason') border-red-300 @enderror"
                            >
                            @error('reason')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                            <p class="mt-1 text-xs text-slate-500">Mặc định: manual_set</p>
                        </div>

                        <!-- Transaction Type -->
                        <div>
                            <label for="type" class="block text-sm font-semibold text-slate-700 mb-2">
                                Loại Transaction
                            </label>
                            <select 
                                id="type"
                                name="type" 
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('type') border-red-300 @enderror"
                            >
                                <option value="grant" {{ old('type', 'grant') == 'grant' ? 'selected' : '' }}>Grant (Cấp phát)</option>
                                <option value="earn" {{ old('type') == 'earn' ? 'selected' : '' }}>Earn (Kiếm được)</option>
                                <option value="adjust" {{ old('type') == 'adjust' ? 'selected' : '' }}>Adjust (Điều chỉnh)</option>
                            </select>
                            @error('type')
                                <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                            <p class="mt-1 text-xs text-slate-500">Mặc định: grant</p>
                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="info" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-semibold text-blue-900 mb-2">Lưu ý:</p>
                                <ul class="list-disc list-inside space-y-1 text-sm text-blue-800">
                                    <li>Wallet sẽ được tạo tự động nếu chưa tồn tại</li>
                                    <li>Transaction sẽ được ghi lại với ID duy nhất để tránh trùng lặp</li>
                                    <li>Balance và Lifetime Earned sẽ được cập nhật tự động</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
                        <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                            <i data-lucide="coins" class="w-4 h-4"></i>
                            Set Token
                        </button>
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-6 py-2.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            Quay lại Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        /* Custom Select Styles */
        .custom-select-container {
            position: relative;
        }

        .custom-select-input {
            transition: all 0.2s ease;
        }

        .custom-select-input:hover {
            border-color: #94a3b8;
        }

        .custom-select-input.active {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .custom-select-dropdown {
            animation: slideDown 0.2s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .custom-select-option {
            transition: background-color 0.15s ease;
        }

        .custom-select-option.selected {
            background-color: #dbeafe;
            border-color: #3b82f6;
        }

        .custom-select-option.selected .font-medium {
            color: #1e40af;
        }

        #studentSelectArrow.rotated {
            transform: rotate(180deg);
        }

        /* Scrollbar for dropdown */
        #studentOptions::-webkit-scrollbar {
            width: 6px;
        }

        #studentOptions::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        #studentOptions::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        #studentOptions::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>

    <script>
        // Students data for filtering
        const studentsData = [
            @foreach($students as $student)
            {
                value: '{{ $student->ems_student_id }}',
                name: '{{ addslashes($student->name ?: 'N/A') }}',
                code: '{{ $student->code ?: '' }}',
                email: '{{ $student->email ?: '' }}'
            },
            @endforeach
        ];

        let selectedStudent = null;
        const oldValue = '{{ old('user_id') }}';

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Set selected value if exists (from old input)
            if (oldValue) {
                const student = studentsData.find(s => s.value === oldValue);
                if (student) {
                    selectStudent(student.value, student.name, student.code, student.email);
                }
            }

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                const container = document.querySelector('.custom-select-container');
                if (container && !container.contains(e.target)) {
                    closeStudentDropdown();
                }
            });
        });

        function toggleStudentDropdown() {
            const dropdown = document.getElementById('studentDropdown');
            const input = document.getElementById('studentSelect');
            const arrow = document.getElementById('studentSelectArrow');

            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                input.classList.add('active');
                arrow.classList.add('rotated');
                // Focus search input
                setTimeout(() => {
                    document.getElementById('studentSearchInput').focus();
                }, 100);
            } else {
                closeStudentDropdown();
            }
        }

        function closeStudentDropdown() {
            const dropdown = document.getElementById('studentDropdown');
            const input = document.getElementById('studentSelect');
            const arrow = document.getElementById('studentSelectArrow');

            dropdown.classList.add('hidden');
            input.classList.remove('active');
            arrow.classList.remove('rotated');
        }

        function selectStudent(value, name, code, email) {
            selectedStudent = { value, name, code, email };
            
            // Update hidden input
            document.getElementById('student_id_hidden').value = value;
            
            // Update display text
            let displayText = name;
            if (code) {
                displayText += ` (${code})`;
            }
            displayText += ` - ${value}`;
            if (email) {
                displayText += ` • ${email}`;
            }
            
            document.getElementById('studentSelectText').textContent = displayText;
            document.getElementById('studentSelectText').classList.remove('text-slate-500');
            document.getElementById('studentSelectText').classList.add('text-slate-900');
            
            // Mark selected option
            document.querySelectorAll('.custom-select-option').forEach(option => {
                option.classList.remove('selected');
                if (option.dataset.value === value) {
                    option.classList.add('selected');
                }
            });
            
            closeStudentDropdown();
        }

        function filterStudents(searchTerm) {
            const term = searchTerm.toLowerCase();
            const options = document.querySelectorAll('.custom-select-option');
            
            options.forEach(option => {
                const name = (option.dataset.name || '').toLowerCase();
                const code = (option.dataset.code || '').toLowerCase();
                const email = (option.dataset.email || '').toLowerCase();
                const value = (option.dataset.value || '').toLowerCase();
                
                const matches = name.includes(term) || 
                              code.includes(term) || 
                              email.includes(term) || 
                              value.includes(term);
                
                if (matches) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
        }

        function closeAlert(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                alert.style.display = 'none';
            }
        }
    </script>
</x-app-layout>
