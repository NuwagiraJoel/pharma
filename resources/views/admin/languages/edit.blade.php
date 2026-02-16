<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Edit Language') }}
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
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.languages.update', $language) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Code') }}</label>
                                <input type="text" name="code" value="{{ old('code', $language->code) }}" required
                                    maxlength="10"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                                @error('code')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Name') }}</label>
                                <input type="text" name="name" value="{{ old('name', $language->name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                                @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Language Icon') }}</label>
                                @php
                                    $iconUrl = $language->icon ? \App\Helpers\AssetHelper::publicStorageUrl($language->icon) : null;
                                @endphp
                                @if($iconUrl)
                                <div class="mt-2 mb-2">
                                    <img src="{{ $iconUrl }}" alt="{{ $language->name }} Icon" 
                                        class="h-8 w-8 object-contain rounded">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Current icon') }}</p>
                                </div>
                                @else
                                <div class="mt-2 mb-2">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-gray-200 text-gray-700 text-xs font-bold">
                                        {{ strtoupper($language->code) }}
                                    </span>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('No icon uploaded') }}</p>
                                </div>
                                @endif
                                <input type="file" name="icon" accept="image/*"
                                    class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400
                                    file:mr-4 file:py-2 file:px-4
                                    file:rounded-md file:border-0
                                    file:text-sm file:font-semibold
                                    file:bg-yellow-400 file:text-gray-900
                                    hover:file:bg-yellow-500
                                    dark:file:bg-yellow-500 dark:file:text-gray-900">
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Upload a flag icon or language symbol (max 2MB, jpeg/png/jpg/gif/svg)') }}</p>
                                @error('icon')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" name="is_active" value="1" {{ old('is_active',
                                        $language->is_active) ? 'checked' : '' }}
                                    class="rounded border-gray-300 dark:border-gray-600">
                                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">{{ __('Active') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 flex gap-4">
                            <button type="submit"
                                class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-semibold px-4 py-2 rounded-lg transition-colors">
                                {{ __('Update Language') }}
                            </button>
                            <a href="{{ route('admin.languages.index') }}"
                                class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-900 dark:text-gray-100 font-semibold px-4 py-2 rounded-lg transition-colors">
                                {{ __('Cancel') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
