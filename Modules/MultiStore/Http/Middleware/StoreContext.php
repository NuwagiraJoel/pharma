<?php

namespace Modules\MultiStore\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StoreContext
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $store = $request->route('store');
        
        if (!$store) {
            abort(404, 'Store not found.');
        }

        // Set store context in session
        session(['current_store_id' => $store->id]);
        session(['store_context' => 'store']);
        session()->save();
        
        // Verify user has access to this store
        $user = Auth::user();
        
        // Super Admin can access any store
        if ($user->hasRole('Super Admin') || $user->email === 'superadmin@ayaantec.com') {
            return $next($request);
        }

        // Check if user has access to this store
        if (!$user->canAccessStore($store->id)) {
            abort(403, 'You do not have access to this store.');
        }

        return $next($request);
    }
}
