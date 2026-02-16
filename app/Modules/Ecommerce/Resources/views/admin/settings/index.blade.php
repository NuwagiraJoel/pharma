<x-app-layout>
    <x-slot name="header">
        {{ __('Store Settings') }}
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
            <p class="text-sm text-green-800 dark:text-green-200">{{ session('success') }}</p>
        </div>
        @endif

        <form method="POST" action="{{ route('admin.ecommerce.settings.update') }}" class="bg-white dark:bg-gray-800 rounded-lg shadow" x-data="{ activeTab: 'general' }">
            @csrf
            @method('PUT')

            {{-- Tab Navigation --}}
            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="flex flex-wrap space-x-8 px-6 overflow-x-auto" aria-label="Tabs">
                    <button type="button" @click="activeTab = 'general'" 
                        :class="activeTab === 'general' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-store mr-2"></i>General
                    </button>
                    <button type="button" @click="activeTab = 'storefront'" 
                        :class="activeTab === 'storefront' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-shopping-bag mr-2"></i>Storefront
                    </button>
                    <button type="button" @click="activeTab = 'seo'" 
                        :class="activeTab === 'seo' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-search mr-2"></i>SEO & Meta Tags
                    </button>
                    <button type="button" @click="activeTab = 'social'" 
                        :class="activeTab === 'social' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-share-alt mr-2"></i>Social Media
                    </button>
                    <button type="button" @click="activeTab = 'content'" 
                        :class="activeTab === 'content' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-file-alt mr-2"></i>Page Content
                    </button>
                    <button type="button" @click="activeTab = 'oauth'" 
                        :class="activeTab === 'oauth' ? 'border-pharmacy-yellow text-pharmacy-yellow' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        <i class="fas fa-sign-in-alt mr-2"></i>Social Login
                    </button>
                </nav>
            </div>

            <div class="p-6">
                {{-- Tab 1: General --}}
                <div x-show="activeTab === 'general'" x-transition>
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Store Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Store Name *</label>
                            <input type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? 'Pharmacy Care') }}" required 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Store Tagline</label>
                            <input type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline'] ?? '') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Phone</label>
                            <input type="text" name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Email</label>
                            <input type="email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Address</label>
                            <textarea name="store_address" rows="2" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('store_address', $settings['store_address'] ?? '') }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Opening Hours</label>
                            <textarea name="store_opening_hours" rows="2" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('store_opening_hours', $settings['store_opening_hours'] ?? '') }}</textarea>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Use \n for line breaks</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold mb-4 mt-6 text-gray-900 dark:text-white">WhatsApp Support</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex items-center">
                            <input type="checkbox" name="whatsapp_enabled" value="1" {{ old('whatsapp_enabled', $settings['whatsapp_enabled'] ?? '1') ? 'checked' : '' }} 
                                class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                            <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable WhatsApp Floating Button</label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">WhatsApp Number</label>
                            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" 
                                placeholder="e.g., +1234567890 or 1234567890" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Include country code (e.g., +1 for USA, +44 for UK)</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Default Message</label>
                            <textarea name="whatsapp_message" rows="2" 
                                placeholder="Hello! I have a question about your products."
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('whatsapp_message', $settings['whatsapp_message'] ?? 'Hello! I have a question about your products.') }}</textarea>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">This message will be pre-filled when customers click the WhatsApp button</p>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Storefront --}}
                <div x-show="activeTab === 'storefront'" x-transition style="display: none;">
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Storefront Settings</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Free Delivery Threshold</label>
                            <input type="number" name="free_delivery_threshold" value="{{ old('free_delivery_threshold', $settings['free_delivery_threshold'] ?? '100') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Newsletter Discount</label>
                            <input type="number" name="newsletter_discount" value="{{ old('newsletter_discount', $settings['newsletter_discount'] ?? '10') }}" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" name="newsletter_enabled" value="1" {{ old('newsletter_enabled', $settings['newsletter_enabled'] ?? '1') ? 'checked' : '' }} 
                                class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                            <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable Newsletter Signup</label>
                        </div>
                    </div>

                    <h4 class="text-md font-semibold mb-4 text-gray-900 dark:text-white">Feature Cards</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Customize the three feature cards displayed on the homepage. Use <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">@{{amount}}</code> to automatically insert the free delivery threshold.</p>
                    
                    @for($i = 1; $i <= 3; $i++)
                    <div class="mb-6 p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                        <div class="flex items-center justify-between mb-4">
                            <h5 class="font-semibold text-gray-900 dark:text-white">Feature Card {{ $i }}</h5>
                            <div class="flex items-center">
                                <input type="checkbox" name="feature_{{ $i }}_enabled" value="1" {{ old('feature_' . $i . '_enabled', $settings['feature_' . $i . '_enabled'] ?? '1') ? 'checked' : '' }} 
                                    class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                                <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable</label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Title</label>
                                <input type="text" name="feature_{{ $i }}_title" value="{{ old('feature_' . $i . '_title', $settings['feature_' . $i . '_title'] ?? '') }}" 
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Icon (Font Awesome class)</label>
                                <input type="text" name="feature_{{ $i }}_icon" value="{{ old('feature_' . $i . '_icon', $settings['feature_' . $i . '_icon'] ?? '') }}" 
                                    placeholder="e.g., fas fa-truck" 
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Description</label>
                                <textarea name="feature_{{ $i }}_description" rows="2" 
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('feature_' . $i . '_description', $settings['feature_' . $i . '_description'] ?? '') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Background Color (Tailwind class)</label>
                                <input type="text" name="feature_{{ $i }}_bg_color" value="{{ old('feature_' . $i . '_bg_color', $settings['feature_' . $i . '_bg_color'] ?? '') }}" 
                                    placeholder="e.g., bg-green-100" 
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                            </div>
                        </div>
                    </div>
                    @endfor
                </div>

                {{-- Tab 3: SEO & Meta Tags --}}
                <div x-show="activeTab === 'seo'" x-transition style="display: none;">
                    <div class="space-y-6">
                        {{-- Global SEO Settings --}}
                        <div>
                            <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Global SEO Settings</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Default Meta Description</label>
                                    <textarea name="meta_description_default" rows="2" maxlength="160"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                        placeholder="Default description for pages without specific meta description">{{ old('meta_description_default', $settings['meta_description_default'] ?? '') }}</textarea>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Recommended: 150-160 characters</p>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Default Meta Keywords</label>
                                    <input type="text" name="meta_keywords_default" value="{{ old('meta_keywords_default', $settings['meta_keywords_default'] ?? '') }}" 
                                        placeholder="keyword1, keyword2, keyword3"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Comma-separated keywords</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">OG Site Name</label>
                                    <input type="text" name="og_site_name" value="{{ old('og_site_name', $settings['og_site_name'] ?? '') }}" 
                                        placeholder="Your Store Name"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Default OG Image URL</label>
                                    <input type="url" name="og_image_default" value="{{ old('og_image_default', $settings['og_image_default'] ?? '') }}" 
                                        placeholder="https://example.com/image.jpg"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Recommended: 1200x630px</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Twitter Handle</label>
                                    <input type="text" name="twitter_handle" value="{{ old('twitter_handle', $settings['twitter_handle'] ?? '') }}" 
                                        placeholder="@yourhandle"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        {{-- Analytics & Tracking --}}
                        <div>
                            <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Analytics & Tracking</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Google Analytics ID</label>
                                    <input type="text" name="google_analytics_id" value="{{ old('google_analytics_id', $settings['google_analytics_id'] ?? '') }}" 
                                        placeholder="G-XXXXXXXXXX"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Google Tag Manager ID</label>
                                    <input type="text" name="google_tag_manager_id" value="{{ old('google_tag_manager_id', $settings['google_tag_manager_id'] ?? '') }}" 
                                        placeholder="GTM-XXXXXXX"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Facebook Pixel ID</label>
                                    <input type="text" name="facebook_pixel_id" value="{{ old('facebook_pixel_id', $settings['facebook_pixel_id'] ?? '') }}" 
                                        placeholder="123456789012345"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        {{-- Homepage SEO --}}
                        <div>
                            <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Homepage SEO</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Meta Title</label>
                                    <input type="text" name="seo_home_title" value="{{ old('seo_home_title', $settings['seo_home_title'] ?? '') }}" maxlength="70"
                                        placeholder="Homepage Title"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Recommended: 50-60 characters</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">OG Image URL</label>
                                    <input type="url" name="seo_home_og_image" value="{{ old('seo_home_og_image', $settings['seo_home_og_image'] ?? '') }}" 
                                        placeholder="https://example.com/homepage-image.jpg"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Meta Description</label>
                                    <textarea name="seo_home_description" rows="2" maxlength="160"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white"
                                        placeholder="Homepage description">{{ old('seo_home_description', $settings['seo_home_description'] ?? '') }}</textarea>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Meta Keywords</label>
                                    <input type="text" name="seo_home_keywords" value="{{ old('seo_home_keywords', $settings['seo_home_keywords'] ?? '') }}" 
                                        placeholder="keyword1, keyword2, keyword3"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        {{-- Page Templates --}}
                        <div>
                            <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Page Templates</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Use variables: <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">@{{product_name}}</code>, <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">@{{category_name}}</code>, <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">@{{store_name}}</code>, <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">@{{product_description}}</code></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Note: The <code>@</code> symbol is used to escape curly braces in this help text. In your templates, use <code>@{{product_name}}</code> format (the @ escapes the braces for display).</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Product Page Title Template</label>
                                    @php
                                        $openBrace = '{';
                                        $closeBrace = '}';
                                        $productTitleDefault = $settings['seo_product_title_template'] ?? $openBrace . $openBrace . 'product_name' . $closeBrace . $closeBrace . ' - ' . $openBrace . $openBrace . 'store_name' . $closeBrace . $closeBrace;
                                    @endphp
                                    <input type="text" name="seo_product_title_template" value="{{ old('seo_product_title_template', $productTitleDefault) }}" 
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Product Page Description Template</label>
                                    @php
                                        $openBrace = '{';
                                        $closeBrace = '}';
                                        $productDescDefault = $settings['seo_product_description_template'] ?? 'Buy ' . $openBrace . $openBrace . 'product_name' . $closeBrace . $closeBrace . ' at ' . $openBrace . $openBrace . 'store_name' . $closeBrace . $closeBrace . '. ' . $openBrace . $openBrace . 'product_description' . $closeBrace . $closeBrace;
                                    @endphp
                                    <textarea name="seo_product_description_template" rows="2"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('seo_product_description_template', $productDescDefault) }}</textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Category Page Title Template</label>
                                    @php
                                        $openBrace = '{';
                                        $closeBrace = '}';
                                        $categoryTitleDefault = $settings['seo_category_title_template'] ?? $openBrace . $openBrace . 'category_name' . $closeBrace . $closeBrace . ' - ' . $openBrace . $openBrace . 'store_name' . $closeBrace . $closeBrace;
                                    @endphp
                                    <input type="text" name="seo_category_title_template" value="{{ old('seo_category_title_template', $categoryTitleDefault) }}" 
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Category Page Description Template</label>
                                    @php
                                        $openBrace = '{';
                                        $closeBrace = '}';
                                        $categoryDescDefault = $settings['seo_category_description_template'] ?? 'Browse ' . $openBrace . $openBrace . 'category_name' . $closeBrace . $closeBrace . ' products at ' . $openBrace . $openBrace . 'store_name' . $closeBrace . $closeBrace;
                                    @endphp
                                    <textarea name="seo_category_description_template" rows="2"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('seo_category_description_template', $categoryDescDefault) }}</textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Static Pages SEO --}}
                        <div>
                            <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Static Pages SEO</h3>
                            <div class="space-y-4">
                                @php
                                    $staticPages = [
                                        'about' => 'About Us',
                                        'faq' => 'FAQ',
                                        'shipping' => 'Shipping & Delivery',
                                        'return' => 'Return Policy',
                                        'privacy' => 'Privacy Policy',
                                        'terms' => 'Terms of Service',
                                    ];
                                @endphp
                                @foreach($staticPages as $key => $label)
                                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                                    <h4 class="font-semibold mb-3 text-gray-900 dark:text-white">{{ $label }}</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Meta Title</label>
                                            <input type="text" name="seo_{{ $key }}_title" value="{{ old('seo_' . $key . '_title', $settings['seo_' . $key . '_title'] ?? '') }}" maxlength="70"
                                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Meta Description</label>
                                            <textarea name="seo_{{ $key }}_description" rows="2" maxlength="160"
                                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">{{ old('seo_' . $key . '_description', $settings['seo_' . $key . '_description'] ?? '') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 4: Social Media --}}
                <div x-show="activeTab === 'social'" x-transition style="display: none;">
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Social Media Links</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Facebook URL</label>
                            <input type="url" name="social_facebook" value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}" 
                                placeholder="https://www.facebook.com/yourpage" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Instagram URL</label>
                            <input type="url" name="social_instagram" value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}" 
                                placeholder="https://www.instagram.com/yourpage" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">TikTok URL</label>
                            <input type="url" name="social_tiktok" value="{{ old('social_tiktok', $settings['social_tiktok'] ?? '') }}" 
                                placeholder="https://www.tiktok.com/@yourpage" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">LinkedIn URL</label>
                            <input type="url" name="social_linkedin" value="{{ old('social_linkedin', $settings['social_linkedin'] ?? '') }}" 
                                placeholder="https://www.linkedin.com/company/yourpage" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white">
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-4">These links will appear in the footer. Leave empty to hide the social media icon.</p>
                </div>

                {{-- Tab 5: Page Content --}}
                <div x-show="activeTab === 'content'" x-transition style="display: none;">
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Page Content</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Manage content for various storefront pages. You can use HTML formatting for all content fields.</p>
                    
                    <div class="space-y-6">
                        @php
                            $pages = [
                                'about_us' => ['label' => 'About Us', 'route' => 'about-us'],
                                'shipping_delivery' => ['label' => 'Shipping & Delivery', 'route' => 'shipping-delivery'],
                                'faq' => ['label' => 'FAQ', 'route' => 'faq'],
                                'return_policy' => ['label' => 'Return Policy', 'route' => 'return-policy'],
                                'privacy_policy' => ['label' => 'Privacy Policy', 'route' => 'privacy-policy'],
                                'terms_of_service' => ['label' => 'Terms of Service', 'route' => 'terms-of-service'],
                                'licensing_info' => ['label' => 'Licensing Info', 'route' => 'licensing-info'],
                            ];
                        @endphp
                        @foreach($pages as $key => $page)
                        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                            <label class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">{{ $page['label'] }} Content</label>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Content for the {{ $page['label'] }} page. Accessible at: <code class="bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">http://yourdomain/{{ $page['route'] }}</code></p>
                            <textarea name="{{ $key }}_content" rows="10" 
                                class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white font-mono text-sm">{{ old($key . '_content', $settings[$key . '_content'] ?? '') }}</textarea>
                        </div>
                        @endforeach
                    </div>
                    
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 mt-4">
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            <strong>Tip:</strong> Use HTML tags like &lt;h2&gt;, &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;ol&gt;, &lt;li&gt; for formatting.
                        </p>
                    </div>
                </div>

                {{-- Tab 6: OAuth / Social Login --}}
                <div x-show="activeTab === 'oauth'" x-transition style="display: none;">
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Social Login Configuration</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">Configure Google and Facebook OAuth credentials for customer social login. These credentials are stored securely in the database.</p>
                    
                    {{-- Google OAuth --}}
                    <div class="mb-8 p-6 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-900">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="text-md font-semibold text-gray-900 dark:text-white flex items-center">
                                <svg class="w-6 h-6 mr-2" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                </svg>
                                Google OAuth
                            </h4>
                            <div class="flex items-center">
                                <input type="checkbox" name="oauth_google_enabled" value="1" 
                                    {{ old('oauth_google_enabled', $settings['oauth_google_enabled'] ?? '0') === '1' ? 'checked' : '' }} 
                                    class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                                <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable Google Login</label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Client ID</label>
                                <input type="text" name="oauth_google_client_id" 
                                    value="{{ old('oauth_google_client_id', $settings['oauth_google_client_id'] ?? '') }}" 
                                    placeholder="123456789-abcdefghijklmnop.apps.googleusercontent.com"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Get this from <a href="https://console.cloud.google.com/" target="_blank" class="text-blue-600 hover:underline">Google Cloud Console</a></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Client Secret</label>
                                <input type="password" name="oauth_google_client_secret" 
                                    value="{{ old('oauth_google_client_secret', $settings['oauth_google_client_secret'] ?? '') }}" 
                                    placeholder="GOCSPX-abcdefghijklmnopqrstuvwxyz"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Redirect URI</label>
                                <input type="url" name="oauth_google_redirect_uri" 
                                    value="{{ old('oauth_google_redirect_uri', $settings['oauth_google_redirect_uri'] ?? url('/customer/auth/google/callback')) }}" 
                                    placeholder="http://localhost/customer/auth/google/callback"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Must match exactly in Google Console</p>
                            </div>
                        </div>
                    </div>

                    {{-- Facebook OAuth --}}
                    <div class="mb-8 p-6 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-900">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="text-md font-semibold text-gray-900 dark:text-white flex items-center">
                                <i class="fab fa-facebook-f text-blue-600 text-2xl mr-2"></i>
                                Facebook OAuth
                            </h4>
                            <div class="flex items-center">
                                <input type="checkbox" name="oauth_facebook_enabled" value="1" 
                                    {{ old('oauth_facebook_enabled', $settings['oauth_facebook_enabled'] ?? '0') === '1' ? 'checked' : '' }} 
                                    class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-600">
                                <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable Facebook Login</label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">App ID</label>
                                <input type="text" name="oauth_facebook_client_id" 
                                    value="{{ old('oauth_facebook_client_id', $settings['oauth_facebook_client_id'] ?? '') }}" 
                                    placeholder="123456789012345"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Get this from <a href="https://developers.facebook.com/" target="_blank" class="text-blue-600 hover:underline">Facebook Developers</a></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">App Secret</label>
                                <input type="password" name="oauth_facebook_client_secret" 
                                    value="{{ old('oauth_facebook_client_secret', $settings['oauth_facebook_client_secret'] ?? '') }}" 
                                    placeholder="abcdefghijklmnopqrstuvwxyz123456"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Redirect URI</label>
                                <input type="url" name="oauth_facebook_redirect_uri" 
                                    value="{{ old('oauth_facebook_redirect_uri', $settings['oauth_facebook_redirect_uri'] ?? url('/customer/auth/facebook/callback')) }}" 
                                    placeholder="http://localhost/customer/auth/facebook/callback"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Must match exactly in Facebook App Settings</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                        <p class="text-sm text-blue-800 dark:text-blue-200 mb-2">
                            <strong>Setup Instructions:</strong>
                        </p>
                        <ul class="text-sm text-blue-700 dark:text-blue-300 list-disc list-inside space-y-1">
                            <li>For Google: Create OAuth 2.0 credentials in <a href="https://console.cloud.google.com/" target="_blank" class="underline">Google Cloud Console</a></li>
                            <li>For Facebook: Create an app in <a href="https://developers.facebook.com/" target="_blank" class="underline">Facebook Developers</a> and add "Facebook Login" product</li>
                            <li>Make sure the Redirect URI matches exactly in both this form and your OAuth provider settings</li>
                            <li>After saving, test the social login buttons on the customer login page</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4 mb-4">
                    <p class="text-sm text-blue-800 dark:text-blue-200">
                        <strong>Note:</strong> Currency, VAT, and TAX/GST are managed in Main PMS Settings. The storefront will automatically use the currency, VAT, and TAX/GST set in <a href="{{ route('admin.settings.index') }}" class="underline">Settings</a>.
                    </p>
                </div>
                <div class="flex gap-4">
                    <button type="submit" class="px-6 py-2 bg-pharmacy-yellow text-gray-900 rounded-md hover:bg-pharmacy-yellow-dark font-semibold">
                        <i class="fas fa-save mr-2"></i>Save Settings
                    </button>
                    <a href="{{ route('admin.ecommerce.dashboard') }}" class="px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
