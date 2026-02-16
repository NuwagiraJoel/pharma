<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Pharmacy Management System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Fallback if Vite fails to load -->
    <noscript>
        <style>
            body { pointer-events: auto !important; }
            .login-card { pointer-events: auto !important; }
            input, button, a { pointer-events: auto !important; cursor: pointer !important; }
        </style>
    </noscript>
    <style>
        .pharmacy-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }
        .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.98);
        }
        .dark .login-card {
            background: rgba(17, 24, 39, 0.98);
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .pharmacy-icon {
            animation: float 3s ease-in-out infinite;
        }
    </style>
    <!-- Prevent page freeze from JavaScript errors -->
    <script>
        // Global error handler to prevent page freeze
        window.addEventListener('error', function(e) {
            console.error('JavaScript error caught:', e.error);
            // Don't let errors block the page
            return true;
        });
        
        // Prevent unhandled promise rejections from blocking
        window.addEventListener('unhandledrejection', function(e) {
            console.error('Unhandled promise rejection:', e.reason);
            e.preventDefault();
        });
        
        // Ensure page is interactive after load
        document.addEventListener('DOMContentLoaded', function() {
            // Force enable pointer events
            document.body.style.pointerEvents = 'auto';
            document.body.style.cursor = 'default';
            
            // Enable all form elements
            const form = document.querySelector('form');
            if (form) {
                form.style.pointerEvents = 'auto';
                const inputs = form.querySelectorAll('input, button, a');
                inputs.forEach(function(el) {
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'pointer';
                });
            }
            
        });
        
        // Fallback: Enable after a short delay
        setTimeout(function() {
            document.body.style.pointerEvents = 'auto';
            const allClickable = document.querySelectorAll('input, button, a, form');
            allClickable.forEach(function(el) {
                el.style.pointerEvents = 'auto';
            });
        }, 500);
    </script>
</head>
<body class="font-sans antialiased pharmacy-gradient min-h-screen" style="pointer-events: auto !important;">
    <div class="min-h-screen flex items-center justify-center py-4 sm:py-6 lg:py-8 px-3 sm:px-4 lg:px-6">
        <div class="max-w-md w-full">
            <!-- Logo and Title Section -->
            <div class="text-center mb-6 sm:mb-8">
                <div class="mx-auto h-20 w-20 sm:h-24 sm:w-24 flex items-center justify-center rounded-2xl bg-gradient-to-br from-green-400 via-emerald-500 to-teal-600 shadow-2xl transform hover:scale-105 transition-transform duration-300 pharmacy-icon">
                    <!-- Pharmacy Cross Icon -->
                    <svg class="h-14 w-14 sm:h-16 sm:w-16 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Main Circle Background -->
                        <circle cx="12" cy="12" r="10" fill="rgba(255,255,255,0.2)"/>
                        <!-- Pharmacy Cross -->
                        <path d="M12 2L13.5 8.5L20 10L13.5 11.5L12 18L10.5 11.5L4 10L10.5 8.5L12 2Z" fill="white" stroke="white" stroke-width="1.5" stroke-linejoin="round"/>
                        <!-- Medicine Pill at Bottom -->
                        <ellipse cx="12" cy="18" rx="3" ry="1.5" fill="white" opacity="0.8"/>
                        <!-- Small Pills -->
                        <circle cx="8" cy="15" r="1" fill="white" opacity="0.6"/>
                        <circle cx="16" cy="15" r="1" fill="white" opacity="0.6"/>
                    </svg>
                </div>
                <h2 class="mt-4 sm:mt-6 text-center text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white drop-shadow-lg">
                    Pharmacy Management
                </h2>
                <p class="mt-2 sm:mt-3 text-center text-base sm:text-lg text-white font-medium drop-shadow-md">
                    Secure Login Portal
                </p>
            </div>

            <!-- Login Card -->
            <div class="login-card rounded-xl sm:rounded-2xl shadow-2xl p-5 sm:p-6 md:p-8 lg:p-10 border border-white/20" style="pointer-events: auto !important; position: relative; z-index: 1;">
                <!-- Session Status -->
                @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl">
                    <p class="text-sm text-green-800 dark:text-green-200">{{ session('status') }}</p>
                </div>
                @endif

                <form class="space-y-6" action="{{ route('login') }}" method="POST" style="pointer-events: auto !important;">
                    @csrf
                    
                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5 sm:mb-2">
                            Email Address
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                </svg>
                            </div>
                            <input id="email" name="email" type="email" autocomplete="email" required autofocus
                                class="block w-full pl-9 sm:pl-10 pr-3 py-2.5 sm:py-3 text-sm sm:text-base border-2 border-gray-300 dark:border-gray-600 rounded-lg sm:rounded-xl bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200"
                                placeholder="Enter your email" value="{{ old('email') }}">
                        </div>
                        @error('email')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400 flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-xs sm:text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5 sm:mb-2">
                            Password
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <input id="password" name="password" type="password" autocomplete="current-password" required
                                class="block w-full pl-9 sm:pl-10 pr-3 py-2.5 sm:py-3 text-sm sm:text-base border-2 border-gray-300 dark:border-gray-600 rounded-lg sm:rounded-xl bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200"
                                placeholder="Enter your password">
                        </div>
                        @error('password')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400 flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:gap-0">
                        <div class="flex items-center">
                            <input id="remember_me" name="remember" type="checkbox"
                                class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 dark:border-gray-600 rounded">
                            <label for="remember_me" class="ml-2 block text-xs sm:text-sm font-medium text-gray-800 dark:text-gray-200">
                                Remember me
                            </label>
                        </div>
                        @if (Route::has('password.request'))
                        <div class="text-xs sm:text-sm">
                            <a href="{{ route('password.request') }}" 
                                class="font-semibold text-green-600 dark:text-green-400 hover:text-green-700 dark:hover:text-green-300 transition-colors flex items-center hover:underline">
                                <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                Forgot password?
                            </a>
                        </div>
                        @else
                        <div class="text-xs sm:text-sm">
                            <a href="{{ url('/forgot-password') }}" 
                                class="font-semibold text-green-600 dark:text-green-400 hover:text-green-700 dark:hover:text-green-300 transition-colors flex items-center hover:underline">
                                <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                Forgot password?
                            </a>
                        </div>
                        @endif
                    </div>

                    <!-- Submit Button -->
                    <div>
                        <button type="submit"
                            class="group relative w-full flex justify-center items-center py-2.5 sm:py-3 px-4 border border-transparent text-sm sm:text-base font-semibold rounded-lg sm:rounded-xl text-white bg-gradient-to-r from-green-500 via-emerald-500 to-teal-600 hover:from-green-600 hover:via-emerald-600 hover:to-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-200">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-green-200 group-hover:text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            Log In
                        </button>
                    </div>
                </form>

                <!-- Security Message -->
                <div class="mt-4 sm:mt-6 text-center">
                    <p class="text-xs text-gray-500 dark:text-gray-500">
                        Secure access to Pharmacy Management System
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-4 sm:mt-6 text-center px-2">
                <p class="text-xs sm:text-sm text-white font-medium drop-shadow-sm">
                    © {{ date('Y') }} Pharmacy Management System. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</body>
</html>

