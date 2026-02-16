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
    <title>Session Expired - {{ $companyName }}</title>
    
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
                <div class="text-9xl font-bold text-purple-500 dark:text-purple-400 mb-4">419</div>
                <div class="text-6xl mb-4">⏱️</div>
            </div>
            <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">Session Expired</h1>
            <p class="text-xl text-gray-600 dark:text-gray-400 mb-8">
                Your session has expired for security reasons. Please refresh the page and try again.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="window.location.reload()" 
                   class="inline-block px-8 py-3 bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 rounded-lg font-semibold hover:from-yellow-500 hover:to-yellow-600 transition-all shadow-lg hover:shadow-xl">
                    <i class="fas fa-redo mr-2"></i>Refresh Page
                </button>
                <a href="{{ route('dashboard') }}" 
                   class="inline-block px-8 py-3 bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg font-semibold hover:bg-gray-300 dark:hover:bg-gray-600 transition-all">
                    <i class="fas fa-home mr-2"></i>Return to Dashboard
                </a>
            </div>
            <div class="mt-12 text-sm text-gray-500 dark:text-gray-400">
                <p><strong>What happened?</strong> This usually occurs when:</p>
                <ul class="list-disc list-inside mt-2 text-left max-w-md mx-auto">
                    <li>The page was open for too long</li>
                    <li>You opened the page in multiple tabs</li>
                    <li>Your browser cleared cookies</li>
                </ul>
                <p class="mt-4">Simply refresh the page to continue.</p>
            </div>
        </div>
    </div>
</body>
</html>

