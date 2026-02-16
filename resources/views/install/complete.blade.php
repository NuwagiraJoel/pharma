<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Complete - Pharmacy Management Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl w-full space-y-8">
            <!-- Header with Logo and Success -->
            <div class="text-center">
                <!-- Logo -->
                <div class="flex justify-center mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="h-14 w-14 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-8 h-8 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <!-- Success Icon -->
                <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-green-100 mb-4">
                    <svg class="h-12 w-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Installation Complete!</h1>
                <p class="text-gray-600">Your Pharmacy Management Software is ready to use</p>
            </div>

            <!-- Info Card -->
            <div class="bg-white shadow rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">What's Next?</h2>
                
                <div class="space-y-3 mb-6">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="font-medium text-gray-900">Login to your system</p>
                            <p class="text-sm text-gray-600">Use the admin credentials you created during installation</p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-blue-500 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z"/>
                        </svg>
                        <div>
                            <p class="font-medium text-gray-900">Configure your settings</p>
                            <p class="text-sm text-gray-600">Visit Settings to customize your pharmacy details</p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-purple-500 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                            <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="font-medium text-gray-900">Add your data</p>
                            <p class="text-sm text-gray-600">Start by adding products, vendors, and other essential data</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-blue-800">
                        <strong>Security Note:</strong> Please change your default admin password immediately after first login.
                    </p>
                </div>

                @if(!empty($adminEmail) && !empty($adminPassword))
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-gray-900 font-semibold mb-2">Admin Credentials (shown once)</p>
                    <div class="text-sm text-gray-700 space-y-1">
                        @if(!empty($adminName))
                        <p><span class="font-medium">Name:</span> {{ $adminName }}</p>
                        @endif
                        <p><span class="font-medium">Email:</span> {{ $adminEmail }}</p>
                        <p><span class="font-medium">Password:</span> {{ $adminPassword }}</p>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Store these safely. This message is not shown again.</p>
                </div>
                @endif

                @if(session('install_warnings') && count(session('install_warnings')) > 0)
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-yellow-800 font-semibold mb-2">Action Required</p>
                    <ul class="text-sm text-yellow-800 list-disc pl-5 space-y-1">
                        @foreach(session('install_warnings') as $warning)
                        <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <div class="flex justify-center">
                    <a href="{{ route('login') }}" 
                       class="px-8 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
                        Go to Login
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center space-y-2">
                <div class="flex items-center justify-center gap-3 flex-wrap">
                    <a href="https://codecanyon.net/user/ayaantec" target="_blank" class="inline-block">
                        <img src="https://img.shields.io/badge/CodeCanyon-Profile-red?style=for-the-badge&logo=codecanyon" alt="CodeCanyon Profile" class="h-6">
                    </a>
                    <span class="text-sm text-gray-500">|</span>
                    <span class="text-sm text-gray-500">v2.0.0</span>
                    <span class="text-sm text-gray-500">|</span>
                    <span class="text-sm text-gray-500">
                        Developed by <a href="https://codecanyon.net/user/ayaantec" target="_blank" class="text-blue-600 hover:underline font-medium">Masud Hossen</a>
                    </span>
                </div>
                <p class="text-xs text-gray-400">© {{ date('Y') }} Pharmacy Management Software. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>
