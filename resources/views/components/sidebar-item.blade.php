@props(['menu'])

@php
use Illuminate\Support\Facades\Route;
$hasChildren = $menu->activeChildren->count() > 0;
$isActive = $menu->route && (request()->routeIs($menu->route . '*') ||
($hasChildren && $menu->activeChildren->contains(function($child) {
return $child->route && request()->routeIs($child->route . '*');
})));
$isExpanded = $isActive;
// Check permission if menu has permission requirement
$hasPermission = !$menu->permission || auth()->user()->can($menu->permission);

// Calculate display text for menu
$menuDisplayText = $menu->name ?? '';
if ($menu->translation_key) {
    $translated = __($menu->translation_key);
    // If translation returns the same key, it means translation doesn't exist, use name instead
    $menuDisplayText = ($translated !== $menu->translation_key) ? $translated : ($menu->name ?? $menu->translation_key);
}
@endphp

@if($hasPermission)
<div class="menu-item-wrapper" x-data="{ expanded: {{ $isExpanded ? 'true' : 'false' }} }">
    <a href="{{ $menu->route && Route::has($menu->route) ? route($menu->route) : '#' }}"
        class="flex items-center px-3 py-3 rounded-lg transition-all duration-200 {{ $isActive ? 'bg-gradient-to-r from-yellow-400 to-yellow-500 text-gray-900 shadow-lg' : 'text-gray-300 hover:bg-gray-800 dark:hover:bg-gray-700' }}"
        title="{{ $menu->name }}" @if($hasChildren) @click.prevent="expanded = !expanded" @endif>
        @if($menu->icon)
        <span class="text-xl flex-shrink-0">{!! $menu->icon !!}</span>
        @else
        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
        @endif
        <span class="ml-3 hidden group-hover:block whitespace-nowrap flex-1">{{ $menuDisplayText }}</span>
        @if($hasChildren)
        <svg class="w-4 h-4 ml-2 hidden group-hover:block transition-transform duration-200"
            :class="{ 'rotate-90': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
        </svg>
        @endif
    </a>

    @if($hasChildren)
    <div x-show="expanded" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 transform -translate-y-1"
        x-transition:enter-end="opacity-100 transform translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform -translate-y-1"
        class="ml-4 mt-1 space-y-1" :class="expanded ? 'block' : 'hidden group-hover:block'">
        @foreach($menu->activeChildren as $child)
        @php
        $childHasPermission = !$child->permission || auth()->user()->can($child->permission);
        // Calculate display text for child menu
        $childDisplayText = $child->name ?? '';
        if ($child->translation_key) {
            $childTranslated = __($child->translation_key);
            // If translation returns the same key, it means translation doesn't exist, use name instead
            $childDisplayText = ($childTranslated !== $child->translation_key) ? $childTranslated : ($child->name ?? $child->translation_key);
        }
        @endphp
        @if($childHasPermission)
        <a href="{{ $child->route && Route::has($child->route) ? route($child->route) : '#' }}"
            class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ $child->route && request()->routeIs($child->route . '*') ? 'bg-yellow-400/20 text-yellow-300' : 'text-gray-400 hover:text-gray-200 hover:bg-gray-800/50' }}">
            @if($child->icon)
            <span class="text-lg mr-2">{!! $child->icon !!}</span>
            @endif
            <span>{{ $childDisplayText }}</span>
        </a>
        @endif
        @endforeach
    </div>
    @endif
</div>
@endif