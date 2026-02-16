<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Prescription;
use App\Modules\Ecommerce\Models\Order;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    /**
     * Display prescriptions list
     */
    public function index(Request $request)
    {
        $query = Prescription::with(['order', 'reviewer'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        } else {
            // Default to pending
            $query->where('status', 'pending');
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('customer_name', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_email', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $request->search . '%');
            });
        }

        $prescriptions = $query->paginate(20);

        return view('ecommerce::admin.prescriptions.index', compact('prescriptions'));
    }

    /**
     * Show prescription details
     */
    public function show(Prescription $prescription)
    {
        $prescription->load(['order.items', 'reviewer']);
        
        return view('ecommerce::admin.prescriptions.show', compact('prescription'));
    }

    /**
     * Approve prescription
     */
    public function approve(Request $request, Prescription $prescription)
    {
        $request->validate([
            'admin_notes' => 'nullable|string',
        ]);

        $prescription->status = 'approved';
        $prescription->admin_notes = $request->admin_notes;
        $prescription->reviewed_by = auth()->id();
        $prescription->reviewed_at = now();
        $prescription->save();

        // If prescription is linked to an order, update order status
        if ($prescription->order_id) {
            $order = Order::find($prescription->order_id);
            if ($order && $order->order_status === 'pending') {
                $order->order_status = 'confirmed';
                $order->save();
            }
        }

        return redirect()
            ->route('admin.ecommerce.prescriptions.index')
            ->with('success', 'Prescription approved successfully.');
    }

    /**
     * Reject prescription
     */
    public function reject(Request $request, Prescription $prescription)
    {
        $request->validate([
            'admin_notes' => 'required|string',
        ]);

        $prescription->status = 'rejected';
        $prescription->admin_notes = $request->admin_notes;
        $prescription->reviewed_by = auth()->id();
        $prescription->reviewed_at = now();
        $prescription->save();

        // If prescription is linked to an order, cancel the order
        if ($prescription->order_id) {
            $order = Order::find($prescription->order_id);
            if ($order) {
                $order->order_status = 'cancelled';
                $order->notes = 'Order cancelled: Prescription rejected. ' . $request->admin_notes;
                $order->save();
            }
        }

        return redirect()
            ->route('admin.ecommerce.prescriptions.index')
            ->with('success', 'Prescription rejected.');
    }
}

