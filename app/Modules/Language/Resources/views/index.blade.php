<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Language Settings') }}
        </h2>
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

                    <form action="{{ route('admin.language.set') }}" method="POST">
                        @csrf
                        <div class="space-y-4">
                            @foreach($languages as $language)
                            <label
                                class="flex items-center p-4 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 {{ $currentLang === $language->code ? 'border-yellow-400 bg-yellow-50 dark:bg-yellow-900' : '' }}">
                                <input type="radio" name="locale" value="{{ $language->code }}" {{ $currentLang===$language->code
                                    ? 'checked' : '' }} class="mr-3" onchange="this.form.submit()">
                                <span class="text-lg font-medium">{{ $language->name }}</span>
                            </label>
                            @endforeach
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>












