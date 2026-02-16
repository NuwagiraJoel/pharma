<?php

namespace App\Modules\Licensing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Licensing\Services\LicenseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LicenseController extends Controller
{
    protected LicenseManager $licenseManager;

    public function __construct(LicenseManager $licenseManager)
    {
        $this->licenseManager = $licenseManager;
    }

    /**
     * Display license management page
     */
    public function index()
    {
        $status = $this->licenseManager->getStatus();
        
        return view('licensing::index', [
            'status' => $status,
            'purchaseCode' => \App\Models\Setting::get('licensing.purchase_code')
                ?? config('licensing.purchase_code')
                ?? env('PURCHASE_CODE'),
        ]);
    }

    /**
     * Verify and activate license
     */
    public function verify(Request $request)
    {
        $request->validate([
            'purchase_code' => 'required|string|min:36|max:36',
        ]);

        $purchaseCode = $request->input('purchase_code');
        $verification = $this->licenseManager->verify($purchaseCode);

        if ($verification['valid']) {
            \App\Models\Setting::set('licensing.purchase_code', $purchaseCode, 'licensing', 'Envato purchase code');
            
            return redirect()
                ->route('admin.license.index')
                ->with('success', 'License verified and activated successfully!');
        }

        return redirect()
            ->route('admin.license.index')
            ->with('error', $verification['message'] ?? 'Invalid purchase code. Please verify and try again.');
    }

    /**
     * Get license status (API endpoint)
     */
    public function status()
    {
        return response()->json($this->licenseManager->getStatus());
    }
}
