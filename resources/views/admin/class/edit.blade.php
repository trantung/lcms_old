<x-lumos-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Class') }}
        </h2>
    </x-slot>
 
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h1 class="mb-0">Edit Class</h1>
                    <hr />
                    @if (session()->has('error'))
                    <div class="alert alert-danger">
                        {{session('error')}}
                    </div>
                    @endif
                    <p><a href="{{ route('admin.classes.index') }}" class="btn btn-primary">Go Back</a></p>

                    <form action="{{ route('admin.classes.update', $class->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Class Name <span class="text-danger">*</span></label>
                                <input type="text" required name="name" class="form-control" placeholder="Class Name" value="{{ old('name', $class->name) }}">
                                @error('name')
                                <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Students</label>
                                <div class="border p-3" style="max-height: 300px; overflow-y: auto;">
                                    @php
                                        $selectedStudents = old('students', $class->students->pluck('id')->toArray());
                                    @endphp
                                    @foreach($students as $student)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="students[]" value="{{ $student->id }}" id="student_{{ $student->id }}" {{ in_array($student->id, $selectedStudents) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="student_{{ $student->id }}">
                                                {{ $student->name }} @if($student->code)({{ $student->code }})@endif
                                            </label>
                                        </div>
                                    @endforeach
                                    @if($students->count() == 0)
                                        <p class="text-muted">No students available. Please add students first.</p>
                                    @endif
                                </div>
                                @error('students')
                                <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Teachers</label>
                                <div class="border p-3" style="max-height: 300px; overflow-y: auto;">
                                    @php
                                        $selectedTeachers = old('teachers', $class->teachers->pluck('id')->toArray());
                                    @endphp
                                    @foreach($teachers as $teacher)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="teachers[]" value="{{ $teacher->id }}" id="teacher_{{ $teacher->id }}" {{ in_array($teacher->id, $selectedTeachers) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="teacher_{{ $teacher->id }}">
                                                {{ $teacher->name }} ({{ $teacher->email }})
                                            </label>
                                        </div>
                                    @endforeach
                                    @if($teachers->count() == 0)
                                        <p class="text-muted">No teachers available. Please add teachers first.</p>
                                    @endif
                                </div>
                                @error('teachers')
                                <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="d-grid">
                                <button class="btn btn-warning">Update</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-lumos-app-layout>

