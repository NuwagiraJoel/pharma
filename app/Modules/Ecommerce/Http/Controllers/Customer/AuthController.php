<?php

namespace App\Modules\Ecommerce\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\Registered;

class AuthController extends Controller
{
    /**
     * Show customer login form
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('customer.dashboard');
        }
        return view('ecommerce::customer.auth.login');
    }

    /**
     * Handle customer login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        // Check if user exists and has customer role (or no admin role)
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($this->throttleKey($request));
            throw ValidationException::withMessages([
                'email' => __('The provided credentials do not match our records.'),
            ]);
        }

        // Check if user is a customer (not an admin/staff)
        // Customers should not have admin roles
        if ($user->hasAnyRole(['Super Admin', 'admin', 'staff', 'manager'])) {
            RateLimiter::hit($this->throttleKey($request));
            throw ValidationException::withMessages([
                'email' => __('This account is for admin use only. Please use the admin login.'),
            ]);
        }

        // Check if email is verified (unless using social login)
        if (!$user->hasVerifiedEmail() && !$user->provider) {
            return redirect()->route('customer.login')
                ->with('error', 'Please verify your email address before logging in. Check your inbox for the verification link.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        RateLimiter::clear($this->throttleKey($request));

        return redirect()->intended(route('customer.dashboard'));
    }

    /**
     * Show customer registration form
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return redirect()->route('customer.dashboard');
        }
        return view('ecommerce::customer.auth.register');
    }

    /**
     * Handle customer registration
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'store_id' => null, // Customers are not store-specific
        ]);

        // Assign customer role if it exists
        try {
            $customerRole = \Spatie\Permission\Models\Role::where('name', 'customer')->first();
            if ($customerRole) {
                $user->assignRole('customer');
            }
        } catch (\Exception $e) {
            // Role doesn't exist, continue without role assignment
        }

        // Send email verification notification
        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            // Avoid 500 on shared hosting if mail is misconfigured
            \Log::warning('Customer verification email failed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        // Don't login immediately - require email verification
        return redirect()->route('customer.login')
            ->with('success', 'Registration successful! Please check your email to verify your account before logging in.');
    }

    /**
     * Handle customer logout
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Ensure the login request is not rate limited.
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')) . '|' . $request->ip());
    }

    /**
     * Show email verification notice
     */
    public function showVerificationNotice()
    {
        if (Auth::user()->hasVerifiedEmail()) {
            return redirect()->route('customer.dashboard');
        }

        return view('ecommerce::customer.auth.verify-email');
    }

    /**
     * Verify user email
     */
    public function verifyEmail(Request $request)
    {
        $user = User::findOrFail($request->route('id'));

        if (!hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            abort(403, 'Invalid verification link.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('customer.login')
                ->with('info', 'Your email is already verified. You can now log in.');
        }

        if ($user->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        return redirect()->route('customer.login')
            ->with('success', 'Your email has been verified! You can now log in.');
    }

    /**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('customer.dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Verification link has been sent to your email address.');
    }
}
