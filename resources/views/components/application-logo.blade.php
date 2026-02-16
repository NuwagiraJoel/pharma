@php
    $companyLogo = \App\Models\Setting::get('company_logo');
    $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo);
    $companyName = \App\Models\Setting::get('company_name', config('app.name', 'PMS'));
@endphp
@if($logoUrl)
    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    {{-- Fallback to Pharmacy Management Software default logo --}}
    <div {{ $attributes->merge(['class' => 'flex items-center space-x-2']) }}>
        <div class="h-10 w-10 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-lg flex items-center justify-center shadow-lg">
            <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
        </div>
        <span class="text-lg font-bold text-gray-800 dark:text-gray-200">{{ $companyName }}</span>
    </div>
@endif
