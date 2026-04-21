<x-lumos-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Lumos Dashboard</span>
            </nav>
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Lumos Dashboard</h1>
                    <p class="text-slate-500 mt-1">Quản lý lớp học và học sinh</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        {{ Auth::guard('lumos')->user()->name }}
                    </span>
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
            @php
                $user = Auth::guard('lumos')->user();
            @endphp

            @if($user->isAdmin())
                <!-- Admin View -->
                <div class="mb-6">
                    <div class="border-b border-slate-200">
                        <nav class="flex -mb-px">
                            <button onclick="switchTab('classes')" id="tab-classes" class="tab-button px-6 py-3 text-sm font-medium border-b-2 border-blue-500 text-blue-600 bg-white" data-tab="classes">
                                Classes
                            </button>
                            <button onclick="switchTab('students')" id="tab-students" class="tab-button px-6 py-3 text-sm font-medium border-b-2 border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300" data-tab="students">
                                Students
                            </button>
                        </nav>
                    </div>
                </div>

                <div class="tab-content">
                    <div id="classes-content" class="tab-pane-content">
                        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                            <div class="p-6">
                                <div class="flex justify-between items-center mb-6">
                                    <h3 class="text-xl font-bold text-slate-800">Classes</h3>
                                    <a href="{{ route('lumos.admin.classes.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors shadow-sm shadow-blue-200">
                                        <i data-lucide="plus" class="w-4 h-4"></i>
                                        Add Class
                                    </a>
                                </div>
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
                                            @forelse($classes ?? [] as $class)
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
                                                    <a href="{{ route('lumos.admin.classes.edit', $class->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                                        Edit
                                                    </a>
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
                                @if(isset($classes) && method_exists($classes, 'links'))
                                    <div class="mt-6 pt-4 border-t border-slate-200">
                                        <div class="flex justify-center">
                                            {{ $classes->links() }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div id="students-content" class="tab-pane-content hidden">
                        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                            <div class="p-6">
                                <h3 class="text-xl font-bold text-slate-800 mb-6">All Students</h3>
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
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-slate-200">
                                            @forelse($students ?? [] as $student)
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
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="7" class="px-4 py-12 text-center">
                                                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                                    <p class="text-slate-500">No students found</p>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if(isset($students) && method_exists($students, 'links'))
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

            @elseif($user->isTeacher())
                <!-- Teacher View - Only Students -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-slate-800 mb-6">My Students</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">#</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Name</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Code</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Phone</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Classes</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    @forelse($students ?? [] as $student)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-900">{{ $student->name }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->code }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->email }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-600">{{ $student->phone }}</td>
                                        <td class="px-4 py-4 text-sm">
                                            @php
                                                $studentClasses = $classes->filter(function($class) use ($student) {
                                                    return $class->students->contains('id', $student->id);
                                                });
                                            @endphp
                                            @if($studentClasses->count() > 0)
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach($studentClasses as $class)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                            {{ $class->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-slate-400 text-sm">No classes</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-12 text-center">
                                            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                                            <p class="text-slate-500">No students found</p>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        // Tab switching functionality
        function switchTab(tabName) {
            // Hide all tab panes
            document.querySelectorAll('.tab-pane-content').forEach(pane => {
                pane.classList.add('hidden');
            });

            // Remove active styles from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-blue-500', 'text-blue-600', 'bg-white');
                button.classList.add('border-transparent', 'text-slate-600');
            });

            // Show selected tab pane
            const selectedPane = document.getElementById(tabName + '-content');
            if (selectedPane) {
                selectedPane.classList.remove('hidden');
            }

            // Add active styles to clicked tab
            const clickedTab = document.getElementById('tab-' + tabName);
            if (clickedTab) {
                clickedTab.classList.remove('border-transparent', 'text-slate-600');
                clickedTab.classList.add('border-blue-500', 'text-blue-600', 'bg-white');
            }

            // Re-initialize icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Ensure first tab is visible on load
        document.addEventListener('DOMContentLoaded', function() {
            const firstTab = document.getElementById('classes-content');
            if (firstTab) {
                firstTab.classList.remove('hidden');
            }
        });
    </script>
</x-lumos-app-layout>
