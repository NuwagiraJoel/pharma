<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index()
    {
        // Get unique customers (avoid duplicates by name+phone)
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
        
        return response()->json($customers);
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

        // Check for existing customer by phone (if provided) or name+phone combination
        $existingCustomer = null;
        if (!empty($data['phone'])) {
            // First try to find by phone (most unique identifier)
            $existingCustomer = Customer::withoutGlobalScopes()
                ->where('phone', $data['phone'])
                ->first();
        }
        
        // If not found by phone, try name+phone combination
        if (!$existingCustomer && !empty($data['phone'])) {
            $existingCustomer = Customer::withoutGlobalScopes()
                ->where('name', $data['name'])
                ->where('phone', $data['phone'])
                ->first();
        }
        
        // If customer exists, return existing customer instead of creating duplicate
        if ($existingCustomer) {
            return response()->json([
                'success' => true,
                'customer' => $existingCustomer,
                'message' => 'Customer already exists',
                'existing' => true
            ]);
        }

        $customer = Customer::create($data);

        return response()->json([
            'success' => true,
            'customer' => $customer,
            'message' => 'Customer added successfully'
        ]);
    }
}















