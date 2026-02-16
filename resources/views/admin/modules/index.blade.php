<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Module Manager') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Success/Error Messages -->
            @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg dark:bg-green-900 dark:border-green-700 dark:text-green-200">
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg dark:bg-red-900 dark:border-red-700 dark:text-red-200">
                {{ session('error') }}
            </div>
            @endif

            <!-- Upload Section -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                        {{ __('Upload New Module') }}
                    </h3>
                    
                    <form action="{{ route('admin.modules.store') }}" method="POST" enctype="multipart/form-data" 
                          x-data="{ 
                              isDragging: false,
                              file: null,
                              fileName: '',
                              handleDrop(e) {
                                  e.preventDefault();
                                  this.isDragging = false;
                                  const files = e.dataTransfer.files;
                                  if (files.length > 0) {
                                      this.file = files[0];
                                      this.fileName = files[0].name;
                                      document.getElementById('module_zip').files = files;
                                  }
                              },
                              handleFileSelect(e) {
                                  const files = e.target.files;
                                  if (files.length > 0) {
                                      this.file = files[0];
                                      this.fileName = files[0].name;
                                  }
                              }
                          }">
                        @csrf
                        
                        <!-- Drag and Drop Area -->
                        <div 
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="handleDrop($event)"
                            :class="{ 'border-yellow-400 bg-yellow-50 dark:bg-yellow-900/20': isDragging }"
                            class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-8 text-center transition-colors cursor-pointer hover:border-yellow-400 hover:bg-yellow-50 dark:hover:bg-yellow-900/20"
                            onclick="document.getElementById('module_zip').click()">
                            
                            <input 
                                type="file" 
                                name="module_zip" 
                                id="module_zip" 
                                accept=".zip"
                                class="hidden"
                                @change="handleFileSelect($event)"
                                required>
                            
                            <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-4h4m-4-4v4m0 4v4m0-4h4m-4-4h4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400" x-show="!fileName">
                                <span class="font-semibold">{{ __('Click to upload') }}</span> {{ __('or drag and drop') }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-500" x-show="!fileName">
                                {{ __('ZIP file (MAX. 250MB)') }}
                            </p>
                            
                            <p class="mt-2 text-sm font-semibold text-yellow-600 dark:text-yellow-400" x-show="fileName" x-text="fileName"></p>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <button 
                                type="submit"
                                class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-semibold px-6 py-2 rounded-lg transition-colors">
                                {{ __('Upload & Install Module') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Installed Modules List -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                        {{ __('Installed Modules') }}
                    </h3>

                    @if($modules->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Name') }}
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Version') }}
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Author') }}
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Status') }}
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        {{ __('Actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($modules as $module)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                            {{ $module->name }}
                                        </div>
                                        @if($module->description)
                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ Str::limit($module->description, 50) }}
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $module->version ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $module->author ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        {!! $module->status_badge !!}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex gap-2">
                                            <!-- Toggle Status Button -->
                                            <form action="{{ route('admin.modules.toggle-status', $module) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button 
                                                    type="submit"
                                                    class="{{ $module->is_enabled ? 'text-orange-600 hover:text-orange-800 dark:text-orange-400' : 'text-green-600 hover:text-green-800 dark:text-green-400' }}">
                                                    {{ $module->is_enabled ? __('Disable') : __('Enable') }}
                                                </button>
                                            </form>

                                            <!-- Delete Button -->
                                            <form action="{{ route('admin.modules.destroy', $module) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button 
                                                    type="submit"
                                                    class="text-red-600 hover:text-red-800 dark:text-red-400"
                                                    onclick="return confirm('Are you sure you want to delete this module? This action cannot be undone.')">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('No modules installed yet. Upload a module ZIP file to get started.') }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Multi-Store Installation Success Modal -->
    @if(session('multistore_installed'))
    <div id="multistoreModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 block">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <div class="flex items-center justify-center w-12 h-12 mx-auto bg-green-100 dark:bg-green-900 rounded-full mb-4">
                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-gray-100 text-center mb-4">
                    Multi-Store Add-on Installed Successfully!
                </h3>
                <div class="mt-2 px-4 py-3 bg-blue-50 dark:bg-blue-900/30 rounded-lg mb-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300 mb-3">
                        The Multi-Store add-on has been successfully installed. Here are your login credentials:
                    </p>
                    <div class="space-y-2">
                        <div>
                            <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Login URL:</p>
                            <div class="flex items-center gap-2">
                                <input type="text" 
                                    id="loginUrl" 
                                    value="{{ session('multistore_login_url') }}" 
                                    readonly
                                    class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                                <button onclick="copyToClipboard('loginUrl')" 
                                    class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs rounded">
                                    Copy
                                </button>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Password:</p>
                            <div class="flex items-center gap-2">
                                <input type="text" 
                                    id="password" 
                                    value="{{ session('multistore_password') }}" 
                                    readonly
                                    class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                                <button onclick="copyToClipboard('password')" 
                                    class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs rounded">
                                    Copy
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-center gap-3 mt-4">
                    <a href="{{ session('multistore_login_url') }}" 
                        target="_blank"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md">
                        Open Control Hub
                    </a>
                    <button onclick="closeModal()" 
                        class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 text-sm font-medium rounded-md dark:bg-gray-600 dark:hover:bg-gray-500 dark:text-gray-100">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            element.select();
            element.setSelectionRange(0, 99999); // For mobile devices
            navigator.clipboard.writeText(element.value).then(function() {
                // Show temporary success message
                const button = event.target;
                const originalText = button.textContent;
                button.textContent = 'Copied!';
                button.classList.add('bg-green-600');
                setTimeout(function() {
                    button.textContent = originalText;
                    button.classList.remove('bg-green-600');
                }, 2000);
            });
        }

        function closeModal() {
            document.getElementById('multistoreModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('multistoreModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
    @endif
</x-app-layout>

