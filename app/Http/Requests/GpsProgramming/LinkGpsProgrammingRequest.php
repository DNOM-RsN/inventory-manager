<?php

namespace App\Http\Requests\GpsProgramming;

use App\Models\GpsDevice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LinkGpsProgrammingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Revisamos si el usuario tiene permiso para reescribir enlaces previos de GPS.
        // Si no envía lista de links, pasamos la validación base (dejando que rules() lo rechace).
        $links = $this->input('links', []);
        if (empty($links)) {
            return true;
        }

        $hasOverridePermission = $this->user()->hasPermission('inventory.gps.override_link');

        // Extraemos todos los IDs de GPS que intentan programarse
        $gpsIds = collect($links)->pluck('gps_id')->filter()->toArray();

        // Si intentan modificar un GPS que ya tiene una SIM, verificamos si tienen el permiso especial
        if (! empty($gpsIds) && ! $hasOverridePermission) {
            $takenGpsCount = GpsDevice::whereIn('id', $gpsIds)->whereNotNull('sim_card_id')->count();
            if ($takenGpsCount > 0) {
                return false;
            }
        }

        return true;
    }

    protected function failedAuthorization()
    {
        // Devolvemos un error cuando intentan sobreescribir sin permisos
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Uno o más equipos ya están vinculados. No tienes los permisos necesarios para sobrescribir estas vinculaciones.',
        ], 403));
    }

    public function rules(): array
    {
        return [
            // Validamos que envíen un arreglo llamado "links"
            'links' => 'required|array|min:1',
            // Cada elemento dentro del listado "links" debe ser un array con el ID del GPS y la SIM
            'links.*.gps_id' => 'required|exists:gps_devices,id',
            'links.*.sim_id' => 'required|exists:sim_cards,id',
        ];
    }
}
