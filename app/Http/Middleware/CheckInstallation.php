<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\Response;

class CheckInstallation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // CRITICAL: Ensure session driver is safe before any session operations
        // If session driver is 'database' but sessions table doesn't exist, force 'file'
        // This prevents 503 errors when session tries to use non-existent table
        try {
            if (config('session.driver') === 'database' && app()->bound('db')) {
                try {
                    if (!Schema::hasTable('sessions')) {
                        // Sessions table doesn't exist - force file driver to prevent 503
                        config(['session.driver' => 'file']);
                    }
                } catch (\Throwable $e) {
                    // Can't check table - force file driver to be safe
                    config(['session.driver' => 'file']);
                }
            }
        } catch (\Throwable $e) {
            // Any error - force file driver to prevent bootstrap failure
            config(['session.driver' => 'file']);
        }
        
        // Allow static assets and health check - always allow these
        if ($request->is('build/*') || 
            $request->is('storage/*') || 
            $request->is('storage-file/*') ||
            $request->is('up') ||
            $request->is('manifest.json') ||
            $request->is('service-worker.js')) {
            return $next($request);
        }

        // Check if installed using Setting::isInstalled() which handles:
        // 1. File lock check (fastest)
        // 2. Database settings table check
        // 3. Users table check (for already-installed systems)
        // CRITICAL: Use file check first to avoid database queries during early bootstrap
        $isInstalled = false;
        $installPath = storage_path('app/installed');
        
        // First check file (fastest, no DB required)
        if (File::exists($installPath)) {
            $isInstalled = true;
        } else {
            // File doesn't exist - try database check only if DB is available
            try {
                // Only check database if service is bound
                if (app()->bound('db')) {
                    $isInstalled = Setting::isInstalled();
                }
            } catch (\Throwable $e) {
                // Database not available or error - use file check result (false)
                $isInstalled = false;
            }
        }
        
        $isInstalling = env('INSTALLING', 'false') === 'true'
            || File::exists(storage_path('app/installing'));

        // CRITICAL: If installation is complete, BLOCK installer routes (security)
        // Allow installer routes while INSTALLING is true to prevent auth redirects mid-install.
        if ($isInstalled && !$isInstalling && $request->is('install*')) {
            try {
                return redirect()->route('dashboard');
            } catch (\Exception $e) {
                // Route might not exist yet - redirect to home
                return redirect('/');
            }
        }
        
        // If not installed, only allow installer routes and login routes
        if (!$isInstalled && !$isInstalling) {
            // Allow access to installer routes - CRITICAL: must return here to prevent loops
            if ($request->is('install*')) {
                return $next($request);
            }
            
            // Allow login routes (user might need to login after install)
            if ($request->is('login') || $request->is('register') || $request->is('password/*')) {
                return $next($request);
            }
            
            // For all other routes, redirect to installer
            // CRITICAL: Prevent redirect loops by checking if we're already going to installer
            $installPath = '/install/welcome';
            if (!$request->is('install*') && $request->path() !== 'install/welcome') {
                try {
                    return redirect()->route('install.welcome');
                } catch (\Exception $e) {
                    // Route might not exist - redirect to /install/welcome
                    return redirect($installPath);
                }
            }
        }

        // During installation, only allow installer routes
        if ($isInstalling && !$request->is('install*')) {
            try {
                return redirect()->route('install.welcome');
            } catch (\Exception $e) {
                return redirect('/install/welcome');
            }
        }
        
        // If installed, allow the request to proceed (other middleware will handle route protection)
        return $next($request);
    }
}
