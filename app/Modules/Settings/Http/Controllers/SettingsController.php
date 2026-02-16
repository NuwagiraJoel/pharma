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

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    /**
     * Display settings page
     */
    public function index()
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        // Get current theme (from user preference or default)
        $currentTheme = session('theme', 'light');

        return view('settings::index', compact('settings', 'currentTheme'));
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
            'company_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'favicon' => 'nullable|image|mimes:jpeg,png,jpg,gif,ico|max:1024',
            'settings.default_vat_percent' => 'nullable|numeric|min:0|max:100',
            'settings.default_tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($request) {
            // Handle logo upload
            if ($request->hasFile('company_logo')) {
                $logo = $request->file('company_logo');
                $originalName = pathinfo($logo->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $logo->getClientOriginalExtension();
                $safeName = Str::slug($originalName, '_') ?: 'logo';
                $fileName = time() . '_' . $safeName . '.' . $extension;
                $logoPath = $logo->storeAs('logos', $fileName, 'public');
                Setting::updateOrCreate(
                    ['key' => 'company_logo'],
                    ['value' => $logoPath, 'group' => 'company']
                );
            }

            // Handle favicon upload
            if ($request->hasFile('favicon')) {
                $favicon = $request->file('favicon');
                $originalName = pathinfo($favicon->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $favicon->getClientOriginalExtension();
                $safeName = Str::slug($originalName, '_') ?: 'favicon';
                $fileName = time() . '_' . $safeName . '.' . $extension;
                $faviconPath = $favicon->storeAs('favicons', $fileName, 'public');
                Setting::updateOrCreate(
                    ['key' => 'favicon'],
                    ['value' => $faviconPath, 'group' => 'company']
                );
            }

            // Handle other settings with proper grouping
            $settingGroups = [
                'expiry_warning_days' => 'pharmacy',
                'expiry_danger_days' => 'pharmacy',
                'currency' => 'pos',
                'default_vat_percent' => 'pos',
                'default_tax_percent' => 'pos',
                'timezone' => 'general',
                'country' => 'general',
                'company_name' => 'company',
                'company_phone' => 'company',
                'company_email' => 'company',
                'company_address' => 'company',
                'invoice_footer_text' => 'invoice',
                'invoice_terms' => 'invoice',
                // PWA Settings
                'pwa_name' => 'pwa',
                'pwa_short_name' => 'pwa',
                'pwa_description' => 'pwa',
                'pwa_theme_color' => 'pwa',
                'pwa_background_color' => 'pwa',
                'pwa_display' => 'pwa',
                'pwa_orientation' => 'pwa',
                'pwa_start_url' => 'pwa',
                'pwa_enabled' => 'pwa',
            ];

            foreach ($request->settings as $key => $value) {
                $group = $settingGroups[$key] ?? 'general';
                Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value ?? '',
                        'group' => $group
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Settings updated successfully.');
    }

    /**
     * Toggle theme (Dark/Light)
     */
    public function toggleTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|in:light,dark',
        ]);

        // Store theme in session
        session(['theme' => $request->theme]);

        // Optionally save to user preferences (if you add theme column to users table)
        // auth()->user()->update(['theme' => $request->theme]);

        return response()->json([
            'success' => true,
            'theme' => $request->theme,
        ]);
    }
}
