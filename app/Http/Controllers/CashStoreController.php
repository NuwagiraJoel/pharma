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

use App\Models\CashStore;
use App\Models\CashStoreHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CashStoreController extends Controller
{
    /**
     * Get current balances
     */
    public function balances()
    {
        $cashStore = CashStore::getInstance();

        return response()->json([
            'store_cash' => $cashStore->store_cash,
            'bank_balance' => $cashStore->bank_balance,
            'mfs_balance' => $cashStore->mfs_balance,
            'total' => $cashStore->total_balance,
        ]);
    }

    /**
     * Show cash store management page
     */
    public function index()
    {
        $cashStore = CashStore::getInstance();
        $history = CashStoreHistory::with('creator')
            ->latest()
            ->paginate(50);

        return view('cash-store.index', compact('cashStore', 'history'));
    }

    /**
     * Top up a balance
     */
    public function topUp(Request $request)
    {
        $request->validate([
            'method' => 'required|in:store_cash,bank,mfs',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $cashStore = CashStore::getInstance();
            $cashStore->addBalance(
                $request->method,
                $request->amount,
                $request->notes ?? "Top up: {$request->method}",
                null,
                null,
                Auth::id()
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Balance topped up successfully',
                'balances' => [
                    'store_cash' => $cashStore->fresh()->store_cash,
                    'bank_balance' => $cashStore->fresh()->bank_balance,
                    'mfs_balance' => $cashStore->fresh()->mfs_balance,
                    'total' => $cashStore->fresh()->total_balance,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Transfer between methods
     */
    public function transfer(Request $request)
    {
        $request->validate([
            'from_method' => 'required|in:store_cash,bank,mfs',
            'to_method' => 'required|in:store_cash,bank,mfs|different:from_method',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $cashStore = CashStore::getInstance();
            $cashStore->transferBalance(
                $request->from_method,
                $request->to_method,
                $request->amount,
                $request->notes ?? "Transfer from {$request->from_method} to {$request->to_method}",
                Auth::id()
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transfer completed successfully',
                'balances' => [
                    'store_cash' => $cashStore->fresh()->store_cash,
                    'bank_balance' => $cashStore->fresh()->bank_balance,
                    'mfs_balance' => $cashStore->fresh()->mfs_balance,
                    'total' => $cashStore->fresh()->total_balance,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}










