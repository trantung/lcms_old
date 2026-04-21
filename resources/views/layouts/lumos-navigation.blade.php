<!-- SIDEBAR -->
<aside class="w-72 bg-slate-900 text-slate-300 flex flex-col fixed inset-y-0 left-0 z-50 shadow-2xl transition-all duration-300">
    
    <!-- User Profile Header -->
    <div class="p-5 border-b border-slate-700/50">
        <div class="flex items-center gap-3 mb-4">
            @php
                $user = Auth::guard('lumos')->user();
                $initials = '';
                if ($user && $user->name) {
                    $nameParts = explode(' ', $user->name);
                    if (count($nameParts) >= 2) {
                        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts) - 1], 0, 1));
                    } else {
                        $initials = strtoupper(substr($user->name, 0, 2));
                    }
                } else {
                    $initials = 'LU';
                }
            @endphp
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center text-white font-bold shadow-lg">
                {{ $initials }}
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-white font-semibold text-sm truncate">{{ $user->name ?? 'User' }}</h3>
                <p class="text-xs text-slate-400 truncate">{{ $user->email ?? '' }}</p>
                <!-- <div class="flex items-center mt-1">
                    @php
                        $lumosUser = Auth::guard('lumos')->user();
                    @endphp
                    @if($lumosUser && $lumosUser->isAdmin())
                        <span class="text-[10px] uppercase tracking-wider bg-slate-800 text-blue-400 px-1.5 py-0.5 rounded border border-slate-700">Admin</span>
                    @else
                        <span class="text-[10px] uppercase tracking-wider bg-slate-800 text-emerald-400 px-1.5 py-0.5 rounded border border-slate-700">Student</span>
                    @endif
                </div> -->
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 overflow-y-auto custom-scrollbar p-3">
        <ul class="space-y-1">
            
            <!-- Dashboard -->
            <li>
                <a href="{{ route('lumos.dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('lumos.dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="home" class="w-5 h-5 {{ request()->routeIs('lumos.dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            @php
                $lumosUser = Auth::guard('lumos')->user();
            @endphp
            
            @if($lumosUser && $lumosUser->isAdmin())
                <li>
                    <a href="{{ route('lumos.admin.classes.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('lumos.admin.classes.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i data-lucide="book-open" class="w-5 h-5 {{ request()->routeIs('lumos.admin.classes.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Classes</span>
                    </a>
                </li>
                
                <li>
                    <a href="{{ route('lumos.admin.readings.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('lumos.admin.readings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i data-lucide="file-text" class="w-5 h-5 {{ request()->routeIs('lumos.admin.readings.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Readings</span>
                    </a>
                </li>
            @endif
            
            <li>
                <a href="{{ route('lumos.students.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('lumos.students.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="users" class="w-5 h-5 {{ request()->routeIs('lumos.students.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Students</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Logout Footer -->
    <div class="p-4 border-t border-slate-700/50 bg-slate-900">
        <form method="POST" action="{{ route('lumos.logout') }}">
            @csrf
            <button type="submit" class="flex items-center gap-3 w-full p-2.5 text-sm font-medium text-red-400 hover:bg-red-500/10 rounded-lg transition-colors">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span>Đăng xuất</span>
            </button>
        </form>
    </div>
</aside>

<script>
    // Initialize Lucide Icons when navigation loads
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

