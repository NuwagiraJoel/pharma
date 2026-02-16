<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Customer;
use Illuminate\Http\Request;

class CustomerManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('sales');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        // Always order alphabetically by name (A-Z) for consistent sorting
        // This ensures results are sorted immediately as user types
        $query->orderBy('name', 'asc');

        $customers = $query->paginate(20);
        return view('pos::customers.index', compact('customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
        ]);

        $data = $request->all();
        
        // Set store_id if in store context
        if (session('current_store_id') && session('store_context') === 'store') {
            $data['store_id'] = session('current_store_id');
        }

        $customer = Customer::create($data);

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer added successfully');
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'is_active' => 'boolean',
        ]);

        $customer->update($request->all());

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer updated successfully');
    }

    public function destroy(Customer $customer)
    {
        // Check if customer has any sales
        $salesCount = $customer->sales()->count();
        
        if ($salesCount > 0) {
            return redirect()->route('admin.customers.index')
                ->with('error', "Cannot delete customer '{$customer->name}' because they have {$salesCount} sale(s) associated. Please remove or reassign the sales first.");
        }
        
        // Hard delete the customer
        $customer->delete();
        
        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer deleted successfully');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'customer_ids' => 'required|array',
            'customer_ids.*' => 'exists:customers,id',
        ]);

        $customerIds = $request->customer_ids;
        $deletedCount = 0;
        $skippedCount = 0;
        $skippedCustomers = [];

        foreach ($customerIds as $customerId) {
            $customer = Customer::find($customerId);
            
            if (!$customer) {
                continue;
            }

            // Check if customer has any sales
            $salesCount = $customer->sales()->count();
            
            if ($salesCount > 0) {
                $skippedCount++;
                $skippedCustomers[] = $customer->name;
                continue;
            }
            
            // Hard delete the customer
            $customer->delete();
            $deletedCount++;
        }

        $message = "Successfully deleted {$deletedCount} customer(s).";
        
        if ($skippedCount > 0) {
            $message .= " {$skippedCount} customer(s) were skipped because they have associated sales: " . implode(', ', $skippedCustomers);
            return redirect()->route('admin.customers.index')
                ->with('error', $message);
        }

        return redirect()->route('admin.customers.index')
            ->with('success', $message);
    }
}





