<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class StoreScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     * When in store context, only show data for that specific store.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Skip scope during authentication - check if we're in an auth context
        // This prevents StoreScope from blocking login attempts
        $request = request();
        if ($request && (
            $request->is('login') || 
            $request->is('superadmin/login') || 
            $request->is('superadmin/*') ||
            $request->is('multistore/admin/login') ||
            $request->is('store/*/login') ||
            str_contains($request->path(), 'login')
        )) {
            return;
        }
        
        // Only apply store filtering if we're in a store context
        if (session('current_store_id') && session('store_context') === 'store') {
            $storeId = session('current_store_id');
            
            // Customer and Prescription models should be SHARED across all stores
            // Don't filter them by store_id - they are global
            if ($model instanceof \App\Modules\Pos\Models\Customer || 
                $model instanceof \App\Modules\Prescription\Models\Prescription) {
                // Don't filter - show all customers/prescriptions globally
                return;
            }
            
            // Check if the table has store_id column before applying filter
            $tableName = $model->getTable();
            if (!\Illuminate\Support\Facades\Schema::hasColumn($tableName, 'store_id')) {
                // Column doesn't exist, skip filtering
                return;
            }
            
            // Filter to show ONLY records for this store (exact match, not NULL)
            // This ensures new stores start with empty data
            // For User model, also include users with null store_id (Super Admins)
            if ($model instanceof \App\Models\User) {
                $builder->where(function($query) use ($storeId) {
                    $query->where('store_id', $storeId)
                          ->orWhereNull('store_id');
                });
            } else {
                // For default store (id=1), include main PMS records with NULL store_id.
                if ((int) $storeId === 1) {
                    $builder->where(function ($query) use ($storeId) {
                        $query->where('store_id', $storeId)
                            ->orWhereNull('store_id');
                    });
                } else {
                    // Strictly filter by store_id - exclude NULL (Main PMS data)
                    $builder->where('store_id', $storeId);
                }
            }
        }
    }
}
