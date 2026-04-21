<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('domain-maintenances.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Quản lý Bảo trì Domain</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Sửa cấu hình</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Sửa cấu hình bảo trì</h1>
            <p class="text-slate-500 mt-1">Chỉnh sửa cấu hình bảo trì cho domain: {{ $maintenance->domain }}</p>
        </div>
    </x-slot>
 
    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden max-w-4xl mx-auto">
            <div class="p-6">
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

                <form method="POST" action="{{ route('domain-maintenances.update', $maintenance->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="space-y-6">
                        <!-- Domain -->
                        <div>
                            <label for="domain" class="block text-sm font-semibold text-slate-700 mb-2">
                                Domain <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="domain" 
                                name="domain" 
                                value="{{ old('domain', $maintenance->domain) }}"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('domain') border-red-500 @enderror" 
                                placeholder="example.com hoặc subdomain.example.com"
                                required>
                            @error('domain')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <small class="text-slate-500 text-xs mt-1 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Nhập domain mà bạn muốn cấu hình bảo trì (ví dụ: example.com, subdomain.example.com)
                            </small>
                        </div>

                        <!-- Title -->
                        <div>
                            <label for="title" class="block text-sm font-semibold text-slate-700 mb-2">
                                Tiêu đề hiển thị <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="title" 
                                name="title" 
                                value="{{ old('title', $maintenance->title) }}"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('title') border-red-500 @enderror" 
                                placeholder="Đang bảo trì"
                                required>
                            @error('title')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Message -->
                        <div>
                            <label for="message" class="block text-sm font-semibold text-slate-700 mb-2">
                                Thông báo chi tiết
                            </label>
                            <textarea 
                                id="message" 
                                name="message" 
                                rows="8"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('message') border-red-500 @enderror" 
                                placeholder="Nhập thông báo chi tiết cho người dùng...">{{ old('message', $maintenance->message) }}</textarea>
                            @error('message')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <small class="text-slate-500 text-xs mt-1 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Thông báo này sẽ hiển thị trên màn hình bảo trì cho người dùng. Bạn có thể sử dụng định dạng HTML.
                            </small>
                        </div>

                        <!-- Is Enabled -->
                        <div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input 
                                    type="checkbox" 
                                    id="is_enabled" 
                                    name="is_enabled" 
                                    value="1"
                                    {{ old('is_enabled', $maintenance->is_enabled) ? 'checked' : '' }}
                                    class="w-5 h-5 text-blue-600 border-slate-300 rounded focus:ring-blue-500 focus:ring-2">
                                <span class="text-sm font-semibold text-slate-700">
                                    Bật chế độ bảo trì
                                </span>
                            </label>
                            <small class="text-slate-500 text-xs mt-1 block ml-8">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Khi bật, màn hình bảo trì sẽ được hiển thị cho tất cả người dùng truy cập domain này (trừ các IP được phép)
                            </small>
                        </div>

                        <!-- Allowed IPs -->
                        <div>
                            <label for="allowed_ips" class="block text-sm font-semibold text-slate-700 mb-2">
                                IP được phép truy cập
                            </label>
                            <textarea 
                                id="allowed_ips" 
                                name="allowed_ips" 
                                rows="4"
                                class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('allowed_ips') border-red-500 @enderror" 
                                placeholder="192.168.1.1&#10;10.0.0.1&#10;hoặc 192.168.1.1, 10.0.0.1">{{ old('allowed_ips', $maintenance->allowed_ips ? implode("\n", $maintenance->allowed_ips) : '') }}</textarea>
                            @error('allowed_ips')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <small class="text-slate-500 text-xs mt-1 block">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline"></i>
                                Nhập danh sách IP được phép truy cập khi đang bảo trì (mỗi IP một dòng hoặc cách nhau bằng dấu phẩy). Để trống nếu không muốn cho phép IP nào.
                            </small>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                            <a href="{{ route('domain-maintenances.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
                                <i data-lucide="x" class="w-4 h-4 inline"></i>
                                Hủy
                            </a>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors flex items-center gap-2">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                Cập nhật
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- TinyMCE Cloud CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/7.5.1/tinymce.min.js" integrity="sha512-8+JNyduy8cg+AUuQiuxKD2W7277rkqjlmEE/Po60jKpCXzc+EYwyVB8o3CnlTGf98+ElVPaOBWyme/8jJqseMA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    
    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Initialize TinyMCE
            if (typeof tinymce !== 'undefined') {
                tinymce.init({
                    selector: '#message',
                    height: 350,
                    menubar: false,
                    plugins: [
                        'advlist', 'autolink', 'lists', 'link', 'charmap', 'preview',
                        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                        'insertdatetime', 'media', 'table', 'code', 'help', 'wordcount'
                    ],
                    toolbar: 'undo redo | blocks | ' +
                        'bold italic underline | forecolor backcolor | alignleft aligncenter ' +
                        'alignright alignjustify | bullist numlist outdent indent | ' +
                        'link | removeformat | code | fullscreen | help',
                    content_style: 'body { font-family: Inter, Helvetica, Arial, sans-serif; font-size: 14px; line-height: 1.6; }',
                    promotion: false,
                    branding: false,
                });
            }
        });

        function closeAlert(alertId) {
            document.getElementById(alertId).style.display = 'none';
        }
    </script>
</x-app-layout>
