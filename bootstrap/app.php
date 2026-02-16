<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// CRITICAL: Force session driver to 'file' if application is not installed
// This must run BEFORE Application::configure() to prevent database connection errors
$installPath = __DIR__ . '/../storage/app/installed';
if (!file_exists($installPath)) {
    // Not installed - force session driver to 'file' via environment
    if (!isset($_ENV['SESSION_DRIVER'])) {
        $_ENV['SESSION_DRIVER'] = 'file';
        putenv('SESSION_DRIVER=file');
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register Spatie Permission middleware
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'installed' => \App\Http\Middleware\Installed::class,
        ]);

        // Add SetLocale and CheckInstallation middleware to web group
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\CheckInstallation::class,
        ]);

        // Avoid CSRF mismatches during fresh installs on shared hosting.
        $installPath = __DIR__ . '/../storage/app/installed';
        if (!file_exists($installPath)) {
            $middleware->validateCsrfTokens(except: [
                'install/*',
            ]);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Helper function to safely render views (view service might not be available during early bootstrap)
        $safeView = function ($view, $data = [], $status = 200) {
            try {
                if (app()->bound('view')) {
                    return response()->view($view, $data, $status);
                }
            } catch (\Throwable $e) {
                // View service not available - fallback to JSON
            }
            // Fallback to simple HTML response if view service not available
            $viewName = str_replace('errors.', '', $view);
            $title = ucfirst($viewName);
            return response('
            <!DOCTYPE html>
            <html>
            <head>
                <title>' . htmlspecialchars($title) . '</title>
                <style>
                    body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
                    .error { background: #ffebee; padding: 30px; border-radius: 8px; max-width: 600px; margin: 0 auto; }
                    h1 { color: #d32f2f; }
                </style>
            </head>
            <body>
                <div class="error">
                    <h1>' . htmlspecialchars($title) . '</h1>
                    <p>An error occurred. Please check the error logs.</p>
                </div>
            </body>
            </html>
            ', $status)->header('Content-Type', 'text/html');
        };

        // Handle 404 Not Found errors
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) use ($safeView) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }
            return $safeView('errors.404', [], 404);
        });

        // Handle 403 Access Denied errors
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, $request) use ($safeView) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Access denied.'], 403);
            }
            return $safeView('errors.403', [], 403);
        });

        // Handle Spatie permission exceptions as 403 responses
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, $request) use ($safeView) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Access denied.'], 403);
            }
            return $safeView('errors.403', [], 403);
        });

        // Handle 419 CSRF Token Mismatch errors (must be before 401 handler)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($safeView) {
            if ($e->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'CSRF token mismatch. Please refresh the page and try again.',
                        'error' => 'csrf_token_mismatch'
                    ], 419);
                }
                return $safeView('errors.419', [], 419);
            }
            if ($e->getStatusCode() === 403) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Access denied.'], 403);
                }
                return $safeView('errors.403', [], 403);
            }
            return null; // Let other handlers process
        });

        // Handle 401 Unauthorized errors
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            // Safely check if route exists before using it
            try {
                if (app()->bound('router') && app('router')->has('login')) {
                    return redirect()->guest(route('login'));
                }
            } catch (\Throwable $routeError) {
                // Route not available - redirect to install if not installed
                $installPath = storage_path('app/installed');
                if (!file_exists($installPath)) {
                    return redirect('/install/welcome');
                }
            }
            return response('Unauthorized', 401);
        });

        // Handle 500 Server Errors - log in all environments, but only render in production
        // CRITICAL: Don't catch all exceptions in development - let Laravel show the actual error
        if (app()->environment('production')) {
            $exceptions->render(function (\Throwable $e, $request) use ($safeView) {
                // Let Laravel handle validation errors (show form errors instead of 500)
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return null;
                }
                // Safely get user ID - auth service might not be available during early bootstrap
                $userId = null;
                try {
                    if (app()->bound('auth')) {
                        /** @var \Illuminate\Contracts\Auth\Guard|\Illuminate\Contracts\Auth\StatefulGuard $auth */
                        $auth = auth();
                        if ($auth && method_exists($auth, 'check') && $auth->check()) {
                            $userId = method_exists($auth, 'id') ? $auth->id() : null;
                        }
                    }
                } catch (\Throwable $authError) {
                    // Auth service not available yet - ignore
                }

                // Safely log error
                try {
                    if (app()->bound('log')) {
                        \Illuminate\Support\Facades\Log::error('Unhandled exception', [
                            'exception' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'url' => $request->fullUrl(),
                            'method' => $request->method(),
                            'ip' => $request->ip(),
                            'user_id' => $userId,
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }
                } catch (\Throwable $logError) {
                    // Log service not available - ignore
                }

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'An error occurred. Please try again later.'], 500);
                }
                return $safeView('errors.500', [], 500);
            });
        } else {
            // In development, only log errors but don't render - let Laravel show the actual error
            $exceptions->report(function (\Throwable $e) {
                try {
                    if (app()->bound('log')) {
                        \Illuminate\Support\Facades\Log::error('Exception in development', [
                            'exception' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }
                } catch (\Throwable $logError) {
                    // Log service not available - ignore
                }
            });
        }
    })->create();
