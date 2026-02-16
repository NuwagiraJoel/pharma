<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Config;

class EmailConfigService
{
    /**
     * Apply email settings from database to config
     * This allows email settings to be managed from the admin panel
     */
    public function applyEmailConfig(): void
    {
        // Get email settings from database
        $mailMailer = Setting::get('mail_mailer', config('mail.default'));
        $mailHost = Setting::get('mail_host', config('mail.mailers.smtp.host'));
        $mailPort = Setting::get('mail_port', config('mail.mailers.smtp.port'));
        $mailUsername = Setting::get('mail_username', config('mail.mailers.smtp.username'));
        $mailPassword = Setting::get('mail_password', config('mail.mailers.smtp.password'));
        $mailEncryption = Setting::get('mail_encryption', config('mail.mailers.smtp.encryption'));
        $mailFromAddress = Setting::get('mail_from_address', config('mail.from.address'));
        $mailFromName = Setting::get('mail_from_name', config('mail.from.name'));

        // Only apply if settings exist in database
        if ($mailMailer) {
            Config::set('mail.default', $mailMailer);
        }

        if ($mailHost) {
            Config::set('mail.mailers.smtp.host', $mailHost);
        }

        if ($mailPort) {
            Config::set('mail.mailers.smtp.port', $mailPort);
        }

        // Set timeout for SMTP connections
        Config::set('mail.mailers.smtp.timeout', 30);

        if ($mailUsername) {
            Config::set('mail.mailers.smtp.username', $mailUsername);
        }

        if ($mailPassword) {
            Config::set('mail.mailers.smtp.password', $mailPassword);
        }

        // Encryption can be empty string for 'none', so check if it's set (not null)
        if ($mailEncryption !== null) {
            Config::set('mail.mailers.smtp.encryption', $mailEncryption);
        }

        if ($mailFromAddress) {
            Config::set('mail.from.address', $mailFromAddress);
        }

        if ($mailFromName) {
            Config::set('mail.from.name', $mailFromName);
        }
    }

    /**
     * Get current email settings from database or config
     */
    public function getEmailSettings(): array
    {
        return [
            'mail_mailer' => Setting::get('mail_mailer', config('mail.default', 'smtp')),
            'mail_host' => Setting::get('mail_host', config('mail.mailers.smtp.host', '')),
            'mail_port' => Setting::get('mail_port', config('mail.mailers.smtp.port', '587')),
            'mail_username' => Setting::get('mail_username', config('mail.mailers.smtp.username', '')),
            'mail_password' => Setting::get('mail_password', config('mail.mailers.smtp.password', '')),
            'mail_encryption' => Setting::get('mail_encryption', config('mail.mailers.smtp.encryption', 'tls')),
            'mail_from_address' => Setting::get('mail_from_address', config('mail.from.address', '')),
            'mail_from_name' => Setting::get('mail_from_name', config('mail.from.name', config('app.name'))),
        ];
    }
}

