<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Customer;
use App\Modules\Pos\Models\CustomerPayment;
use App\Modules\Pos\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DueManagementController extends Controller
{
    public function index()
    {
        $customers = Customer::where('due_amount', '>', 0)
            ->with(['sales' => function ($q) {
                $q->where('status', 'completed')
                    ->whereRaw('grand_total > COALESCE((SELECT SUM(amount) FROM payments WHERE sale_id = sales.id), 0)');
            }])
            ->orderBy('due_amount', 'desc')
            ->paginate(20);

        return view('pos::customers.due', compact('customers'));
    }

    public function pay(Request $request, Customer $customer)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $customer->due_amount,
            'payment_method' => 'required|in:cash,card,mfs',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $paymentAmount = $request->amount;

            // Create payment record
            CustomerPayment::create([
                'customer_id' => $customer->id,
                'sale_id' => null,
                'amount' => $paymentAmount,
                'type' => 'due_payment',
                'payment_method' => $request->payment_method,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            // Update customer due amount
            $customer->decrement('due_amount', $paymentAmount);

            DB::commit();

            return redirect()->route('admin.customers.due.index')
                ->with('success', 'Payment recorded successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }

    public function adjust(Request $request, Customer $customer)
    {
        $request->validate([
            'amount' => 'required|numeric',
            'type' => 'required|in:increase,decrease',
            'notes' => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $adjustmentAmount = abs($request->amount);

            if ($request->type === 'increase') {
                $customer->increment('due_amount', $adjustmentAmount);
            } else {
                $adjustmentAmount = min($adjustmentAmount, $customer->due_amount);
                $customer->decrement('due_amount', $adjustmentAmount);
            }

            CustomerPayment::create([
                'customer_id' => $customer->id,
                'sale_id' => null,
                'amount' => $adjustmentAmount,
                'type' => 'due_adjustment',
                'payment_method' => 'adjustment',
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('admin.customers.due.index')
                ->with('success', 'Due amount adjusted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to adjust due amount: ' . $e->getMessage());
        }
    }
}


















