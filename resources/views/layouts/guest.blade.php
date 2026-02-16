<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $companyName ?? config('app.name', 'Pharmacy Management System') }}</title>

        <!-- Favicon -->
        @php
            $faviconUrl = isset($favicon) ? \App\Helpers\AssetHelper::publicStorageUrl($favicon) : null;
        @endphp
        @if($faviconUrl)
        <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
        <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
        @else
        <link rel="icon" type="image/svg+xml"
            href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💊</text></svg>">
        @endif

        <!-- Fonts: Using system fonts and Inter (configured in Tailwind) -->

        <!-- Scripts -->
        @php
            $manifestPath = public_path('build/manifest.json');
            $hotPath = public_path('hot');
            $hasViteBuild = (is_file($manifestPath) && is_readable($manifestPath)) || (is_file($hotPath) && is_readable($hotPath));
        @endphp
        
        @if($hasViteBuild)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            {{-- Fallback: Link to prebuilt assets if manifest.json exists but Vite helper fails --}}
            @if(is_file($manifestPath))
                @php
                    try {
                        $manifest = json_decode(file_get_contents($manifestPath), true);
                        if (isset($manifest['resources/css/app.css']['file'])) {
                            echo '<link rel="stylesheet" href="' . asset('build/' . $manifest['resources/css/app.css']['file']) . '">';
                        }
                        if (isset($manifest['resources/js/app.js']['file'])) {
                            echo '<script src="' . asset('build/' . $manifest['resources/js/app.js']['file']) . '" defer></script>';
                        }
                    } catch (\Exception $e) {
                        // Manifest parsing failed - silent fallback
                    }
                @endphp
            @endif
        @endif
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-900">
            <div>
                <a href="/">
                    @php
                        $companyLogo = \App\Models\Setting::get('company_logo');
                        $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo);
                    @endphp
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ \App\Models\Setting::get('company_name', config('app.name')) }}" class="w-20 h-20 object-contain">
                    @else
                        <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                    @endif
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
