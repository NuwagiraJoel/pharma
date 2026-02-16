<?php

use Illuminate\Support\Facades\Route;

/**
 * Global API Routes
 * 
 * Core application API routes go here.
 * Module-specific routes should be registered in their respective
 * module service providers using Route::middleware('api')->prefix('api')->group()
 * 
 * Example for modules:
 * Route::middleware('api')
 *     ->prefix('api')
 *     ->group(base_path('Modules/YourModule/Routes/api.php'));
 */

// Health check endpoints
Route::get('/health', fn() => response()->json(['ok' => true]));
Route::get('/status', fn() => response()->json(['status' => 'ok']));

/**
 * Module API Routes Hook
 * 
 * Modules can register their API routes by:
 * 1. Creating Routes/api.php in their module directory
 * 2. Registering them in their ServiceProvider using:
 *    Route::middleware('api')->prefix('api')->group($moduleApiRoutes);
 * 
 * This allows modules like E-commerce, Accounting, etc. to add their own
 * API endpoints without modifying this core file.
 */
