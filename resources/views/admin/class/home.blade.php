<x-lumos-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manage Classes') }}
        </h2>
    </x-slot>
 
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="d-flex align-items-center justify-content-between">
                        <h1 class="mb-0">List Classes</h1>
                        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary">Add Class</a>
                    </div>
                    <hr />
                    @if(Session::has('success'))
                    <div class="alert alert-success" role="alert">
                        {{ Session::get('success') }}
                    </div>
                    @endif
                    @if(Session::has('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ Session::get('error') }}
                    </div>
                    @endif
                    <table class="table table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Teachers</th>
                                <th>Students</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($classes as $class)
                            <tr>
                                <td class="align-middle">{{ $loop->iteration }}</td>
                                <td class="align-middle">{{ $class->name }}</td>
                                <td class="align-middle">
                                    @if($class->teachers && $class->teachers->count() > 0)
                                        @foreach($class->teachers as $teacher)
                                            <span class="badge bg-info">{{ $teacher->name }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">No teachers</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($class->students && $class->students->count() > 0)
                                        @foreach($class->students as $student)
                                            <span class="badge bg-success">{{ $student->name }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">No students</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <div class="btn-group" role="group" aria-label="Basic example">
                                        <a href="{{ route('admin.classes.edit', ['id'=>$class->id]) }}" type="button" class="btn btn-secondary">Edit</a>
                                        <a href="{{ route('admin.classes.delete', ['id'=>$class->id]) }}" type="button" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this class?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td class="text-center" colspan="5">No classes found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-center">
                        {{ $classes->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-lumos-app-layout>

