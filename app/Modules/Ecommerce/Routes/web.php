<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Ecommerce\Http\Controllers\Admin\DashboardController;
use App\Modules\Ecommerce\Http\Controllers\Admin\ProductController;
use App\Modules\Ecommerce\Http\Controllers\Admin\OrderController;
use App\Modules\Ecommerce\Http\Controllers\Admin\PrescriptionController;
use App\Modules\Ecommerce\Http\Controllers\Admin\PaymentSettingController;
use App\Modules\Ecommerce\Http\Controllers\Admin\ShippingController;
use App\Modules\Ecommerce\Http\Controllers\Admin\BannerController;
use App\Modules\Ecommerce\Http\Controllers\Admin\CouponController;
use App\Modules\Ecommerce\Http\Controllers\Storefront\StorefrontController;
use App\Modules\Ecommerce\Http\Controllers\Storefront\CartController;
use App\Modules\Ecommerce\Http\Controllers\Storefront\CheckoutController;
use App\Modules\Ecommerce\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Modules\Ecommerce\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Modules\Ecommerce\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Modules\Ecommerce\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Modules\Ecommerce\Http\Controllers\Customer\InvoiceController as CustomerInvoiceController;
use App\Modules\Ecommerce\Http\Controllers\Admin\InvoiceController;

// Admin Routes - Main Store Only
// CRITICAL: Protected by 'installed' middleware - blocks access until installation completes
Route::middleware(['web', 'auth', 'installed'])
    ->prefix('admin/ecommerce')
    ->name('admin.ecommerce.')
    ->group(function () {
        
        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard')
            ->middleware('permission:ecommerce.view');

        // Products Management
        Route::prefix('products')
            ->name('products.')
            ->group(function () {
                Route::get('/', [ProductController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.products.manage');
                
                Route::get('{product}/edit', [ProductController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:ecommerce.products.manage');
                
                Route::put('{product}', [ProductController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.products.manage');
            });

        // Orders Management
        Route::prefix('orders')
            ->name('orders.')
            ->group(function () {
                Route::get('/', [OrderController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('export', [OrderController::class, 'export'])
                    ->name('export')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('{order}', [OrderController::class, 'show'])
                    ->name('show')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::post('{order}/update-status', [OrderController::class, 'updateStatus'])
                    ->name('update-status')
                    ->middleware('permission:ecommerce.orders.manage');
                
                Route::post('{order}/verify-payment', [OrderController::class, 'verifyPayment'])
                    ->name('verify-payment')
                    ->middleware('permission:ecommerce.orders.manage');
                
                // Invoice routes
                Route::get('{order}/invoice', [InvoiceController::class, 'show'])
                    ->name('invoice.show')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('{order}/invoice/pdf', [InvoiceController::class, 'pdf'])
                    ->name('invoice.pdf')
                    ->middleware('permission:ecommerce.orders.view');
            });

        // Reports
        Route::prefix('reports')
            ->name('reports.')
            ->group(function () {
                Route::get('/', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('sales', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'sales'])
                    ->name('sales')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('sales/export', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'salesExport'])
                    ->name('sales.export')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('products', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'products'])
                    ->name('products')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('customers', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'customers'])
                    ->name('customers')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('payments', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'payments'])
                    ->name('payments')
                    ->middleware('permission:ecommerce.orders.view');
                
                Route::get('coupons', [\App\Modules\Ecommerce\Http\Controllers\Admin\ReportController::class, 'coupons'])
                    ->name('coupons')
                    ->middleware('permission:ecommerce.orders.view');
            });

        // Prescriptions
        Route::prefix('prescriptions')
            ->name('prescriptions.')
            ->group(function () {
                Route::get('/', [PrescriptionController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.prescriptions.view');
                
                Route::get('{prescription}', [PrescriptionController::class, 'show'])
                    ->name('show')
                    ->middleware('permission:ecommerce.prescriptions.view');
                
                Route::post('{prescription}/approve', [PrescriptionController::class, 'approve'])
                    ->name('approve')
                    ->middleware('permission:ecommerce.orders.manage');
                
                Route::post('{prescription}/reject', [PrescriptionController::class, 'reject'])
                    ->name('reject')
                    ->middleware('permission:ecommerce.orders.manage');
            });

        // Payment Settings
        Route::prefix('payment-settings')
            ->name('payment-settings.')
            ->group(function () {
                Route::get('/', [PaymentSettingController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::put('/', [PaymentSettingController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.settings.manage');
            });

        // Shipping Rules
        Route::prefix('shipping')
            ->name('shipping.')
            ->group(function () {
                Route::get('/', [ShippingController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::post('/', [ShippingController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::put('{rule}', [ShippingController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::delete('{rule}', [ShippingController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:ecommerce.settings.manage');
            });

        // eCommerce Settings
        Route::prefix('settings')
            ->name('settings.')
            ->group(function () {
                Route::get('/', [\App\Modules\Ecommerce\Http\Controllers\Admin\SettingsController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::put('/', [\App\Modules\Ecommerce\Http\Controllers\Admin\SettingsController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.settings.manage');
            });

        // Banner Management
        Route::prefix('banners')
            ->name('banners.')
            ->group(function () {
                Route::get('/', [BannerController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::get('create', [BannerController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::post('/', [BannerController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::get('{banner}/edit', [BannerController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::put('{banner}', [BannerController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::delete('{banner}', [BannerController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:ecommerce.settings.manage');
            });

        // Coupon Management
        Route::prefix('coupons')
            ->name('coupons.')
            ->group(function () {
                Route::get('/', [CouponController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::get('create', [CouponController::class, 'create'])
                    ->name('create')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::post('/', [CouponController::class, 'store'])
                    ->name('store')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::get('{coupon}', [CouponController::class, 'show'])
                    ->name('show')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::get('{coupon}/edit', [CouponController::class, 'edit'])
                    ->name('edit')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::put('{coupon}', [CouponController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:ecommerce.settings.manage');
                
                Route::delete('{coupon}', [CouponController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('permission:ecommerce.settings.manage');
            });
    });

// Storefront Routes (Public) - Root Domain
// CRITICAL: Protected by 'installed' middleware - blocks access until installation completes
// NOTE: Root route (/) is handled by main routes/web.php with module enable check
Route::middleware(['web', 'installed'])
    ->group(function () {
        
        // Storefront Pages - Root level
        Route::get('/product/{product}', [StorefrontController::class, 'product'])
            ->name('product.show');
        
        Route::get('/category/{category}', [StorefrontController::class, 'category'])
            ->name('category.show');
        
        // Return Policy Page
        Route::get('/return-policy', [StorefrontController::class, 'returnPolicy'])
            ->name('return-policy');
        
        // About Us Page
        Route::get('/about-us', [StorefrontController::class, 'aboutUs'])
            ->name('about-us');
        
        // Shipping & Delivery Page
        Route::get('/shipping-delivery', [StorefrontController::class, 'shippingDelivery'])
            ->name('shipping-delivery');
        
        // FAQ Page
        Route::get('/faq', [StorefrontController::class, 'faq'])
            ->name('faq');
        
        // Privacy Policy Page
        Route::get('/privacy-policy', [StorefrontController::class, 'privacyPolicy'])
            ->name('privacy-policy');
        
        // Terms of Service Page
        Route::get('/terms-of-service', [StorefrontController::class, 'termsOfService'])
            ->name('terms-of-service');
        
        // Licensing Info Page
        Route::get('/licensing-info', [StorefrontController::class, 'licensingInfo'])
            ->name('licensing-info');

        // Cart - Root level
        Route::prefix('cart')
            ->name('cart.')
            ->group(function () {
                Route::get('/', [CartController::class, 'index'])
                    ->name('index');
                
                Route::post('add', [CartController::class, 'add'])
                    ->name('add');
                
                Route::put('update', [CartController::class, 'update'])
                    ->name('update');
                
                Route::match(['post', 'delete'], 'remove/{item}', [CartController::class, 'remove'])
                    ->name('remove');
                
                Route::post('clear', [CartController::class, 'clear'])
                    ->name('clear');
            });

        // Checkout - Root level
        Route::prefix('checkout')
            ->name('checkout.')
            ->group(function () {
                Route::get('/', [CheckoutController::class, 'index'])
                    ->name('index');
                
                Route::post('/', [CheckoutController::class, 'store'])
                    ->name('store');
                
                Route::post('apply-coupon', [CheckoutController::class, 'applyCoupon'])
                    ->name('apply-coupon');
                
                Route::post('remove-coupon', [CheckoutController::class, 'removeCoupon'])
                    ->name('remove-coupon');
                
                Route::post('prescription-upload', [CheckoutController::class, 'uploadPrescription'])
                    ->name('prescription.upload');
                
                Route::get('success/{order}', [CheckoutController::class, 'success'])
                    ->name('success');
            });

        // Payment Gateway Callbacks
        Route::prefix('payment')
            ->name('payment.')
            ->group(function () {
                // SSL Commerz
                Route::get('success/{gateway}', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'success'])
                    ->name('success');
                Route::get('fail/{gateway}', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'fail'])
                    ->name('fail');
                Route::get('cancel/{gateway}', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'cancel'])
                    ->name('cancel');
                Route::post('ipn/{gateway}', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'ipn'])
                    ->name('ipn');
                
                // Razorpay
                Route::post('razorpay/callback', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'razorpayCallback'])
                    ->name('razorpay.callback');
                
                // Paystack
                Route::get('paystack/callback', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'paystackCallback'])
                    ->name('paystack.callback');
                
                // Stripe
                Route::post('stripe/webhook', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'stripeWebhook'])
                    ->name('stripe.webhook');
                
                // bKash
                Route::get('bkash/callback', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'bkashCallback'])
                    ->name('bkash.callback');
                
                // Paytm
                Route::match(['get', 'post'], 'paytm/callback', [\App\Modules\Ecommerce\Http\Controllers\Storefront\PaymentController::class, 'paytmCallback'])
                    ->name('paytm.callback');
            });
    });

// Customer Routes - Authentication & Account Management
// CRITICAL: Protected by 'installed' middleware - blocks access until installation completes
Route::middleware(['web', 'installed'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        
        // Authentication (Public)
        Route::middleware('guest')
            ->group(function () {
                Route::get('login', [CustomerAuthController::class, 'showLoginForm'])
                    ->name('login');
                
                Route::post('login', [CustomerAuthController::class, 'login'])
                    ->name('login.post');
                
                Route::get('register', [CustomerAuthController::class, 'showRegisterForm'])
                    ->name('register');
                
                Route::post('register', [CustomerAuthController::class, 'register'])
                    ->name('register.post');
                
                // Email Verification
                Route::get('email/verify', [CustomerAuthController::class, 'showVerificationNotice'])
                    ->name('verification.notice');
                
                Route::get('email/verify/{id}/{hash}', [CustomerAuthController::class, 'verifyEmail'])
                    ->middleware(['signed', 'throttle:6,1'])
                    ->name('verification.verify');
                
                Route::post('email/verification-notification', [CustomerAuthController::class, 'resendVerificationEmail'])
                    ->middleware('throttle:6,1')
                    ->name('verification.send');
                
                // Social Login
                Route::get('auth/{provider}', [\App\Modules\Ecommerce\Http\Controllers\Customer\SocialAuthController::class, 'redirectToProvider'])
                    ->name('auth.social');
                
                Route::get('auth/{provider}/callback', [\App\Modules\Ecommerce\Http\Controllers\Customer\SocialAuthController::class, 'handleProviderCallback'])
                    ->name('auth.social.callback');
            });
        
        // Logout (Authenticated)
        Route::post('logout', [CustomerAuthController::class, 'logout'])
            ->name('logout')
            ->middleware('auth');
        
        // Protected Customer Routes (require authentication and email verification)
        Route::middleware(['auth', 'verified'])
            ->group(function () {
                // Dashboard
                Route::get('dashboard', [CustomerDashboardController::class, 'index'])
                    ->name('dashboard');
                
                // Profile Management
                Route::prefix('profile')
                    ->name('profile.')
                    ->group(function () {
                        Route::get('edit', [CustomerProfileController::class, 'edit'])
                            ->name('edit');
                        
                        Route::put('update', [CustomerProfileController::class, 'update'])
                            ->name('update');
                        
                        Route::put('password', [CustomerProfileController::class, 'updatePassword'])
                            ->name('password.update');
                    });
                
                // Orders
                Route::prefix('orders')
                    ->name('orders.')
                    ->group(function () {
                        Route::get('/', [CustomerOrderController::class, 'index'])
                            ->name('index');
                        
                        Route::get('{order}', [CustomerOrderController::class, 'show'])
                            ->name('show');
                        
                        Route::post('{order}/cancel', [CustomerOrderController::class, 'cancel'])
                            ->name('cancel');
                        
                        // Invoice routes
                        Route::get('{order}/invoice', [CustomerInvoiceController::class, 'show'])
                            ->name('invoice.show');
                        
                        Route::get('{order}/invoice/pdf', [CustomerInvoiceController::class, 'pdf'])
                            ->name('invoice.pdf');
                    });
            });
    });
