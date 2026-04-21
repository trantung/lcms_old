<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <a href="{{ route('lumos.dashboard') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Lumos Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <a href="{{ route('lumos.admin.classes.index') }}" class="hover:text-blue-600 cursor-pointer transition-colors">Manage Classes</a>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Edit Class</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Edit Class</h1>
            <p class="text-slate-500 mt-1">Chỉnh sửa thông tin lớp học</p>
        </div>
    </x-slot>
 
    <div class="p-8">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <div class="mb-6">
                    <a href="{{ route('lumos.admin.classes.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Go Back
                    </a>
                </div>

                <!-- Error Message -->
                @if (session()->has('error'))
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                        <span class="font-semibold">{{ session('error') }}</span>
                    </div>
                </div>
                @endif

                <form action="{{ route('lumos.admin.classes.update', $class->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="space-y-6">
                        <!-- Class Name -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Class Name <span class="text-red-500">*</span></label>
                            <input type="text" required name="name" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Class Name" value="{{ old('name', $class->name) }}">
                            @error('name')
                            <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Students -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Students</label>
                            <div class="border border-slate-300 rounded-lg p-4 max-h-80 overflow-y-auto bg-slate-50">
                                @php
                                    $selectedStudents = old('students', $class->students->pluck('id')->toArray());
                                @endphp
                                @foreach($students as $student)
                                    <div class="flex items-center mb-3">
                                        <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" type="checkbox" name="students[]" value="{{ $student->id }}" id="student_{{ $student->id }}" {{ in_array($student->id, $selectedStudents) ? 'checked' : '' }}>
                                        <label class="ml-3 text-sm text-slate-700 cursor-pointer" for="student_{{ $student->id }}">
                                            {{ $student->name }} @if($student->code)({{ $student->code }})@endif
                                        </label>
                                    </div>
                                @endforeach
                                @if($students->count() == 0)
                                    <p class="text-slate-400 text-sm">No students available. Please add students first.</p>
                                @endif
                            </div>
                            @error('students')
                            <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Teachers -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Teachers</label>
                            <div class="border border-slate-300 rounded-lg p-4 max-h-80 overflow-y-auto bg-slate-50">
                                @php
                                    $selectedTeachers = old('teachers', $class->teachers->pluck('id')->toArray());
                                @endphp
                                @foreach($teachers as $teacher)
                                    <div class="flex items-center mb-3">
                                        <input class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500" type="checkbox" name="teachers[]" value="{{ $teacher->id }}" id="teacher_{{ $teacher->id }}" {{ in_array($teacher->id, $selectedTeachers) ? 'checked' : '' }}>
                                        <label class="ml-3 text-sm text-slate-700 cursor-pointer" for="teacher_{{ $teacher->id }}">
                                            {{ $teacher->name }} ({{ $teacher->email }})
                                        </label>
                                    </div>
                                @endforeach
                                @if($teachers->count() == 0)
                                    <p class="text-slate-400 text-sm">No teachers available. Please add teachers first.</p>
                                @endif
                            </div>
                            @error('teachers')
                            <div class="mt-1 text-sm text-red-600">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end pt-4 border-t border-slate-200">
                            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-amber-200">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                Update
                            </button>
                        </div>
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
    </script>
</x-lumos-app-layout>
