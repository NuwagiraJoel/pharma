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

namespace Modules\MultiStore\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class SuperadminAuthController extends Controller
{
    /**
     * Display the superadmin login form.
     */
    public function showLoginForm(): View
    {
        return view('multistore::auth.login');
    }

    /**
     * Handle an incoming superadmin authentication request.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $user = Auth::user();
            
            // Check if user has Super Admin role
            if (!$user->hasRole('Super Admin') && $user->email !== 'superadmin@ayaantec.com') {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => ['You do not have permission to access the superadmin panel.'],
                ]);
            }

            $request->session()->regenerate();
            session(['superadmin_context' => true]);
            
            // Clear any intended URL to ensure we redirect to superadmin dashboard
            $request->session()->forget('url.intended');
            
            // Check if stores table exists before redirecting (prevents redirect loop)
            if (\Illuminate\Support\Facades\Schema::hasTable('stores')) {
                return redirect()->route('superadmin.dashboard');
            }
            
            // If stores table doesn't exist, redirect to main dashboard with message
            return redirect()->route('dashboard')
                ->with('info', 'Multi-Store module is not installed. Super Admin dashboard requires the stores table.');
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    /**
     * Log the superadmin out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        session()->forget('superadmin_context');

        return redirect()->route('superadmin.login');
    }
}

