<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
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
            'timezone'             => 'required|string',
            'app_name'             => 'nullable|string',
            'sidebar_display_style'=> 'nullable|in:full,logo_only',
            'app_logo'             => 'nullable|image|max:2048',
            'login_logo'           => 'nullable|image|max:2048',
            'login_background'     => 'nullable|image|max:3072',
        ]);

        foreach ($validated as $key => $value) {
            // Skip file processing here, handled separately
            if (in_array($key, ['app_logo', 'login_logo', 'login_background', 'sidebar_display_style'])) continue;

            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $imageFields = ['app_logo', 'login_logo', 'login_background', 'sidebar_display_style'];
        $destinationPath = public_path('images/logos');

        // Create directory if it doesn't exist
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);

                // Use field name as fixed filename — overwrites previous automatically
                $filename = $field . '.' . $file->getClientOriginalExtension();

                // Move the file to the destination (overwrites existing)
                $file->move($destinationPath, $filename);

                // Save the relative path to the database
                AppSetting::updateOrCreate(
                    ['key' => $field],
                    ['value' => 'images/logos/' . $filename]
                );
            }
        }

        Cache::forget('global_app_settings');

        return back()->with('success', 'Configuración actualizada correctamente.');
    }
}
