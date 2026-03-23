<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketProtocol;
use App\Models\TicketDeviceReplacement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TicketProtocolController extends Controller
{
    /**
     * Helper para mover directamente a la carpeta public
     */
    private function savePhotoDirectly($file, $subfolder, $filename)
    {
        $dest = public_path($subfolder);
        if (!\Illuminate\Support\Facades\File::exists($dest)) {
            \Illuminate\Support\Facades\File::makeDirectory($dest, 0777, true, true);
        }
        $file->move($dest, $filename);
        
        // Ajustar permisos para que el servidor web Apache pueda leer el archivo estático
        chmod($dest . '/' . $filename, 0644);

        return $subfolder . '/' . $filename;
    }

    /**
     * Iniciar el proceso de revisión de un ticket.
     */
    public function start(Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->isAdmin(), 403, 'No tienes acceso a este ticket.');

        if (!$ticket->protocol) {
            TicketProtocol::create([
                'ticket_id'      => $ticket->id,
                'started_at'     => now(),
                'step_current'   => 'exterior',
            ]);

            $ticket->update(['status' => 'revision_process']);
        }

        return redirect()->route('tecnico-portal.show', $ticket)->with('success', 'Proceso de revisión iniciado.');
    }

    /**
     * Procesar los datos enviados en cada paso del protocolo.
     */
    public function storeStep(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->isAdmin(), 403, 'No tienes acceso a este ticket.');
        $protocol = $ticket->protocol;
        abort_unless($protocol, 400, 'El protocolo no ha sido iniciado.');

        $step = $request->input('step');

        $step = $request->input('step');

        $stepsOrder = ['exterior', 'reception', 'installation', 'diagnostic', 'replacement', 'solution', 'connections', 'final', 'completed'];
        $currentIndex = array_search($protocol->step_current, $stepsOrder);
        $requestIndex = array_search($step, $stepsOrder);

        // Prevenir envío de pasos futuros no alcanzados
        if ($requestIndex > $currentIndex) {
            return back()->with('error', 'Paso incorrecto o fuera de secuencia.');
        }

        // Helper para avanzar el paso global solo si corresponde
        $nextStepFunc = function($targetStep) use ($protocol, $stepsOrder, $currentIndex) {
            $targetIndex = array_search($targetStep, $stepsOrder);
            if ($targetIndex > $currentIndex) {
                return $targetStep;
            }
            return $protocol->step_current; // Mantener el progreso actual
        };

        switch ($step) {
            case 'exterior':
                $hasData = !empty($protocol->exterior_photos);
                $request->validate([
                    'photo_front'        => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_rear'         => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_left'         => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_right'        => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'photo_tachometer'   => 'nullable|image|max:5120',
                    'tachometer_comment' => 'nullable|string|max:255',
                ]);

                $data = $protocol->exterior_photos ?? [];
                $p = $ticket->getStoragePath('protocolo/evidencia');
                if ($request->hasFile('photo_front')) $data['front'] = $this->savePhotoDirectly($request->file('photo_front'), $p, 'exterior_frente.' . $request->file('photo_front')->extension());
                if ($request->hasFile('photo_rear')) $data['rear'] = $this->savePhotoDirectly($request->file('photo_rear'), $p, 'exterior_trasera.' . $request->file('photo_rear')->extension());
                if ($request->hasFile('photo_left')) $data['left'] = $this->savePhotoDirectly($request->file('photo_left'), $p, 'exterior_izquierdo.' . $request->file('photo_left')->extension());
                if ($request->hasFile('photo_right')) $data['right'] = $this->savePhotoDirectly($request->file('photo_right'), $p, 'exterior_derecho.' . $request->file('photo_right')->extension());
                if ($request->hasFile('photo_tachometer')) $data['tachometer'] = $this->savePhotoDirectly($request->file('photo_tachometer'), $p, 'exterior_tacometro.' . $request->file('photo_tachometer')->extension());
                $data['tachometer_comment'] = $request->input('tachometer_comment');

                $protocol->update([
                    'exterior_photos' => $data,
                    'step_current'    => $nextStepFunc('reception'),
                ]);
                break;

            case 'reception':
                $hasData = !empty($protocol->reception_observations['photo']);
                $request->validate([
                    'photo'   => $hasData ? 'nullable|image|max:5120' : 'required|image|max:5120',
                    'comment' => 'required|string',
                ]);

                $data = $protocol->reception_observations ?? [];
                if ($request->hasFile('photo')) $data['photo'] = $this->savePhotoDirectly($request->file('photo'), $ticket->getStoragePath('protocolo/evidencia'), 'recepcion_evidencia.' . $request->file('photo')->extension());
                $data['comment'] = $request->input('comment');

                $protocol->update([
                    'reception_observations' => $data,
                    'step_current' => $nextStepFunc('installation'),
                ]);
                break;

            case 'installation':
                $hasData = !empty($protocol->installation_photos['photos']);
                $request->validate([
                    'photos'    => $hasData ? 'nullable|array' : 'required|array|min:1',
                    'photos.*'  => 'image|max:5120',
                    'comment'   => 'required|string',
                ]);

                $data = $protocol->installation_photos ?? ['photos' => []];
                if ($request->hasFile('photos')) {
                    $photos = [];
                    foreach ($request->file('photos') as $idx => $file) {
                        $photos[] = $this->savePhotoDirectly($file, $ticket->getStoragePath('protocolo/evidencia'), 'instalacion_' . date('His') . '_' . $idx . '.' . $file->extension());
                    }
                    $data['photos'] = array_merge($data['photos'], $photos); // Add new ones or replace? Let's just append or replace
                }
                $data['comment'] = $request->input('comment');

                $protocol->update([
                    'installation_photos' => $data,
                    'step_current' => $nextStepFunc('diagnostic'),
                ]);
                break;

            case 'diagnostic':
                $request->validate([
                    'causes'       => 'required|array|min:1',
                    'causes.*'     => 'string',
                    'comment'      => 'required|string',
                    'request_gps'  => 'nullable|boolean',
                ]);

                $needsGps = in_array('GPS dañado', $request->input('causes', []));
                $needsSim = in_array('Cambio de SIMCARD', $request->input('causes', []));
                $showsReplacementBlock = $needsGps || $needsSim;

                $isRequestingReplacement = $showsReplacementBlock ? (bool) $request->input('request_gps', 0) : false;

                if ($isRequestingReplacement) {
                    $request->validate([
                        'old_imei'        => 'required|string|max:255',
                        'replace_reason'  => 'required|string',
                        'imei_photo_path' => $needsGps ? 'required|image|max:5120' : 'nullable|image|max:5120',
                        'iccid_photo_path'=> $needsSim ? 'required|image|max:5120' : 'nullable|image|max:5120',
                    ], [
                        'imei_photo_path.required' => 'La foto del IMEI es obligatoria al solicitar reemplazar GPS.',
                        'iccid_photo_path.required' => 'La foto del ICCID es obligatoria al solicitar reemplazar SIMCARD.',
                    ]);
                }

                // Actualizar diagnóstico del protocolo
                $protocol->update([
                    'diagnostic' => [
                        'causes'      => $request->input('causes'),
                        'comment'     => $request->input('comment'),
                        'request_gps' => $isRequestingReplacement ? 1 : 0,
                    ],
                    'step_current' => $nextStepFunc($isRequestingReplacement ? 'replacement' : 'solution'),
                ]);

                // Crear solicitud de reemplazo si fue solicitado
                if ($isRequestingReplacement) {
                    TicketDeviceReplacement::create([
                        'ticket_id'        => $ticket->id,
                        'old_imei'         => $request->input('old_imei'),
                        'reason'           => $request->input('replace_reason'),
                        'imei_photo_path'  => $request->hasFile('imei_photo_path') ? $this->savePhotoDirectly($request->file('imei_photo_path'), $ticket->getStoragePath('protocolo/reemplazos'), 'solicitud_reemplazo_imei.' . $request->file('imei_photo_path')->extension()) : null,
                        'iccid_photo_path' => $request->hasFile('iccid_photo_path') ? $this->savePhotoDirectly($request->file('iccid_photo_path'), $ticket->getStoragePath('protocolo/reemplazos'), 'solicitud_reemplazo_sim.' . $request->file('iccid_photo_path')->extension()) : null,
                        'requested_by'     => Auth::id(),
                        'status'           => 'pending',
                    ]);
                }
                break;

            case 'replacement':
                $replacement = $ticket->replacement;
                abort_unless($replacement && $replacement->status === 'approved', 400, 'Reemplazo no aprobado aún.');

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

                $request->validate($rules);

                $updateData = [];
                if ($reqGps) {
                    $updateData['old_imei_visible_photo'] = $this->savePhotoDirectly($request->file('old_imei_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_imei_remover.' . $request->file('old_imei_photo')->extension());
                    $updateData['new_imei_visible_photo'] = $this->savePhotoDirectly($request->file('new_imei_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_imei_nuevo.' . $request->file('new_imei_photo')->extension());
                }
                if ($reqSim) {
                    $updateData['old_iccid_visible_photo'] = $this->savePhotoDirectly($request->file('old_iccid_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_sim_remover.' . $request->file('old_iccid_photo')->extension());
                    $updateData['new_iccid_visible_photo'] = $this->savePhotoDirectly($request->file('new_iccid_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_sim_nuevo.' . $request->file('new_iccid_photo')->extension());
                }

                if (!empty($updateData)) {
                    $replacement->update($updateData);
                }

                $protocol->update(['step_current' => $nextStepFunc('solution')]);
                break;

            case 'solution':
                $request->validate([
                    'solutions' => 'required|array|min:1',
                    'solutions.*' => 'string',
                    'comment'   => 'required|string',
                ]);

                $protocol->update([
                    'solution' => [
                        'solutions' => $request->input('solutions'),
                        'comment'   => $request->input('comment'),
                    ],
                    'step_current' => $nextStepFunc('connections'),
                ]);
                break;

            case 'connections':
                $hasData = !empty($protocol->new_connections['photos']);
                $request->validate([
                    'has_new'  => 'required|boolean',
                    'photos'   => ($request->input('has_new') && !$hasData) ? 'required|array' : 'nullable|array',
                    'photos.*' => 'image|max:30120',
                ]);

                $data = $protocol->new_connections ?? ['has_new' => 0, 'photos' => []];
                $data['has_new'] = $request->input('has_new');

                if ($request->input('has_new') && $request->hasFile('photos')) {
                    $photos = [];
                    foreach ($request->file('photos') as $idx => $file) {
                        $photos[] = $this->savePhotoDirectly($file, $ticket->getStoragePath('protocolo/evidencia'), 'conexiones_' . date('His') . '_' . $idx . '.' . $file->extension());
                    }
                    $data['photos'] = array_merge($data['photos'] ?? [], $photos);
                } elseif (!$request->input('has_new')) {
                    $data['photos'] = []; // Clear photos if they say no new
                }

                $protocol->update([
                    'new_connections' => $data,
                    'step_current' => $nextStepFunc('final'),
                ]);
                break;

            case 'final':
                $hasData = !empty($protocol->final_photos);
                $request->validate([
                    'photo_gps_location'       => $hasData && !empty($protocol->final_photos['gps_location']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                    'photo_dashboard_assembly' => $hasData && !empty($protocol->final_photos['dashboard_assembly']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                    'photo_final_tachometer'   => $hasData && !empty($protocol->final_photos['final_tachometer']) ? 'nullable|image|max:30120' : 'required|image|max:30120',
                ]);

                $data = $protocol->final_photos ?? [];
                $p = $ticket->getStoragePath('protocolo/evidencia');
                if ($request->hasFile('photo_gps_location')) $data['gps_location'] = $this->savePhotoDirectly($request->file('photo_gps_location'), $p, 'final_gps_oculto.' . $request->file('photo_gps_location')->extension());
                if ($request->hasFile('photo_dashboard_assembly')) $data['dashboard_assembly'] = $this->savePhotoDirectly($request->file('photo_dashboard_assembly'), $p, 'final_armado.' . $request->file('photo_dashboard_assembly')->extension());
                if ($request->hasFile('photo_final_tachometer')) $data['final_tachometer'] = $this->savePhotoDirectly($request->file('photo_final_tachometer'), $p, 'final_tacometro.' . $request->file('photo_final_tachometer')->extension());

                $protocol->update([
                    'final_photos' => $data,
                    'step_current' => 'completed',
                    'completed_at' => now(),
                ]);

                // Actualizar también el estado general del ticket
                $ticket->update([
                    'status'      => 'resolved',
                    'resolved_at' => now(),
                ]);

                return redirect()->route('tecnico-portal.index')->with('success', 'Ticket resuelto y protocolo completado.');

            default:
                return back()->with('error', 'Paso desconocido.');
        }

        return redirect()->route('tecnico-portal.show', $ticket)->with('success', 'Paso guardado correctamente.');
    }
}
