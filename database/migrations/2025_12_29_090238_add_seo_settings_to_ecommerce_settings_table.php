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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        $seoSettings = [
            // Global SEO
            ['key' => 'meta_description_default', 'value' => '', 'group' => 'seo'],
            ['key' => 'meta_keywords_default', 'value' => '', 'group' => 'seo'],
            ['key' => 'og_site_name', 'value' => '', 'group' => 'seo'],
            ['key' => 'og_image_default', 'value' => '', 'group' => 'seo'],
            ['key' => 'twitter_handle', 'value' => '', 'group' => 'seo'],
            
            // Analytics
            ['key' => 'google_analytics_id', 'value' => '', 'group' => 'seo'],
            ['key' => 'google_tag_manager_id', 'value' => '', 'group' => 'seo'],
            ['key' => 'facebook_pixel_id', 'value' => '', 'group' => 'seo'],
            
            // Homepage SEO
            ['key' => 'seo_home_title', 'value' => '', 'group' => 'seo_home'],
            ['key' => 'seo_home_description', 'value' => '', 'group' => 'seo_home'],
            ['key' => 'seo_home_keywords', 'value' => '', 'group' => 'seo_home'],
            ['key' => 'seo_home_og_image', 'value' => '', 'group' => 'seo_home'],
            
            // Product Page Templates
            ['key' => 'seo_product_title_template', 'value' => '{{product_name}} - {{store_name}}', 'group' => 'seo_product'],
            ['key' => 'seo_product_description_template', 'value' => 'Buy {{product_name}} at {{store_name}}. {{product_description}}', 'group' => 'seo_product'],
            
            // Category Page Templates
            ['key' => 'seo_category_title_template', 'value' => '{{category_name}} - {{store_name}}', 'group' => 'seo_category'],
            ['key' => 'seo_category_description_template', 'value' => 'Browse {{category_name}} products at {{store_name}}', 'group' => 'seo_category'],
            
            // Static Pages SEO
            ['key' => 'seo_about_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_about_description', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_faq_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_faq_description', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_shipping_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_shipping_description', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_return_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_return_description', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_privacy_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_privacy_description', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_terms_title', 'value' => '', 'group' => 'seo_pages'],
            ['key' => 'seo_terms_description', 'value' => '', 'group' => 'seo_pages'],
        ];

        foreach ($seoSettings as $setting) {
            // Check if setting already exists
            $exists = DB::table('ecommerce_settings')
                ->where('key', $setting['key'])
                ->exists();
            
            if (!$exists) {
                DB::table('ecommerce_settings')->insert(array_merge($setting, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        $keys = [
            'meta_description_default', 'meta_keywords_default', 'og_site_name', 'og_image_default',
            'twitter_handle', 'google_analytics_id', 'google_tag_manager_id', 'facebook_pixel_id',
            'seo_home_title', 'seo_home_description', 'seo_home_keywords', 'seo_home_og_image',
            'seo_product_title_template', 'seo_product_description_template',
            'seo_category_title_template', 'seo_category_description_template',
            'seo_about_title', 'seo_about_description', 'seo_faq_title', 'seo_faq_description',
            'seo_shipping_title', 'seo_shipping_description', 'seo_return_title', 'seo_return_description',
            'seo_privacy_title', 'seo_privacy_description', 'seo_terms_title', 'seo_terms_description',
        ];
        
        DB::table('ecommerce_settings')->whereIn('key', $keys)->delete();
    }
};
