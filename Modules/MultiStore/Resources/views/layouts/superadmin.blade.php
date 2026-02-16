<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Multi-Store Control Hub') - {{ config('app.name', 'PMS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .superadmin-sidebar {
            background: linear-gradient(180deg, #111827 0%, #1f2937 50%, #111827 100%);
        }
        body {
            overflow-x: hidden;
        }
        .main-content-wrapper {
            height: calc(100vh - 4rem);
            overflow-y: auto;
            overflow-x: hidden;
        }
        .sticky-header {
            position: sticky;
            top: 0;
            z-index: 40;
        }
        /* Ensure spacing is maintained when sidebar expands */
        .main-content-area {
            margin-left: 4rem; /* 64px for collapsed sidebar (w-16) */
            padding-left: 1.5rem; /* 24px spacing between sidebar and content */
            transition: margin-left 0.3s ease;
        }
        /* When sidebar is hovered (expanded to 16rem/256px), adjust margin to maintain spacing */
        .superadmin-sidebar:hover ~ .main-content-area {
            margin-left: 16rem; /* 256px for expanded sidebar (w-64) */
        }
        @media (max-width: 768px) {
            .main-content-wrapper {
                height: calc(100vh - 4rem);
            }
            .main-content-area {
                margin-left: 4rem;
                padding-left: 1rem;
            }
        }
    </style>
</head>
<body class="font-sans antialiased bg-gray-50">
    <div class="min-h-screen flex">
        <!-- Left Sidebar - Multi-Store Super Admin -->
        <aside class="fixed left-0 top-0 h-screen w-16 superadmin-sidebar text-white shadow-2xl transition-all duration-300 z-50 hover:w-64 group">
            <div class="h-full flex flex-col">
                <!-- Logo/Icon at top -->
                <div class="h-16 flex items-center justify-center border-b border-gray-700 group-hover:justify-start group-hover:px-4 transition-all duration-300">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center shadow-lg flex-shrink-0">
                        <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <span class="ml-3 hidden group-hover:block text-white font-bold text-sm whitespace-nowrap">Multi-Store Control Hub</span>
                </div>

                <!-- Navigation Icons -->
                <nav class="flex-1 py-4 space-y-1 overflow-y-auto px-2">
                    <a href="{{ route('superadmin.dashboard') }}" 
                        class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.dashboard') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                        title="Dashboard">
                        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span class="ml-3 hidden group-hover:block whitespace-nowrap">Dashboard</span>
                    </a>
                    
                    <!-- Stores Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.stores.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.stores.index') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.stores.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Stores">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Stores</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.stores.index') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.stores.index') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">All Stores</span>
                            </a>
                            <a href="{{ route('superadmin.stores.create') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.stores.create') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Add Store</span>
                            </a>
                        </div>
                    </div>
                    <!-- Inventory Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.inventory.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.inventory.global-stock') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.inventory.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Inventory">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Inventory</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.inventory.global-stock') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.inventory.global-stock') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Global Stock</span>
                            </a>
                            <a href="{{ route('superadmin.inventory.master-catalog') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.inventory.master-catalog') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Master Catalog</span>
                            </a>
                        </div>
                    </div>
                    <!-- Transfer Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.transfer.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.transfer.requests') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.transfer.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Transfers">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Transfers</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.transfer.requests') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.transfer.requests') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Pending Requests</span>
                            </a>
                            <a href="{{ route('superadmin.transfer.create') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.transfer.create') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">New Transfer</span>
                            </a>
                            <a href="{{ route('superadmin.transfer.history') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.transfer.history') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">History</span>
                            </a>
                        </div>
                    </div>
                    <!-- Finance Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.finance.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.finance.branch-revenue') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.finance.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Finance">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Finance</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.finance.branch-revenue') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.finance.branch-revenue') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Branch Revenue</span>
                            </a>
                            <a href="{{ route('superadmin.finance.expenses') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.finance.expenses') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Expenses</span>
                            </a>
                            <a href="{{ route('superadmin.finance.tax-summary') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.finance.tax-summary') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Tax Summary</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Analytics Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.analytics.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.analytics.sales-performance') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.analytics.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Analytics">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Analytics</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.analytics.sales-performance') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.analytics.sales-performance') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Sales Performance</span>
                            </a>
                            <a href="{{ route('superadmin.analytics.top-branches') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.analytics.top-branches') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Top Branches</span>
                            </a>
                            <a href="{{ route('superadmin.analytics.profit-loss') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.analytics.profit-loss') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Profit & Loss</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Reports Menu with Sub-menu -->
                    <div x-data="{ expanded: {{ request()->routeIs('superadmin.reports.*') ? 'true' : 'false' }} }" class="menu-item-wrapper">
                        <a href="{{ route('superadmin.reports.sales-by-branch') }}" 
                            @click.prevent="expanded = !expanded"
                            class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.reports.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                            title="Reports">
                            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 2v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">Reports</span>
                            <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200" :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <div x-show="expanded" x-transition class="ml-4 mt-1 space-y-1 hidden group-hover:block">
                            <a href="{{ route('superadmin.reports.sales-by-branch') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.reports.sales-by-branch') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Sales by Branch</span>
                            </a>
                            <a href="{{ route('superadmin.reports.top-performing') }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('superadmin.reports.top-performing') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
                                <span class="hidden group-hover:block">Top Performing</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Products Menu -->
                    <a href="{{ route('superadmin.products.bulk-upload') }}" 
                        class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.products.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                        title="Products">
                        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span class="ml-3 hidden group-hover:block whitespace-nowrap">Products</span>
                    </a>
                    
                    <!-- User Management Menu -->
                    <a href="{{ route('superadmin.users.index') }}" 
                        class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ request()->routeIs('superadmin.users.*') ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800' }}"
                        title="User Management">
                        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <span class="ml-3 hidden group-hover:block whitespace-nowrap">User Management</span>
                    </a>
                </nav>

                <!-- User section at bottom -->
                <div class="mt-auto border-t border-gray-700 bg-gray-900/50 backdrop-blur-sm p-2">
                    <div class="flex items-center justify-center group-hover:justify-start group-hover:px-2 transition-all duration-300">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center shadow-lg flex-shrink-0">
                            <span class="text-gray-900 font-bold text-sm">S</span>
                        </div>
                        <div class="ml-3 hidden group-hover:block flex-1 min-w-0">
                            <div class="text-sm font-medium text-white truncate">{{ auth()->user()->name ?? 'Super Administrator' }}</div>
                            <div class="text-xs text-gray-400 truncate">{{ auth()->user()->email ?? 'superadmin@ayaantec.com' }}</div>
                        </div>
                        <form action="{{ route('superadmin.logout') }}" method="POST" class="hidden group-hover:block ml-2">
                            @csrf
                            <button type="submit" class="p-2 text-gray-400 hover:text-red-400 transition-colors" title="Logout">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col main-content-area min-h-screen">
            <!-- Top Header Bar -->
            <header class="sticky-header bg-white border-b border-gray-200 h-16 flex items-center justify-between px-6 shadow-sm flex-shrink-0 relative">
                <!-- Left Section: Title and Store Info -->
                <div class="flex items-center gap-4 flex-shrink-0">
                    <h1 class="text-xl font-bold text-gray-800">@yield('title', 'Multi-Store Control Hub - Dashboard')</h1>
                    @if(session('current_store_id'))
                    @php
                        $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                    @endphp
                    @if($currentStore)
                    <div class="flex items-center gap-2 text-sm text-gray-600">
                        <span>Store: {{ $currentStore->name }} - {{ $currentStore->code }}</span>
                        <form action="{{ route('superadmin.clear-store') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded text-xs">Clear Store</button>
                        </form>
                    </div>
                    @endif
                    @endif
                </div>
                
                <!-- Center Section: Global Search -->
                <div class="absolute left-1/2 transform -translate-x-1/2 w-full max-w-md">
                    <form method="GET" action="{{ route('superadmin.search') }}">
                        <input type="text" name="q" value="{{ request('q') }}" 
                            placeholder="Search transactions, stores, staff..." 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                    </form>
                </div>
                
                <!-- Right Section: User Info -->
                <div class="flex items-center gap-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-yellow-400 flex items-center justify-center">
                            <span class="text-gray-900 font-bold text-xs">S</span>
                        </div>
                        <div class="text-sm">
                            <div class="font-medium text-gray-800">{{ auth()->user()->name ?? 'Super Administrator' }}</div>
                            <div class="text-xs text-gray-500">Super Admin</div>
                        </div>
                    </div>
                    <form action="{{ route('superadmin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded text-sm font-medium">Logout</button>
                    </form>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 bg-gray-50 p-6 main-content-wrapper">
                @if (session('success'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-sm text-green-800">{{ session('success') }}</p>
                </div>
                @endif

                @if (session('error'))
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-sm text-red-800">{{ session('error') }}</p>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>

