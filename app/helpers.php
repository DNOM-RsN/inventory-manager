<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use App\Models\AppSetting;

if (!function_exists('app_setting')) {
    /**
     * Helper global para acceder a la configuración de la aplicación usando Caché.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function app_setting(string $key, $default = null)
    {
        $settings = Cache::rememberForever('app_settings', function () {
            if (Schema::hasTable('app_settings')) {
                return AppSetting::pluck('value', 'key')->toArray();
            }
            return [];
        });

        return array_key_exists($key, $settings) && !is_null($settings[$key]) ? $settings[$key] : $default;
    }
}
