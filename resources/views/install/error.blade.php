<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Error - Pharmacy Management Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl w-full">
            <div class="bg-white shadow rounded-lg p-8">
                <div class="text-center mb-6">
                    <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $title ?? 'Installation Error' }}</h1>
                </div>

                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                    <p class="text-red-800 font-medium mb-2">{{ $message ?? 'An error occurred during installation.' }}</p>
                    
                    @if(isset($details) && is_array($details) && count($details) > 0)
                    <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                        @foreach($details as $detail)
                        <li>{{ $detail }}</li>
                        @endforeach
                    </ul>
                    @endif
                </div>

                @if(isset($environment) && $environment === 'shared')
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-yellow-900 mb-2">Shared Hosting Tips:</h3>
                    <ul class="list-disc list-inside text-sm text-yellow-800 space-y-1">
                        <li>Set directory permissions: <code class="bg-yellow-100 px-1 rounded">chmod -R 755 storage bootstrap/cache</code></li>
                        <li>Or use 775 if 755 doesn't work: <code class="bg-yellow-100 px-1 rounded">chmod -R 775 storage bootstrap/cache</code></li>
                        <li>Ensure the web server user owns the directories</li>
                        <li>Check cPanel File Manager for permission settings</li>
                    </ul>
                </div>
                @endif

                <div class="flex justify-between">
                    <a href="{{ route('install.welcome') }}" 
                       class="px-6 py-3 bg-gray-600 text-white rounded-lg font-medium hover:bg-gray-700 transition-colors">
                        Back to Welcome
                    </a>
                    <a href="{{ route('install.diagnostics') }}" 
                       class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
                        View Diagnostics
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

