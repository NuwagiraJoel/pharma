<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use App\Models\Setting;
use App\Helpers\CurrencyHelper;
use Illuminate\Http\Request;

class SalesHistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'items.product'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Always order by invoice number (alphabetically/numerically) for consistent sorting
        // Invoice numbers are typically alphanumeric, so ASC order handles both A-Z and 0-9
        // This ensures results are sorted immediately as user types
        $query->orderBy('invoice_no', 'asc');

        $sales = $query->paginate(20);

        // Get currency symbol for display
        $currency = Setting::get('currency', 'USD');
        $currencySymbol = CurrencyHelper::getSymbol($currency);

        return view('pos::sales.index', compact('sales', 'currencySymbol'));
    }
}





