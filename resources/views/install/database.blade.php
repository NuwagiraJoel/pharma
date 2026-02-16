<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Configuration - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl w-full space-y-8">
            <!-- Header with Logo -->
            <div class="text-center">
                <!-- Logo -->
                <div class="flex justify-center mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="h-14 w-14 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-8 h-8 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h1 class="text-3xl font-bold text-gray-900">Database Configuration</h1>
                            <p class="text-gray-600">Enter your database credentials</p>
                            @if(isset($environment))
                            <p class="text-xs text-gray-500 mt-1">Environment: <span class="font-medium uppercase px-2 py-1 rounded {{ $environment === 'local' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">{{ $environment }}</span></p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="bg-white shadow rounded-lg p-6">
                <form id="installForm" action="{{ route('install.install') }}" method="POST">
                    @csrf

                    <!-- Database Configuration -->
                    <div class="mb-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Database Settings</h2>
                        
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Host</label>
                                <input type="text" name="host" value="{{ old('host', '127.0.0.1') }}" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Port</label>
                                <input type="number" name="port" value="{{ old('port', '3306') }}" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label>
                            <input type="text" name="database" value="{{ old('database', 'pms') }}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                                <input type="text" name="username" value="{{ old('username', $environment === 'local' ? 'root' : '') }}" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="{{ $environment === 'shared' ? 'cPanel database user' : 'root' }}">
                                @if(isset($environment) && $environment === 'shared')
                                <p class="text-xs text-gray-500 mt-1">⚠️ Cannot use "root" on shared hosting. Use a database user created in cPanel.</p>
                                @endif
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                                <input type="password" name="password" value="{{ old('password') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>

                        <button type="button" id="testConnection" 
                                class="px-4 py-2 bg-gray-600 text-white rounded-lg font-medium hover:bg-gray-700 transition-colors">
                            Test Connection
                        </button>
                        <div id="connectionStatus" class="mt-2 text-sm"></div>
                    </div>

                    <!-- Application Configuration -->
                    <div class="mb-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Application Settings</h2>
                        
                        <div class="mb-4">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="force_production" value="1" checked
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700">Use production defaults (recommended)</span>
                            </label>
                            <p class="text-xs text-gray-500 mt-1">Keeps APP_DEBUG off and uses file cache/sessions for shared hosting.</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Application Name</label>
                            <input type="text" name="app_name" value="{{ old('app_name', 'Pharmacy Management Software') }}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Application URL</label>
                            <input type="url" name="app_url" value="{{ old('app_url', url('/')) }}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <!-- License Verification -->
                    <div class="mb-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">License Verification</h2>
                        @if(isset($environment) && $environment === 'local')
                        <div class="mb-3 bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm text-blue-800">
                            Local install detected. License verification is optional and can be skipped.
                        </div>
                        @else
                        <div class="mb-3 bg-orange-50 border border-orange-200 rounded-lg p-3 text-sm text-orange-800">
                            Purchase code is required for non-local installations.
                        </div>
                        @endif
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Code</label>
                            <input type="text" name="purchase_code" value="{{ old('purchase_code') }}" maxlength="36"
                                   placeholder="Enter your CodeCanyon purchase code"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <p class="text-xs text-gray-500 mt-1">
                                Find your purchase code in your CodeCanyon downloads page.
                            </p>
                        </div>
                    </div>

                    <!-- Admin User Configuration -->
                    <div class="mb-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Admin Account</h2>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Admin Name</label>
                            <input type="text" name="admin_name" value="{{ old('admin_name', 'System Administrator') }}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Admin Email</label>
                            <input type="email" name="admin_email" value="{{ old('admin_email', 'admin@pms.com') }}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Admin Password</label>
                            <input type="password" name="admin_password" value="{{ old('admin_password', 'admin') }}" required minlength="6"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                        </div>
                    </div>

                    @if($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                        <ul class="list-disc list-inside text-sm text-red-800">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <div class="flex justify-between">
                        <a href="{{ route('install.welcome') }}" 
                           class="px-6 py-3 bg-gray-600 text-white rounded-lg font-medium hover:bg-gray-700 transition-colors">
                            Back
                        </a>
                        <button type="submit" 
                                class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
                            Start Installation
                        </button>
                    </div>
                </form>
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

    <script>
        document.getElementById('testConnection').addEventListener('click', function() {
            const btn = this;
            const statusDiv = document.getElementById('connectionStatus');
            const form = document.getElementById('installForm');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.textContent = 'Testing...';
            statusDiv.innerHTML = '<span class="text-blue-600">Testing connection...</span>';

            fetch('{{ route("install.test-database") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusDiv.innerHTML = '<span class="text-green-600">✓ ' + data.message + '</span>';
                } else {
                    statusDiv.innerHTML = '<span class="text-red-600">✗ ' + data.message + '</span>';
                }
            })
            .catch(error => {
                statusDiv.innerHTML = '<span class="text-red-600">✗ Connection test failed</span>';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = 'Test Connection';
            });
        });
    </script>
</body>
</html>
