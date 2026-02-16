<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Email - {{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/vendor/fontawesome.css'])
</head>
<body class="bg-gradient-to-br from-pharmacy-yellow to-primary-brand min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Logo and Title -->
            <div class="text-center">
                <a href="{{ route('home') }}" class="inline-block mb-4">
                    <div class="w-20 h-20 bg-white rounded-2xl flex items-center justify-center mx-auto shadow-lg">
                        <i class="fas fa-envelope text-4xl text-primary-brand"></i>
                    </div>
                </a>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Verify Your Email</h2>
                <p class="text-gray-700">Please verify your email address to continue</p>
            </div>

            <!-- Verification Notice -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                @if (session('success'))
                <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
                @endif

                @if (session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>
                @endif

                <div class="text-center space-y-4">
                    <div class="mb-6">
                        <i class="fas fa-envelope-open-text text-6xl text-primary-brand mb-4"></i>
                        <p class="text-gray-600 mb-2">
                            We've sent a verification link to <strong>{{ Auth::user()->email }}</strong>
                        </p>
                        <p class="text-sm text-gray-500">
                            Please check your email and click the verification link to activate your account.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('customer.verification.send') }}">
                        @csrf
                        <button type="submit" 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-primary-brand hover:bg-primary-brand/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-brand transition-colors">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Resend Verification Email
                        </button>
                    </form>

                    <div class="pt-4 border-t border-gray-200">
                        <form method="POST" action="{{ route('customer.logout') }}">
                            @csrf
                            <button type="submit" 
                                class="text-sm text-gray-600 hover:text-gray-900">
                                <i class="fas fa-sign-out-alt mr-1"></i>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <a href="{{ route('home') }}" class="text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>

