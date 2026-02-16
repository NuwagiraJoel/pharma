<?php

namespace App\Modules\Ecommerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ecommerce\Models\EcommerceSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Display eCommerce settings
     */
    public function index()
    {
        $settings = EcommerceSetting::all()->pluck('value', 'key');
        
        return view('ecommerce::admin.settings.index', compact('settings'));
    }

    /**
     * Update eCommerce settings
     */
    public function update(Request $request)
    {
        $request->validate([
            // General
            'store_name' => 'required|string|max:255',
            'store_tagline' => 'nullable|string|max:255',
            'store_phone' => 'nullable|string|max:50',
            'store_email' => 'nullable|email|max:255',
            'store_address' => 'nullable|string',
            'store_opening_hours' => 'nullable|string',
            
            // WhatsApp
            'whatsapp_enabled' => 'boolean',
            'whatsapp_number' => 'nullable|string|max:50',
            'whatsapp_message' => 'nullable|string|max:500',
            
            // Storefront
            'free_delivery_threshold' => 'nullable|numeric|min:0',
            'newsletter_enabled' => 'boolean',
            'newsletter_discount' => 'nullable|numeric|min:0|max:100',
            'feature_1_title' => 'nullable|string|max:255',
            'feature_1_description' => 'nullable|string|max:500',
            'feature_1_icon' => 'nullable|string|max:100',
            'feature_1_bg_color' => 'nullable|string|max:50',
            'feature_1_enabled' => 'boolean',
            'feature_2_title' => 'nullable|string|max:255',
            'feature_2_description' => 'nullable|string|max:500',
            'feature_2_icon' => 'nullable|string|max:100',
            'feature_2_bg_color' => 'nullable|string|max:50',
            'feature_2_enabled' => 'boolean',
            'feature_3_title' => 'nullable|string|max:255',
            'feature_3_description' => 'nullable|string|max:500',
            'feature_3_icon' => 'nullable|string|max:100',
            'feature_3_bg_color' => 'nullable|string|max:50',
            'feature_3_enabled' => 'boolean',
            
            // SEO & Meta Tags
            'meta_description_default' => 'nullable|string|max:160',
            'meta_keywords_default' => 'nullable|string|max:255',
            'og_site_name' => 'nullable|string|max:255',
            'og_image_default' => 'nullable|url|max:500',
            'twitter_handle' => 'nullable|string|max:50',
            'google_analytics_id' => 'nullable|string|max:50',
            'google_tag_manager_id' => 'nullable|string|max:50',
            'facebook_pixel_id' => 'nullable|string|max:50',
            'seo_home_title' => 'nullable|string|max:70',
            'seo_home_description' => 'nullable|string|max:160',
            'seo_home_keywords' => 'nullable|string|max:255',
            'seo_home_og_image' => 'nullable|url|max:500',
            'seo_product_title_template' => 'nullable|string|max:255',
            'seo_product_description_template' => 'nullable|string|max:500',
            'seo_category_title_template' => 'nullable|string|max:255',
            'seo_category_description_template' => 'nullable|string|max:500',
            'seo_about_title' => 'nullable|string|max:70',
            'seo_about_description' => 'nullable|string|max:160',
            'seo_faq_title' => 'nullable|string|max:70',
            'seo_faq_description' => 'nullable|string|max:160',
            'seo_shipping_title' => 'nullable|string|max:70',
            'seo_shipping_description' => 'nullable|string|max:160',
            'seo_return_title' => 'nullable|string|max:70',
            'seo_return_description' => 'nullable|string|max:160',
            'seo_privacy_title' => 'nullable|string|max:70',
            'seo_privacy_description' => 'nullable|string|max:160',
            'seo_terms_title' => 'nullable|string|max:70',
            'seo_terms_description' => 'nullable|string|max:160',
            
            // Social Media
            'social_facebook' => 'nullable|url|max:255',
            'social_instagram' => 'nullable|url|max:255',
            'social_tiktok' => 'nullable|url|max:255',
            'social_linkedin' => 'nullable|url|max:255',
            
            // OAuth Settings
            'oauth_google_enabled' => 'boolean',
            'oauth_google_client_id' => 'nullable|string|max:500',
            'oauth_google_client_secret' => 'nullable|string|max:500',
            'oauth_google_redirect_uri' => 'nullable|url|max:500',
            'oauth_facebook_enabled' => 'boolean',
            'oauth_facebook_client_id' => 'nullable|string|max:500',
            'oauth_facebook_client_secret' => 'nullable|string|max:500',
            'oauth_facebook_redirect_uri' => 'nullable|url|max:500',
            
            // Page Content
            'return_policy_content' => 'nullable|string',
            'about_us_content' => 'nullable|string',
            'shipping_delivery_content' => 'nullable|string',
            'faq_content' => 'nullable|string',
            'privacy_policy_content' => 'nullable|string',
            'terms_of_service_content' => 'nullable|string',
            'licensing_info_content' => 'nullable|string',
        ]);

        // General settings
        $generalFields = [
            'store_name', 'store_tagline', 'store_phone', 'store_email',
            'store_address', 'store_opening_hours', 'whatsapp_number', 'whatsapp_message'
        ];
        
        // Storefront settings
        $storefrontFields = [
            'free_delivery_threshold', 'newsletter_discount',
            'feature_1_title', 'feature_1_description', 'feature_1_icon', 'feature_1_bg_color',
            'feature_2_title', 'feature_2_description', 'feature_2_icon', 'feature_2_bg_color',
            'feature_3_title', 'feature_3_description', 'feature_3_icon', 'feature_3_bg_color',
        ];
        
        // SEO settings
        $seoFields = [
            'meta_description_default', 'meta_keywords_default', 'og_site_name',
            'og_image_default', 'twitter_handle', 'google_analytics_id',
            'google_tag_manager_id', 'facebook_pixel_id', 'seo_home_title',
            'seo_home_description', 'seo_home_keywords', 'seo_home_og_image',
            'seo_product_title_template', 'seo_product_description_template',
            'seo_category_title_template', 'seo_category_description_template',
            'seo_about_title', 'seo_about_description', 'seo_faq_title', 'seo_faq_description',
            'seo_shipping_title', 'seo_shipping_description', 'seo_return_title',
            'seo_return_description', 'seo_privacy_title', 'seo_privacy_description',
            'seo_terms_title', 'seo_terms_description',
        ];
        
        // Social Media
        $socialFields = [
            'social_facebook', 'social_instagram', 'social_tiktok', 'social_linkedin'
        ];
        
        // OAuth Settings
        $oauthFields = [
            'oauth_google_client_id', 'oauth_google_client_secret', 'oauth_google_redirect_uri',
            'oauth_facebook_client_id', 'oauth_facebook_client_secret', 'oauth_facebook_redirect_uri',
        ];
        
        // Page Content
        $contentFields = [
            'return_policy_content', 'about_us_content', 'shipping_delivery_content',
            'faq_content', 'privacy_policy_content', 'terms_of_service_content',
            'licensing_info_content'
        ];

        // Save all fields with appropriate groups
        $allFields = array_merge($generalFields, $storefrontFields, $seoFields, $socialFields, $oauthFields, $contentFields);
        
        foreach ($allFields as $key) {
            if ($request->has($key)) {
                // Determine group
                $group = 'frontend';
                if (in_array($key, $seoFields)) {
                    if (strpos($key, 'seo_home') === 0) {
                        $group = 'seo_home';
                    } elseif (strpos($key, 'seo_product') === 0) {
                        $group = 'seo_product';
                    } elseif (strpos($key, 'seo_category') === 0) {
                        $group = 'seo_category';
                    } elseif (strpos($key, 'seo_') === 0) {
                        $group = 'seo_pages';
                    } else {
                        $group = 'seo';
                    }
                }
                
                $value = $request->input($key);
                // Only save if value is provided (don't overwrite with empty string if field exists but is empty)
                if ($value !== null) {
                    EcommerceSetting::set($key, $value, $group);
                }
            }
        }

        // Handle boolean checkboxes
        EcommerceSetting::set('newsletter_enabled', $request->has('newsletter_enabled') ? '1' : '0', 'frontend');
        EcommerceSetting::set('feature_1_enabled', $request->has('feature_1_enabled') ? '1' : '0', 'frontend');
        EcommerceSetting::set('feature_2_enabled', $request->has('feature_2_enabled') ? '1' : '0', 'frontend');
        EcommerceSetting::set('feature_3_enabled', $request->has('feature_3_enabled') ? '1' : '0', 'frontend');
        EcommerceSetting::set('whatsapp_enabled', $request->has('whatsapp_enabled') ? '1' : '0', 'frontend');
        
        // Handle OAuth boolean checkboxes and save OAuth fields
        EcommerceSetting::set('oauth_google_enabled', $request->has('oauth_google_enabled') ? '1' : '0', 'oauth');
        EcommerceSetting::set('oauth_facebook_enabled', $request->has('oauth_facebook_enabled') ? '1' : '0', 'oauth');
        
        // Save OAuth fields with 'oauth' group
        foreach ($oauthFields as $key) {
            if ($request->has($key)) {
                EcommerceSetting::set($key, $request->input($key) ?? '', 'oauth');
            }
        }

        return redirect()
            ->route('admin.ecommerce.settings.index')
            ->with('success', 'eCommerce settings updated successfully.');
    }
}

