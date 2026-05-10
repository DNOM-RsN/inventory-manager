<?php

namespace App\Http\Controllers;

use App\Models\WhatsappSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    /**
     * Muestra el módulo de configuración del Bot de WhatsApp.
     */
    public function index(): \Illuminate\View\View
    {
        $setting = WhatsappSetting::instance();

        return view('pages.whatsapp.index', [
            'title' => 'Configuración WhatsApp',
            'setting' => $setting,
        ]);
    }

    /**
     * Guarda las credenciales de la API Oficial (Canal B).
     */
    public function updateCredentials(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'official_access_token' => ['nullable', 'string'],
            'official_phone_number_id' => ['nullable', 'string', 'max:100'],
            'official_verify_token' => ['nullable', 'string', 'max:255'],
        ]);

        WhatsappSetting::instance()->update($validated);

        return redirect()->route('whatsapp.index')
            ->with('success', 'Credenciales de API guardadas correctamente.');
    }

    /**
     * Activa o desactiva un toggle de automatización vía AJAX.
     */
    public function toggleAutomation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'toggle' => ['required', 'in:toggle_payment_reminders,toggle_promise_reminders,toggle_postventa_checkin,toggle_auto_menu_response'],
            'value' => ['required', 'boolean'],
        ]);

        $setting = WhatsappSetting::instance();
        $setting->update([$validated['toggle'] => $validated['value']]);

        return response()->json([
            'success' => true,
            'toggle' => $validated['toggle'],
            'value' => $validated['value'],
        ]);
    }

    /**
     * Recibe el estado de conexión actualizado desde el microservicio Node.js.
     * Protegido por el middleware BotApiToken.
     */
    public function updateQrStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:connected,disconnected,connecting'],
        ]);

        $setting = WhatsappSetting::instance();
        $setting->update([
            'qr_connection_status' => $validated['status'],
            'qr_last_connected_at' => $validated['status'] === 'connected' ? now() : $setting->qr_last_connected_at,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Retorna el estado actual de la conexión QR (para polling de la UI).
     */
    public function getQrStatus(): JsonResponse
    {
        $setting = WhatsappSetting::instance();

        return response()->json([
            'status' => $setting->qr_connection_status,
            'last_connected' => $setting->qr_last_connected_at?->diffForHumans(),
        ]);
    }
}
