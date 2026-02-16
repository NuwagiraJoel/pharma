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

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Scopes\StoreScope;
use App\Support\MultiStoreHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        // Apply StoreScope - it will only filter when in store context
        // StoreScope checks session internally, so Super Admin in main dashboard sees all users
        static::addGlobalScope(new StoreScope);
        
        // Auto-verify specific admin emails
        static::creating(function ($user) {
            $autoVerifyEmails = ['admin@pms.com', 'superadmin@ayaantec.com'];
            if (in_array(strtolower($user->email), $autoVerifyEmails)) {
                $user->email_verified_at = now();
            }
        });
        
        // Also handle existing users that might not be verified
        static::saving(function ($user) {
            $autoVerifyEmails = ['admin@pms.com', 'superadmin@ayaantec.com'];
            if (in_array(strtolower($user->email), $autoVerifyEmails) && !$user->email_verified_at) {
                $user->email_verified_at = now();
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'store_id', // Primary store for store-specific users
        'provider', // Social login provider (google, facebook)
        'provider_id', // Social login provider user ID
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailNotification);
    }

    /**
     * Get the user's primary store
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
     * Get all stores this user can access
     */
    public function stores()
    {
        // Check if MultiStore module is available
        if (MultiStoreHelper::available()) {
            return $this->belongsToMany(\Modules\MultiStore\Models\Store::class, 'store_user')
                ->withPivot('is_primary')
                ->withTimestamps();
        }
        
        // Return empty collection if module is not available
        return collect();
    }

    /**
     * Check if user can access a specific store
     */
    public function canAccessStore($storeId): bool
    {
        // Super Admin can access all stores
        if ($this->hasRole('Super Admin') || $this->hasRole('admin')) {
            return true;
        }

        // Check if user has access to this store
        return $this->stores()->where('stores.id', $storeId)->exists() 
            || $this->store_id == $storeId;
    }

    /**
     * Get current store context (from session)
     */
    public function getCurrentStore()
    {
        // Check if MultiStore module is available and stores table exists
        if (!MultiStoreHelper::available()) {
            return null;
        }
        
        // Check if stores table exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('stores')) {
            return null;
        }
        
        try {
            $storeId = session('current_store_id');
            if ($storeId) {
                return \Modules\MultiStore\Models\Store::find($storeId);
            }
            
            // Return primary store or default store
            return $this->store ?? $this->stores()->wherePivot('is_primary', true)->first() 
                ?? \Modules\MultiStore\Models\Store::getDefault();
        } catch (\Exception $e) {
            // If any error, return null
            \Log::debug('Error getting current store: ' . $e->getMessage());
            return null;
        }
    }
}
