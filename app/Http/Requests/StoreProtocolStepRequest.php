<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProtocolStepRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $step = $this->input('step');
        $ticket = $this->route('ticket');
        $protocol = $ticket ? $ticket->protocol : null;

        if (! $protocol) {
            return [];
        }

        switch ($step) {
            case 'exterior':
                $hasData = ! empty($protocol->exterior_photos);

                return [
                    'photo_front' => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_rear' => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_left' => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_right' => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_tachometer' => 'nullable|image|max:5120',
                    'tachometer_comment' => 'nullable|string|max:255',
                ];

            case 'reception':
                $hasData = ! empty($protocol->reception_observations['photo']);

                return [
                    'photo' => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'comment' => 'required|string',
                ];

            case 'installation':
                $hasData = ! empty($protocol->installation_photos['photos']);

                return [
                    'photos' => $hasData ? 'nullable|array' : 'required|array|min:1',
                    'photos.*' => 'image|max:5120',
                    'comment' => 'required|string',
                ];

            case 'diagnostic':
                $rules = [
                    'causes' => 'required|array|min:1',
                    'causes.*' => 'string',
                    'comment' => 'required|string',
                    'request_gps' => 'nullable|boolean',
                ];

                $needsGps = in_array('GPS dañado', current($this->only('causes')) ?: []);
                $needsSim = in_array('Cambio de SIMCARD', current($this->only('causes')) ?: []);
                $showsReplacementBlock = $needsGps || $needsSim;
                $isRequestingReplacement = $showsReplacementBlock ? (bool) $this->input('request_gps', 0) : false;

                if ($isRequestingReplacement) {
                    $rules['old_imei'] = 'required|string|max:255';
                    $rules['replace_reason'] = 'required|string';
                    $rules['imei_photo_path'] = $needsGps ? 'required|image|max:5120' : 'nullable|image|max:5120';
                    $rules['iccid_photo_path'] = $needsSim ? 'required|image|max:5120' : 'nullable|image|max:5120';
                }

                return $rules;

            case 'replacement':
                $pDiag = $protocol->diagnostic ?? [];
                $causes = $pDiag['causes'] ?? [];
                $reqGps = in_array('GPS dañado', $causes);
                $reqSim = in_array('Cambio de SIMCARD', $causes);

                $rules = [];
                if ($reqGps) {
                    $rules['old_imei_photo'] = 'required|image|max:30120';
                    $rules['new_imei_photo'] = 'required|image|max:30120';
                }
                if ($reqSim) {
                    $rules['old_iccid_photo'] = 'required|image|max:30120';
                    $rules['new_iccid_photo'] = 'required|image|max:30120';
                }

                return $rules;

            case 'solution':
                return [
                    'solutions' => 'required|array|min:1',
                    'solutions.*' => 'string',
                    'comment' => 'required|string',
                ];

            case 'connections':
                $hasData = ! empty($protocol->new_connections['photos']);

                return [
                    'has_new' => 'required|boolean',
                    'photos' => ($this->input('has_new') && ! $hasData) ? 'required|array' : 'nullable|array',
                    'photos.*' => 'image|max:30120',
                ];

            case 'final':
                $hasData = ! empty($protocol->final_photos);

                return [
                    'photo_gps_location' => $hasData && ! empty($protocol->final_photos['gps_location']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                    'photo_dashboard_assembly' => $hasData && ! empty($protocol->final_photos['dashboard_assembly']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                    'photo_final_tachometer' => $hasData && ! empty($protocol->final_photos['final_tachometer']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                ];

            default:
                return [];
        }
    }

    public function messages(): array
    {
        return [
            'imei_photo_path.required' => 'La foto del IMEI es obligatoria al solicitar reemplazar GPS.',
            'iccid_photo_path.required' => 'La foto del ICCID es obligatoria al solicitar reemplazar SIMCARD.',
        ];
    }
}
