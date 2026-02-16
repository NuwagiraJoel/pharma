@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900 dark:text-gray-100">
                <h2 class="text-2xl font-bold mb-6">License Management</h2>

                @if(session('success'))
                    <div class="mb-4 p-4 bg-green-100 dark:bg-green-800 border border-green-400 text-green-700 dark:text-green-200 rounded">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-4 bg-red-100 dark:bg-red-800 border border-red-400 text-red-700 dark:text-red-200 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- License Status -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-4">License Status</h3>
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        @if($status['is_local'])
                            <div class="mb-4 p-3 bg-blue-100 dark:bg-blue-900/30 border border-blue-300 dark:border-blue-700 rounded">
                                <p class="text-blue-800 dark:text-blue-200 font-medium">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    Local Installation Detected - License verification is not required for local development.
                                </p>
                            </div>
                        @elseif($status['has_developer_license'])
                            <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 border border-green-300 dark:border-green-700 rounded">
                                <p class="text-green-800 dark:text-green-200 font-medium">
                                    <i class="fas fa-check-circle mr-2"></i>
                                    Developer License Active - License verification bypassed.
                                </p>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <span class="font-medium">Status:</span>
                                @if($status['valid'])
                                    <span class="text-green-600 dark:text-green-400 font-bold">✓ Active</span>
                                @elseif($status['in_grace_period'])
                                    <span class="text-yellow-600 dark:text-yellow-400 font-bold">⚠ Grace Period</span>
                                    @if(isset($status['grace_days_remaining']))
                                        <span class="ml-2 text-xs text-yellow-700 dark:text-yellow-300">
                                            ({{ $status['grace_days_remaining'] }} days remaining)
                                        </span>
                                    @endif
                                @else
                                    <span class="text-red-600 dark:text-red-400 font-bold">✗ Invalid</span>
                                @endif
                            </div>
                            <div>
                                <span class="font-medium">Purchase Code:</span>
                                <span class="{{ $status['has_purchase_code'] ? 'text-green-600 dark:text-green-400' : 'text-gray-500' }}">
                                    {{ $status['has_purchase_code'] ? '✓ Set' : '✗ Not Set' }}
                                </span>
                            </div>
                            <div>
                                <span class="font-medium">Installation Type:</span>
                                <span class="{{ $status['is_local'] ? 'text-blue-600 dark:text-blue-400' : 'text-gray-600 dark:text-gray-400' }}">
                                    {{ $status['is_local'] ? 'Local' : 'Production' }}
                                </span>
                            </div>
                            <div>
                                <span class="font-medium">Verification Required:</span>
                                <span class="{{ !$status['verification_required'] ? 'text-green-600 dark:text-green-400' : 'text-yellow-600 dark:text-yellow-400' }}">
                                    {{ $status['verification_required'] ? 'Yes' : 'No' }}
                                </span>
                            </div>
                        </div>

                        @if(isset($status['purchase_details']))
                            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-600">
                                <h4 class="font-medium mb-2">Purchase Details:</h4>
                                <ul class="space-y-1 text-sm">
                                    @if(isset($status['purchase_details']['item']))
                                        <li><strong>Item:</strong> {{ $status['purchase_details']['item'] }}</li>
                                    @endif
                                    @if(isset($status['purchase_details']['buyer']))
                                        <li><strong>Buyer:</strong> {{ $status['purchase_details']['buyer'] }}</li>
                                    @endif
                                    @if(isset($status['purchase_details']['sold_at']))
                                        <li><strong>Purchased:</strong> {{ \Carbon\Carbon::parse($status['purchase_details']['sold_at'])->format('M d, Y') }}</li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- License Verification Form -->
                @if($status['verification_required'])
                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-4">Activate License</h3>
                    <form action="{{ route('admin.license.verify') }}" method="POST" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        @csrf
                        <div class="mb-4">
                            <label for="purchase_code" class="block text-sm font-medium mb-2">
                                Purchase Code
                            </label>
                            <input 
                                type="text" 
                                id="purchase_code" 
                                name="purchase_code" 
                                value="{{ old('purchase_code', $purchaseCode) }}"
                                placeholder="Enter your CodeCanyon purchase code"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                required
                                minlength="36"
                                maxlength="36"
                            >
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Enter your purchase code from CodeCanyon. You can find it in your <a href="https://codecanyon.net/downloads" target="_blank" class="text-blue-600 dark:text-blue-400 hover:underline">downloads page</a>.
                            </p>
                        </div>
                        <button 
                            type="submit" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-md transition-colors"
                        >
                            Verify & Activate License
                        </button>
                    </form>
                </div>
                @else
                <div class="mb-6">
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <p class="text-gray-600 dark:text-gray-400">
                            <i class="fas fa-info-circle mr-2"></i>
                            License verification is not required for this installation.
                        </p>
                    </div>
                </div>
                @endif

                <!-- Information -->
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-4 rounded-lg">
                    <h4 class="font-semibold text-blue-900 dark:text-blue-200 mb-2">About License Verification</h4>
                    <ul class="text-sm text-blue-800 dark:text-blue-300 space-y-1">
                        @if($status['is_local'])
                            <li>• <strong>Local Installation:</strong> License verification is not required for local development</li>
                            <li>• You can use the system freely on your local machine</li>
                        @elseif($status['has_developer_license'])
                            <li>• <strong>Developer License:</strong> Active developer license bypasses verification</li>
                            <li>• This is for author-only use</li>
                        @else
                            <li>• Your purchase code is verified with CodeCanyon/Envato API</li>
                            <li>• License verification is cached for 24 hours to improve performance</li>
                            <li>• If you're in grace period, you have {{ $status['grace_days_remaining'] ?? config('licensing.grace_period_days', 7) }} days to activate your license</li>
                        @endif
                        <li>• For support, visit: <a href="https://codecanyon.net/user/ayaantec" target="_blank" class="underline">CodeCanyon Profile</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
