<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $pageTitle = isset($header) ? $companyName . ' - ' . strip_tags($header) : $companyName;
    @endphp
    <title>{{ $pageTitle }}</title>

    <!-- Favicon -->
    @php
        $faviconUrl = \App\Helpers\AssetHelper::publicStorageUrl($favicon);
    @endphp
    @if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    @else
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💊</text></svg>">
    @endif

    <!-- Fonts: Using system fonts and Inter (configured in Tailwind) -->

    <!-- Scripts -->
    @php
        $manifestPath = public_path('build/manifest.json');
        $hotPath = public_path('hot');
        $hasViteBuild = (is_file($manifestPath) && is_readable($manifestPath)) || (is_file($hotPath) && is_readable($hotPath));
    @endphp
    
    @if($hasViteBuild)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- Fallback: Link to prebuilt assets if manifest.json exists but Vite helper fails --}}
        @if(is_file($manifestPath))
            @php
                try {
                    $manifest = json_decode(file_get_contents($manifestPath), true);
                    if (isset($manifest['resources/css/app.css']['file'])) {
                        echo '<link rel="stylesheet" href="' . asset('build/' . $manifest['resources/css/app.css']['file']) . '">';
                    }
                    if (isset($manifest['resources/js/app.js']['file'])) {
                        echo '<script src="' . asset('build/' . $manifest['resources/js/app.js']['file']) . '" defer></script>';
                    }
                } catch (\Exception $e) {
                    // Manifest parsing failed - show admin notice
                    if (auth()->check() && auth()->user()->hasRole('Super Admin')) {
                        echo '<!-- Vite build assets missing. Run: npm run build -->';
                    }
                }
            @endphp
        @else
            {{-- No build assets - show notice for admins only --}}
            @if(auth()->check() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('Super Admin'))
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
                    <div class="flex">
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Assets Missing:</strong> Vite build files not found. Please run <code>npm run build</code> or upload the <code>public/build</code> folder.
                            </p>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif

    <!-- Theme Script (Load before body to prevent flash) -->
    <script>
        (function () {
            const theme = localStorage.getItem('theme') || 'light';
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
        
        // Define toggleThemeNav function early so it's available when buttons are clicked
        window.toggleThemeNav = function() {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark');
            const newTheme = isDark ? 'light' : 'dark';

            // Toggle class immediately
            if (newTheme === 'dark') {
                html.classList.add('dark');
            } else {
                html.classList.remove('dark');
            }

            // Save to localStorage
            localStorage.setItem('theme', newTheme);

            // Update icons (will be available after DOM loads)
            setTimeout(function() {
                const lightIcon = document.getElementById('themeIconLight');
                const darkIcon = document.getElementById('themeIconDark');
                if (newTheme === 'dark') {
                    if (lightIcon) lightIcon.classList.remove('hidden');
                    if (darkIcon) darkIcon.classList.add('hidden');
                } else {
                    if (lightIcon) lightIcon.classList.add('hidden');
                    if (darkIcon) darkIcon.classList.remove('hidden');
                }
            }, 0);

            // Save to server (if authenticated)
            @auth
            fetch('{{ route("admin.settings.theme.toggle") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ theme: newTheme })
            }).catch(function(err) {
                console.error('Theme save failed:', err);
            });
            @endauth
        };
    </script>
</head>

<body class="font-sans antialiased">
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900 flex">
        <!-- Sidebar -->
        @include('layouts.sidebar')

        <!-- Main Content Area -->
        <div class="flex-1 ml-0 sm:ml-16 transition-all duration-300" x-data="{ sidebarOpen: false }">
            <!-- Top Navigation Bar -->
            <nav
                class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 h-14 sm:h-16 flex items-center justify-between px-3 sm:px-6 shadow-sm">
                <div class="flex items-center gap-2 sm:gap-4 flex-1 min-w-0">
                    <!-- Hamburger Menu (Mobile) -->
                    <button @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden p-2 rounded-md text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>

                    <!-- Back to Dashboard/eCommerce Hub Button -->
                    @php
                        $isEcommerceRoute = request()->routeIs('admin.ecommerce.*');
                        $isEcommerceDashboard = request()->routeIs('admin.ecommerce.dashboard');
                        $isMainDashboard = request()->routeIs('dashboard');
                    @endphp
                    @if(!$isMainDashboard && !$isEcommerceDashboard)
                        @if($isEcommerceRoute)
                            <a href="{{ route('admin.ecommerce.dashboard') }}"
                                class="hidden sm:flex items-center gap-2 px-2 sm:px-3 py-1.5 sm:py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md transition-colors text-xs sm:text-sm font-medium">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                <span class="hidden md:inline">{{ __('Back to eCommerce Hub') }}</span>
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}"
                                class="hidden sm:flex items-center gap-2 px-2 sm:px-3 py-1.5 sm:py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md transition-colors text-xs sm:text-sm font-medium">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                <span class="hidden md:inline">{{ __('Back to Dashboard') }}</span>
                            </a>
                        @endif
                    @endif

                    <!-- Page Title (from header slot) -->
                    @isset($header)
                    <div class="text-base sm:text-lg md:text-xl font-semibold text-gray-800 dark:text-gray-200 truncate">
                        {{ $header }}
                    </div>
                    @endisset
                </div>

                <div class="flex items-center gap-1 sm:gap-2 md:gap-3">
                    <!-- Store Context Display (Only for Super Admin viewing a store) -->
                    @if(session('current_store_id') && session('store_context') === 'store' && \App\Support\MultiStoreHelper::available())
                        @php
                            $currentStore = \Modules\MultiStore\Models\Store::find(session('current_store_id'));
                            $isSuperAdmin = Auth::check() && (Auth::user()->hasRole('Super Admin') || Auth::user()->hasRole('admin'));
                        @endphp
                        @if($currentStore && $isSuperAdmin)
                        <div class="flex items-center gap-2">
                            <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 hidden sm:inline">
                                Store: {{ $currentStore->name }}
                            </span>
                            <form action="{{ route('superadmin.clear-store') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" 
                                    class="px-2 sm:px-3 py-1 sm:py-1.5 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md transition-colors text-xs sm:text-sm font-medium">
                                    Clear Store
                                </button>
                            </form>
                        </div>
                        @endif
                    @endif

                    <!-- Ecommerce Website Icon -->
                    @php
                        $ecommerceModuleEnabled = class_exists(\App\Modules\Ecommerce\Http\Controllers\Storefront\StorefrontController::class);
                    @endphp
                    @if($ecommerceModuleEnabled)
                    <a href="{{ route('home') }}" target="_blank"
                        class="inline-flex items-center justify-center w-8 h-8 sm:w-10 sm:h-10 rounded-md bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg focus:outline-none"
                        title="{{ __('Visit Website') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path>
                        </svg>
                    </a>
                    @endif

                    <!-- Language Switcher -->
                    @if(isset($activeLanguages) && $activeLanguages->count() > 0)
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button
                                class="inline-flex items-center justify-center w-8 h-8 sm:w-10 sm:h-10 rounded-md bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg focus:outline-none"
                                title="{{ __('Change Language') }}">
                                @php
                                    $currentIconUrl = isset($currentLanguage) && $currentLanguage && $currentLanguage->icon
                                        ? \App\Helpers\AssetHelper::publicStorageUrl($currentLanguage->icon)
                                        : null;
                                @endphp
                                @if($currentIconUrl)
                                    <!-- Language Icon -->
                                    <img src="{{ $currentIconUrl }}" 
                                        alt="{{ $currentLanguage->name }}" 
                                        class="w-5 h-5 object-contain rounded">
                                @else
                                    <!-- Modern Globe with Character Icon (Fallback) -->
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <!-- Globe circle -->
                                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5" fill="none"/>
                                        <!-- Horizontal lines -->
                                        <path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" stroke="currentColor" stroke-width="1.5" fill="none"/>
                                        <!-- Character 'A' overlay -->
                                        <text x="12" y="16" font-family="Arial, sans-serif" font-size="8" font-weight="bold" fill="currentColor" text-anchor="middle">A</text>
                                    </svg>
                                @endif
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            @foreach($activeLanguages as $lang)
                            <form method="POST" action="{{ route('language.switch') }}">
                                @csrf
                                <input type="hidden" name="language" value="{{ $lang->code }}">
                                <x-dropdown-link :href="route('language.switch')"
                                    onclick="event.preventDefault(); this.closest('form').submit();"
                                    class="flex items-center gap-2 {{ app()->getLocale() === $lang->code ? 'bg-gray-100 dark:bg-gray-700' : '' }}">
                                    @php
                                        $langIconUrl = $lang->icon ? \App\Helpers\AssetHelper::publicStorageUrl($lang->icon) : null;
                                    @endphp
                                    @if($langIconUrl)
                                        <img src="{{ $langIconUrl }}" 
                                            alt="{{ $lang->name }}" 
                                            class="w-5 h-5 object-contain rounded">
                                    @else
                                        <span class="text-xs font-bold">{{ strtoupper($lang->code) }}</span>
                                    @endif
                                    <span>{{ $lang->name }} ({{ strtoupper($lang->code) }})</span>
                                </x-dropdown-link>
                            </form>
                            @endforeach
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- Real-time Clock -->
                    @if(isset($timezone))
                    <div class="flex items-center gap-1.5 sm:gap-2 px-2 sm:px-3 py-1.5 sm:py-2 bg-gradient-to-br from-blue-500 to-indigo-600 dark:from-blue-600 dark:to-indigo-700 rounded-lg shadow-md">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div class="text-white">
                            <div id="realtime-clock" class="text-sm sm:text-base font-bold font-mono leading-tight"></div>
                            <div class="text-xs opacity-90 leading-tight hidden sm:block" id="realtime-date"></div>
                        </div>
                    </div>
                    @endif

                    <!-- Quick POS Access -->
                    @can('pos.view')
                    <a href="{{ route('admin.pos.dashboard', (session('current_store_id') && session('store_context') === 'store') ? ['store_id' => session('current_store_id')] : []) }}"
                        class="flex items-center gap-1 sm:gap-2 px-2 sm:px-3 md:px-4 py-1.5 sm:py-2 bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 rounded-lg font-semibold transition-all shadow-md hover:shadow-lg text-xs sm:text-sm"
                        title="Quick Access to POS">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        <span class="hidden sm:inline">POS</span>
                    </a>
                    @endcan

                    <!-- Theme Toggle -->
                    <button id="themeToggleNav" onclick="window.toggleThemeNav && window.toggleThemeNav(); return false;"
                        class="inline-flex items-center justify-center w-8 h-8 sm:w-10 sm:h-10 rounded-md bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-gray-900 transition-all shadow-md hover:shadow-lg focus:outline-none"
                        title="Toggle Theme">
                        <svg id="themeIconLight" class="h-5 w-5 hidden dark:block" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <svg id="themeIconDark" class="h-5 w-5 block dark:hidden" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                        </svg>
                    </button>

                    <!-- User Dropdown -->
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button
                                class="inline-flex items-center gap-1 sm:gap-2 px-2 sm:px-3 py-1.5 sm:py-2 border border-transparent text-xs sm:text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">
                                <div
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-gradient-to-br from-yellow-400 to-yellow-500 flex items-center justify-center">
                                    <span class="text-gray-900 text-xs sm:text-sm font-semibold">{{ substr(Auth::user()->name, 0,
                                        1) }}</span>
                                </div>
                                <span class="hidden md:inline">{{ Auth::user()->name }}</span>
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </nav>

            <!-- Page Content -->
            <main class="p-3 sm:p-4 md:p-6">
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>
        </div>
    </div>

    <script>
        // Apply theme on page load and update icons
        document.addEventListener('DOMContentLoaded', function () {
            const theme = localStorage.getItem('theme') || 'light';
            const html = document.documentElement;
            const lightIcon = document.getElementById('themeIconLight');
            const darkIcon = document.getElementById('themeIconDark');

            if (theme === 'dark') {
                html.classList.add('dark');
                if (lightIcon) lightIcon.classList.remove('hidden');
                if (darkIcon) darkIcon.classList.add('hidden');
            } else {
                html.classList.remove('dark');
                if (lightIcon) lightIcon.classList.add('hidden');
                if (darkIcon) darkIcon.classList.remove('hidden');
            }
        });

        // Real-time Clock with Timezone Support (Optimized to prevent freezing)
        (function() {
            @if(isset($timezone))
            const timezone = @json($timezone);
            const clockElement = document.getElementById('realtime-clock');
            const dateElement = document.getElementById('realtime-date');
            
            if (!clockElement) return;

            let clockInterval = null;
            let errorCount = 0;
            const MAX_ERRORS = 3;
            let useFallback = false;

            function updateClock() {
                // Prevent infinite error loops
                if (errorCount >= MAX_ERRORS) {
                    if (clockInterval) {
                        clearInterval(clockInterval);
                        clockInterval = null;
                    }
                    return;
                }

                try {
                    // Use fallback if previous attempts failed
                    if (useFallback) {
                        const now = new Date();
                        const time = now.toLocaleTimeString('en-US', { 
                            hour12: true, 
                            hour: '2-digit', 
                            minute: '2-digit', 
                            second: '2-digit' 
                        });
                        clockElement.textContent = time;
                        if (dateElement) {
                            const date = now.toLocaleDateString('en-US', { 
                                weekday: 'short', 
                                month: 'short', 
                                day: '2-digit', 
                                year: 'numeric' 
                            });
                            dateElement.textContent = date;
                        }
                        return;
                    }

                    // Get current time in the specified timezone
                    const now = new Date();
                    
                    // Validate timezone before using it
                    if (!timezone || typeof timezone !== 'string') {
                        throw new Error('Invalid timezone');
                    }

                    const formatter = new Intl.DateTimeFormat('en-US', {
                        timeZone: timezone,
                        hour12: true,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        weekday: 'short'
                    });

                    const parts = formatter.formatToParts(now);
                    const timeParts = {};
                    const dateParts = {};
                    let dayPeriod = '';
                    
                    parts.forEach(part => {
                        if (part.type === 'hour' || part.type === 'minute' || part.type === 'second') {
                            timeParts[part.type] = part.value;
                        }
                        if (part.type === 'day' || part.type === 'month' || part.type === 'year' || part.type === 'weekday') {
                            dateParts[part.type] = part.value;
                        }
                        if (part.type === 'dayPeriod') {
                            dayPeriod = part.value;
                        }
                    });

                    // Format time with AM/PM
                    const time = `${timeParts.hour}:${timeParts.minute}:${timeParts.second} ${dayPeriod}`;
                    
                    // Format date (only if dateElement exists)
                    if (dateElement) {
                        const date = `${dateParts.weekday}, ${dateParts.month} ${dateParts.day}, ${dateParts.year}`;
                        dateElement.textContent = date;
                    }
                    
                    clockElement.textContent = time;
                    
                    // Reset error count on success
                    errorCount = 0;
                } catch (error) {
                    errorCount++;
                    console.warn('Clock update error (attempt ' + errorCount + '):', error.message);
                    
                    // Switch to fallback after first error
                    if (errorCount === 1) {
                        useFallback = true;
                    }
                    
                    // Fallback to local time
                    const now = new Date();
                    const time = now.toLocaleTimeString('en-US', { 
                        hour12: true, 
                        hour: '2-digit', 
                        minute: '2-digit', 
                        second: '2-digit' 
                    });
                    clockElement.textContent = time;
                    if (dateElement) {
                        const date = now.toLocaleDateString('en-US', { 
                            weekday: 'short', 
                            month: 'short', 
                            day: '2-digit', 
                            year: 'numeric' 
                        });
                        dateElement.textContent = date;
                    }
                }
            }

            // Update immediately
            updateClock();
            
            // Update every second (only if no critical errors)
            if (errorCount < MAX_ERRORS) {
                clockInterval = setInterval(updateClock, 1000);
            }
            @endif
        })();
    </script>
</body>

</html>
