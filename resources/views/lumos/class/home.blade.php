<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Manage Classes</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Manage Classes</h1>
            <p class="text-slate-500 mt-1">Quản lý danh sách lớp học</p>
        </div>
    </x-slot>
 
    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-slate-800">List Classes</h2>
                    <a href="{{ route('lumos.admin.classes.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Add Class
                    </a>
                </div>

                <!-- Success Message -->
                @if(Session::has('success'))
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                        <span class="font-semibold">{{ Session::get('success') }}</span>
                    </div>
                </div>
                @endif

                <!-- Error Message -->
                @if(Session::has('error'))
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                        <span class="font-semibold">{{ Session::get('error') }}</span>
                    </div>
                </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">#</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Name</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Teachers</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Students</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @forelse ($classes as $class)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $loop->iteration }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-900">{{ $class->name }}</td>
                                <td class="px-4 py-4 text-sm">
                                    @if($class->teachers && $class->teachers->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($class->teachers as $teacher)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    {{ $teacher->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-sm">No teachers</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-sm">
                                    @if($class->students && $class->students->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($class->students as $student)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    {{ $student->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-sm">No students</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('lumos.admin.classes.edit', ['id'=>$class->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                                            Edit
                                        </a>
                                        <a href="{{ route('lumos.admin.classes.delete', ['id'=>$class->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-sm font-medium transition-colors" onclick="return confirm('Are you sure you want to delete this class?')">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center">
                                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                    <p class="text-slate-500">No classes found</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($classes, 'links'))
                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <div class="flex justify-center">
                            {{ $classes->links() }}
                        </div>
                    </div>
                @endif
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
    </script>
</x-lumos-app-layout>
