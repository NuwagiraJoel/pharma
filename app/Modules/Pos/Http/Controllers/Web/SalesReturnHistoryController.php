<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Sale;
use Illuminate\Http\Request;

class SalesReturnHistoryController extends Controller
{
    /**
     * Display a listing of all sales returns
     */
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'items.product'])
            ->whereIn('status', ['refunded', 'partially_refunded']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Date filter
        if ($request->filled('date_from')) {
            $query->whereDate('refunded_at', '>=', $request->date_from)
                ->orWhereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('refunded_at', '<=', $request->date_to)
                    ->orWhereDate('created_at', '<=', $request->date_to);
            });
        }

        $returns = $query->orderBy('refunded_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('pos::sales-return.history', compact('returns'));
    }
}

