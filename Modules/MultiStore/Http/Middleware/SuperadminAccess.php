<?php

namespace Modules\MultiStore\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SuperadminAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('superadmin.login');
        }

        $user = Auth::user();

        // Check if user has Super Admin role or is the specific superadmin email
        if (!$user->hasRole('Super Admin') && $user->email !== 'superadmin@ayaantec.com') {
            abort(403, 'Access denied. Super Admin privileges required.');
        }

        return $next($request);
    }
}

