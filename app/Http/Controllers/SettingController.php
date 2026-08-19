<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $keys = [
            'social_facebook', 'social_x', 'social_tiktok',
            'social_linkedin', 'social_github', 'social_youtube',
            'site_name', 'site_tagline', 'site_email', 'site_description',
        ];

        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = Setting::get($key, '');
        }

        return Inertia::render('Dashboard/Settings/Index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'social_facebook' => 'nullable|string|max:500',
            'social_x' => 'nullable|string|max:500',
            'social_tiktok' => 'nullable|string|max:500',
            'social_linkedin' => 'nullable|string|max:500',
            'social_github' => 'nullable|string|max:500',
            'social_youtube' => 'nullable|string|max:500',
            'site_name' => 'nullable|string|max:255',
            'site_tagline' => 'nullable|string|max:500',
            'site_email' => 'nullable|email|max:255',
            'site_description' => 'nullable|string|max:1000',
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, trim((string) $value));
        }

        return Redirect::route('settings.index')->with('success', 'Configuración guardada correctamente.');
    }
}
