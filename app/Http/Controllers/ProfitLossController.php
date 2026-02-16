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

namespace App\Http\Controllers;

use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Purchase\Models\Purchase;
use App\Models\Setting;
use App\Helpers\CurrencyHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfitLossController extends Controller
{
    /**
     * Calculate profit and loss for a date range
     */
    public function calculate($startDate = null, $endDate = null)
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::today();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::today();

        // Get all sales in date range (non-voided)
        $sales = Sale::whereNull('voided_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->with(['items.product', 'items.batch'])
            ->get();

        $totalRevenue = 0;
        $totalCost = 0;
        $totalDiscount = 0;
        $totalVat = 0;
        $totalTax = 0;

        // Optimize: Collect all batch IDs and load purchase_items in one query
        $batchIds = collect();
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                if ($item->batch && $item->batch->id) {
                    $batchIds->push($item->batch->id);
                }
            }
        }

        // Load all purchase_items for all batches in one query
        // Group by batch_id and get the most recent one for each batch
        $purchaseItemsMap = [];
        if ($batchIds->isNotEmpty()) {
            $purchaseItems = \App\Modules\Purchase\Models\PurchaseItem::whereIn('batch_id', $batchIds->unique())
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('batch_id')
                ->map(function ($items) {
                    // Get the most recent purchase_item for each batch
                    return $items->first();
                });

            // Create a lookup map: batch_id => purchase_price
            foreach ($purchaseItems as $batchId => $purchaseItem) {
                $purchaseItemsMap[$batchId] = $purchaseItem->purchase_price;
            }
        }

        foreach ($sales as $sale) {
            $totalRevenue += $sale->grand_total;
            $totalDiscount += $sale->discount_amount ?? 0;
            $totalVat += $sale->vat_amount ?? 0;
            $totalTax += $sale->tax_amount ?? 0;

            // Calculate cost for each sale item
            foreach ($sale->items as $item) {
                // Get purchase price: try to get from PurchaseItem that created the batch, otherwise use product purchase_price
                $purchasePrice = 0;

                if ($item->batch && isset($purchaseItemsMap[$item->batch->id])) {
                    $purchasePrice = $purchaseItemsMap[$item->batch->id];
                }

                // Fallback to product purchase_price
                if ($purchasePrice == 0) {
                    $purchasePrice = $item->product->purchase_price ?? 0;
                }

                $itemCost = $purchasePrice * $item->quantity;
                $totalCost += $itemCost;
            }
        }

        // Get purchase costs (inventory purchases) in date range
        $purchases = Purchase::whereDate('purchase_date', '>=', $startDate)
            ->whereDate('purchase_date', '<=', $endDate)
            ->get();

        $totalPurchaseCost = $purchases->sum('grand_total');

        // Calculate profit/loss
        // Revenue = Grand Total (includes VAT/Tax)
        // Cost = Purchase cost of sold items
        // Other Costs = Purchase costs (inventory) + Discounts
        $grossProfit = $totalRevenue - $totalCost;
        $otherCosts = $totalDiscount; // Discounts are costs
        $netProfit = $grossProfit - $otherCosts;

        return [
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_revenue' => $totalRevenue,
            'total_cost' => $totalCost,
            'total_discount' => $totalDiscount,
            'total_vat' => $totalVat,
            'total_tax' => $totalTax,
            'total_purchase_cost' => $totalPurchaseCost,
            'gross_profit' => $grossProfit,
            'other_costs' => $otherCosts,
            'net_profit' => $netProfit,
            'sales_count' => $sales->count(),
            'purchases_count' => $purchases->count(),
        ];
    }

    /**
     * Show profit and loss report
     */
    public function index(Request $request)
    {
        $period = $request->get('period', 'today');

        $startDate = null;
        $endDate = null;

        switch ($period) {
            case 'today':
                $startDate = Carbon::today();
                $endDate = Carbon::today();
                break;
            case 'yesterday':
                $startDate = Carbon::yesterday();
                $endDate = Carbon::yesterday();
                break;
            case 'week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                break;
            case 'month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case 'custom':
                $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
                $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
                break;
        }

        $data = $this->calculate($startDate, $endDate);

        // Get currency symbol for display
        $currency = Setting::get('currency', 'USD');
        $currencySymbol = CurrencyHelper::getSymbol($currency);

        return view('profit-loss.index', compact('data', 'period', 'startDate', 'endDate', 'currencySymbol'));
    }

    /**
     * Get profit/loss data for dashboard (API)
     */
    public function dashboardData(Request $request)
    {
        $period = $request->get('period', 'today');

        $startDate = null;
        $endDate = null;

        switch ($period) {
            case 'today':
                $startDate = Carbon::today();
                $endDate = Carbon::today();
                break;
            case 'yesterday':
                $startDate = Carbon::yesterday();
                $endDate = Carbon::yesterday();
                break;
            case 'week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                break;
            case 'month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
        }

        $data = $this->calculate($startDate, $endDate);

        return response()->json($data);
    }
}

