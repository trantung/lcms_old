<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ICANCONNECT - Quản lý Sản Phẩm</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    {{-- <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" rel="stylesheet"> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link href="{{ URL::asset('css/style.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/bbbootstrap/libraries@main/choices.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/7.5.1/tinymce.min.js" integrity="sha512-8+JNyduy8cg+AUuQiuxKD2W7277rkqjlmEE/Po60jKpCXzc+EYwyVB8o3CnlTGf98+ElVPaOBWyme/8jJqseMA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" integrity="sha512-XMVd28F1oH/O71fzwBnV7HucLxVwtxf26XV8P4wPk26EDxuGZ91N8bsOttmnomcCD3CS5ZMRL50H0GgOHvegtg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/gh/bbbootstrap/libraries@main/choices.min.js"></script>
</head>

<<<<<<< HEAD
<body class="full-layout-100 format-site  path-local path-local-omo_management path-local-omo_management-product chrome dir-ltr lang-vi yui-skin-sam yui3-skin-sam english-ican-vn--classroom pagelayout-admin course-1 context-1 theme-lfw header-light2 default-login loggedin noguestuser editfw hide-sidebars coursetheme- custom_id_a59e006be59d custom_id_5e37f615d176 custom_id_5b1649004a21 mv5f0d87962d8b1 isadminuser nosidebar-case jsenabled dndsupported">
    @include('layouts.header')
    <div class="mb2notices"></div>
    @include('layouts.navigation')

    <div class="content-wrapper">
        @include('layouts.breadcrumb')
        @yield('content')
    </div>
    @include('layouts.footer')

    @include('template.popup.emoji')

    @include('template.popup.h5p')

    @include('template.popup.link')

    @include('template.popup.delete-confirm')

    <!-- <div class="theme-links closed">
        <a href="#" class="toggle-open" title="Cài đặt" data-width="350"><i class="icon1 fa fa-sliders"></i></a>
        <ul>
            <li><a href="https://english.ican.vn/classroom/admin/category.php?category=theme_mb2cg" title="All settings"><i class="fa fa-cogs"></i> All settings</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingsgeneral" title="General"><i class="fa fa-dashboard"></i> General</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingsfeatures" title="Features"><i class="fa fa-dashboard"></i> Features</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingsfonts" title="Fonts"><i class="fa fa-font"></i> Fonts</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingsnav" title="Menus"><i class="fa fa-navicon"></i> Menus</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingssocial" title="Social"><i class="fa fa-share-alt"></i> Social</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingsstyle" title="Style"><i class="fa fa-paint-brush"></i> Style</a></li>
            <li><a href="https://english.ican.vn/classroom/admin/settings.php?section=theme_mb2cg_settingstypography" title="Typography"><i class="fa fa-text-height"></i> Typography</a></li>
            <li class="custom-link"><a href="https://english.ican.vn/classroom/admin/search.php" class="siteadmin-link"><i class="fa fa-sitemap"></i> Quản trị hệ thống</a></li>
            <li class="custom-link"><a href="https://english.ican.vn/classroom/admin/purgecaches.php?confirm=1&amp;sesskey=OcPVKC4cMP&amp;returnurl=%2Flocal%2Fomo_management%2Fcourse%2Fdetail.php%3Fcourse_id%3D171%26amp%3Bcategory_id%3D0" class="link-purgecaches" title="Dọn dẹp tất cả bộ nhớ đệm"><i class="fa fa-cog"></i> Dọn dẹp tất cả bộ nhớ đệm</a></li>
            <li class="custom-link"><a href="https://mb2themes.com/docs/cognitio" target="_blank" class="link-doc" title="Documentation"><i class="fa fa-info-circle"></i> Documentation</a></li>
            <li class="custom-link"><a href="https://themeforest.net/user/marbol2/portfolio" target="_blank" class="link-more" title="More Themes"><i class="fa fa-shopping-basket"></i> More Themes</a></li>
        </ul>
    </div> -->

    <!-- <a class="theme-scrolltt active" href="#">
        <i class="fa fa-chevron-up" data-scrollspeed="400"></i>
    </a> -->

    <script src="{{ URL::asset('js/app.js') }}"></script>
    <!-- <script src="{{ URL::asset('js/products.js') }}"></script>
    <script src="{{ URL::asset('js/product_detail.js') }}"></script> -->
    <!-- <script src="{{ URL::asset('js/activity/video.js') }}"></script>
    <script src="{{ URL::asset('js/activity/quiz.js') }}"></script> -->
</body>

=======
        <!-- Tailwind CSS -->
        <script src="https://cdn.tailwindcss.com"></script>
        
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        
        <!-- Bootstrap (kept for compatibility) -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">
        <!-- Swiper CSS -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/freeps2/a7rarpress@main/swiper-bundle.min.css">
        
        <!-- Lucide Icons -->
        <script src="https://unpkg.com/lucide@latest"></script>
        
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-A3rJD856KowSb7dwlZdYEkO39Gagi7vIsF0jrRAoQmDKKtQBHUuLZ9AsSv4jD4Xa" crossorigin="anonymous"></script>
        
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background-color: #f8fafc;
            }
            
            /* Custom Scrollbar */
            .custom-scrollbar::-webkit-scrollbar {
                width: 5px;
            }
            .custom-scrollbar::-webkit-scrollbar-track {
                background: transparent;
            }
            .custom-scrollbar::-webkit-scrollbar-thumb {
                background: #334155;
                border-radius: 10px;
            }
            .custom-scrollbar::-webkit-scrollbar-thumb:hover {
                background: #475569;
            }

            /* Sidebar Submenu Transitions */
            .submenu {
                transition: max-height 0.3s ease-in-out, opacity 0.3s ease-in-out;
                max-height: 0;
                opacity: 0;
                overflow: hidden;
            }
            .submenu.open {
                max-height: 500px;
                opacity: 1;
            }

            .arrow-icon {
                transition: transform 0.2s;
            }
            .arrow-icon.rotate {
                transform: rotate(90deg);
            }
        </style>
    </head>
    <body class="text-slate-800">
        <div class="flex min-h-screen">
            @include('layouts.navigation')

            <!-- MAIN CONTENT WRAPPER -->
            <div class="flex-1 ml-72 flex flex-col min-h-screen">
                <!-- GLOBAL HEADER -->
                <header class="sticky top-0 z-40 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-4 flex justify-between items-center">
                    <!-- Search -->
                    <div class="relative w-96 hidden md:block">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input 
                          type="text" 
                          placeholder="Tìm kiếm chức năng..." 
                          class="w-full pl-10 pr-4 py-2 bg-slate-100 border-transparent focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 rounded-lg text-sm transition-all outline-none"
                        />
                    </div>

                    <!-- Right Actions -->
                    <div class="flex items-center gap-4">
                        <button class="relative p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-full transition-colors">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white"></span>
                        </button>
                        <div class="h-8 w-[1px] bg-slate-200 mx-1"></div>
                        <div class="hidden md:block text-right">
                            <p class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-slate-500">{{ Auth::user()->email }}</p>
                        </div>
                    </div>
                </header>

                <!-- Page Heading -->
                @if (isset($header))
                    <div class="bg-white border-b border-slate-200">
                        <div class="px-8 py-6">
                            {{ $header }}
                        </div>
                    </div>
                @endif

                <!-- Page Content -->
                <main class="flex-1">
                    {{ $slot }}
                </main>
            </div>
        </div>
        
        <script>
            // Initialize Lucide Icons
            document.addEventListener('DOMContentLoaded', function() {
                lucide.createIcons();
            });
        </script>
    </body>
>>>>>>> production
</html>
