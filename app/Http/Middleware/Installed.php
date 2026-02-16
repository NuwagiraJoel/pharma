<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to guard routes until installation is complete
 * Uses database settings table as single source of truth
 * CRITICAL: Handles database connection errors gracefully
 */
class Installed
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow installer routes - this middleware should NOT block installer
        // CheckInstallation middleware already handles installer route protection
        if ($request->is('install*')) {
            return $next($request);
        }
        
        // Allow static assets
        if ($request->is('build/*') || 
            $request->is('storage/*') || 
            $request->is('storage-file/*') ||
            $request->is('up') ||
            $request->is('manifest.json') ||
            $request->is('service-worker.js')) {
            return $next($request);
        }
        
        // Check if application is installed using Setting::isInstalled() which handles:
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
        
        if (!$isInstalled) {
            // Redirect to installer for protected routes
            // CRITICAL: Use absolute URL to prevent redirect loops
            try {
                $installUrl = url('/install/welcome');
                // Prevent redirect loop: if already redirecting to installer, just allow it
                if ($request->fullUrl() !== $installUrl && !$request->is('install*')) {
                    return redirect($installUrl);
                }
                // If already going to installer, allow it
                return $next($request);
            } catch (\Exception $e) {
                // Fallback: redirect to /install/welcome
                return redirect('/install/welcome');
            }
        }

        // If installed, allow the request to proceed
        return $next($request);
    }
}
