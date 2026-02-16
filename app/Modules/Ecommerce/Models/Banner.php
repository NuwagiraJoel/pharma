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
use App\Modules\ProductManagement\Models\Category;

class Banner extends Model
{
    protected $table = 'ecommerce_banners';

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'image_path_desktop',
        'image_path_tablet',
        'image_path_mobile',
        'link_url',
        'position',
        'category_id',
        'start_date',
        'end_date',
        'is_active',
        'sort_order',
        'click_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'sort_order' => 'integer',
        'click_count' => 'integer',
    ];

    /**
     * Get the category (if banner is category-specific)
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Scope: Active banners
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('start_date')
                  ->orWhere('start_date', '<=', now());
            })
            ->where(function($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Scope: By position
     */
    public function scopeByPosition($query, $position)
    {
        return $query->where('position', $position);
    }

    /**
     * Scope: Ordered
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at', 'desc');
    }

    /**
     * Increment click count
     */
    public function incrementClick()
    {
        $this->increment('click_count');
    }

    /**
     * Get the image URL accessor
     */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? \App\Helpers\AssetHelper::safeImage($this->image_path) : null;
    }

    /**
     * Get the desktop image URL accessor
     */
    public function getImageDesktopUrlAttribute(): ?string
    {
        return $this->image_path_desktop ? \App\Helpers\AssetHelper::safeImage($this->image_path_desktop) : null;
    }

    /**
     * Get the tablet image URL accessor
     */
    public function getImageTabletUrlAttribute(): ?string
    {
        return $this->image_path_tablet ? \App\Helpers\AssetHelper::safeImage($this->image_path_tablet) : null;
    }

    /**
     * Get the mobile image URL accessor
     */
    public function getImageMobileUrlAttribute(): ?string
    {
        return $this->image_path_mobile ? \App\Helpers\AssetHelper::safeImage($this->image_path_mobile) : null;
    }
}

