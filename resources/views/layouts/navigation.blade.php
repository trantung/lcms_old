<<<<<<< HEAD
<div id="main-navigation">
    <div class="main-navigation-inner">
        <div class="container-fluid menu-container">
            <div class="row pc-menu">
                <div class="col-md-12">
                    <a class="menu-bar show-menu" href="#" title="Menu">
                        <i class="fa fa-bars"></i> Menu
                    </a>
                    <ul class="main-menu theme-ddmenu clearfix sf-js-enabled desk-menu" data-animtype="1" data-animspeed="150" style="touch-action: pan-y;">
                        <!-- Home -->
                        <li class="home-item">
                            <a href="#"><i style="font-size:25px;" class="fa fa-home"></i></a>
                        </li>

                        <!-- Dynamic Menus -->
                        @foreach($menus as $menu)
                            <li class="dropdown">
                                <a href="#" title="{{ $menu['title'] }}" class="sf-with-ul">
                                    {{ $menu['title'] }}
                                    <span class="mobile-arrow"></span>
                                </a>
                                <ul class="dropdown-list">
                                    @foreach($menu['items'] as $item)
                                        <li>
                                            @if(isset($item['url']))
                                                <a href="{{ $item['url'] }}" target="_blank">{{ $item['name'] }}</a>
                                            @elseif(isset($item['route']))
                                                <a href="{{ route($item['route']) }}">{{ $item['name'] }}</a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach

                        <!-- Search -->
                        <!-- <li class="search-item">
                            <a href="#" title="Tìm kiếm"><i class="fa fa-search"></i></a>
                        </li> -->

                        <!-- Bookmarks -->
                        <!-- <li class="bookmarks-item dropdown">
                            <a href="#" title="Bookmarks" class="sf-with-ul">
                                <span class="text">Bookmarks</span>
                                <i class="fa fa-bookmark"></i>
                                <span class="mobile-arrow"></span>
                            </a>
                            <ul class="theme-bookmarks dropdown-list">
                                <li class="theme-bookmarks-add">
                                    <a href="#" class="theme-bookmarks-form" title="Đánh dấu trang này">
                                        Đánh dấu trang này
                                    </a>
                                </li>
                            </ul>
                        </li> -->
                    </ul>

                </div>
            </div>
        </div>
        <!-- <div class="theme-searchform">
            <a href="#" class="search-close">
                <i class="icon2 fa-solid fa-xmark"></i>
            </a>
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <form id="theme-search" action="#">
                            <input id="theme-searchbox" type="text" placeholder="Tìm kiếm khoá học" name="search">
                            <button type="submit"><i class="fa fa-search"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div> -->
    </div>
</div>
=======
<!-- SIDEBAR -->
<aside class="w-72 bg-slate-900 text-slate-300 flex flex-col fixed inset-y-0 left-0 z-50 shadow-2xl transition-all duration-300">
    
    <!-- User Profile Header -->
    <div class="p-5 border-b border-slate-700/50">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center text-white font-bold shadow-lg">
                @php
                    $initials = '';
                    $nameParts = explode(' ', Auth::user()->name);
                    if (count($nameParts) >= 2) {
                        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts) - 1], 0, 1));
                    } else {
                        $initials = strtoupper(substr(Auth::user()->name, 0, 2));
                    }
                @endphp
                {{ $initials }}
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-white font-semibold text-sm truncate">{{ Auth::user()->name }}</h3>
                <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                <!-- <div class="flex items-center mt-1">
                    <span class="text-[10px] uppercase tracking-wider bg-slate-800 text-blue-400 px-1.5 py-0.5 rounded border border-slate-700">Admin</span>
                </div> -->
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 overflow-y-auto custom-scrollbar p-3">
        <ul class="space-y-1">
            
            <!-- Single Item: Trang chủ -->
            <li>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="home" class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Trang chủ</span>
                </a>
            </li>

            @if(Auth::user()->canAccessMenu('video-ai'))
            <li>
                <a href="{{ route('video-ai.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('video-ai.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="video" class="w-5 h-5 {{ request()->routeIs('video-ai.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Video AI Manager</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('context'))
            <li>
                <a href="{{ route('open_ai_context.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('open_ai_context.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="file-text" class="w-5 h-5 {{ request()->routeIs('open_ai_context.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Context</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('moodle-category'))
            <li>
                <a href="{{ route('moodle_category.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('moodle_category.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="folder-tree" class="w-5 h-5 {{ request()->routeIs('moodle_category.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Moodle Categories</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('quotes'))
            <li>
                <a href="{{ route('quotes.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('quotes.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="quote" class="w-5 h-5 {{ request()->routeIs('quotes.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Quote Động lực</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('contacts'))
            <li>
                <a href="{{ route('contacts.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('contacts.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="users" class="w-5 h-5 {{ request()->routeIs('contacts.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Contacts CRM</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('token-management'))
            <li>
                <a href="{{ route('token.set-form') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('token.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="coins" class="w-5 h-5 {{ request()->routeIs('token.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Set Token</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->type == 1)
            <li>
                <a href="{{ route('domain-maintenances.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('domain-maintenances.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="wrench" class="w-5 h-5 {{ request()->routeIs('domain-maintenances.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Domain Maintenance</span>
                </a>
            </li>

            {{-- Admin Students Assignment --}}
            <li>
                <a href="{{ route('admin.students.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.students.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="graduation-cap" class="w-5 h-5 {{ request()->routeIs('admin.students.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Giao bài cho học sinh</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('lesson-steps'))
            <li>
                <a href="{{ route('lesson-steps.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('lesson-steps.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="book" class="w-5 h-5 {{ request()->routeIs('lesson-steps.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Lesson Steps</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->email === 'trantunghn196@gmail.com')
            <!-- Station Analysis -->
            <li>
                <a href="{{ route('station-analysis.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('station-analysis.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="radio" class="w-5 h-5 {{ request()->routeIs('station-analysis.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Phân tích trạm</span>
                </a>
            </li>

            <!-- Station Groups -->
            <li>
                <a href="{{ route('station-groups.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('station-groups.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="folder" class="w-5 h-5 {{ request()->routeIs('station-groups.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Nhóm trạm</span>
                </a>
            </li>
            @endif

            <li>
                <a href="{{ route('video-generation.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('video-generation.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i data-lucide="film" class="w-5 h-5 {{ request()->routeIs('video-generation.*') ? 'text-white' : 'text-slate-400' }}"></i>
                    <span>Video Generation</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Logout Footer -->
    <div class="p-4 border-t border-slate-700/50 bg-slate-900">
        <form method="POST" action="{{ route('logout') }}">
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
>>>>>>> production
