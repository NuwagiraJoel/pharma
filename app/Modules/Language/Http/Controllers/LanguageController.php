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

namespace App\Modules\Language\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LanguageController extends Controller
{
    public function index()
    {
        // Get languages from database
        $languages = \App\Models\Language::where('is_active', 1)->get();
        
        // Fallback to common languages if no languages in DB
        if ($languages->isEmpty()) {
            $languages = collect([
                (object)['code' => 'en', 'name' => 'English'],
                (object)['code' => 'bn', 'name' => 'বাংলা (Bengali)'],
                (object)['code' => 'hi', 'name' => 'हिन्दी (Hindi)'],
            ]);
        }

        $currentLang = Session::get('locale', App::getLocale());

        return view('language::index', compact('languages', 'currentLang'));
    }

    public function setLanguage(Request $request)
    {
        // Get available languages from database
        $availableLanguages = \App\Models\Language::where('is_active', 1)->pluck('code')->toArray();
        
        // Fallback to common languages if no languages in DB
        if (empty($availableLanguages)) {
            $availableLanguages = ['en', 'bn', 'hi'];
        }

        $request->validate([
            'locale' => 'required|in:' . implode(',', $availableLanguages),
        ]);

        Session::put('locale', $request->locale);
        App::setLocale($request->locale);

        return redirect()->back()->with('success', __('Language changed successfully.'));
    }

    public function switchLanguage(Request $request)
    {
        $request->validate([
            'language' => 'required|string|max:10',
        ]);

        // Get available languages from database
        $availableLanguages = \App\Models\Language::where('is_active', 1)->pluck('code')->toArray();

        // Fallback to common languages if no languages in DB
        if (empty($availableLanguages)) {
            $availableLanguages = ['en', 'bn', 'hi'];
        }

        if (in_array($request->language, $availableLanguages)) {
            Session::put('locale', $request->language);
            App::setLocale($request->language);
        }

        return redirect()->back();
    }
}









