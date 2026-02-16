<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Email Settings') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 dark:bg-green-900 dark:border-green-700 dark:text-green-300">
                {{ session('success') }}
            </div>
            @endif

            @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 dark:bg-red-900 dark:border-red-700 dark:text-red-300">
                {{ session('error') }}
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form action="{{ route('admin.settings.email.update') }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <!-- Mailer Selection -->
                        <div>
                            <label for="mail_mailer" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Mail Driver') }} <span class="text-red-500">*</span>
                            </label>
                            <select name="mail_mailer" id="mail_mailer" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                @foreach($mailers as $value => $label)
                                <option value="{{ $value }}" {{ $settings['mail_mailer'] == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ __('Select the mail driver to use for sending emails.') }}
                            </p>
                        </div>

                        <!-- SMTP Settings (shown when SMTP is selected) -->
                        <div id="smtp-settings" style="display: {{ $settings['mail_mailer'] == 'smtp' ? 'block' : 'none' }};">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                                {{ __('SMTP Configuration') }}
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Host -->
                                <div>
                                    <label for="mail_host" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('SMTP Host') }}
                                    </label>
                                    <input type="text" name="mail_host" id="mail_host" value="{{ old('mail_host', $settings['mail_host']) }}"
                                        placeholder="smtp.gmail.com"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <!-- Port -->
                                <div>
                                    <label for="mail_port" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('SMTP Port') }}
                                    </label>
                                    <input type="number" name="mail_port" id="mail_port" value="{{ old('mail_port', $settings['mail_port']) }}"
                                        placeholder="587"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <!-- Username -->
                                <div>
                                    <label for="mail_username" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('SMTP Username') }}
                                    </label>
                                    <input type="text" name="mail_username" id="mail_username" value="{{ old('mail_username', $settings['mail_username']) }}"
                                        placeholder="your-email@gmail.com"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>

                                <!-- Password -->
                                <div>
                                    <label for="mail_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('SMTP Password') }}
                                    </label>
                                    <input type="password" name="mail_password" id="mail_password" value=""
                                        placeholder="{{ __('Enter new password or leave blank to keep current') }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ __('For Gmail, use an App Password instead of your regular password. Leave blank to keep current password.') }}
                                    </p>
                                </div>

                                <!-- Encryption -->
                                <div>
                                    <label for="mail_encryption" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {{ __('Encryption') }}
                                    </label>
                                    <select name="mail_encryption" id="mail_encryption"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        @foreach($encryptionOptions as $value => $label)
                                        <option value="{{ $value }}" {{ $settings['mail_encryption'] == $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- From Address -->
                        <div>
                            <label for="mail_from_address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('From Email Address') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="mail_from_address" id="mail_from_address" value="{{ old('mail_from_address', $settings['mail_from_address']) }}" required
                                placeholder="noreply@example.com"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ __('This email address will be used as the sender for all outgoing emails.') }}
                            </p>
                        </div>

                        <!-- From Name -->
                        <div>
                            <label for="mail_from_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('From Name') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="mail_from_name" id="mail_from_name" value="{{ old('mail_from_name', $settings['mail_from_name']) }}" required
                                placeholder="{{ config('app.name') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ __('This name will be displayed as the sender name in emails.') }}
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-between pt-4 border-t border-gray-200 dark:border-gray-700">
                            <a href="{{ route('admin.settings.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded transition-colors">
                                {{ __('Back to Settings') }}
                            </a>
                            <div class="flex gap-2">
                                <button type="submit"
                                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition-colors">
                                    {{ __('Save Settings') }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Test Email Section -->
                    <div class="mt-8 pt-8 border-t border-gray-200 dark:border-gray-700">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                            {{ __('Test Email Configuration') }}
                        </h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            {{ __('Send a test email to verify your email configuration is working correctly.') }}
                        </p>
                        
                        @if($settings['mail_mailer'] == 'smtp')
                        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-4">
                            <h4 class="font-semibold text-yellow-800 dark:text-yellow-300 mb-2">{{ __('Gmail Configuration Tips:') }}</h4>
                            <ul class="text-sm text-yellow-700 dark:text-yellow-400 space-y-1 list-disc list-inside">
                                <li>{{ __('Use App Password, not your regular Gmail password') }}</li>
                                <li>{{ __('Enable 2-Step Verification in your Google Account first') }}</li>
                                <li>{{ __('Generate App Password: Google Account → Security → 2-Step Verification → App passwords') }}</li>
                                <li>{{ __('SMTP Host: smtp.gmail.com') }}</li>
                                <li>{{ __('SMTP Port: 587 (with TLS) or 465 (with SSL)') }}</li>
                                <li>{{ __('Encryption: TLS (for port 587) or SSL (for port 465)') }}</li>
                            </ul>
                        </div>
                        @endif
                        
                        <form action="{{ route('admin.settings.email.test') }}" method="POST" class="flex gap-2" id="testEmailForm">
                            @csrf
                            <input type="email" name="test_email" required
                                placeholder="{{ __('Enter email address to test') }}"
                                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                value="{{ auth()->user()->email }}">
                            <button type="submit" id="testEmailBtn"
                                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition-colors">
                                <span id="testEmailBtnText">{{ __('Send Test Email') }}</span>
                                <span id="testEmailBtnLoading" class="hidden">{{ __('Sending...') }}</span>
                            </button>
                        </form>
                    </div>
                    
                    <script>
                        document.getElementById('testEmailForm').addEventListener('submit', function() {
                            const btn = document.getElementById('testEmailBtn');
                            const btnText = document.getElementById('testEmailBtnText');
                            const btnLoading = document.getElementById('testEmailBtnLoading');
                            
                            btn.disabled = true;
                            btnText.classList.add('hidden');
                            btnLoading.classList.remove('hidden');
                            btn.classList.add('opacity-50', 'cursor-not-allowed');
                        });
                    </script>

                    <div class="mt-8 border-t border-gray-200 dark:border-gray-700 pt-6">
                        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                            <h4 class="text-sm font-semibold text-yellow-800 dark:text-yellow-300 mb-2">
                                Mailer Notes (Important)
                            </h4>
                            <p class="text-sm text-yellow-800 dark:text-yellow-300 mb-3">
                                SMTP settings are fully dynamic and saved in the database. Other mailers still require
                                credentials in your <code>.env</code> file.
                            </p>
                            <div class="text-sm text-yellow-800 dark:text-yellow-300 space-y-3">
                                <div>
                                    <strong>Mailgun</strong> — set:
                                    <code>MAILGUN_DOMAIN</code>,
                                    <code>MAILGUN_SECRET</code>,
                                    <code>MAILGUN_ENDPOINT</code> (optional).
                                    <a href="https://documentation.mailgun.com/docs/mailgun/user-manual/sending-messages/send-smtp" target="_blank" rel="noopener noreferrer" class="underline">Official SMTP docs</a>
                                </div>
                                <div>
                                    <strong>Amazon SES</strong> — set:
                                    <code>AWS_ACCESS_KEY_ID</code>,
                                    <code>AWS_SECRET_ACCESS_KEY</code>,
                                    <code>AWS_DEFAULT_REGION</code>.
                                    <a href="https://docs.aws.amazon.com/ses/latest/dg/smtp-credentials.html" target="_blank" rel="noopener noreferrer" class="underline">Official SMTP credentials guide</a>
                                </div>
                                <div>
                                    <strong>Postmark</strong> — set:
                                    <code>POSTMARK_TOKEN</code>.
                                    <a href="https://postmarkapp.com/smtp-service" target="_blank" rel="noopener noreferrer" class="underline">Official SMTP setup</a>
                                </div>
                                <div>
                                    <strong>Resend</strong> — set:
                                    <code>RESEND_API_KEY</code>.
                                    <a href="https://resend.com/docs/send-with-nodemailer-smtp" target="_blank" rel="noopener noreferrer" class="underline">Official SMTP docs</a>
                                </div>
                                <div class="text-xs text-yellow-700 dark:text-yellow-400">
                                    After updating <code>.env</code>, clear config cache if enabled:
                                    <code>php artisan config:clear</code>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Show/hide SMTP settings based on mailer selection
        document.getElementById('mail_mailer').addEventListener('change', function() {
            const smtpSettings = document.getElementById('smtp-settings');
            if (this.value === 'smtp') {
                smtpSettings.style.display = 'block';
            } else {
                smtpSettings.style.display = 'none';
            }
        });
    </script>
</x-app-layout>
