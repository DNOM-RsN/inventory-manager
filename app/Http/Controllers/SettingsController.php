<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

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
                'label' => $label,
            ];
        }

        $locales = [
            ['id' => 'es', 'label' => 'Español (Latinoamérica)'],
            ['id' => 'en', 'label' => 'English (International)'],
        ];

        return view('pages.settings.index', [
            'settings' => $settings,
            'timezones' => $timezones,
            'locales' => $locales,
            'title' => 'Configuración del Sistema',
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'timezone' => 'required|string',
            'app_name' => 'nullable|string',
            'app_email' => 'nullable|email',
            'app_phone' => 'nullable|string',
            'app_address' => 'nullable|string',
            'company_id' => 'nullable|string',
            'currency_symbol' => 'nullable|string',
            'currency_code' => 'nullable|string',
            'app_locale' => 'nullable|string|in:es,en',
            'date_format' => 'nullable|string',
            'sidebar_display_style' => 'nullable|in:full,logo_only',
            'app_logo' => 'nullable|image|max:2048',
            'app_icon' => 'nullable|image|max:1024',
            'login_logo' => 'nullable|image|max:2048',
            'login_background' => 'nullable|image|max:3072',
            'preloader_enabled' => 'nullable|boolean',
            'api_enabled' => 'nullable|boolean',
        ]);

        // General settings (Strings)
        $textFields = [
            'timezone', 'app_name', 'app_email', 'app_phone',
            'app_address', 'company_id', 'currency_symbol',
            'currency_code', 'app_locale', 'date_format',
            'sidebar_display_style',
        ];

        foreach ($textFields as $key) {
            if ($request->has($key)) {
                AppSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $request->get($key)]
                );
            }
        }

        // Handle boolean preloader separately
        AppSetting::updateOrCreate(
            ['key' => 'preloader_enabled'],
            ['value' => $request->boolean('preloader_enabled') ? '1' : '0']
        );

        // Handle API switch
        AppSetting::updateOrCreate(
            ['key' => 'api_enabled'],
            ['value' => $request->boolean('api_enabled', true) ? '1' : '0']
        );

        // Handle Image uploads
        $imageFields = ['app_logo', 'app_icon', 'login_logo', 'login_background'];
        $destinationPath = public_path('images/logos');

        if (! File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = $field.'.'.$file->getClientOriginalExtension();
                $file->move($destinationPath, $filename);

                AppSetting::updateOrCreate(
                    ['key' => $field],
                    ['value' => 'images/logos/'.$filename]
                );
            }
        }

        Cache::forget('global_app_settings');
        Cache::forget('app_settings');

        return back()->with('success', 'Configuración actualizada correctamente.');
    }
}
