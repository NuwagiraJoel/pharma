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

namespace App\Modules\Pos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use App\Scopes\StoreScope;

class ProductBatch extends Model
{
    use HasFactory;
    
    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::addGlobalScope(new StoreScope);
        
        // Auto-set store_id when creating in store context
        static::creating(function ($batch) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $batch->store_id = session('current_store_id');
            }
        });
    }

    protected $fillable = [
        'product_id',
        'store_id', // For multi-store support
        'batch_no',
        'expiry_date',
        'stock',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Days until expiry (negative = already expired)
    public function daysToExpire(): int
    {
        return (int) Carbon::now()->diffInDays($this->expiry_date, false);
    }

    // Configurable warning days (orange)
    public function warningDays(): int
    {
        // If Setting model exists, use it; otherwise fallback safely.
        try {
            $val = \App\Models\Setting::where('key', 'expiry_warning_days')->value('value');
            return (int) ($val ?? 60);
        } catch (\Throwable $e) {
            return 60;
        }
    }

    public function expiryStatus(): string
    {
        $days = $this->daysToExpire();

        if ($days < 0) return 'expired';
        if ($days <= $this->warningDays()) return 'near_expiry';
        return 'valid';
    }

    public function expiryColor(): string
    {
        return match ($this->expiryStatus()) {
            'valid'       => '#15803d', // green
            'near_expiry' => '#d97706', // orange
            default       => '#b91c1c', // red (expired)
        };
    }

    public function expiryBadgeText(): string
    {
        return match ($this->expiryStatus()) {
            'valid'       => 'VALID',
            'near_expiry' => 'NEAR EXPIRY',
            default       => 'EXPIRED',
        };
    }
}
