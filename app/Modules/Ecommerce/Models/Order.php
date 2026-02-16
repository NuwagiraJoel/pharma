<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Traits\HasInvoice;
use App\Models\CashStore;

class Order extends Model
{
    use HasInvoice;

    protected $table = 'ecommerce_orders';

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_city',
        'shipping_state',
        'shipping_postal_code',
        'shipping_country',
        'subtotal',
        'shipping_cost',
        'vat_amount',
        'tax_amount',
        'discount',
        'coupon_id',
        'coupon_code',
        'discount_amount',
        'total',
        'payment_method',
        'payment_status',
        'order_status',
        'tracking_number',
        'notes',
        'prescription_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    /**
     * Get invoice type for HasInvoice trait
     */
    protected function getInvoiceType(): string
    {
        return 'ecommerce_order';
    }

    /**
     * Generate unique order number and sync to invoices/CashStore when paid
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (!$order->order_number) {
                $order->order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
            }
        });

        // Sync to invoices table and update CashStore when payment status changes to 'paid'
        static::updated(function ($order) {
            // Only process when payment_status changes to 'paid'
            if ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
                // Sync to unified invoices table
                $order->syncInvoice([
                    'invoice_no' => $order->order_number,
                    'subtotal' => $order->subtotal,
                    'tax_amount' => ($order->tax_amount ?? 0) + ($order->vat_amount ?? 0),
                    'discount_amount' => $order->discount_amount ?? 0,
                    'grand_total' => $order->total,
                    'currency' => 'USD', // Default currency, can be enhanced to get from settings
                    'status' => $order->order_status,
                    'store_id' => null, // Ecommerce orders belong to Main PMS store only
                ]);

                // Update CashStore based on payment method
                // Ecommerce orders always update Main PMS CashStore (store_id = null)
                $cashStore = CashStore::getInstance();

                if ($order->payment_method === 'cod') {
                    // COD (Cash on Delivery) → Add to Store Cash
                    $cashStore->addBalance(
                        'store_cash',
                        $order->total,
                        "Ecommerce Order: {$order->order_number} (COD)",
                        \App\Modules\Ecommerce\Models\Order::class,
                        $order->id,
                        null // System transaction, no user ID required
                    );
                } else {
                    // Online payments (ssl_commerz, razorpay, paystack, stripe, bkash, paytm) → Add to Bank Balance
                    $paymentMethodName = ucfirst(str_replace('_', ' ', $order->payment_method));
                    $cashStore->addBalance(
                        'bank',
                        $order->total,
                        "Ecommerce Order: {$order->order_number} ({$paymentMethodName})",
                        \App\Modules\Ecommerce\Models\Order::class,
                        $order->id,
                        null // System transaction, no user ID required
                    );
                }
            }
        });
    }

    /**
     * Get the customer user (if registered)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get order items
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Get prescription (if any)
     */
    public function prescription()
    {
        return $this->hasOne(Prescription::class, 'order_id');
    }

    /**
     * Get coupon usage (if any)
     */
    public function couponUsage()
    {
        return $this->hasOne(CouponUsage::class, 'order_id');
    }

    /**
     * Get coupon (if any) - direct relationship
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    /**
     * Scope: Pending orders
     */
    public function scopePending($query)
    {
        return $query->where('order_status', 'pending');
    }

    /**
     * Scope: By status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('order_status', $status);
    }
}

