<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Pharmacy Management Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl w-full space-y-8">
            <!-- Header with Logo -->
            <div class="text-center">
                <!-- Logo -->
                <div class="flex justify-center mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="h-16 w-16 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-10 h-10 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h1 class="text-4xl font-bold text-gray-900">Pharmacy Management Software</h1>
                            <p class="text-xl text-gray-600">Installation Wizard</p>
                            @if(isset($environment))
                            <p class="text-sm text-gray-500 mt-1">Environment: <span class="font-medium uppercase px-2 py-1 rounded {{ $environment === 'local' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">{{ $environment }}</span></p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Requirements Check -->
            <div class="bg-white shadow rounded-lg p-6">
                <h2 class="text-2xl font-semibold text-gray-900 mb-4">System Requirements</h2>
                
                <div class="space-y-3 mb-6">
                    @foreach($requirements as $key => $requirement)
                    <div class="flex items-center justify-between p-3 rounded-lg {{ $requirement['passed'] ? 'bg-green-50' : 'bg-red-50' }}">
                        <div class="flex items-center">
                            @if($requirement['passed'])
                                <svg class="w-5 h-5 text-green-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            @else
                                <svg class="w-5 h-5 text-red-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                            <span class="font-medium text-gray-900">{{ $requirement['name'] }}</span>
                        </div>
                        <div class="text-sm text-gray-600">
                            <span class="font-medium">Required:</span> {{ $requirement['required'] }} | 
                            <span class="font-medium">Current:</span> {{ $requirement['current'] }}
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Permissions Check -->
                <h3 class="text-xl font-semibold text-gray-900 mb-3">Directory Permissions</h3>
                <div class="space-y-3 mb-6">
                    @foreach($permissions as $key => $permission)
                    <div class="flex items-center justify-between p-3 rounded-lg {{ $permission['writable'] ? 'bg-green-50' : 'bg-red-50' }}">
                        <div class="flex items-center">
                            @if($permission['writable'])
                                <svg class="w-5 h-5 text-green-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            @else
                                <svg class="w-5 h-5 text-red-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                            <span class="font-medium text-gray-900">{{ ucfirst($key) }}</span>
                        </div>
                        <div class="text-sm text-gray-600">
                            <code class="text-xs">{{ $permission['path'] }}</code>
                        </div>
                    </div>
                    @endforeach
                </div>

                @php
                    $allRequirementsMet = collect($requirements)->every(fn($r) => $r['passed']);
                    $allPermissionsMet = collect($permissions)->every(fn($p) => $p['writable']);
                    $canProceed = $allRequirementsMet && $allPermissionsMet;
                @endphp

                @if(!$canProceed)
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                    <p class="text-sm text-yellow-800">
                        <strong>Please fix the issues above before proceeding.</strong> All requirements must be met and directories must be writable.
                    </p>
                </div>
                @endif

                <div class="flex justify-between items-center">
                    <a href="{{ route('install.diagnostics') }}" 
                       class="px-4 py-2 text-gray-600 hover:text-gray-900 font-medium text-sm">
                        🔍 View Diagnostics
                    </a>
                    <a href="{{ route('install.database') }}" 
                       class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors {{ !$canProceed ? 'opacity-50 cursor-not-allowed pointer-events-none' : '' }}">
                        Continue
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

