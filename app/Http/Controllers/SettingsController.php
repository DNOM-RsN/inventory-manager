<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use DateTimeZone;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = AppSetting::pluck('value', 'key')->toArray();
        $allTimezones = DateTimeZone::listIdentifiers();

        $timezones = [];
        foreach ($allTimezones as $tz) {
            $label = $tz;
            if ($tz === 'America/Tegucigalpa') {
                $label = 'America/Tegucigalpa (Honduras)';
            }
            $timezones[] = [
                'id' => $tz,
                'label' => $label
            ];
        }

        return view('pages.settings.index', [
            'settings' => $settings,
            'timezones' => $timezones,
            'title' => 'Configuración del Sistema'
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'timezone' => 'required|string',
            'app_name' => 'nullable|string',
            'app_logo' => 'nullable|image|max:2048', // 2MB Max
            'app_icon' => 'nullable|image|max:1024', // 1MB Max
            'login_logo' => 'nullable|image|max:2048', // 2MB Max - Specific logo for login page
            'login_background' => 'nullable|image|max:3072', // 3MB Max
        ]);

        foreach ($validated as $key => $value) {
            // Skip file processing here, handled separately
            if ($key === 'app_logo' || $key === 'app_icon' || $key === 'login_logo' || $key === 'login_background') continue;

            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        if ($request->hasFile('app_logo')) {
            $path = $request->file('app_logo')->store('settings', 'public');
            AppSetting::updateOrCreate(
                ['key' => 'app_logo'],
                ['value' => $path]
            );
        }

        if ($request->hasFile('app_icon')) {
            $path = $request->file('app_icon')->store('settings', 'public');
            AppSetting::updateOrCreate(
                ['key' => 'app_icon'],
                ['value' => $path]
            );
        }

        if ($request->hasFile('login_logo')) {
            $path = $request->file('login_logo')->store('settings', 'public');
            AppSetting::updateOrCreate(
                ['key' => 'login_logo'],
                ['value' => $path]
            );
        }

        if ($request->hasFile('login_background')) {
            $path = $request->file('login_background')->store('settings', 'public');
            AppSetting::updateOrCreate(
                ['key' => 'login_background'],
                ['value' => $path]
            );
        }

        return back()->with('success', 'Configuración actualizada correctamente.');
    }
}
