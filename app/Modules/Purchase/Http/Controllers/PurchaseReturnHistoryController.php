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

namespace App\Modules\Purchase\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchase\Models\Purchase;
use Illuminate\Http\Request;

class PurchaseReturnHistoryController extends Controller
{
    /**
     * Display a listing of all purchase returns
     */
    public function index(Request $request)
    {
        $query = Purchase::with(['vendor', 'items.product', 'returnedBy'])
            ->whereNotNull('returned_at');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('vendor', function ($vendorQuery) use ($search) {
                        $vendorQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Date filter
        if ($request->filled('date_from')) {
            $query->whereDate('returned_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('returned_at', '<=', $request->date_to);
        }

        $returns = $query->orderBy('returned_at', 'desc')->paginate(20);

        return view('purchase::returns.history', compact('returns'));
    }
}

