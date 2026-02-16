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

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Auto-sync products to Ecommerce on login (only once per day, cached)
        // This ensures existing inventory products appear in ecommerce
        try {
            if (class_exists(\App\Modules\Ecommerce\Models\EcommerceProduct::class)) {
                $lastSync = \Illuminate\Support\Facades\Cache::get('ecommerce_last_sync');
                // Sync only if not synced in last 24 hours
                if (!$lastSync || now()->diffInHours($lastSync) >= 24) {
                    \Artisan::call('ecommerce:sync-products', ['--quiet' => true]);
                    \Illuminate\Support\Facades\Cache::put('ecommerce_last_sync', now(), now()->addDays(1));
                }
            }
        } catch (\Exception $e) {
            // Silently fail - don't block login if sync fails
            \Log::debug('Auto-sync to Ecommerce on login failed: ' . $e->getMessage());
        }

        // Only redirect to Super Admin dashboard if email is specifically superadmin@ayaantec.com
        // Do NOT check role, as admin@pms.com also has Super Admin role but should use default store
        // IMPORTANT: Only redirect if stores table exists to prevent redirect loops
        if ($user->email === 'superadmin@ayaantec.com') {
            session(['superadmin_context' => true]);
            // Clear any intended URL to ensure we redirect to superadmin dashboard
            $request->session()->forget('url.intended');
            // Check if stores table exists before redirecting (prevents redirect loop)
            if (\Illuminate\Support\Facades\Schema::hasTable('stores')) {
                return redirect()->route('superadmin.dashboard');
            }
            // If stores table doesn't exist, continue to regular dashboard
        }

        // All other users (including admin@pms.com) go to standard dashboard
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
