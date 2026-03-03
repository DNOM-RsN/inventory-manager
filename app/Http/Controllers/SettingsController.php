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
            'timezone' => 'required|string',
            'app_name' => 'nullable|string',
            'sidebar_display_style' => 'nullable|in:full,logo_only',
            'app_logo' => 'nullable|image|max:2048', // 2MB Max
            'app_icon' => 'nullable|image|max:1024', // 1MB Max
            'login_logo' => 'nullable|image|max:2048', // 2MB Max - Specific logo for login page
            'login_background' => 'nullable|image|max:3072', // 3MB Max
        ]);

        foreach ($validated as $key => $value) {
            // Skip file processing here, handled separately
            if (in_array($key, ['app_logo', 'app_icon', 'login_logo', 'login_background'])) continue;

            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $imageFields = ['app_logo', 'app_icon', 'login_logo', 'login_background'];
        $destinationPath = public_path('assets/settings');

        // Create directory if it doesn't exist
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);

                // Retrieve the old setting to delete the old file
                $oldSetting = AppSetting::where('key', $field)->first();
                if ($oldSetting && $oldSetting->value) {
                    $oldPath = public_path($oldSetting->value);
                    if (File::exists($oldPath) && is_file($oldPath)) {
                        File::delete($oldPath);
                    }
                }

                // Generate a new unique filename
                $filename = $field . '_' . time() . '.' . $file->getClientOriginalExtension();

                // Move the file to the destination
                $file->move($destinationPath, $filename);

                // Save the relative path to the database
                $path = 'assets/settings/' . $filename;

                AppSetting::updateOrCreate(
                    ['key' => $field],
                    ['value' => $path]
                );
            }
        }

        // Clear the global app settings cache so views fetch the newest logos
        Cache::forget('global_app_settings');

        return back()->with('success', 'Configuración actualizada correctamente.');
    }
}
