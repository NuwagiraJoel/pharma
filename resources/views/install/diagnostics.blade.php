<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Diagnostics - Pharmacy Management Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="flex justify-center mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="h-14 w-14 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-8 h-8 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h1 class="text-3xl font-bold text-gray-900">Installation Diagnostics</h1>
                            <p class="text-gray-600">System environment and capability check</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Environment Detection -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Environment Detection</h2>
                <div class="space-y-2">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Detected Environment</span>
                        <span class="px-3 py-1 rounded-full text-sm font-medium {{ $environment === 'local' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">
                            {{ strtoupper($environment) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Is Local Environment</span>
                        <span class="text-sm {{ $isLocal ? 'text-green-600' : 'text-gray-600' }}">
                            {{ $isLocal ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Is Shared Hosting</span>
                        <span class="text-sm {{ $isShared ? 'text-orange-600' : 'text-gray-600' }}">
                            {{ $isShared ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Directory Status -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Directory Status</h2>
                @if($appliedPending)
                <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-sm text-green-800">
                        ✓ Pending .env updates applied successfully.
                    </p>
                </div>
                @endif
                <div class="space-y-2">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">.env Exists</span>
                        <span class="text-sm {{ $envExists ? 'text-green-600' : 'text-red-600' }}">
                            {{ $envExists ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">.env Writable</span>
                        <span class="text-sm {{ $envWritable ? 'text-green-600' : 'text-red-600' }}">
                            {{ $envWritable ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Pending .env Updates</span>
                        <span class="text-sm {{ $pendingEnv ? 'text-yellow-600' : 'text-gray-600' }}">
                            {{ $pendingEnv ? '⚠ Yes' : '✓ No' }}
                        </span>
                    </div>
                    @if($pendingEnv)
                    <div class="p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <p class="text-sm text-yellow-800">
                            Pending .env changes are stored. Make sure <code>.env</code> is writable, then click Apply.
                        </p>
                    </div>
                    @endif
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Storage Writable</span>
                        <span class="text-sm {{ $storageWritable ? 'text-green-600' : 'text-red-600' }}">
                            {{ $storageWritable ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Bootstrap Cache Writable</span>
                        <span class="text-sm {{ $bootstrapCacheWritable ? 'text-green-600' : 'text-red-600' }}">
                            {{ $bootstrapCacheWritable ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Bootstrap Cache Files Exist</span>
                        <span class="text-sm {{ $hasBootstrapCache ? 'text-yellow-600' : 'text-gray-600' }}">
                            {{ $hasBootstrapCache ? '⚠ Yes' : '✓ No' }}
                        </span>
                    </div>
                    @if($hasBootstrapCache)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Can Delete Cache Files</span>
                        <span class="text-sm {{ $canDeleteBootstrapCache ? 'text-green-600' : 'text-red-600' }}">
                            {{ $canDeleteBootstrapCache ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Required Directories -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Required Directories</h2>
                <div class="space-y-2">
                    @foreach($dirStatus as $name => $status)
                    <div class="p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-medium text-gray-700">{{ $name }}</span>
                            <div class="flex items-center space-x-2">
                                <span class="text-xs {{ $status['exists'] ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $status['exists'] ? '✓ Exists' : '✗ Missing' }}
                                </span>
                                @if($status['exists'])
                                <span class="text-xs {{ $status['writable'] ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $status['writable'] ? '✓ Writable' : '✗ Not Writable' }}
                                </span>
                                @endif
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ $status['path'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Shell Commands -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Shell Command Availability</h2>
                <div class="space-y-2">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Shell Commands Available</span>
                        <span class="text-sm {{ $execAvailable ? 'text-green-600' : 'text-red-600' }}">
                            {{ $execAvailable ? '✓ Yes' : '✗ No' }}
                        </span>
                    </div>
                    @if($execAvailable)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">Composer Available</span>
                        <span class="text-sm {{ $composerAvailable ? 'text-green-600' : 'text-yellow-600' }}">
                            {{ $composerAvailable ? '✓ Yes' : '⚠ No (manual upload required)' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <span class="font-medium text-gray-700">NPM Available</span>
                        <span class="text-sm {{ $npmAvailable ? 'text-green-600' : 'text-yellow-600' }}">
                            {{ $npmAvailable ? '✓ Yes' : '⚠ No (manual upload required)' }}
                        </span>
                    </div>
                    @else
                    <div class="p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <p class="text-sm text-yellow-800">
                            <strong>Note:</strong> Shell commands are disabled. You will need to manually upload the <code>vendor/</code> and <code>public/build</code> folders after installation.
                        </p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex justify-between items-center">
                    <a href="{{ route('install.welcome') }}" 
                       class="px-6 py-3 bg-gray-600 text-white rounded-lg font-medium hover:bg-gray-700 transition-colors">
                        Back to Welcome
                    </a>
                    @if($pendingEnv)
                    <a href="{{ route('install.diagnostics', ['apply_pending' => 1]) }}"
                       class="px-6 py-3 bg-yellow-500 text-white rounded-lg font-medium hover:bg-yellow-600 transition-colors">
                        Apply Pending .env
                    </a>
                    @endif
                    <a href="{{ route('install.database') }}" 
                       class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
                        Continue to Database Setup
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center space-y-2 mt-8">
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
