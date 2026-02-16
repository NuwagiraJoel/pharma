<?php

namespace App\Modules\Ecommerce\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct()
    {
        $this->paymentService = new PaymentGatewayService();
    }

    /**
     * Handle successful payment (SSL Commerz)
     */
    public function success(Request $request, $gateway)
    {
        if ($gateway === 'ssl_commerz') {
            $verification = $this->paymentService->verifySSLCommerz($request);
            
            if ($verification && $verification['success']) {
                $order = $verification['order'];
                
                // Update order payment status
                DB::beginTransaction();
                try {
                    $order->payment_status = 'paid';
                    $order->save();
                    DB::commit();
                    
                    return redirect()->route('checkout.success', $order)
                        ->with('success', 'Payment successful! Your order has been confirmed.');
                } catch (\Exception $e) {
                    DB::rollBack();
                    return redirect()->route('checkout.index')
                        ->with('error', 'Payment verified but order update failed. Please contact support.');
                }
            }
        }

        // For other gateways or if verification fails
        $orderId = session('ssl_commerz_order_id') 
            ?? session('razorpay_order_id') 
            ?? session('paystack_order_id') 
            ?? session('stripe_order_id')
            ?? session('bkash_order_id')
            ?? session('paytm_order_id');
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                return redirect()->route('checkout.success', $order)
                    ->with('success', 'Payment successful! Your order has been confirmed.');
            }
        }

        return redirect()->route('checkout.index')
            ->with('error', 'Payment verification failed. Please contact support.');
    }

    /**
     * Handle failed payment
     */
    public function fail(Request $request, $gateway)
    {
        $orderId = session('ssl_commerz_order_id') 
            ?? session('razorpay_order_id') 
            ?? session('paystack_order_id') 
            ?? session('stripe_order_id')
            ?? session('bkash_order_id')
            ?? session('paytm_order_id');
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                // Update order status
                $order->payment_status = 'failed';
                $order->order_status = 'cancelled';
                $order->save();
            }
        }

        return redirect()->route('checkout.index')
            ->with('error', 'Payment failed. Please try again or choose a different payment method.');
    }

    /**
     * Handle cancelled payment
     */
    public function cancel(Request $request, $gateway)
    {
        $orderId = session('ssl_commerz_order_id') 
            ?? session('razorpay_order_id') 
            ?? session('paystack_order_id') 
            ?? session('stripe_order_id')
            ?? session('bkash_order_id')
            ?? session('paytm_order_id');
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                // Update order status
                $order->payment_status = 'cancelled';
                $order->order_status = 'cancelled';
                $order->save();
            }
        }

        return redirect()->route('checkout.index')
            ->with('info', 'Payment was cancelled. You can try again when ready.');
    }

    /**
     * Handle IPN (Instant Payment Notification) - SSL Commerz
     */
    public function ipn(Request $request, $gateway)
    {
        if ($gateway === 'ssl_commerz') {
            $verification = $this->paymentService->verifySSLCommerz($request);
            
            if ($verification && $verification['success']) {
                $order = $verification['order'];
                
                // Update order payment status
                $order->payment_status = 'paid';
                $order->save();
                
                return response('SUCCESS', 200);
            }
        }

        return response('FAILED', 400);
    }

    /**
     * Handle Razorpay callback
     */
    public function razorpayCallback(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $gateway = \App\Modules\Ecommerce\Models\PaymentSetting::getGateway('razorpay');
        
        if (!$gateway || empty($gateway->api_secret)) {
            return redirect()->route('checkout.index')
                ->with('error', 'Razorpay is not properly configured.');
        }

        // Verify signature first
        $generatedSignature = hash_hmac('sha256', $request->razorpay_order_id . '|' . $request->razorpay_payment_id, trim($gateway->api_secret));

        if ($generatedSignature !== $request->razorpay_signature) {
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verification failed. Invalid signature.');
        }

        // Try to find order by multiple methods
        $order = null;
        
        // Method 1: Try session (if still available)
        $orderId = session('razorpay_order_id');
        if ($orderId) {
            $order = Order::find($orderId);
        }
        
        // Method 2: Verify payment with Razorpay API to get order details
        // Note: Razorpay order_id in the request is Razorpay's order ID, not our order number
        // We need to check if we stored our order_number in Razorpay's notes/metadata
        // For now, we'll rely on session, but log if session is missing
        if (!$order) {
            \Log::error('Razorpay callback: Order not found in session', [
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Order session expired. Please contact support with payment ID: ' . $request->razorpay_payment_id);
        }

        // Check if already paid
        if ($order->payment_status === 'paid') {
            session()->forget('razorpay_order_id');
            return redirect()->route('checkout.success', $order)
                ->with('info', 'This payment has already been processed.');
        }

        DB::beginTransaction();
        try {
            $order->payment_status = 'paid';
            $order->save();
            DB::commit();
            
            session()->forget('razorpay_order_id');
            
            return redirect()->route('checkout.success', $order)
                ->with('success', 'Payment successful! Your order has been confirmed.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Razorpay callback: Order update failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verified but order update failed. Please contact support.');
        }
    }

    /**
     * Handle Paystack callback
     */
    public function paystackCallback(Request $request)
    {
        $reference = $request->reference;
        
        if (!$reference) {
            return redirect()->route('checkout.index')
                ->with('error', 'Invalid payment reference.');
        }

        $gateway = \App\Modules\Ecommerce\Models\PaymentSetting::getGateway('paystack');
        
        if (!$gateway || empty($gateway->api_secret)) {
            return redirect()->route('checkout.index')
                ->with('error', 'Paystack is not properly configured.');
        }

        // Validate and prepare API secret
        $apiSecret = trim($gateway->api_secret);
        if (!preg_match('/^sk_(test|live)_[a-zA-Z0-9]+$/', $apiSecret)) {
            \Log::error('Paystack callback: Invalid API secret format', [
                'order_number' => $reference,
                'api_secret_prefix' => substr($apiSecret, 0, 10) . '...',
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Paystack configuration error. Please contact support.');
        }
        
        // Verify payment with Paystack API
        $sslVerify = config('services.paystack.ssl_verify', env('APP_ENV') !== 'local');
        
        $response = \Illuminate\Support\Facades\Http::withOptions([
            'verify' => $sslVerify,
        ])->withHeaders([
            'Authorization' => 'Bearer ' . $apiSecret,
        ])->get('https://api.paystack.co/transaction/verify/' . $reference);

        if (!$response->successful()) {
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verification failed. Please contact support.');
        }

        $data = $response->json();
        
        if (!$data['status'] || $data['data']['status'] !== 'success') {
            return redirect()->route('checkout.index')
                ->with('error', 'Payment was not successful.');
        }

        // Try to find order by multiple methods
        $order = null;
        
        // Method 1: Try session (if still available)
        $orderId = session('paystack_order_id');
        if ($orderId) {
            $order = Order::find($orderId);
        }
        
        // Method 2: Extract order number from reference (format: ORD-YYYYMMDD-XXXXX-XXXXXXXXX)
        if (!$order && $reference) {
            // Reference format is: ORDER_NUMBER-RANDOM_NUMBER
            $parts = explode('-', $reference);
            if (count($parts) >= 3) {
                // Reconstruct order number (ORD-YYYYMMDD-XXXXX)
                $orderNumber = $parts[0] . '-' . $parts[1] . '-' . $parts[2];
                $order = Order::where('order_number', $orderNumber)->first();
            }
        }
        
        // Method 3: Get from Paystack metadata
        if (!$order && isset($data['data']['metadata']['custom_fields'])) {
            foreach ($data['data']['metadata']['custom_fields'] as $field) {
                if (isset($field['variable_name']) && $field['variable_name'] === 'order_number') {
                    $orderNumber = $field['value'] ?? null;
                    if ($orderNumber) {
                        $order = Order::where('order_number', $orderNumber)->first();
                        break;
                    }
                }
            }
        }
        
        // Method 4: Try metadata.order_number directly
        if (!$order && isset($data['data']['metadata']['order_number'])) {
            $order = Order::where('order_number', $data['data']['metadata']['order_number'])->first();
        }

        if (!$order) {
            \Log::error('Paystack callback: Order not found', [
                'reference' => $reference,
                'response_data' => $data['data'] ?? null,
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Order not found. Please contact support with reference: ' . $reference);
        }

        // Verify amount matches
        $paidAmount = $data['data']['amount'] / 100; // Convert from kobo/smallest unit
        if (abs($order->total - $paidAmount) > 0.01) {
            \Log::error('Paystack callback: Amount mismatch', [
                'order_total' => $order->total,
                'paid_amount' => $paidAmount,
                'reference' => $reference,
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Payment amount mismatch. Please contact support.');
        }

        // Check if already paid
        if ($order->payment_status === 'paid') {
            session()->forget('paystack_order_id');
            return redirect()->route('checkout.success', $order)
                ->with('info', 'This payment has already been processed.');
        }

        DB::beginTransaction();
        try {
            $order->payment_status = 'paid';
            $order->save();
            DB::commit();
            
            session()->forget('paystack_order_id');
            
            return redirect()->route('checkout.success', $order)
                ->with('success', 'Payment successful! Your order has been confirmed.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Paystack callback: Order update failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verified but order update failed. Please contact support.');
        }
    }

    /**
     * Handle Stripe webhook
     */
    public function stripeWebhook(Request $request)
    {
        // Stripe webhook handling (simplified - should use Stripe SDK)
        $payload = $request->all();
        
        if (isset($payload['type']) && $payload['type'] === 'payment_intent.succeeded') {
            $paymentIntent = $payload['data']['object'];
            $orderNumber = $paymentIntent['metadata']['order_number'] ?? null;
            
            if ($orderNumber) {
                $order = Order::where('order_number', $orderNumber)->first();
                if ($order) {
                    $order->payment_status = 'paid';
                    $order->save();
                }
            }
        }

        return response('OK', 200);
    }

    /**
     * Handle bKash callback
     */
    public function bkashCallback(Request $request)
    {
        $paymentId = $request->paymentID ?? '';
        $status = $request->status ?? '';
        $orderNumber = $request->orderID ?? '';
        
        // Try to find order by multiple methods
        $order = null;
        
        // Method 1: Try session (if still available)
        $orderId = session('bkash_order_id');
        if ($orderId) {
            $order = Order::find($orderId);
        }
        
        // Method 2: Try order number from callback URL
        if (!$order && $orderNumber) {
            $order = Order::where('order_number', $orderNumber)->first();
        }
        
        if (!$order) {
            \Log::error('bKash callback: Order not found', [
                'paymentID' => $paymentId,
                'orderID' => $orderNumber,
                'status' => $status,
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Order not found. Please contact support with payment ID: ' . $paymentId);
        }

        // Verify payment with bKash
        $verification = $this->paymentService->verifyBkash($request);
        
        if ($verification && $verification['success']) {
            // Check if already paid
            if ($order->payment_status === 'paid') {
                session()->forget('bkash_order_id');
                return redirect()->route('checkout.success', $order)
                    ->with('info', 'This payment has already been processed.');
            }

            DB::beginTransaction();
            try {
                $order->payment_status = 'paid';
                $order->save();
                DB::commit();
                
                session()->forget('bkash_order_id');
                
                return redirect()->route('checkout.success', $order)
                    ->with('success', 'Payment successful! Your order has been confirmed.');
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('bKash callback: Order update failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
                return redirect()->route('checkout.index')
                    ->with('error', 'Payment verified but order update failed. Please contact support.');
            }
        }

        return redirect()->route('checkout.index')
            ->with('error', 'Payment verification failed. Please contact support.');
    }

    /**
     * Handle Paytm callback
     */
    public function paytmCallback(Request $request)
    {
        // Paytm sends ORDERID which is our order_number
        $orderNumber = $request->ORDERID ?? '';
        
        if (!$orderNumber) {
            return redirect()->route('checkout.index')
                ->with('error', 'Invalid payment response. Please contact support.');
        }

        // Verify payment with Paytm (this method already finds order by order_number)
        $verification = $this->paymentService->verifyPaytm($request);
        
        if (!$verification || !$verification['success']) {
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verification failed. Please contact support.');
        }

        $order = $verification['order'];
        
        if (!$order) {
            \Log::error('Paytm callback: Order not found after verification', [
                'ORDERID' => $orderNumber,
                'request_data' => $request->all(),
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Order not found. Please contact support with order number: ' . $orderNumber);
        }

        // Check if already paid
        if ($order->payment_status === 'paid') {
            session()->forget('paytm_order_id');
            return redirect()->route('checkout.success', $order)
                ->with('info', 'This payment has already been processed.');
        }

        DB::beginTransaction();
        try {
            $order->payment_status = 'paid';
            $order->save();
            DB::commit();
            
            session()->forget('paytm_order_id');
            
            return redirect()->route('checkout.success', $order)
                ->with('success', 'Payment successful! Your order has been confirmed.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Paytm callback: Order update failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('checkout.index')
                ->with('error', 'Payment verified but order update failed. Please contact support.');
        }
    }
}

