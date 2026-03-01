<?php

namespace App\View\Components\Auth;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Models\AppSetting;

class BrandingPanel extends Component
{
    public ?string $bgPath;
    public ?string $logoPath;
    public string $brandName;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $loginSettings = AppSetting::whereIn('key', [
            'login_background',
            'login_logo',
            'app_logo',
            'app_name',
        ])->pluck('value', 'key');

        $this->bgPath = $loginSettings['login_background'] ?? null;
        $this->logoPath = $loginSettings['login_logo'] ?? ($loginSettings['app_logo'] ?? null);
        $this->brandName = $loginSettings['app_name'] ?? config('app.name');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.auth.branding-panel');
    }
}
