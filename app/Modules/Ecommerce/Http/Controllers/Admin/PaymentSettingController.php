<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\PaymentSetting;
use Illuminate\Http\Request;

class PaymentSettingController extends Controller
{
    /**
     * Display payment settings
     */
    public function index()
    {
        $gateways = PaymentSetting::orderBy('sort_order')->get();
        
        return view('ecommerce::admin.payment-settings.index', compact('gateways'));
    }

    /**
     * Update payment settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'gateways' => 'required|array',
            'gateways.*.gateway' => 'required|string',
            'gateways.*.is_enabled' => 'boolean',
            'gateways.*.display_name' => 'required|string',
            'gateways.*.api_key' => 'nullable|string',
            'gateways.*.api_secret' => 'nullable|string',
            'gateways.*.merchant_id' => 'nullable|string',
            'gateways.*.store_id' => 'nullable|string',
            'gateways.*.store_password' => 'nullable|string',
            'gateways.*.webhook_secret' => 'nullable|string',
            'gateways.*.is_test_mode' => 'boolean',
        ]);

        foreach ($request->gateways as $gatewayData) {
            $gateway = PaymentSetting::where('gateway', $gatewayData['gateway'])->first();
            
            if ($gateway) {
                // Trim whitespace from API credentials
                $apiKey = !empty($gatewayData['api_key']) ? trim($gatewayData['api_key']) : null;
                $apiSecret = !empty($gatewayData['api_secret']) ? trim($gatewayData['api_secret']) : null;
                $storeId = !empty($gatewayData['store_id']) ? trim($gatewayData['store_id']) : null;
                $storePassword = !empty($gatewayData['store_password']) ? trim($gatewayData['store_password']) : null;
                $merchantId = !empty($gatewayData['merchant_id']) ? trim($gatewayData['merchant_id']) : null;
                
                $gateway->update([
                    'is_enabled' => $gatewayData['is_enabled'] ?? false,
                    'display_name' => $gatewayData['display_name'],
                    'api_key' => $apiKey,
                    'api_secret' => $apiSecret,
                    'merchant_id' => $merchantId,
                    'store_id' => $storeId,
                    'store_password' => $storePassword,
                    'webhook_secret' => $gatewayData['webhook_secret'] ?? null,
                    'is_test_mode' => $gatewayData['is_test_mode'] ?? true,
                ]);
            }
        }

        return redirect()
            ->route('admin.ecommerce.payment-settings.index')
            ->with('success', 'Payment settings updated successfully.');
    }
}

