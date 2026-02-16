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

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Modules\Pos\Models\Sale;
use App\Models\User;

class Prescription extends Model
{
    protected $fillable = [
        'store_id',
        'doctor_id',
        'prescription_no',
        'patient_name',
        'patient_age',
        'patient_gender',
        'patient_address',
        'patient_phone',
        'prescription_date',
        'diagnosis',
        'notes',
        'status',
        'sale_id',
        'created_by',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();
        
        // Auto-set store_id when creating in store context (for tracking purposes)
        // But prescriptions are SHARED across all stores - no filtering
        static::creating(function ($prescription) {
            if (session('current_store_id') && session('store_context') === 'store') {
                $prescription->store_id = session('current_store_id');
            }
        });
    }

    protected $casts = [
        'prescription_date' => 'date',
    ];

    /**
     * Get doctor for this prescription
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Get sale linked to this prescription
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * Get user who created this prescription
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if prescription is linked to a sale
     */
    public function isFilled(): bool
    {
        return !is_null($this->sale_id);
    }

    /**
     * Scope: Active prescriptions
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope: Completed prescriptions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get prescription items (medicines)
     */
    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort_order');
    }

    /**
     * Get lab tests for this prescription
     */
    public function labTests(): BelongsToMany
    {
        return $this->belongsToMany(LabTest::class, 'prescription_lab_test')
            ->withPivot('notes', 'sort_order')
            ->withTimestamps()
            ->orderBy('prescription_lab_test.sort_order');
    }
}














