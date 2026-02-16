<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Translations') }} - {{ $language->name }}
            </h2>
            <a href="{{ route('admin.languages.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors text-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18">
                    </path>
                </svg>
                {{ __('Back to Languages') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Translation Status Table -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">{{ __('Translation Status') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('Total Keys') }}</div>
                            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $translationStatus['total_keys'] }}</div>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('Translated') }}</div>
                            <div class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $translationStatus['translated_keys'] }}</div>
                        </div>
                        <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4">
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('Using Fallback') }}</div>
                            <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $translationStatus['using_fallback'] }}</div>
                        </div>
                        <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('Unique Keys') }}</div>
                            <div class="text-2xl font-bold text-purple-600 dark:text-purple-400">{{ $translationStatus['unique_keys'] }}</div>
                        </div>
                        <div class="bg-indigo-50 dark:bg-indigo-900/20 rounded-lg p-4">
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('Completion') }}</div>
                            <div class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ $translationStatus['completion_percentage'] }}%</div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                            <div class="bg-indigo-600 h-2.5 rounded-full transition-all duration-300" 
                                 style="width: {{ $translationStatus['completion_percentage'] }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Note: Keys using fallback will display English text until translated.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-2">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ __('Add New Translation') }}</h3>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('admin.languages.extract-keys') }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded font-semibold">
                                        🔍 {{ __('Auto-Extract Keys') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.languages.clear-cache', $language) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded font-semibold"
                                        title="{{ __('Clear translation cache to refresh translations') }}">
                                        🗑️ {{ __('Clear Cache') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.translations.clear-all-cache') }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded font-semibold"
                                        title="{{ __('Clear all caches (optimize, view, cache)') }}">
                                        ⚡ {{ __('Clear All Caches') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.languages.translations.store', $language) }}"
                            class="space-y-2">
                            <div class="flex gap-2">
                                <input type="text" name="key" placeholder="{{ __('Translation Key') }} (e.g., Dashboard, Logout)" required
                                    class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                                <input type="text" name="value" placeholder="{{ __('Translation Value') }}" required
                                    class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                                <button type="submit"
                                    class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-semibold px-4 py-2 rounded-lg transition-colors">
                                    {{ __('Add') }}
                                </button>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Note: Use simple keys like "Dashboard" or grouped keys like "messages.Dashboard". After adding, click "Clear Cache" if translations don\'t appear.') }}
                            </div>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Key') }}</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Value') }}</th>
                                    <th
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($translations as $translation)
                                <tr>
                                    <td class="px-4 py-4 text-sm font-medium text-gray-900 dark:text-gray-100 max-w-xs">
                                        <div class="break-words">{{ $translation->key }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <form method="POST"
                                            action="{{ route('admin.languages.translations.update', [$language, $translation]) }}"
                                            class="inline-form-{{ $translation->id }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="value" value="{{ $translation->value }}"
                                                class="w-full px-2 py-1 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                onchange="this.closest('form').submit()"
                                                onblur="this.closest('form').submit()">
                                        </form>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                        <form method="POST"
                                            action="{{ route('admin.translations.destroy', $translation) }}"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-red-600 hover:text-red-900 dark:text-red-400"
                                                onclick="return confirm('{{ __('Are you sure?') }}')">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3"
                                        class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        {{ __('No translations found. Add your first translation above.') }}
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $translations->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>