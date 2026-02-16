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

namespace App\Modules\ProductManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\ProductBatch;
use App\Models\Setting;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ExpiringAlertController extends Controller
{
    /**
     * Display expiring and expired products
     */
    public function index(Request $request)
    {
        $today = Carbon::now();
        $warningDays = (int) Setting::where('key', 'expiry_warning_days')->value('value') ?? 90;

        $query = ProductBatch::with(['product.category', 'product.vendor'])
            ->where('stock', '>', 0);

        // Filter by status
        $status = $request->get('status', 'all');
        
        if ($status === 'expired') {
            $query->whereDate('expiry_date', '<', $today);
        } elseif ($status === 'expiring_soon') {
            $query->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays));
        } elseif ($status === 'all') {
            // Show both expired and expiring soon
            $query->where(function ($q) use ($today, $warningDays) {
                $q->whereDate('expiry_date', '<', $today)
                    ->orWhereBetween('expiry_date', [
                        $today,
                        $today->copy()->addDays($warningDays)
                    ]);
            });
        }

        // Sort by expiry date (earliest first)
        $query->orderBy('expiry_date', 'asc');

        $batches = $query->paginate(50);

        // Summary counts
        $summary = [
            'expired' => ProductBatch::whereDate('expiry_date', '<', $today)
                ->where('stock', '>', 0)
                ->count(),
            'expiring_soon' => ProductBatch::whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays))
                ->where('stock', '>', 0)
                ->count(),
            'total_value' => $batches->getCollection()->sum(function ($batch) {
                return $batch->stock * ($batch->product->purchase_price ?? 0);
            }),
        ];

        return view('product-management::expiring-alert.index', compact('batches', 'summary', 'warningDays', 'status'));
    }
}

