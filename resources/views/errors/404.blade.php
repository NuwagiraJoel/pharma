<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $companyName = \App\Models\Setting::get('company_name', config('app.name', 'Pharmacy Care'));
        $favicon = \App\Models\Setting::get('favicon');
    @endphp
    <title>Page Not Found - {{ $companyName }}</title>
    
    @if($favicon && file_exists(storage_path('app/public/' . $favicon)))
    <link rel="icon" type="image/png" href="{{ asset('storage/' . $favicon) }}">
    @else
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💊</text></svg>">
    @endif
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="text-center max-w-2xl">
            <div class="mb-8">
                <div class="text-9xl font-bold text-yellow-400 dark:text-yellow-500 mb-4">404</div>
                <div class="text-6xl mb-4">💊</div>
            </div>
            <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">Page Not Found</h1>
            <p class="text-xl text-gray-600 dark:text-gray-400 mb-8">
                The page you're looking for doesn't exist or has been moved.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('dashboard') }}" 
                   class="inline-block px-8 py-3 bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 rounded-lg font-semibold hover:from-yellow-500 hover:to-yellow-600 transition-all shadow-lg hover:shadow-xl">
                    <i class="fas fa-home mr-2"></i>Return to Dashboard
                </a>
                <a href="{{ route('home') }}" 
                   class="inline-block px-8 py-3 bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg font-semibold hover:bg-gray-300 dark:hover:bg-gray-600 transition-all">
                    <i class="fas fa-store mr-2"></i>Go to Storefront
                </a>
            </div>
            <div class="mt-12 text-sm text-gray-500 dark:text-gray-400">
                <p>If you believe this is an error, please contact support.</p>
            </div>
        </div>
    </div>
</body>
</html>

