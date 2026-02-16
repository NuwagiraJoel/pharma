<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Mail\OrderStatusUpdateMail;
use App\Modules\Ecommerce\Mail\OrderShippedMail;
use App\Modules\Ecommerce\Exports\OrderExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    /**
     * Display orders list
     */
    public function index(Request $request)
    {
        $query = Order::with(['items', 'user'])->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('order_status', $request->status);
        }

        // Filter by payment status
        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_name', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_email', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $request->search . '%');
            });
        }

        $orders = $query->paginate(20);

        return view('ecommerce::admin.orders.index', compact('orders'));
    }

    /**
     * Show order details
     */
    public function show(Order $order)
    {
        $order->load(['items.product', 'prescription', 'user']);
        
        return view('ecommerce::admin.orders.show', compact('order'));
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'order_status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled',
            'payment_status' => 'nullable|in:pending,paid,failed,refunded,cancelled',
            'notes' => 'nullable|string',
            'tracking_number' => 'nullable|string|max:255',
        ]);

        $oldStatus = $order->order_status;
        $oldPaymentStatus = $order->payment_status;
        
        $order->order_status = $request->order_status;
        
        // Update payment status if provided
        if ($request->has('payment_status') && $request->payment_status) {
            $order->payment_status = $request->payment_status;
            
            // Log manual payment status update
            if ($oldPaymentStatus !== $request->payment_status) {
                \Log::info('Manual payment status update', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'old_payment_status' => $oldPaymentStatus,
                    'new_payment_status' => $request->payment_status,
                    'updated_by' => auth()->id(),
                    'updated_by_name' => auth()->user()->name ?? 'System',
                ]);
            }
        }
        
        if ($request->has('tracking_number')) {
            $order->tracking_number = $request->tracking_number;
        }
        
        if ($request->notes) {
            $order->notes = $request->notes;
        }
        
        $order->save();

        // Send email notifications
        try {
            // Send status update email if status changed
            if ($oldStatus !== $request->order_status) {
                Mail::to($order->customer_email)->send(new OrderStatusUpdateMail($order, $oldStatus));
            }

            // Send shipped email if order is shipped
            if ($request->order_status === 'shipped') {
                Mail::to($order->customer_email)->send(new OrderShippedMail($order, $request->tracking_number));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the update
            \Log::error('Failed to send order status email: ' . $e->getMessage());
        }

        $message = 'Order status updated successfully.';
        if ($request->has('payment_status') && $oldPaymentStatus !== $request->payment_status) {
            $message .= ' Payment status updated to ' . ucfirst($request->payment_status) . '.';
        }

        return redirect()
            ->route('admin.ecommerce.orders.show', $order)
            ->with('success', $message);
    }

    /**
     * Verify payment with Paystack
     */
    public function verifyPayment(Request $request, Order $order)
    {
        if ($order->payment_method !== 'paystack') {
            return back()->with('error', 'Payment verification is only available for Paystack orders.');
        }

        if ($order->payment_status === 'paid') {
            return back()->with('info', 'Payment is already verified as paid.');
        }

        $gateway = \App\Modules\Ecommerce\Models\PaymentSetting::getGateway('paystack');
        
        if (!$gateway || empty($gateway->api_secret)) {
            return back()->with('error', 'Paystack is not properly configured. Please add your API Secret Key in Payment Settings.');
        }

        // Validate API secret format
        $apiSecret = trim($gateway->api_secret);
        if (!preg_match('/^sk_(test|live)_[a-zA-Z0-9]+$/', $apiSecret)) {
            return back()->with('error', 'Invalid Paystack API Secret Key format. The key must start with "sk_test_" for test mode or "sk_live_" for live mode. Please check your Payment Settings.');
        }

        // Check if test mode matches API key format
        $isTestKey = strpos($apiSecret, 'sk_test_') === 0;
        $isLiveKey = strpos($apiSecret, 'sk_live_') === 0;
        
        if ($gateway->is_test_mode && $isLiveKey) {
            return back()->with('error', 'Mismatch: You have selected Test Mode but are using a Live API Secret Key (sk_live_). Please either switch to Test Mode key (sk_test_...) or disable Test Mode in Payment Settings.');
        }
        
        if (!$gateway->is_test_mode && $isTestKey) {
            return back()->with('error', 'Mismatch: You have disabled Test Mode but are using a Test API Secret Key (sk_test_). Please either switch to Live Mode key (sk_live_...) or enable Test Mode in Payment Settings.');
        }

        try {
            // Query Paystack API for all recent successful transactions
            // Note: Querying by customer email requires customer to be created in Paystack first
            // So we'll query all transactions and filter by order number
            $sslVerify = config('services.paystack.ssl_verify', env('APP_ENV') !== 'local');
            
            $response = \Illuminate\Support\Facades\Http::withOptions([
                'verify' => $sslVerify,
            ])->withHeaders([
                'Authorization' => 'Bearer ' . $apiSecret,
            ])->get('https://api.paystack.co/transaction', [
                'status' => 'success',
                'perPage' => 100, // Get recent transactions
            ]);

            if (!$response->successful()) {
                $errorData = $response->json();
                $errorMessage = $errorData['message'] ?? 'Unknown error';
                $statusCode = $response->status();
                
                \Log::error('Paystack API connection failed', [
                    'status_code' => $statusCode,
                    'error_message' => $errorMessage,
                    'order_id' => $order->id,
                    'api_secret_prefix' => substr($apiSecret, 0, 10) . '...',
                    'is_test_mode' => $gateway->is_test_mode,
                    'key_type_detected' => $isTestKey ? 'test' : ($isLiveKey ? 'live' : 'unknown'),
                ]);
                
                if ($statusCode === 401) {
                    $detailedError = 'Paystack API authentication failed. ';
                    $detailedError .= 'Please verify: ';
                    $detailedError .= '1) Your API Secret Key is correct (starts with ' . ($gateway->is_test_mode ? 'sk_test_' : 'sk_live_') . '), ';
                    $detailedError .= '2) The key matches your Test Mode setting (' . ($gateway->is_test_mode ? 'Test Mode ON' : 'Test Mode OFF') . '), ';
                    $detailedError .= '3) The key has no extra spaces or characters. ';
                    $detailedError .= 'You can update it in Payment Settings.';
                    return back()->with('error', $detailedError);
                } elseif ($statusCode === 403) {
                    return back()->with('error', 'Paystack API access forbidden. Please check your API key permissions in your Paystack dashboard.');
                } else {
                    return back()->with('error', 'Failed to connect to Paystack API (Status: ' . $statusCode . '). Error: ' . $errorMessage);
                }
            }

            $data = $response->json();
            
            // Check if API returned an error
            if (isset($data['status']) && !$data['status']) {
                $errorMessage = $data['message'] ?? 'Unknown error from Paystack API';
                \Log::error('Paystack API returned error', [
                    'error_message' => $errorMessage,
                    'order_id' => $order->id,
                    'response' => $data,
                ]);
                return back()->with('error', 'Paystack API error: ' . $errorMessage);
            }
            
            $transactions = $data['data'] ?? [];

            // Find transaction matching this order
            $matchingTransaction = null;
            foreach ($transactions as $transaction) {
                // Check metadata for order number
                $metadata = $transaction['metadata'] ?? [];
                $orderNumber = null;
                
                if (isset($metadata['custom_fields'])) {
                    foreach ($metadata['custom_fields'] as $field) {
                        if (isset($field['variable_name']) && $field['variable_name'] === 'order_number') {
                            $orderNumber = $field['value'] ?? null;
                            break;
                        }
                    }
                }
                
                if (!$orderNumber && isset($metadata['order_number'])) {
                    $orderNumber = $metadata['order_number'];
                }
                
                // Also check reference format (ORD-YYYYMMDD-XXXXX-XXXXXXXXX)
                if (!$orderNumber && isset($transaction['reference'])) {
                    $parts = explode('-', $transaction['reference']);
                    if (count($parts) >= 3) {
                        $orderNumber = $parts[0] . '-' . $parts[1] . '-' . $parts[2];
                    }
                }

                if ($orderNumber === $order->order_number) {
                    // Verify amount matches
                    $paidAmount = $transaction['amount'] / 100; // Convert from kobo/smallest unit
                    if (abs($order->total - $paidAmount) < 0.01) {
                        $matchingTransaction = $transaction;
                        break;
                    }
                }
            }

            // Search Paystack transactions
            \Log::info('Paystack verification search', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_transactions_found' => count($transactions),
                'customer_email' => $order->customer_email,
            ]);

            if (!$matchingTransaction) {
                \Log::warning('Paystack payment verification: No matching transaction found', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_email' => $order->customer_email,
                    'order_total' => $order->total,
                    'transactions_searched' => count($transactions),
                    'sample_references' => array_slice(array_column($transactions, 'reference'), 0, 5),
                ]);
                
                $helpText = '';
                if (count($transactions) === 0) {
                    $helpText = ' No transactions found in Paystack. This might be because: 1) You\'re using test credentials and no test payments have been made, 2) The API key doesn\'t have access to transactions, or 3) All transactions are older than the search limit.';
                } else {
                    $helpText = ' Searched ' . count($transactions) . ' transactions but none matched this order. The payment may not have been completed, or the order number in the transaction metadata doesn\'t match.';
                }
                
                return back()->with('error', 'No successful payment found for this order in Paystack.' . $helpText . ' You can manually update the payment status using the dropdown below if you\'ve confirmed the payment was successful.');
            }

            // Update payment status
            DB::beginTransaction();
            try {
                $oldPaymentStatus = $order->payment_status;
                $order->payment_status = 'paid';
                $order->save();
                DB::commit();

                \Log::info('Paystack payment verified automatically', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'old_payment_status' => $oldPaymentStatus,
                    'new_payment_status' => 'paid',
                    'paystack_reference' => $matchingTransaction['reference'] ?? null,
                    'verified_by' => auth()->id(),
                    'verified_by_name' => auth()->user()->name ?? 'System',
                ]);

                return back()->with('success', 'Payment verified successfully! Payment status updated to Paid. Reference: ' . ($matchingTransaction['reference'] ?? 'N/A'));
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Payment verification update failed: ' . $e->getMessage(), [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
                return back()->with('error', 'Payment verified but update failed. Please try again or update manually.');
            }
        } catch (\Exception $e) {
            \Log::error('Payment verification error: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', 'Error verifying payment: ' . $e->getMessage());
        }
    }

    /**
     * Export orders to Excel/CSV
     */
    public function export(Request $request)
    {
        $query = Order::with(['items', 'user'])->orderBy('created_at', 'desc');

        // Apply same filters as index
        if ($request->has('status') && $request->status) {
            $query->where('order_status', $request->status);
        }

        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_name', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_email', 'like', '%' . $request->search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $request->search . '%');
            });
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->get();

        $format = $request->get('format', 'excel');
        $filename = 'Orders-Export-' . now()->format('Y-m-d-His');

        if ($format === 'csv') {
            return Excel::download(new OrderExport($orders), $filename . '.csv', \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new OrderExport($orders), $filename . '.xlsx');
    }
}

