<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Quản lý Contacts - CRM</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Quản lý Contacts - CRM</h1>
            <p class="text-slate-500 mt-1">Quản lý danh sách liên hệ và xử lý contacts</p>
        </div>
    </x-slot>
 
    <div class="p-8 space-y-6">
        <!-- Thống kê nhanh -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-blue-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tổng số</p>
                            <p class="text-3xl font-bold text-slate-900">{{ $contacts->total() }}</p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-4">
                            <i data-lucide="users" class="w-8 h-8 text-blue-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-yellow-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Chưa xử lý</p>
                            <p class="text-3xl font-bold text-yellow-600">{{ $pendingCount }}</p>
                        </div>
                        <div class="bg-yellow-100 rounded-full p-4">
                            <i data-lucide="clock" class="w-8 h-8 text-yellow-600"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border-l-4 border-green-500 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Đã xử lý</p>
                            <p class="text-3xl font-bold text-green-600">{{ $processedCount }}</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-4">
                            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                @if(session('success'))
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

                @if(session('error'))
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

                <!-- Form tìm kiếm và lọc -->
                <div class="bg-slate-50 rounded-lg p-4 mb-6">
                    <form method="GET" action="{{ route('contacts.index') }}">
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Tìm kiếm</label>
                                <input 
                                    type="text" 
                                    name="search" 
                                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                    placeholder="Tìm theo tên, SĐT, email..." 
                                    value="{{ request('search') }}">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Trạng thái</label>
                                <select name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">Tất cả</option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Chưa xử lý</option>
                                    <option value="processed" {{ request('status') == 'processed' ? 'selected' : '' }}>Đã xử lý</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                    Tìm kiếm
                                </button>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">&nbsp;</label>
                                <a href="{{ route('contacts.index') }}" class="block w-full px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-medium transition-colors text-center flex items-center justify-center gap-2">
                                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                    Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Bảng danh sách -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                        <h5 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                            <i data-lucide="list" class="w-5 h-5"></i>
                            Danh sách Contacts
                        </h5>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thông tin liên hệ</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thời gian</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Tin nhắn</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Trạng thái</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Ghi chú</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($contacts as $contact)
                                    <tr class="hover:bg-slate-50 transition-colors {{ $contact->status == 'pending' ? 'bg-yellow-50' : '' }}">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-semibold text-slate-900">#{{ $contact->id }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-blue-600">{{ $contact->name }}</div>
                                            <div class="text-sm text-slate-500 mt-1">
                                                <div class="flex items-center gap-1">
                                                    <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                                                    {{ $contact->phone }}
                                                </div>
                                                @if($contact->email)
                                                    <div class="flex items-center gap-1 mt-1">
                                                        <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                                                        {{ $contact->email }}
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($contact->timeSlot)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mb-1">{{ $contact->timeSlot }}</span><br>
                                            @endif
                                            <span class="text-sm text-slate-500">{{ $contact->created_at->format('d/m/Y H:i') }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($contact->message)
                                                <div class="max-w-[200px] truncate text-sm text-slate-700" title="{{ $contact->message }}">
                                                    {{ Str::limit($contact->message, 50) }}
                                                </div>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($contact->status == 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                                    Chưa xử lý
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 mb-1">
                                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                                    Đã xử lý
                                                </span>
                                                @if($contact->processed_at)
                                                    <div class="text-xs text-slate-500 mt-1">{{ $contact->processed_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                @if($contact->note)
                                                    <span class="max-w-[150px] truncate text-sm text-slate-700" title="{{ $contact->note }}">
                                                        {{ Str::limit($contact->note, 30) }}
                                                    </span>
                                                    <button type="button" onclick="editNote({{ $contact->id }}, '{{ addslashes($contact->note) }}')" class="text-blue-600 hover:text-blue-800" title="Sửa ghi chú">
                                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                    </button>
                                                @else
                                                    <span class="text-sm text-slate-400">Chưa có ghi chú</span>
                                                    <button type="button" onclick="editNote({{ $contact->id }}, '')" class="text-green-600 hover:text-green-800" title="Thêm ghi chú">
                                                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-col gap-2">
                                                @if($contact->status == 'pending')
                                                    <button type="button" onclick="openProcessModal({{ $contact->id }})" class="flex items-center justify-center gap-2 px-3 py-1.5 bg-green-50 hover:bg-green-100 text-green-700 rounded-lg text-sm font-medium transition-colors">
                                                        <i data-lucide="check" class="w-4 h-4"></i>
                                                        Đánh dấu đã xử lý
                                                    </button>
                                                @else
                                                    <form action="{{ route('contacts.mark-pending', $contact->id) }}" method="POST" onsubmit="return confirm('Chuyển về trạng thái chưa xử lý?')">
                                                        @csrf
                                                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-1.5 bg-yellow-50 hover:bg-yellow-100 text-yellow-700 rounded-lg text-sm font-medium transition-colors">
                                                            <i data-lucide="undo" class="w-4 h-4"></i>
                                                            Chưa xử lý
                                                        </button>
                                                    </form>
                                                @endif
                                                <a href="{{ route('contacts.show', $contact->id) }}" class="flex items-center justify-center gap-2 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-sm font-medium transition-colors">
                                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                                    Chi tiết
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal đánh dấu đã xử lý -->
                                    @if($contact->status == 'pending')
                                    <div id="processModal{{ $contact->id }}" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="processModalLabel{{ $contact->id }}" aria-modal="true">
                                        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                                            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeProcessModal({{ $contact->id }})"></div>
                                            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                                                <form action="{{ route('contacts.mark-processed', $contact->id) }}" method="POST">
                                                    @csrf
                                                    <div class="bg-green-600 text-white px-6 py-4">
                                                        <div class="flex items-center justify-between">
                                                            <h5 class="text-lg font-semibold flex items-center gap-2" id="processModalLabel{{ $contact->id }}">
                                                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                                                                Đánh dấu đã xử lý
                                                            </h5>
                                                            <button type="button" onclick="closeProcessModal({{ $contact->id }})" class="text-white hover:text-slate-200">
                                                                <i data-lucide="x" class="w-5 h-5"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="bg-white px-6 py-4">
                                                        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                                            <div class="flex items-center gap-2 text-blue-800 font-semibold mb-2">
                                                                <i data-lucide="info" class="w-5 h-5"></i>
                                                                Thông tin liên hệ:
                                                            </div>
                                                            <div class="bg-white rounded-lg p-4 border border-slate-200">
                                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                                    <div>
                                                                        <p class="text-sm mb-2"><span class="font-semibold">Họ tên:</span> {{ $contact->name }}</p>
                                                                        <p class="text-sm mb-2"><span class="font-semibold">SĐT:</span> {{ $contact->phone }}</p>
                                                                    </div>
                                                                    <div>
                                                                        <p class="text-sm mb-2"><span class="font-semibold">Email:</span> {{ $contact->email ?? '-' }}</p>
                                                                        <p class="text-sm mb-2"><span class="font-semibold">Thời gian:</span> {{ $contact->timeSlot ?? '-' }}</p>
                                                                    </div>
                                                                </div>
                                                                @if($contact->message)
                                                                    <div class="mt-4 pt-4 border-t border-slate-200">
                                                                        <p class="text-sm font-semibold mb-2">Tin nhắn:</p>
                                                                        <p class="text-sm text-slate-600">{{ $contact->message }}</p>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="mb-4">
                                                            <label for="note{{ $contact->id }}" class="block text-sm font-semibold text-slate-700 mb-2">
                                                                <i data-lucide="sticky-note" class="w-4 h-4 inline"></i>
                                                                Ghi chú <span class="text-slate-500 font-normal">(tùy chọn)</span>
                                                            </label>
                                                            <textarea 
                                                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none" 
                                                                id="note{{ $contact->id }}" 
                                                                name="note" 
                                                                rows="4" 
                                                                placeholder="Nhập ghi chú về việc xử lý contact này... (VD: Đã gọi lại, khách hàng đồng ý, cần follow up...)"></textarea>
                                                            <small class="text-slate-500 text-xs mt-1 block">
                                                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                                                Tối đa 1000 ký tự. Ghi chú này sẽ được lưu lại để tham khảo sau.
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="bg-slate-50 px-6 py-4 flex justify-end gap-3">
                                                        <button type="button" onclick="closeProcessModal({{ $contact->id }})" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                                                            <i data-lucide="x" class="w-4 h-4 inline"></i>
                                                            Hủy
                                                        </button>
                                                        <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                                                            <i data-lucide="check" class="w-4 h-4"></i>
                                                            Xác nhận đã xử lý
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center">
                                            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                            <p class="text-slate-500">Không có dữ liệu</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($contacts->hasPages())
                        <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                            <div class="flex justify-center">
                                {{ $contacts->appends(request()->query())->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal sửa/thêm ghi chú -->
    <div id="noteModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="noteModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeNoteModal()"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form id="noteForm">
                    <input type="hidden" id="noteContactId" name="contact_id">
                    <div class="bg-blue-600 text-white px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h5 class="text-lg font-semibold flex items-center gap-2" id="noteModalLabel">
                                <i data-lucide="sticky-note" class="w-5 h-5"></i>
                                Ghi chú
                            </h5>
                            <button type="button" onclick="closeNoteModal()" class="text-white hover:text-slate-200">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    <div class="bg-white px-6 py-4">
                        <div class="mb-4">
                            <label for="noteContent" class="block text-sm font-semibold text-slate-700 mb-2">Nội dung ghi chú</label>
                            <textarea 
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none" 
                                id="noteContent" 
                                name="note" 
                                rows="5" 
                                placeholder="Nhập ghi chú về contact này..."></textarea>
                            <small class="text-slate-500 text-xs mt-1 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Tối đa 1000 ký tự. Bạn có thể thêm/sửa ghi chú bất cứ lúc nào.
                            </small>
                        </div>
                    </div>
                    <div class="bg-slate-50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closeNoteModal()" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                            <i data-lucide="x" class="w-4 h-4 inline"></i>
                            Hủy
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            Lưu ghi chú
                        </button>
                    </div>
                </form>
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

        function openProcessModal(contactId) {
            document.getElementById('processModal' + contactId).classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeProcessModal(contactId) {
            document.getElementById('processModal' + contactId).classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function editNote(contactId, currentNote) {
            document.getElementById('noteContactId').value = contactId;
            document.getElementById('noteContent').value = currentNote.replace(/\\/g, '');
            document.getElementById('noteModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeNoteModal() {
            document.getElementById('noteModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function closeAlert(alertId) {
            document.getElementById(alertId).style.display = 'none';
        }

        // Handle note form submission
        document.getElementById('noteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const contactId = document.getElementById('noteContactId').value;
            const note = document.getElementById('noteContent').value;
            
            fetch(`/contacts/${contactId}/update-note`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ note: note })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Có lỗi xảy ra: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi lưu ghi chú');
            });
        });

        // Close modals on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNoteModal();
                // Close all process modals
                document.querySelectorAll('[id^="processModal"]').forEach(modal => {
                    if (!modal.classList.contains('hidden')) {
                        const contactId = modal.id.replace('processModal', '');
                        closeProcessModal(contactId);
                    }
                });
            }
        });
    </script>
</x-app-layout>
