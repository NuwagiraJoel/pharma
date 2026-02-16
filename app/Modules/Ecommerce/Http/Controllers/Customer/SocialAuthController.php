<?php

namespace App\Modules\Ecommerce\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use App\Modules\Ecommerce\Models\EcommerceSetting;

class SocialAuthController extends Controller
{
    /**
     * Redirect to social provider
     */
    public function redirectToProvider($provider)
    {
        $this->validateProvider($provider);
        
        // Check if OAuth is enabled for this provider
        $enabled = EcommerceSetting::get("oauth_{$provider}_enabled", '0') === '1';
        if (!$enabled) {
            return redirect()->route('customer.login')
                ->with('error', ucfirst($provider) . ' login is not enabled. Please contact the administrator.');
        }
        
        // Get OAuth credentials from Ecommerce settings
        $clientId = EcommerceSetting::get("oauth_{$provider}_client_id");
        $clientSecret = EcommerceSetting::get("oauth_{$provider}_client_secret");
        $redirectUri = EcommerceSetting::get("oauth_{$provider}_redirect_uri", 
            url("/customer/auth/{$provider}/callback"));
        
        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('customer.login')
                ->with('error', ucfirst($provider) . ' login is not configured. Please contact the administrator.');
        }
        
        // Configure Socialite with dynamic credentials from database
        return Socialite::driver($provider)
            ->setClientId($clientId)
            ->setClientSecret($clientSecret)
            ->setRedirectUrl($redirectUri)
            ->redirect();
    }

    /**
     * Handle social provider callback
     */
    public function handleProviderCallback($provider)
    {
        $this->validateProvider($provider);

        // Check if OAuth is enabled for this provider
        $enabled = EcommerceSetting::get("oauth_{$provider}_enabled", '0') === '1';
        if (!$enabled) {
            return redirect()->route('customer.login')
                ->with('error', ucfirst($provider) . ' login is not enabled.');
        }

        // Get OAuth credentials from Ecommerce settings
        $clientId = EcommerceSetting::get("oauth_{$provider}_client_id");
        $clientSecret = EcommerceSetting::get("oauth_{$provider}_client_secret");
        $redirectUri = EcommerceSetting::get("oauth_{$provider}_redirect_uri", 
            url("/customer/auth/{$provider}/callback"));
        
        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('customer.login')
                ->with('error', ucfirst($provider) . ' login is not configured.');
        }

        try {
            $socialUser = Socialite::driver($provider)
                ->setClientId($clientId)
                ->setClientSecret($clientSecret)
                ->setRedirectUrl($redirectUri)
                ->user();
        } catch (\Exception $e) {
            \Log::error('Social login error: ' . $e->getMessage(), [
                'provider' => $provider,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('customer.login')
                ->with('error', 'Failed to authenticate with ' . ucfirst($provider) . '. Please try again.');
        }

        // Check if user exists by email
        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            // User exists - check if they're linking social account
            if (!$user->provider) {
                // Link social account to existing user
                $user->update([
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                ]);
            } elseif ($user->provider !== $provider || $user->provider_id !== $socialUser->getId()) {
                // Different provider or ID mismatch
                return redirect()->route('customer.login')
                    ->with('error', 'This email is already registered with a different account.');
            }

            // Auto-verify email for social login users
            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        } else {
            // Create new user
            $user = User::create([
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $socialUser->getEmail(),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'password' => Hash::make(Str::random(32)), // Random password for social users
                'email_verified_at' => now(), // Auto-verify email from OAuth provider
                'store_id' => null,
            ]);

            // Assign customer role
            try {
                $customerRole = \Spatie\Permission\Models\Role::where('name', 'customer')->first();
                if ($customerRole) {
                    $user->assignRole('customer');
                }
            } catch (\Exception $e) {
                // Role doesn't exist, continue without role assignment
            }
        }

        // Check if user is a customer (not an admin/staff)
        if ($user->hasAnyRole(['Super Admin', 'admin', 'staff', 'manager'])) {
            return redirect()->route('customer.login')
                ->with('error', 'This account is for admin use only. Please use the admin login.');
        }

        // Login the user
        Auth::login($user, true);

        return redirect()->route('customer.dashboard')
            ->with('success', 'Welcome! You have been logged in successfully.');
    }

    /**
     * Validate that the provider is supported
     */
    protected function validateProvider($provider)
    {
        if (!in_array($provider, ['google', 'facebook'])) {
            abort(404, 'Unsupported social login provider.');
        }
    }
}

