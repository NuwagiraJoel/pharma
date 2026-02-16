<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ __('Expiring Alert') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Products expiring soon or already expired') }}
                </p>
            </div>
            <a href="{{ route('admin.products.index') }}"
                class="inline-flex items-center px-3 py-2 text-sm rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700">
                {{ __('Back to Products') }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-red-600 dark:text-red-400 font-medium">{{ __('Expired') }}</p>
                        <p class="text-2xl font-bold text-red-700 dark:text-red-300 mt-1">{{ $summary['expired'] }}</p>
                    </div>
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>

            <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-orange-600 dark:text-orange-400 font-medium">{{ __('Expiring Soon') }}</p>
                        <p class="text-2xl font-bold text-orange-700 dark:text-orange-300 mt-1">{{ $summary['expiring_soon'] }}</p>
                        <p class="text-xs text-orange-600 dark:text-orange-400 mt-1">{{ __('Within') }} {{ $warningDays }} {{ __('days') }}</p>
                    </div>
                    <svg class="w-8 h-8 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>

            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-blue-600 dark:text-blue-400 font-medium">{{ __('Total Value') }}</p>
                        <p class="text-2xl font-bold text-blue-700 dark:text-blue-300 mt-1">{{ $currencySymbol }}{{ number_format($summary['total_value'], 2) }}</p>
                    </div>
                    <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4">
            <form method="GET" class="flex gap-3 items-center">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Filter:') }}</label>
                <select name="status" onchange="this.form.submit()"
                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm px-3 py-2">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>{{ __('All (Expired + Expiring Soon)') }}</option>
                    <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>{{ __('Expired Only') }}</option>
                    <option value="expiring_soon" {{ $status === 'expiring_soon' ? 'selected' : '' }}>{{ __('Expiring Soon Only') }}</option>
                </select>
            </form>
        </div>

        <!-- Products Table -->
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Product Name') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Category') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Batch No') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Stock') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Expiry Date') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Days Left') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($batches as $batch)
                    @php
                        $expiryStatus = $batch->expiryStatus();
                        $daysLeft = $batch->daysToExpire();
                        $expiryColor = $batch->expiryColor();
                    @endphp
                    <tr class="{{ $expiryStatus === 'expired' ? 'bg-red-50 dark:bg-red-900/10' : ($expiryStatus === 'near_expiry' ? 'bg-orange-50 dark:bg-orange-900/10' : '') }}">
                        <td class="px-4 py-3 text-sm font-medium">
                            {{ $batch->product->name }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ optional($batch->product->category)->name ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ $batch->batch_no }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ $batch->stock }}
                        </td>
                        <td class="px-4 py-3 text-sm font-medium" style="color: {{ $expiryColor }}">
                            {{ $batch->expiry_date->format('Y-m-d') }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if($daysLeft < 0)
                                <span class="text-red-600 dark:text-red-400 font-semibold">
                                    {{ abs($daysLeft) }} {{ __('days ago') }}
                                </span>
                            @else
                                <span class="{{ $expiryStatus === 'near_expiry' ? 'text-orange-600 dark:text-orange-400 font-semibold' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $daysLeft }} {{ __('days') }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if($expiryStatus === 'expired')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">
                                    {{ __('EXPIRED') }}
                                </span>
                            @elseif($expiryStatus === 'near_expiry')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300">
                                    {{ __('EXPIRING SOON') }}
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                    {{ __('VALID') }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">
                            {{ __('No expiring or expired products found.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $batches->links() }}
        </div>
    </div>
</x-app-layout>

