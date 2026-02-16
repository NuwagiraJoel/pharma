<?php

namespace App\Modules\Ecommerce\Services;

use App\Modules\Ecommerce\Models\Order;
use App\Modules\Ecommerce\Models\PaymentSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    /**
     * Get supported currencies for a payment gateway
     */
    public static function getSupportedCurrencies($gateway)
    {
        $currencySupport = [
            'paystack' => ['NGN', 'GHS', 'ZAR', 'USD', 'KES'],
            // Other gateways support all currencies or have no restrictions
            'ssl_commerz' => null, // All currencies
            'razorpay' => null, // All currencies
            'stripe' => null, // All currencies (135+)
            'bkash' => null, // All currencies
            'paytm' => null, // All currencies
            'cod' => null, // All currencies
        ];

        return $currencySupport[$gateway] ?? null;
    }

    /**
     * Check if gateway supports a currency
     */
    public static function supportsCurrency($gateway, $currency)
    {
        $supportedCurrencies = self::getSupportedCurrencies($gateway);
        
        // null means all currencies are supported
        if ($supportedCurrencies === null) {
            return true;
        }

        return in_array(strtoupper($currency), $supportedCurrencies);
    }

    /**
     * Initiate SSL Commerz payment
     */
    public function initiateSSLCommerz(Order $order)
    {
        $gateway = PaymentSetting::getGateway('ssl_commerz');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('SSL Commerz is not enabled or configured.');
        }

        $storeId = $gateway->store_id;
        $storePassword = $gateway->store_password;
        $isTestMode = $gateway->is_test_mode;

        if (empty($storeId) || empty($storePassword)) {
            throw new \Exception('SSL Commerz credentials are not configured. Please add Store ID and Store Password in Payment Settings.');
        }

        // Determine API URL based on test mode
        $apiUrl = $isTestMode 
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

        // Prepare payment data
        $postData = [
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'total_amount' => number_format($order->total, 2, '.', ''),
            'currency' => \App\Models\Setting::get('currency', 'BDT'),
            'tran_id' => $order->order_number,
            'success_url' => route('payment.success', ['gateway' => 'ssl_commerz']),
            'fail_url' => route('payment.fail', ['gateway' => 'ssl_commerz']),
            'cancel_url' => route('payment.cancel', ['gateway' => 'ssl_commerz']),
            'ipn_url' => route('payment.ipn', ['gateway' => 'ssl_commerz']),
            'cus_name' => $order->customer_name,
            'cus_email' => $order->customer_email,
            'cus_add1' => $order->shipping_address,
            'cus_city' => $order->shipping_city,
            'cus_state' => $order->shipping_state ?? '',
            'cus_postcode' => $order->shipping_postal_code ?? '',
            'cus_country' => $order->shipping_country,
            'cus_phone' => $order->customer_phone,
            'shipping_method' => 'NO',
            'product_name' => 'Pharmacy Order',
            'product_category' => 'Pharmacy',
            'product_profile' => 'general',
        ];

        try {
            $response = Http::asForm()->post($apiUrl, $postData);
            
            if ($response->successful()) {
                $responseData = $response->json();
                
                if (isset($responseData['status']) && $responseData['status'] === 'SUCCESS') {
                    // Store session ID for verification
                    session(['ssl_commerz_session_id' => $responseData['sessionkey'] ?? null]);
                    session(['ssl_commerz_order_id' => $order->id]);
                    
                    return redirect($responseData['GatewayPageURL'] ?? $responseData['redirectGatewayURL']);
                } else {
                    throw new \Exception($responseData['failedreason'] ?? 'Payment initiation failed.');
                }
            } else {
                throw new \Exception('Failed to connect to payment gateway.');
            }
        } catch (\Exception $e) {
            Log::error('SSL Commerz Payment Error: ' . $e->getMessage());
            throw new \Exception('Payment gateway error: ' . $e->getMessage());
        }
    }

    /**
     * Verify SSL Commerz payment
     */
    public function verifySSLCommerz($request)
    {
        $gateway = PaymentSetting::getGateway('ssl_commerz');
        
        if (!$gateway) {
            return false;
        }

        $storeId = $gateway->store_id;
        $storePassword = $gateway->store_password;
        $tranId = $request->tran_id ?? $request->tran_id;
        $valId = $request->val_id ?? '';

        if (!$tranId || !$valId) {
            return false;
        }

        $apiUrl = $gateway->is_test_mode
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';

        try {
            $response = Http::get($apiUrl, [
                'val_id' => $valId,
                'store_id' => $storeId,
                'store_passwd' => $storePassword,
                'format' => 'json',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Verify transaction
                if (isset($data['status']) && $data['status'] === 'VALID' || $data['status'] === 'VALIDATED') {
                    // Verify amount matches
                    $order = Order::where('order_number', $tranId)->first();
                    if ($order && abs($order->total - (float)$data['amount']) < 0.01) {
                        return [
                            'success' => true,
                            'order' => $order,
                            'transaction_id' => $data['tran_id'] ?? $tranId,
                            'bank_tran_id' => $data['bank_tran_id'] ?? '',
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('SSL Commerz Verification Error: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Initiate Razorpay payment
     */
    public function initiateRazorpay(Order $order)
    {
        $gateway = PaymentSetting::getGateway('razorpay');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('Razorpay is not enabled or configured.');
        }

        if (empty($gateway->api_key)) {
            throw new \Exception('Razorpay API Key is not configured. Please add your Razorpay Key ID in Payment Settings.');
        }

        // Store order in session for callback
        session(['razorpay_order_id' => $order->id]);

        // Return view with Razorpay checkout
        return view('ecommerce::storefront.payment.razorpay', [
            'order' => $order,
            'key' => $gateway->api_key,
            'amount' => $order->total * 100, // Convert to paise
            'currency' => \App\Models\Setting::get('currency', 'INR'),
        ]);
    }

    /**
     * Initiate Paystack payment
     */
    public function initiatePaystack(Order $order)
    {
        $gateway = PaymentSetting::getGateway('paystack');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('Paystack is not enabled or configured.');
        }

        if (empty($gateway->api_key)) {
            throw new \Exception('Paystack API Key is not configured. Please add your Paystack Public Key in Payment Settings.');
        }

        // Trim whitespace from API key
        $apiKey = trim($gateway->api_key);
        
        // Validate Paystack API key format
        if (!preg_match('/^pk_(test|live)_[a-zA-Z0-9]+$/', $apiKey)) {
            throw new \Exception('Invalid Paystack API Key format. Paystack Public Key should start with "pk_test_" for test mode or "pk_live_" for live mode.');
        }

        // Get currency and validate for Paystack
        $currency = strtoupper(\App\Models\Setting::get('currency', 'NGN'));
        
        // Validate currency support
        if (!self::supportsCurrency('paystack', $currency)) {
            $supportedCurrencies = self::getSupportedCurrencies('paystack');
            throw new \Exception(
                "Paystack does not support currency: {$currency}. " .
                "Supported currencies: " . implode(', ', $supportedCurrencies) . ". " .
                "Please change your system currency or disable Paystack payment gateway."
            );
        }

        // Store order in session
        session(['paystack_order_id' => $order->id]);

        // Return view with Paystack checkout
        return view('ecommerce::storefront.payment.paystack', [
            'order' => $order,
            'publicKey' => $apiKey,
            'amount' => $order->total * 100, // Convert to kobo/smallest unit
            'currency' => $currency,
        ]);
    }

    /**
     * Initiate Stripe payment
     */
    public function initiateStripe(Order $order)
    {
        $gateway = PaymentSetting::getGateway('stripe');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('Stripe is not enabled or configured.');
        }

        if (empty($gateway->api_key)) {
            throw new \Exception('Stripe API Key is not configured. Please add your Stripe Publishable Key in Payment Settings.');
        }

        // Store order in session
        session(['stripe_order_id' => $order->id]);

        // Return view with Stripe checkout
        return view('ecommerce::storefront.payment.stripe', [
            'order' => $order,
            'publicKey' => $gateway->api_key,
            'amount' => $order->total * 100, // Convert to cents
            'currency' => strtolower(\App\Models\Setting::get('currency', 'USD')),
        ]);
    }

    /**
     * Initiate bKash payment
     */
    public function initiateBkash(Order $order)
    {
        $gateway = PaymentSetting::getGateway('bkash');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('bKash is not enabled or configured.');
        }

        $apiKey = $gateway->api_key;
        $apiSecret = $gateway->api_secret;
        $username = $gateway->merchant_id ?? '';
        $password = $gateway->store_password ?? '';
        $isTestMode = $gateway->is_test_mode;

        if (empty($apiKey) || empty($apiSecret) || empty($username) || empty($password)) {
            throw new \Exception('bKash credentials are not fully configured. Please add App Key, App Secret, Username, and Password in Payment Settings.');
        }

        // Determine API URL based on test mode
        $baseUrl = $isTestMode 
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';

        // Store order in session for callback
        session(['bkash_order_id' => $order->id]);

        // Return view with bKash checkout
        return view('ecommerce::storefront.payment.bkash', [
            'order' => $order,
            'apiKey' => $apiKey,
            'apiSecret' => $apiSecret,
            'username' => $username,
            'password' => $password,
            'baseUrl' => $baseUrl,
            'amount' => $order->total,
            'currency' => \App\Models\Setting::get('currency', 'BDT'),
        ]);
    }

    /**
     * Verify bKash payment
     */
    public function verifyBkash($request)
    {
        $gateway = PaymentSetting::getGateway('bkash');
        
        if (!$gateway) {
            return false;
        }

        $paymentId = $request->paymentID ?? '';
        
        if (!$paymentId) {
            return false;
        }

        // Verify payment with bKash API
        // This is a simplified version - full implementation would require token management
        $orderId = session('bkash_order_id');
        
        if ($orderId) {
            $order = Order::find($orderId);
            if ($order) {
                return [
                    'success' => true,
                    'order' => $order,
                    'transaction_id' => $paymentId,
                ];
            }
        }

        return false;
    }

    /**
     * Initiate Paytm payment
     */
    public function initiatePaytm(Order $order)
    {
        $gateway = PaymentSetting::getGateway('paytm');
        
        if (!$gateway || !$gateway->is_enabled) {
            throw new \Exception('Paytm is not enabled or configured.');
        }

        $merchantId = $gateway->merchant_id ?? $gateway->store_id;
        $merchantKey = $gateway->api_secret ?? $gateway->store_password;
        $isTestMode = $gateway->is_test_mode;

        if (empty($merchantId) || empty($merchantKey)) {
            throw new \Exception('Paytm credentials are not configured. Please add Merchant ID and Merchant Key in Payment Settings.');
        }

        // Determine API URL based on test mode
        $baseUrl = $isTestMode 
            ? 'https://securegw-stage.paytm.in'
            : 'https://securegw.paytm.in';

        // Store order in session for callback
        session(['paytm_order_id' => $order->id]);

        // Prepare payment parameters
        $params = [
            'MID' => $merchantId,
            'ORDER_ID' => $order->order_number,
            'CUST_ID' => $order->customer_email,
            'TXN_AMOUNT' => number_format($order->total, 2, '.', ''),
            'CHANNEL_ID' => 'WEB',
            'WEBSITE' => $isTestMode ? 'WEBSTAGING' : 'DEFAULT',
            'INDUSTRY_TYPE_ID' => 'Retail',
            'CALLBACK_URL' => route('payment.paytm.callback'),
        ];

        // Generate checksum
        $checksum = $this->generatePaytmChecksum($params, $merchantKey);

        // Return view with Paytm checkout
        return view('ecommerce::storefront.payment.paytm', [
            'order' => $order,
            'params' => $params,
            'checksum' => $checksum,
            'baseUrl' => $baseUrl,
            'currency' => \App\Models\Setting::get('currency', 'INR'),
        ]);
    }

    /**
     * Generate Paytm checksum
     * Note: Paytm uses a specific checksum algorithm. For production, use Paytm's official PHP SDK
     */
    private function generatePaytmChecksum($params, $merchantKey)
    {
        // Sort parameters
        ksort($params);
        
        // Create string for checksum
        $checksumString = '';
        foreach ($params as $key => $value) {
            $checksumString .= $key . '=' . $value . '&';
        }
        $checksumString = rtrim($checksumString, '&');
        $checksumString .= '&' . $merchantKey;
        
        // Generate checksum (SHA256)
        // Note: For production, use Paytm's official checksum generation library
        return hash('sha256', $checksumString);
    }

    /**
     * Verify Paytm payment
     */
    public function verifyPaytm($request)
    {
        $gateway = PaymentSetting::getGateway('paytm');
        
        if (!$gateway) {
            return false;
        }

        $merchantKey = $gateway->api_secret ?? $gateway->store_password;
        $orderId = $request->ORDERID ?? '';
        $txnId = $request->TXNID ?? '';
        $status = $request->STATUS ?? '';
        $amount = $request->TXNAMOUNT ?? 0;

        if (!$orderId || $status !== 'TXN_SUCCESS') {
            return false;
        }

        // Verify checksum
        $params = $request->except(['CHECKSUMHASH']);
        $checksum = $request->CHECKSUMHASH ?? '';
        
        ksort($params);
        $checksumString = '';
        foreach ($params as $key => $value) {
            $checksumString .= $key . '=' . $value . '&';
        }
        $checksumString = rtrim($checksumString, '&');
        $checksumString .= '&' . $merchantKey;
        $generatedChecksum = hash('sha256', $checksumString);

        if ($generatedChecksum !== $checksum) {
            return false;
        }

        // Find order
        $order = Order::where('order_number', $orderId)->first();
        
        if ($order && abs($order->total - (float)$amount) < 0.01) {
            return [
                'success' => true,
                'order' => $order,
                'transaction_id' => $txnId,
            ];
        }

        return false;
    }
}

