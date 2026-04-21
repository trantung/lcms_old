<<<<<<< HEAD
@extends('layouts.app')
<!-- <h2 class="font-semibold text-xl text-gray-800 leading-tight">
    {{ __('Dashboard Admin') }}
</h2>

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                {{ __("You're logged in!") }}
                <p><a href="users" class="btn btn-primary">Users</a></p>
=======
<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="flex text-sm text-slate-500 mb-2">
                <span class="hover:text-blue-600 cursor-pointer transition-colors">Trang chủ</span>
                <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
                <span>Admin Dashboard</span>
            </nav>
            <h1 class="text-3xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="text-slate-500 mt-1">Quản lý hệ thống</p>
        </div>
    </x-slot>
 
    <div class="p-8">
        <!-- Welcome Message Card -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-6">
            <div class="p-6">
                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 bg-slate-100 rounded-full p-4">
                        <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">{{ __("You're logged in!") }}</h2>
                        <p class="text-slate-500 mt-1">Chào mừng bạn đến với trang quản trị hệ thống.</p>
                    </div>
                </div>
>>>>>>> production
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Users Management Card -->
            <a href="{{ url('users') }}" class="block group">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg hover:border-blue-300 transition-all duration-300">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3 group-hover:bg-blue-200 transition-colors">
                                <i data-lucide="users" class="w-8 h-8 text-blue-600"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 group-hover:text-blue-600 transition-colors">Quản lý Users</h3>
                                <p class="text-sm text-slate-500 mt-1">Xem và quản lý người dùng</p>
                            </div>
                        </div>
                        <div class="flex items-center text-blue-600 text-sm font-medium">
                            <span>Truy cập ngay</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
<<<<<<< HEAD
</div> -->
=======

    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</x-app-layout>
>>>>>>> production
