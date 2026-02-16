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
use Illuminate\View\View;
use Modules\MultiStore\Models\Store;
use Illuminate\Support\Facades\DB;

class StoreController extends Controller
{
    /**
     * Display a listing of stores.
     */
    public function index(): View
    {
        $stores = Store::with('users')->latest()->paginate(15);
        return view('multistore::stores.index', compact('stores'));
    }

    /**
     * Show the form for creating a new store.
     */
    public function create(): View
    {
        return view('multistore::stores.create');
    }

    /**
     * Store a newly created store.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:stores,code'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        // If this is set as default, unset other defaults
        if ($request->boolean('is_default')) {
            Store::where('is_default', true)->update(['is_default' => false]);
        }

        Store::create($validated);

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store created successfully.');
    }

    /**
     * Display the specified store.
     */
    public function show(Store $store): View
    {
        $store->load('users');
        return view('multistore::stores.show', compact('store'));
    }

    /**
     * Show the form for editing the specified store.
     */
    public function edit(Store $store): View
    {
        return view('multistore::stores.edit', compact('store'));
    }

    /**
     * Update the specified store.
     */
    public function update(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:stores,code,' . $store->id],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);

        // If this is set as default, unset other defaults
        if ($request->boolean('is_default')) {
            Store::where('id', '!=', $store->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        $store->update($validated);

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store updated successfully.');
    }

    /**
     * Remove the specified store.
     */
    public function destroy(Store $store): RedirectResponse
    {
        // Prevent deletion of default store
        if ($store->is_default) {
            return redirect()->route('admin.stores.index')
                ->with('error', 'Cannot delete the default store.');
        }

        $store->delete();

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store deleted successfully.');
    }

    /**
     * Set the specified store as default.
     */
    public function setDefault(Store $store): RedirectResponse
    {
        DB::transaction(function () use ($store) {
            Store::where('is_default', true)->update(['is_default' => false]);
            $store->update(['is_default' => true]);
        });

        return redirect()->back()->with('success', 'Default store updated.');
    }

    /**
     * Toggle the active status of the store.
     */
    public function toggleStatus(Store $store): RedirectResponse
    {
        $store->update(['is_active' => !$store->is_active]);

        $status = $store->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "Store {$status} successfully.");
    }

    /**
     * Display stock transfer index.
     */
    public function transferIndex(): View
    {
        $transfers = \Modules\MultiStore\Models\StockTransfer::with(['fromStore', 'toStore', 'requester'])
            ->latest()
            ->paginate(15);
        
        return view('multistore::transfers.index', compact('transfers'));
    }

    /**
     * Handle stock transfer request.
     */
    public function transferStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_store_id' => ['required', 'exists:stores,id'],
            'to_store_id' => ['required', 'exists:stores,id', 'different:from_store_id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $transfer = \Modules\MultiStore\Models\StockTransfer::create([
            'from_store_id' => $validated['from_store_id'],
            'to_store_id' => $validated['to_store_id'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'requested_by' => auth()->id(),
        ]);

        foreach ($validated['items'] as $item) {
            $transfer->items()->create([
                'product_id' => $item['product_id'],
                'quantity_requested' => $item['quantity'],
                'quantity' => $item['quantity'], // For backward compatibility
            ]);
        }

        return redirect()->route('admin.stores.transfer.index')
            ->with('success', 'Stock transfer request created successfully.');
    }
}

