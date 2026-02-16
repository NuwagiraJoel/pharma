@php
use App\Models\Setting;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('System Settings') }}
            </h2>
            <div class="flex items-center gap-4">
                <!-- Theme Toggle -->
                <div class="flex items-center gap-2">
                    <span class="text-sm text-gray-600 dark:text-gray-400">{{ __('Theme') }}:</span>
                    <button id="themeToggle" onclick="toggleTheme()"
                        class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                        <span id="themeText">{{ ucfirst($currentTheme) }}</span>
                    </button>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @if (session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        {{ session('success') }}
                    </div>
                    @endif

                    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Pharmacy Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('Pharmacy Settings') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="expiry_warning_days"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Expiry Warning Days') }}
                                    </label>
                                    <input type="number" name="settings[expiry_warning_days]" id="expiry_warning_days"
                                        value="{{ Setting::get('expiry_warning_days', 90) }}" min="0"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Days before expiry to show warning (orange badge)') }}</p>
                                </div>

                                <div>
                                    <label for="expiry_danger_days"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Expiry Danger Days') }}
                                    </label>
                                    <input type="number" name="settings[expiry_danger_days]" id="expiry_danger_days"
                                        value="{{ Setting::get('expiry_danger_days', 0) }}" min="0"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Expired products blocked after this day (red badge)') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- General Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('General Settings') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="timezone"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Timezone') }}
                                    </label>
                                    <select name="settings[timezone]" id="timezone"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @php
                                        $currentTimezone = Setting::get('timezone', config('app.timezone', 'UTC'));
                                        $timezones = [
                                        'UTC' => 'UTC (Coordinated Universal Time)',
                                        'America/New_York' => 'America/New_York (EST/EDT)',
                                        'America/Chicago' => 'America/Chicago (CST/CDT)',
                                        'America/Denver' => 'America/Denver (MST/MDT)',
                                        'America/Los_Angeles' => 'America/Los_Angeles (PST/PDT)',
                                        'Europe/London' => 'Europe/London (GMT/BST)',
                                        'Europe/Paris' => 'Europe/Paris (CET/CEST)',
                                        'Europe/Berlin' => 'Europe/Berlin (CET/CEST)',
                                        'Europe/Madrid' => 'Europe/Madrid (CET/CEST)',
                                        'Europe/Rome' => 'Europe/Rome (CET/CEST)',
                                        'Asia/Dubai' => 'Asia/Dubai (GST)',
                                        'Asia/Karachi' => 'Asia/Karachi (PKT)',
                                        'Asia/Dhaka' => 'Asia/Dhaka (BST)',
                                        'Asia/Kolkata' => 'Asia/Kolkata (IST)',
                                        'Asia/Kuala_Lumpur' => 'Asia/Kuala_Lumpur (MYT)',
                                        'Asia/Singapore' => 'Asia/Singapore (SGT)',
                                        'Asia/Bangkok' => 'Asia/Bangkok (ICT)',
                                        'Asia/Jakarta' => 'Asia/Jakarta (WIB)',
                                        'Asia/Manila' => 'Asia/Manila (PHT)',
                                        'Asia/Tokyo' => 'Asia/Tokyo (JST)',
                                        'Asia/Seoul' => 'Asia/Seoul (KST)',
                                        'Asia/Shanghai' => 'Asia/Shanghai (CST)',
                                        'Asia/Hong_Kong' => 'Asia/Hong_Kong (HKT)',
                                        'Australia/Sydney' => 'Australia/Sydney (AEDT/AEST)',
                                        'Australia/Melbourne' => 'Australia/Melbourne (AEDT/AEST)',
                                        'Pacific/Auckland' => 'Pacific/Auckland (NZDT/NZST)',
                                        'Africa/Cairo' => 'Africa/Cairo (EET)',
                                        'Africa/Johannesburg' => 'Africa/Johannesburg (SAST)',
                                        'Africa/Lagos' => 'Africa/Lagos (WAT)',
                                        'Africa/Accra' => 'Africa/Accra (GMT)',
                                        'Africa/Nairobi' => 'Africa/Nairobi (EAT)',
                                        'America/Mexico_City' => 'America/Mexico_City (CST/CDT)',
                                        'America/Sao_Paulo' => 'America/Sao_Paulo (BRT/BRST)',
                                        'America/Argentina/Buenos_Aires' => 'America/Argentina/Buenos_Aires (ART)',
                                        ];
                                        @endphp
                                        @foreach($timezones as $tz => $label)
                                        <option value="{{ $tz }}" {{ $currentTimezone==$tz ? 'selected' : '' }}>{{
                                            $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Select your timezone for invoice dates and reports') }}</p>
                                </div>

                                <div>
                                    <label for="country"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Country') }}
                                    </label>
                                    <input type="text" name="settings[country]" id="country"
                                        value="{{ Setting::get('country') }}"
                                        placeholder="{{ __('e.g., United States, India, Pakistan') }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Your country for regional settings') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- POS Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('POS Settings') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="currency"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Currency') }}
                                    </label>
                                    <select name="settings[currency]" id="currency"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @php
                                        $currentCurrency = Setting::get('currency', 'USD');
                                        $currencies = [
                                        'USD' => 'USD - US Dollar',
                                        'EUR' => 'EUR - Euro',
                                        'GBP' => 'GBP - British Pound',
                                        'JPY' => 'JPY - Japanese Yen',
                                        'AUD' => 'AUD - Australian Dollar',
                                        'CAD' => 'CAD - Canadian Dollar',
                                        'CHF' => 'CHF - Swiss Franc',
                                        'CNY' => 'CNY - Chinese Yuan',
                                        'INR' => 'INR - Indian Rupee',
                                        'PKR' => 'PKR - Pakistani Rupee',
                                        'BRL' => 'BRL - Brazilian Real',
                                        'MXN' => 'MXN - Mexican Peso',
                                        'RUB' => 'RUB - Russian Ruble',
                                        'ZAR' => 'ZAR - South African Rand',
                                        'NGN' => 'NGN - Nigerian Naira',
                                        'GHS' => 'GHS - Ghanaian Cedi',
                                        'KES' => 'KES - Kenyan Shilling',
                                        'SGD' => 'SGD - Singapore Dollar',
                                        'HKD' => 'HKD - Hong Kong Dollar',
                                        'NZD' => 'NZD - New Zealand Dollar',
                                        'SEK' => 'SEK - Swedish Krona',
                                        'NOK' => 'NOK - Norwegian Krone',
                                        'DKK' => 'DKK - Danish Krone',
                                        'PLN' => 'PLN - Polish Zloty',
                                        'THB' => 'THB - Thai Baht',
                                        'MYR' => 'MYR - Malaysian Ringgit',
                                        'IDR' => 'IDR - Indonesian Rupiah',
                                        'PHP' => 'PHP - Philippine Peso',
                                        'VND' => 'VND - Vietnamese Dong',
                                        'KRW' => 'KRW - South Korean Won',
                                        'AED' => 'AED - UAE Dirham',
                                        'SAR' => 'SAR - Saudi Riyal',
                                        'ILS' => 'ILS - Israeli Shekel',
                                        'TRY' => 'TRY - Turkish Lira',
                                        'EGP' => 'EGP - Egyptian Pound',
                                        'BDT' => 'BDT - Bangladeshi Taka',
                                        'NPR' => 'NPR - Nepalese Rupee',
                                        'LKR' => 'LKR - Sri Lankan Rupee',
                                        'MMK' => 'MMK - Myanmar Kyat',
                                        'KHR' => 'KHR - Cambodian Riel',
                                        'LAK' => 'LAK - Lao Kip',
                                        ];
                                        @endphp
                                        @foreach($currencies as $code => $label)
                                        <option value="{{ $code }}" {{ $currentCurrency==$code ? 'selected' : '' }}>{{
                                            $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="default_vat_percent"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Default VAT (%)') }}
                                    </label>
                                    <input type="number" name="settings[default_vat_percent]" id="default_vat_percent"
                                        value="{{ Setting::get('default_vat_percent', 0) }}" step="0.01" min="0"
                                        max="100"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Default VAT percentage for invoices') }}</p>
                                </div>

                                <div>
                                    <label for="default_tax_percent"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Default GST/Tax (%)') }}
                                    </label>
                                    <input type="number" name="settings[default_tax_percent]" id="default_tax_percent"
                                        value="{{ Setting::get('default_tax_percent', 0) }}" step="0.01" min="0"
                                        max="100"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Default GST/Tax percentage for invoices') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Company Information -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('Company Information') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="company_logo"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Company Logo') }}
                                    </label>
                                    @php
                                    $currentLogo = Setting::get('company_logo');
                                    $currentLogoUrl = \App\Helpers\AssetHelper::publicStorageUrl($currentLogo);
                                    @endphp
                                    @if($currentLogoUrl)
                                    <div class="mb-2">
                                        <img src="{{ $currentLogoUrl }}" alt="Logo"
                                            class="max-h-32 w-auto mb-2 object-contain" id="logoPreview">
                                    </div>
                                    @endif
                                    <input type="file" name="company_logo" id="company_logo" accept="image/*"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                        onchange="previewLogo(this)">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload logo for dashboard and invoices (PNG, JPG, max 2MB). Logo will auto-adjust to fit.') }}</p>
                                </div>
                                <div>
                                    <label for="favicon"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Favicon (PWA Icon)') }}
                                    </label>
                                    @php
                                    $currentFavicon = Setting::get('favicon');
                                    $currentFaviconUrl = \App\Helpers\AssetHelper::publicStorageUrl($currentFavicon);
                                    @endphp
                                    @if($currentFaviconUrl)
                                    <div class="mb-2">
                                        <img src="{{ $currentFaviconUrl }}" alt="Favicon"
                                            class="max-h-16 w-auto mb-2 object-contain" id="faviconPreview">
                                    </div>
                                    @endif
                                    <input type="file" name="favicon" id="favicon" accept="image/*"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                        onchange="previewFavicon(this)">
                                    <p class="mt-1 text-xs text-gray-500">{{ __('Upload favicon for browser tab and PWA (PNG, ICO, max 1MB, recommended: 192x192 or 512x512).') }}</p>
                                </div>
                                <div>
                                    <label for="company_name"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Company Name') }}
                                    </label>
                                    <input type="text" name="settings[company_name]" id="company_name"
                                        value="{{ Setting::get('company_name') }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <div>
                                    <label for="company_phone"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Company Phone') }}
                                    </label>
                                    <input type="text" name="settings[company_phone]" id="company_phone"
                                        value="{{ Setting::get('company_phone') }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <div class="md:col-span-2">
                                    <label for="company_email"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Company Email') }}
                                    </label>
                                    <input type="email" name="settings[company_email]" id="company_email"
                                        value="{{ Setting::get('company_email') }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <div class="md:col-span-2">
                                    <label for="company_address"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Company Address') }}
                                    </label>
                                    <textarea name="settings[company_address]" id="company_address" rows="3"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ Setting::get('company_address') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Invoice Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('Invoice Settings') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="invoice_footer_text"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Invoice Footer Text') }}
                                    </label>
                                    <textarea name="settings[invoice_footer_text]" id="invoice_footer_text" rows="2"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ Setting::get('invoice_footer_text') }}</textarea>
                                </div>

                                <div>
                                    <label for="invoice_terms"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Invoice Terms & Conditions') }}
                                    </label>
                                    <textarea name="settings[invoice_terms]" id="invoice_terms" rows="2"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ Setting::get('invoice_terms') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- PWA Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">{{ __('PWA (Progressive Web App) Settings') }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="pwa_name"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        PWA Name
                                    </label>
                                    <input type="text" name="settings[pwa_name]" id="pwa_name"
                                        value="{{ Setting::get('pwa_name', Setting::get('company_name', 'Pharmacy Management System')) }}"
                                        placeholder="App name when installed"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">Full name of your PWA (defaults to company
                                        name)</p>
                                </div>

                                <div>
                                    <label for="pwa_short_name"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        PWA Short Name
                                    </label>
                                    <input type="text" name="settings[pwa_short_name]" id="pwa_short_name"
                                        value="{{ Setting::get('pwa_short_name', substr(Setting::get('company_name', 'PMS'), 0, 12)) }}"
                                        placeholder="Short app name" maxlength="12"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">Short name (max 12 characters) shown on home
                                        screen</p>
                                </div>

                                <div class="md:col-span-2">
                                    <label for="pwa_description"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        PWA Description
                                    </label>
                                    <input type="text" name="settings[pwa_description]" id="pwa_description"
                                        value="{{ Setting::get('pwa_description', 'Pharmacy Management System') }}"
                                        placeholder="Description of your PWA"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">Description shown when installing the PWA</p>
                                </div>

                                <div>
                                    <label for="pwa_theme_color"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Theme Color
                                    </label>
                                    <input type="color" name="settings[pwa_theme_color]" id="pwa_theme_color"
                                        value="{{ Setting::get('pwa_theme_color', '#9C27B0') }}"
                                        class="mt-1 block w-full h-10 rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    <p class="mt-1 text-xs text-gray-500">Theme color for browser UI (default: #9C27B0)
                                    </p>
                                </div>

                                <div>
                                    <label for="pwa_background_color"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Background Color
                                    </label>
                                    <input type="color" name="settings[pwa_background_color]" id="pwa_background_color"
                                        value="{{ Setting::get('pwa_background_color', '#ffffff') }}"
                                        class="mt-1 block w-full h-10 rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                    <p class="mt-1 text-xs text-gray-500">Background color for splash screen (default:
                                        #ffffff)</p>
                                </div>

                                <div>
                                    <label for="pwa_display"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Display Mode
                                    </label>
                                    <select name="settings[pwa_display]" id="pwa_display"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @php
                                        $currentDisplay = Setting::get('pwa_display', 'standalone');
                                        $displayModes = [
                                        'standalone' => 'Standalone (Full screen, no browser UI)',
                                        'fullscreen' => 'Fullscreen (No browser UI, no status bar)',
                                        'minimal-ui' => 'Minimal UI (Minimal browser UI)',
                                        'browser' => 'Browser (Normal browser experience)',
                                        ];
                                        @endphp
                                        @foreach($displayModes as $mode => $label)
                                        <option value="{{ $mode }}" {{ $currentDisplay==$mode ? 'selected' : '' }}>{{
                                            $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">How the app appears when launched</p>
                                </div>

                                <div>
                                    <label for="pwa_orientation"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Orientation
                                    </label>
                                    <select name="settings[pwa_orientation]" id="pwa_orientation"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @php
                                        $currentOrientation = Setting::get('pwa_orientation', 'portrait');
                                        $orientations = [
                                        'any' => 'Any (Auto-rotate)',
                                        'natural' => 'Natural (Device default)',
                                        'landscape' => 'Landscape (Horizontal)',
                                        'portrait' => 'Portrait (Vertical)',
                                        'portrait-primary' => 'Portrait Primary',
                                        'portrait-secondary' => 'Portrait Secondary',
                                        'landscape-primary' => 'Landscape Primary',
                                        'landscape-secondary' => 'Landscape Secondary',
                                        ];
                                        @endphp
                                        @foreach($orientations as $orient => $label)
                                        <option value="{{ $orient }}" {{ $currentOrientation==$orient ? 'selected' : ''
                                            }}>{{
                                            $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Preferred screen orientation</p>
                                </div>

                                <div>
                                    <label for="pwa_start_url"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Start URL
                                    </label>
                                    <input type="text" name="settings[pwa_start_url]" id="pwa_start_url"
                                        value="{{ Setting::get('pwa_start_url', '/dashboard') }}"
                                        placeholder="/dashboard"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500">URL to open when PWA is launched (default:
                                        /dashboard)</p>
                                </div>

                                <div>
                                    <label for="pwa_enabled"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Enable PWA
                                    </label>
                                    <select name="settings[pwa_enabled]" id="pwa_enabled"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @php
                                        $pwaEnabled = Setting::get('pwa_enabled', '1');
                                        @endphp
                                        <option value="1" {{ $pwaEnabled=='1' ? 'selected' : '' }}>Enabled</option>
                                        <option value="0" {{ $pwaEnabled=='0' ? 'selected' : '' }}>Disabled</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Enable or disable PWA functionality</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-6">
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                {{ __('Save Settings') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Get current theme from session or localStorage
        function getCurrentTheme() {
            return localStorage.getItem('theme') || '{{ $currentTheme }}' || 'light';
        }

        // Apply theme to document
        function applyTheme(theme) {
            const html = document.documentElement;
            if (theme === 'dark') {
                html.classList.add('dark');
            } else {
                html.classList.remove('dark');
            }
            localStorage.setItem('theme', theme);
        }

        // Toggle theme
        function toggleTheme() {
            const currentTheme = getCurrentTheme();
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';

            // Update UI immediately
            applyTheme(newTheme);
            document.getElementById('themeText').textContent = newTheme.charAt(0).toUpperCase() + newTheme.slice(1);

            // Save to server
            fetch('{{ route("admin.settings.theme.toggle") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ theme: newTheme })
            });
        }

        // Apply theme on page load
        document.addEventListener('DOMContentLoaded', function () {
            const theme = getCurrentTheme();
            applyTheme(theme);
            document.getElementById('themeText').textContent = theme.charAt(0).toUpperCase() + theme.slice(1);
        });

        // Logo preview function with auto-resize
        function previewLogo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    let preview = document.getElementById('logoPreview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'logoPreview';
                        preview.className = 'max-h-32 max-w-full w-auto mb-2 object-contain';
                        preview.alt = 'Logo Preview';
                        preview.style.maxWidth = '300px';
                        input.parentElement.insertBefore(preview, input);
                    }
                    preview.src = e.target.result;
                    preview.style.display = 'block';

                    // Auto-adjust image size
                    preview.onload = function () {
                        const maxWidth = 300;
                        const maxHeight = 128;
                        let width = this.naturalWidth;
                        let height = this.naturalHeight;

                        if (width > maxWidth) {
                            height = (height * maxWidth) / width;
                            width = maxWidth;
                        }
                        if (height > maxHeight) {
                            width = (width * maxHeight) / height;
                            height = maxHeight;
                        }

                        this.style.width = width + 'px';
                        this.style.height = height + 'px';
                    };
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewFavicon(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    let preview = document.getElementById('faviconPreview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'faviconPreview';
                        preview.className = 'max-h-16 max-w-full w-auto mb-2 object-contain';
                        preview.alt = 'Favicon Preview';
                        preview.style.maxWidth = '64px';
                        input.parentElement.insertBefore(preview, input);
                    }
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</x-app-layout>
