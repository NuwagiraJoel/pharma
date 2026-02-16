<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Menu Management') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Menus</h3>
                        <a href="{{ route('admin.menus.create') }}"
                            class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-semibold px-4 py-2 rounded-lg transition-colors">
                            Add Menu
                        </a>
                    </div>

                    <div class="space-y-4">
                        @foreach($menus as $menu)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    @if($menu->icon)
                                    <span class="text-2xl">{!! $menu->icon !!}</span>
                                    @endif
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-gray-100">{{ $menu->name }}
                                        </h4>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                            Route: {{ $menu->route ?? 'N/A' }} |
                                            Permission: {{ $menu->permission ?? 'None' }} |
                                            Order: {{ $menu->order }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    @can('settings.manage')
                                    <a href="{{ route('admin.menus.edit', $menu) }}"
                                        class="text-blue-600 hover:text-blue-800 dark:text-blue-400">Edit</a>
                                    @endcan
                                    @can('settings.manage')
                                    <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 dark:text-red-400"
                                            onclick="return confirm('Are you sure you want to delete this menu?{{ $menu->children->count() > 0 ? ' This will also delete ' . $menu->children->count() . ' child menu(s).' : '' }}')">Delete</button>
                                    </form>
                                    @endcan
                                </div>
                            </div>
                            @if($menu->children->count() > 0)
                            <div class="mt-3 ml-8 space-y-2">
                                @foreach($menu->children as $child)
                                <div
                                    class="flex items-center justify-between text-sm border-l-2 border-gray-300 dark:border-gray-600 pl-3">
                                    <span class="text-gray-700 dark:text-gray-300">{{ $child->name }}</span>
                                    <div class="flex gap-2">
                                        @can('settings.manage')
                                        <a href="{{ route('admin.menus.edit', $child) }}" class="text-blue-600">Edit</a>
                                        @endcan
                                        @can('settings.manage')
                                        <form method="POST" action="{{ route('admin.menus.destroy', $child) }}"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600"
                                                onclick="return confirm('Are you sure you want to delete this menu?')">Delete</button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>