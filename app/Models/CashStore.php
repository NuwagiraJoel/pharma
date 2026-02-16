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

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Scopes\StoreScope;
use App\Support\MultiStoreHelper;

class CashStore extends Model
{
    protected $table = 'cash_store';

    protected $fillable = [
        'store_id',
        'store_cash',
        'bank_balance',
        'mfs_balance',
    ];

    protected $casts = [
        'store_cash' => 'decimal:2',
        'bank_balance' => 'decimal:2',
        'mfs_balance' => 'decimal:2',
    ];

    /**
     * Get the cash store instance for current store context
     * Bypasses StoreScope to ensure we can find/create the correct record
     */
    public static function getInstance()
    {
        $storeId = null;
        if (session('store_context') === 'store' && session('current_store_id')) {
            $storeId = session('current_store_id');
        }
        
        // Use withoutGlobalScopes to bypass StoreScope filtering
        // This ensures Main PMS (store_id = null) and store-specific records are handled correctly
        return static::withoutGlobalScopes()
            ->firstOrCreate(
                ['store_id' => $storeId],
                [
                    'store_cash' => 0,
                    'bank_balance' => 0,
                    'mfs_balance' => 0,
                ]
            );
    }

    /**
     * Get total balance (store cash + bank + MFS)
     */
    public function getTotalBalanceAttribute()
    {
        return $this->store_cash + $this->bank_balance + $this->mfs_balance;
    }

    /**
     * Get balance for a specific method
     */
    public function getBalance($method)
    {
        return match ($method) {
            'store_cash' => $this->store_cash,
            'bank' => $this->bank_balance,
            'mfs' => $this->mfs_balance,
            default => 0,
        };
    }

    /**
     * Add amount to a specific method
     */
    public function addBalance($method, $amount, $notes = null, $referenceType = null, $referenceId = null, $userId = null)
    {
        DB::transaction(function () use ($method, $amount, $notes, $referenceType, $referenceId, $userId) {
            $balanceBefore = $this->getBalance($method);
            $balanceAfter = $balanceBefore + $amount;

            $this->increment($method === 'store_cash' ? 'store_cash' : ($method === 'bank' ? 'bank_balance' : 'mfs_balance'), $amount);
            $this->refresh();

            // Get user ID - use provided userId, otherwise try Auth::id()
            $createdBy = $userId ?? Auth::id();
            
            if ($createdBy === null) {
                throw new \Exception('User ID is required for cash store history. Please ensure you are authenticated or pass userId parameter.');
            }

            // Record in history
            CashStoreHistory::create([
                'type' => 'add',
                'method' => $method,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Deduct amount from a specific method
     */
    public function deductBalance($method, $amount, $notes = null, $referenceType = null, $referenceId = null, $userId = null)
    {
        DB::transaction(function () use ($method, $amount, $notes, $referenceType, $referenceId, $userId) {
            $balanceBefore = $this->getBalance($method);

            if ($balanceBefore < $amount) {
                throw new \Exception("Insufficient balance in {$method}. Available: {$balanceBefore}, Required: {$amount}");
            }

            $balanceAfter = $balanceBefore - $amount;

            $this->decrement($method === 'store_cash' ? 'store_cash' : ($method === 'bank' ? 'bank_balance' : 'mfs_balance'), $amount);
            $this->refresh();

            // Get user ID - use provided userId, otherwise try Auth::id()
            $createdBy = $userId ?? Auth::id();
            
            if ($createdBy === null) {
                throw new \Exception('User ID is required for cash store history. Please ensure you are authenticated or pass userId parameter.');
            }

            // Record in history
            CashStoreHistory::create([
                'type' => 'deduct',
                'method' => $method,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Transfer amount between methods
     */
    public function transferBalance($fromMethod, $toMethod, $amount, $notes = null, $userId = null)
    {
        DB::transaction(function () use ($fromMethod, $toMethod, $amount, $notes, $userId) {
            $this->deductBalance($fromMethod, $amount, $notes, null, null, $userId);
            $this->addBalance($toMethod, $amount, $notes, null, null, $userId);
        });
    }

    /**
     * Get history records
     */
    public function history(): HasMany
    {
        return $this->hasMany(CashStoreHistory::class);
    }

    /**
     * Get the store that owns this cash store
     * Returns null if MultiStore module is not available
     */
    public function store()
    {
        // Check if MultiStore module is available
        if (MultiStoreHelper::available()) {
            return $this->belongsTo(\Modules\MultiStore\Models\Store::class);
        }
        
        // Return null if module is not available
        return null;
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();
        
        // Apply StoreScope to filter by store_id
        static::addGlobalScope(new StoreScope);
    }
}









