<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('contacts.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Quản lý Contacts</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Chi tiết Contact</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Chi tiết Contact</h1>
            <p class="text-slate-500 mt-1">Xem và quản lý thông tin chi tiết contact</p>
        </div>
    </x-slot>
 
    <div class="p-8">
        <div class="mb-6">
            <a href="{{ route('contacts.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại danh sách
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Thông tin liên hệ -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6">
                        <h4 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                            <i data-lucide="user" class="w-5 h-5 text-blue-600"></i>
                            Thông tin liên hệ
                        </h4>
                        <div class="space-y-4">
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600">ID:</div>
                                <div class="flex-1 font-semibold text-slate-900">#{{ $contact->id }}</div>
                            </div>
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600">Họ tên:</div>
                                <div class="flex-1 text-lg font-bold text-blue-600">{{ $contact->name }}</div>
                            </div>
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="phone" class="w-4 h-4"></i>
                                    SĐT:
                                </div>
                                <div class="flex-1">{{ $contact->phone }}</div>
                            </div>
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="mail" class="w-4 h-4"></i>
                                    Email:
                                </div>
                                <div class="flex-1">{{ $contact->email ?? '-' }}</div>
                            </div>
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="clock" class="w-4 h-4"></i>
                                    Thời gian:
                                </div>
                                <div class="flex-1">
                                    @if($contact->timeSlot)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">{{ $contact->timeSlot }}</span>
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                            @if($contact->message)
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="message-square" class="w-4 h-4"></i>
                                    Tin nhắn:
                                </div>
                                <div class="flex-1">
                                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                                        <p class="text-slate-700 whitespace-pre-wrap">{{ $contact->message }}</p>
                                    </div>
                                </div>
                            </div>
                            @endif
                            <div class="flex items-start pb-4 border-b border-slate-200">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="calendar" class="w-4 h-4"></i>
                                    Ngày tạo:
                                </div>
                                <div class="flex-1">{{ $contact->created_at->format('d/m/Y H:i:s') }}</div>
                            </div>
                            <div class="flex items-start">
                                <div class="w-32 font-semibold text-slate-600 flex items-center gap-1">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                    Cập nhật:
                                </div>
                                <div class="flex-1">{{ $contact->updated_at->format('d/m/Y H:i:s') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trạng thái và Ghi chú -->
            <div class="space-y-6">
                <!-- Trạng thái -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6">
                        <h4 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                            Trạng thái xử lý
                        </h4>
                        
                        <div class="mb-4">
                            @if($contact->status == 'pending')
                                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                    <i data-lucide="clock" class="w-4 h-4"></i>
                                    Chưa xử lý
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                                    Đã xử lý
                                </span>
                            @endif
                        </div>

                        @if($contact->status == 'processed')
                            @if($contact->processed_at)
                                <div class="mb-4 pb-4 border-b border-slate-200">
                                    <p class="text-sm font-semibold text-slate-700 mb-1">Thời gian xử lý:</p>
                                    <p class="text-sm text-slate-600">{{ $contact->processed_at->format('d/m/Y H:i:s') }}</p>
                                </div>
                            @endif

                            @if($contact->processor)
                                <div class="mb-4">
                                    <p class="text-sm font-semibold text-slate-700 mb-1">Người xử lý:</p>
                                    <p class="text-sm text-blue-600 font-medium">{{ $contact->processor->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $contact->processor->email }}</p>
                                </div>
                            @endif
                        @endif

                        <div class="mt-6">
                            @if($contact->status == 'pending')
                                <button type="button" onclick="openProcessModal()" class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    Đánh dấu đã xử lý
                                </button>
                            @else
                                <form action="{{ route('contacts.mark-pending', $contact->id) }}" method="POST" onsubmit="return confirm('Chuyển về trạng thái chưa xử lý?')">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg text-sm font-medium transition-colors">
                                        <i data-lucide="undo" class="w-4 h-4"></i>
                                        Chuyển về chưa xử lý
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Ghi chú -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h4 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                                <i data-lucide="sticky-note" class="w-5 h-5 text-yellow-600"></i>
                                Ghi chú
                            </h4>
                            <button type="button" onclick="editNote({{ $contact->id }}, '{{ addslashes($contact->note ?? '') }}')" class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg text-sm font-medium transition-colors">
                                <i data-lucide="{{ $contact->note ? 'edit-2' : 'plus' }}" class="w-4 h-4"></i>
                                {{ $contact->note ? 'Sửa' : 'Thêm' }}
                            </button>
                        </div>
                            
                        @if($contact->note)
                            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                                <p class="text-slate-700 whitespace-pre-wrap text-sm">{{ $contact->note }}</p>
                            </div>
                            <small class="text-slate-500 text-xs mt-2 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Có thể chỉnh sửa ghi chú bất cứ lúc nào
                            </small>
                        @else
                            <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-lg p-4">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="info" class="w-5 h-5"></i>
                                    <span class="text-sm">Chưa có ghi chú. Click nút "Thêm" để thêm ghi chú.</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal đánh dấu đã xử lý -->
    @if($contact->status == 'pending')
    <div id="processModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="processModalLabel" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeProcessModal()"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <form action="{{ route('contacts.mark-processed', $contact->id) }}" method="POST">
                    @csrf
                    <div class="bg-green-600 text-white px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h5 class="text-lg font-semibold flex items-center gap-2" id="processModalLabel">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                                Đánh dấu đã xử lý
                            </h5>
                            <button type="button" onclick="closeProcessModal()" class="text-white hover:text-slate-200">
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
                            <label for="note" class="block text-sm font-semibold text-slate-700 mb-2">
                                <i data-lucide="sticky-note" class="w-4 h-4 inline"></i>
                                Ghi chú <span class="text-slate-500 font-normal">(tùy chọn)</span>
                            </label>
                            <textarea 
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none" 
                                id="note" 
                                name="note" 
                                rows="4" 
                                placeholder="Nhập ghi chú về việc xử lý contact này... (VD: Đã gọi lại, khách hàng đồng ý, cần follow up...)">{{ old('note', $contact->note) }}</textarea>
                            <small class="text-slate-500 text-xs mt-1 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Tối đa 1000 ký tự. Ghi chú này sẽ được lưu lại để tham khảo sau.
                            </small>
                        </div>
                    </div>
                    <div class="bg-slate-50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closeProcessModal()" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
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

        function openProcessModal() {
            document.getElementById('processModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeProcessModal() {
            document.getElementById('processModal').classList.add('hidden');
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
                closeProcessModal();
            }
        });
    </script>
</x-app-layout>
