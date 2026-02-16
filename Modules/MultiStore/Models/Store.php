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

namespace Modules\MultiStore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'email',
        'manager_name',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * Scope to get only active stores
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the default store
     */
    public static function getDefault()
    {
        // Check if stores table exists before querying
        if (!\Illuminate\Support\Facades\Schema::hasTable('stores')) {
            return null;
        }
        
        try {
            return static::where('is_default', true)->first();
        } catch (\Exception $e) {
            // Table might not exist or not accessible
            return null;
        }
    }

    /**
     * Get users assigned to this store (via pivot table)
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\User::class, 'store_user')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * Get users with direct store_id relationship
     */
    public function directUsers(): HasMany
    {
        return $this->hasMany(\App\Models\User::class, 'store_id');
    }
}

