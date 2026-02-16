<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\EmailConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailSettingsController extends Controller
{
    protected $emailConfigService;

    public function __construct(EmailConfigService $emailConfigService)
    {
        $this->emailConfigService = $emailConfigService;
    }

    /**
     * Display email settings page
     */
    public function index()
    {
        $settings = $this->emailConfigService->getEmailSettings();
        
        // Get available mailers
        $mailers = [
            'smtp' => 'SMTP',
            'sendmail' => 'Sendmail',
            'mailgun' => 'Mailgun',
            'ses' => 'Amazon SES',
            'postmark' => 'Postmark',
            'resend' => 'Resend',
            'log' => 'Log (for testing)',
            'array' => 'Array (for testing)',
        ];

        $encryptionOptions = [
            '' => 'None',
            'tls' => 'TLS',
            'ssl' => 'SSL',
        ];

        return view('settings::email.index', compact('settings', 'mailers', 'encryptionOptions'));
    }

    /**
     * Update email settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'mail_mailer' => 'required|string|in:smtp,sendmail,mailgun,ses,postmark,resend,log,array',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|string|in:,tls,ssl',
            'mail_from_address' => 'required|email|max:255',
            'mail_from_name' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $emailSettings = [
                'mail_mailer' => 'email',
                'mail_host' => 'email',
                'mail_port' => 'email',
                'mail_username' => 'email',
                'mail_encryption' => 'email',
                'mail_from_address' => 'email',
                'mail_from_name' => 'email',
            ];

            foreach ($emailSettings as $key => $group) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $request->input($key) ?? '',
                        'group' => $group
                    ]
                );
            }

            // Only update password if provided
            if ($request->filled('mail_password')) {
                Setting::updateOrCreate(
                    ['key' => 'mail_password'],
                    [
                        'value' => $request->input('mail_password'),
                        'group' => 'email'
                    ]
                );
            }
        });

        // Apply the new settings to config
        $this->emailConfigService->applyEmailConfig();

        return redirect()
            ->route('admin.settings.email.index')
            ->with('success', 'Email settings updated successfully.');
    }

    /**
     * Test email configuration
     */
    public function test(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email',
        ]);

        try {
            // Apply current settings
            $this->emailConfigService->applyEmailConfig();

            // Validate SMTP settings if using SMTP
            $mailMailer = Setting::get('mail_mailer', config('mail.default'));
            
            if ($mailMailer === 'smtp') {
                $mailHost = Setting::get('mail_host');
                $mailPort = Setting::get('mail_port');
                $mailUsername = Setting::get('mail_username');
                $mailPassword = Setting::get('mail_password');
                
                if (empty($mailHost)) {
                    return redirect()
                        ->route('admin.settings.email.index')
                        ->with('error', 'SMTP Host is required. Please configure your SMTP settings first.');
                }
                
                if (empty($mailPort)) {
                    return redirect()
                        ->route('admin.settings.email.index')
                        ->with('error', 'SMTP Port is required. Please configure your SMTP settings first.');
                }
            }

            // Increase timeout for email sending
            set_time_limit(60); // 60 seconds timeout
            
            // Configure mailer with timeout
            config(['mail.mailers.smtp.timeout' => 30]);

            // Send test email with better error handling
            Mail::raw('This is a test email from ' . config('app.name') . '. Your email configuration is working correctly!', function ($message) use ($request) {
                $message->to($request->test_email)
                        ->subject('Test Email - ' . config('app.name'));
            });

            return redirect()
                ->route('admin.settings.email.index')
                ->with('success', 'Test email sent successfully to ' . $request->test_email . '. Please check your inbox (and spam folder).');
        } catch (TransportExceptionInterface $e) {
            // Handle SMTP connection errors specifically (Symfony Mailer)
            $errorMessage = 'SMTP Connection Error: ';
            $message = $e->getMessage();
            
            if (str_contains($message, 'Connection timed out') || str_contains($message, 'Maximum execution time') || str_contains($message, 'timeout')) {
                $errorMessage .= 'Connection timeout. Please check:';
                $errorMessage .= '<ul style="margin-top: 10px; padding-left: 20px;">';
                $errorMessage .= '<li>SMTP Host is correct (smtp.gmail.com for Gmail)</li>';
                $errorMessage .= '<li>SMTP Port is correct (587 for TLS, 465 for SSL)</li>';
                $errorMessage .= '<li>Firewall is not blocking the connection</li>';
                $errorMessage .= '<li>For Gmail: Use App Password, not your regular password</li>';
                $errorMessage .= '<li>Check your internet connection</li>';
                $errorMessage .= '</ul>';
            } elseif (str_contains($message, 'Authentication failed') || str_contains($message, '535') || str_contains($message, 'authentication')) {
                $errorMessage .= 'Authentication failed. Please check your username and password.';
                $errorMessage .= '<br><br><strong>For Gmail:</strong>';
                $errorMessage .= '<ul style="margin-top: 10px; padding-left: 20px;">';
                $errorMessage .= '<li>Make sure you\'re using an App Password, not your regular password</li>';
                $errorMessage .= '<li>Enable 2-Step Verification in your Google Account</li>';
                $errorMessage .= '<li>Generate App Password: Google Account → Security → 2-Step Verification → App passwords</li>';
                $errorMessage .= '</ul>';
            } elseif (str_contains($message, 'Could not connect') || str_contains($message, 'Connection refused')) {
                $errorMessage .= 'Could not connect to SMTP server. Please check:';
                $errorMessage .= '<ul style="margin-top: 10px; padding-left: 20px;">';
                $errorMessage .= '<li>SMTP Host address is correct</li>';
                $errorMessage .= '<li>SMTP Port is correct</li>';
                $errorMessage .= '<li>Your internet connection is working</li>';
                $errorMessage .= '<li>Firewall is not blocking port ' . Setting::get('mail_port', '587') . '</li>';
                $errorMessage .= '</ul>';
            } else {
                $errorMessage .= $message;
            }
            
            return redirect()
                ->route('admin.settings.email.index')
                ->with('error', $errorMessage);
        } catch (\Exception $e) {
            $errorMessage = 'Failed to send test email: ' . $e->getMessage();
            
            // Provide helpful hints based on error
            if (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), 'Maximum execution time')) {
                $errorMessage .= '<br><br><strong>Tips:</strong>';
                $errorMessage .= '<ul style="margin-top: 10px; padding-left: 20px;">';
                $errorMessage .= '<li>Check your SMTP settings (Host, Port, Username, Password)</li>';
                $errorMessage .= '<li>For Gmail: Use App Password (not regular password)</li>';
                $errorMessage .= '<li>Check if your firewall is blocking the connection</li>';
                $errorMessage .= '<li>Try using port 587 with TLS encryption</li>';
                $errorMessage .= '</ul>';
            }
            
            return redirect()
                ->route('admin.settings.email.index')
                ->with('error', $errorMessage);
        }
    }
}
