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
use Modules\MultiStore\Models\Store;

class StoreSwitchController extends Controller
{
    /**
     * Switch the current store context.
     */
    public function switch(Request $request, Store $store): RedirectResponse
    {
        $user = $request->user();

        // Verify user has access to this store
        if (!$user->canAccessStore($store->id)) {
            return redirect()->back()->with('error', 'You do not have access to this store.');
        }

        // Set store context in session
        session(['current_store_id' => $store->id]);
        session(['store_context' => 'store']);
        session()->save();

        return redirect()->back()->with('success', "Switched to {$store->name}");
    }
}
