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
use Modules\MultiStore\Models\Store;

class StoreAuthController extends Controller
{
    /**
     * Display the store login form.
     */
    public function showLoginForm(Store $store): View
    {
        return view('multistore::auth.store-login', compact('store'));
    }

    /**
     * Handle an incoming store authentication request.
     */
    public function login(Request $request, Store $store): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $user = Auth::user();
            
            // Check if user has access to this store
            if (!$user->canAccessStore($store->id)) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => ['You do not have access to this store.'],
                ]);
            }

            $request->session()->regenerate();
            session(['current_store_id' => $store->id]);
            
            return redirect()->route('store.dashboard', $store);
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    /**
     * Log the user out of the store context.
     */
    public function logout(Request $request, Store $store): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        session()->forget('current_store_id');

        return redirect()->route('store.login', $store);
    }
}

