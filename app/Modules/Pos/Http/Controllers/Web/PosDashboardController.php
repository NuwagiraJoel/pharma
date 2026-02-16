<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\Customer;
use App\Modules\Purchase\Models\Vendor;
use App\Modules\Purchase\Models\Purchase;
use App\Support\MultiStoreHelper;

class PosDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user && $request->filled('store_id')) {
            $storeId = $request->store_id;
            if (Schema::hasTable('stores') && MultiStoreHelper::available()) {
                $store = \Modules\MultiStore\Models\Store::find($storeId);
                $canAccess = true;
                if (method_exists($user, 'canAccessStore')) {
                    $canAccess = $user->canAccessStore($storeId);
                }

                if ($store && $canAccess) {
                    session(['current_store_id' => $storeId]);
                    session(['store_context' => 'store']);
                    session()->save();
                }
            }
        }

        // Load products with their batches (for POS display)
        $products = Product::active()
            ->with(['batches' => function ($q) {
                $q->where('stock', '>', 0)
                    ->whereDate('expiry_date', '>=', now())
                    ->orderBy('expiry_date');
            }])
            ->get();

        // Get unique customers (avoid duplicates by name+phone)
        // For Main PMS: show customers with null store_id or current store_id
        // For Store context: show only customers for that store
        $customers = Customer::where('is_active', true)
            ->select('id', 'name', 'phone', 'email', 'address', 'store_id')
            ->orderBy('name', 'asc')
            ->get()
            ->unique(function ($customer) {
                // Group by name and phone to avoid duplicates (case-insensitive)
                $name = strtolower(trim($customer->name ?? ''));
                $phone = trim($customer->phone ?? '');
                return $name . '|' . $phone;
            })
            ->values()
            ->map(function ($customer) {
                // Return only needed fields
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'address' => $customer->address,
                ];
            });
        $vendors = Vendor::where('is_active', true)->latest()->get();

        // Prepare product data for JavaScript (avoiding Blade syntax issues)
        $productData = [];
        foreach ($products as $product) {
            $batches = $product->availableBatchesFefo()->get();
            if ($batches->count() > 0) {
                $productData[$product->id] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'batches' => $batches->map(function ($batch) {
                        return [
                            'id' => $batch->id,
                            'batch_no' => $batch->batch_no,
                            'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                            'stock' => (int) $batch->stock,
                            'expiryColor' => $batch->expiryColor(),
                        ];
                    })->toArray(),
                ];
            }
        }

        // Recent orders card removed for better performance
        $recentOrders = [];

        return view('pos::dashboard', compact('products', 'customers', 'vendors', 'productData', 'recentOrders'));
    }


    public function invoice(Sale $sale)
    {
        $sale->load(['items.product', 'payment']);

        return view('pos::invoice', compact('sale'));
    }
}
