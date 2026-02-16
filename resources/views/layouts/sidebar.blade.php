<!-- Sidebar Navigation -->
<aside id="sidebar"
    class="fixed left-0 top-0 h-full w-16 bg-gradient-to-b from-gray-900 via-gray-800 to-gray-900 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 text-white transition-all duration-300 z-50 hover:w-64 group shadow-2xl"
    x-data="{ expanded: false }">
    <!-- Logo Section -->
    <div
        class="h-16 flex items-center justify-center border-b border-gray-700 group-hover:justify-start group-hover:px-4 transition-all duration-300">
        @php
        // Get global logo from default store (Centralized Settings)
        $logo = \App\Services\CentralizedSettingsService::getGlobalLogo();
        $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($logo);
        @endphp
        
        @if($logoUrl)
            {{-- Show Company Logo when expanded (hover) --}}
            <img src="{{ $logoUrl }}" alt="{{ __('Logo') }}"
                class="h-10 w-auto max-w-[200px] object-contain rounded hidden group-hover:block">
            {{-- Show Icon when collapsed --}}
            <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center shadow-lg group-hover:hidden">
                <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                    </path>
                </svg>
            </div>
        @else
            {{-- Fallback: Default Icon when no logo --}}
            <div
                class="h-10 w-10 rounded-lg bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                    </path>
                </svg>
            </div>
        @endif
    </div>

    <!-- Menu Items -->
    <nav class="mt-4 space-y-1 px-2 overflow-y-auto h-[calc(100vh-200px)]">
        @if(isset($menus) && $menus->count() > 0)
        @foreach($menus as $menu)
        <x-sidebar-item :menu="$menu" />
        @endforeach
        @else
        <!-- Fallback to static menus if dynamic menus not loaded -->
        <a href="{{ route('dashboard') }}"
            class="flex items-center px-3 py-3 rounded-lg hover:bg-gray-800 dark:hover:bg-gray-700 transition-colors {{ request()->routeIs('dashboard') ? 'bg-yellow-400 text-gray-900' : 'text-gray-300' }}"
            title="{{ __('Dashboard') }}">
            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                </path>
            </svg>
            <span class="ml-3 hidden group-hover:block whitespace-nowrap">{{ __('Dashboard') }}</span>
        </a>
        @endif
    </nav>

    <!-- Bottom Section - User Profile & Logout -->
    <div class="absolute bottom-0 left-0 right-0 p-2 border-t border-gray-700 bg-gray-900/50 backdrop-blur-sm">
        <div class="flex items-center px-3 py-2 rounded-lg hover:bg-gray-800 dark:hover:bg-gray-700 transition-colors">
            <div
                class="w-8 h-8 rounded-full bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center flex-shrink-0 shadow-lg">
                <span class="text-gray-900 text-sm font-semibold">{{ substr(Auth::user()->name, 0, 1) }}</span>
            </div>
            <div class="ml-3 hidden group-hover:block flex-1 min-w-0">
                <div class="text-sm font-medium text-white truncate">{{ Auth::user()->name }}</div>
                <div class="text-xs text-gray-400 truncate">{{ Auth::user()->email }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-2">
            @csrf
            <button type="submit"
                class="flex items-center w-full px-3 py-2 rounded-lg hover:bg-red-600 transition-colors text-gray-300"
                title="{{ __('Logout') }}">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                    </path>
                </svg>
                <span class="ml-3 hidden group-hover:block whitespace-nowrap">{{ __('Logout') }}</span>
            </button>
        </form>
    </div>
</aside>
