<?php

namespace App\Modules\Ecommerce\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\Banner;
use Illuminate\Http\Request;

class BannerApiController extends Controller
{
    /**
     * Track banner click
     */
    public function trackClick(Banner $banner)
    {
        $banner->incrementClick();
        
        return response()->json([
            'success' => true,
            'message' => 'Click tracked successfully.'
        ]);
    }
}

