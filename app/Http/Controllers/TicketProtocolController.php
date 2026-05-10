<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketDeviceReplacement;
use App\Models\TicketProtocol;
use Illuminate\Support\Facades\Auth;

class TicketProtocolController extends Controller
{
    /**
     * Iniciar el proceso de revisión de un ticket.
     */
    public function start(Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->isAdmin(), 403, 'No tienes acceso a este ticket.');

        if (! $ticket->protocol) {
            TicketProtocol::create([
                'ticket_id' => $ticket->id,
                'started_at' => now(),
                'step_current' => 'exterior',
            ]);

            $ticket->update(['status' => 'revision_process']);
        }

        return redirect()->route('tecnico-portal.show', $ticket)->with('success', 'Proceso de revisión iniciado.');
    }

    /**
     * Procesar los datos enviados en cada paso del protocolo.
     */
    public function storeStep(\App\Http\Requests\StoreProtocolStepRequest $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->isAdmin(), 403, 'No tienes acceso a este ticket.');
        $protocol = $ticket->protocol;
        abort_unless($protocol, 400, 'El protocolo no ha sido iniciado.');

        $step = $request->input('step');

        $step = $request->input('step');

        $stepsOrder = ['exterior', 'functionality', 'reception', 'installation', 'diagnostic', 'replacement', 'solution', 'connections', 'final', 'completed'];
        $currentIndex = array_search($protocol->step_current, $stepsOrder);
        $requestIndex = array_search($step, $stepsOrder);

        // Prevenir envío de pasos futuros no alcanzados
        if ($requestIndex > $currentIndex) {
            return back()->with('error', 'Paso incorrecto o fuera de secuencia.');
        }

        // Helper para avanzar el paso global solo si corresponde
        $nextStepFunc = function ($targetStep) use ($protocol, $stepsOrder, $currentIndex) {
            $targetIndex = array_search($targetStep, $stepsOrder);
            if ($targetIndex > $currentIndex) {
                return $targetStep;
            }

            return $protocol->step_current; // Mantener el progreso actual
        };

        switch ($step) {
            case 'exterior':
                $data = $protocol->exterior_photos ?? [];
                $p = $ticket->getStoragePath('protocolo/evidencia');
                if ($request->hasFile('photo_front')) {
                    $data['front'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_front'), $p, 'exterior_frente.'.$request->file('photo_front')->extension());
                }
                if ($request->hasFile('photo_rear')) {
                    $data['rear'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_rear'), $p, 'exterior_trasera.'.$request->file('photo_rear')->extension());
                }
                if ($request->hasFile('photo_left')) {
                    $data['left'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_left'), $p, 'exterior_izquierdo.'.$request->file('photo_left')->extension());
                }
                if ($request->hasFile('photo_right')) {
                    $data['right'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_right'), $p, 'exterior_derecho.'.$request->file('photo_right')->extension());
                }
                if ($request->hasFile('photo_tachometer')) {
                    $data['tachometer'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_tachometer'), $p, 'exterior_tacometro.'.$request->file('photo_tachometer')->extension());
                }
                $data['tachometer_comment'] = $request->input('tachometer_comment');

                $protocol->update([
                    'exterior_photos' => $data,
                    'step_current' => $nextStepFunc('functionality'),
                ]);
                break;

            case 'functionality':
                $protocol->update([
                    'functionality_check' => $request->only([
                        'ac_works',
                        'lights_works',
                        'windows_works',
                        'camera_works',
                        'screen_works',
                        'radio_works',
                        'observations',
                    ]),
                    'step_current' => $nextStepFunc('reception'),
                ]);
                break;

            case 'reception':
                $data = $protocol->reception_observations ?? [];
                if ($request->hasFile('photo')) {
                    $data['photo'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo'), $ticket->getStoragePath('protocolo/evidencia'), 'recepcion_evidencia.'.$request->file('photo')->extension());
                }
                $data['comment'] = $request->input('comment');

                $protocol->update([
                    'reception_observations' => $data,
                    'step_current' => $nextStepFunc('installation'),
                ]);
                break;

            case 'installation':
                $data = $protocol->installation_photos ?? ['photos' => []];
                if ($request->hasFile('photos') || $request->hasFile('photo_inst_1') || $request->hasFile('photo_inst_2') || $request->hasFile('photo_inst_3')) {
                    $photos = [];
                    // Manejar formato múltiple antiguo
                    if ($request->hasFile('photos')) {
                        foreach ($request->file('photos') as $idx => $file) {
                            $photos[] = app(\App\Services\MediaService::class)->savePublicly($file, $ticket->getStoragePath('protocolo/evidencia'), 'instalacion_'.date('His').'_'.$idx.'.'.$file->extension());
                        }
                    }
                    // Manejar nuevos campos individuales del diseño premium
                    foreach (['photo_inst_1', 'photo_inst_2', 'photo_inst_3'] as $idx => $field) {
                        if ($request->hasFile($field)) {
                            $photos[] = app(\App\Services\MediaService::class)->savePublicly($request->file($field), $ticket->getStoragePath('protocolo/evidencia'), 'instalacion_premium_'.date('His').'_'.$idx.'.'.$request->file($field)->extension());
                        }
                    }
                    $data['photos'] = array_merge($data['photos'], $photos);
                }
                $data['comment'] = $request->input('comment');

                $protocol->update([
                    'installation_photos' => $data,
                    'step_current' => $nextStepFunc('diagnostic'),
                ]);
                break;

            case 'diagnostic':
                $needsGps = in_array('GPS dañado', current($request->only('causes')) ?: []);
                $needsSim = in_array('Cambio de SIMCARD', current($request->only('causes')) ?: []);
                $showsReplacementBlock = $needsGps || $needsSim;

                $isRequestingReplacement = $showsReplacementBlock ? (bool) $request->input('request_gps', 0) : false;

                // Actualizar diagnóstico del protocolo
                $protocol->update([
                    'diagnostic' => [
                        'causes' => $request->input('causes'),
                        'comment' => $request->input('comment'),
                        'request_gps' => $isRequestingReplacement ? 1 : 0,
                    ],
                    'step_current' => $nextStepFunc($isRequestingReplacement ? 'replacement' : 'solution'),
                ]);

                // Crear solicitud de reemplazo si fue solicitado
                if ($isRequestingReplacement) {
                    TicketDeviceReplacement::create([
                        'ticket_id' => $ticket->id,
                        'old_imei' => $request->input('old_imei'),
                        'reason' => $request->input('replace_reason'),
                        'imei_photo_path' => $request->hasFile('imei_photo_path') ? app(\App\Services\MediaService::class)->savePublicly($request->file('imei_photo_path'), $ticket->getStoragePath('protocolo/reemplazos'), 'solicitud_reemplazo_imei.'.$request->file('imei_photo_path')->extension()) : null,
                        'iccid_photo_path' => $request->hasFile('iccid_photo_path') ? app(\App\Services\MediaService::class)->savePublicly($request->file('iccid_photo_path'), $ticket->getStoragePath('protocolo/reemplazos'), 'solicitud_reemplazo_sim.'.$request->file('iccid_photo_path')->extension()) : null,
                        'requested_by' => Auth::id(),
                        'status' => 'pending',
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

                $updateData = [];
                if ($reqGps) {
                    $updateData['old_imei_visible_photo'] = app(\App\Services\MediaService::class)->savePublicly($request->file('old_imei_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_imei_remover.'.$request->file('old_imei_photo')->extension());
                    $updateData['new_imei_visible_photo'] = app(\App\Services\MediaService::class)->savePublicly($request->file('new_imei_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_imei_nuevo.'.$request->file('new_imei_photo')->extension());
                }
                if ($reqSim) {
                    $updateData['old_iccid_visible_photo'] = app(\App\Services\MediaService::class)->savePublicly($request->file('old_iccid_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_sim_remover.'.$request->file('old_iccid_photo')->extension());
                    $updateData['new_iccid_visible_photo'] = app(\App\Services\MediaService::class)->savePublicly($request->file('new_iccid_photo'), $ticket->getStoragePath('protocolo/reemplazos'), 'reemplazo_sim_nuevo.'.$request->file('new_iccid_photo')->extension());
                }

                if (! empty($updateData)) {
                    $replacement->update($updateData);
                }

                $protocol->update(['step_current' => $nextStepFunc('solution')]);
                break;

            case 'solution':
                $protocol->update([
                    'solution' => [
                        'solutions' => $request->input('solutions'),
                        'comment' => $request->input('comment'),
                    ],
                    'step_current' => $nextStepFunc('connections'),
                ]);
                break;

            case 'connections':
                $data = $protocol->new_connections ?? ['has_new' => 0, 'photos' => []];
                $data['has_new'] = $request->input('has_new');

                if ($request->input('has_new')) {
                    $photos = [];
                    // Antiguo múltiple
                    if ($request->hasFile('photos')) {
                        foreach ($request->file('photos') as $idx => $file) {
                            $photos[] = app(\App\Services\MediaService::class)->savePublicly($file, $ticket->getStoragePath('protocolo/evidencia'), 'conexiones_'.date('His').'_'.$idx.'.'.$file->extension());
                        }
                    }
                    // Nuevos individuales
                    foreach (['photo_conn_1', 'photo_conn_2'] as $idx => $field) {
                        if ($request->hasFile($field)) {
                            $photos[] = app(\App\Services\MediaService::class)->savePublicly($request->file($field), $ticket->getStoragePath('protocolo/evidencia'), 'conexiones_premium_'.date('His').'_'.$idx.'.'.$request->file($field)->extension());
                        }
                    }

                    if (! empty($photos)) {
                        $data['photos'] = array_merge($data['photos'] ?? [], $photos);
                    }
                } elseif (! $request->input('has_new')) {
                    $data['photos'] = []; // Clear photos if they say no new
                }

                $protocol->update([
                    'new_connections' => $data,
                    'step_current' => $nextStepFunc('final'),
                ]);
                break;

            case 'final':
                $data = $protocol->final_photos ?? [];
                $p = $ticket->getStoragePath('protocolo/evidencia');
                if ($request->hasFile('photo_gps_location')) {
                    $data['gps_location'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_gps_location'), $p, 'final_gps_oculto.'.$request->file('photo_gps_location')->extension());
                }
                if ($request->hasFile('photo_dashboard_assembly')) {
                    $data['dashboard_assembly'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_dashboard_assembly'), $p, 'final_armado.'.$request->file('photo_dashboard_assembly')->extension());
                }
                if ($request->hasFile('photo_final_tachometer')) {
                    $data['final_tachometer'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_final_tachometer'), $p, 'final_tacometro.'.$request->file('photo_final_tachometer')->extension());
                }
                if ($request->hasFile('photo_cabin')) {
                    $data['cabin'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_cabin'), $p, 'final_cabina.'.$request->file('photo_cabin')->extension());
                }
                if ($request->hasFile('photo_final_front')) {
                    $data['final_front'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_final_front'), $p, 'final_exterior_frente.'.$request->file('photo_final_front')->extension());
                }
                if ($request->hasFile('photo_final_rear')) {
                    $data['final_rear'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_final_rear'), $p, 'final_exterior_atras.'.$request->file('photo_final_rear')->extension());
                }
                if ($request->hasFile('photo_final_left')) {
                    $data['final_left'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_final_left'), $p, 'final_exterior_izq.'.$request->file('photo_final_left')->extension());
                }
                if ($request->hasFile('photo_final_right')) {
                    $data['final_right'] = app(\App\Services\MediaService::class)->savePublicly($request->file('photo_final_right'), $p, 'final_exterior_der.'.$request->file('photo_final_right')->extension());
                }

                $protocol->update([
                    'final_photos' => $data,
                    'step_current' => 'completed',
                    'completed_at' => now(),
                ]);

                // Actualizar también el estado general del ticket
                $ticket->update([
                    'status' => 'resolved',
                    'resolved_at' => now(),
                ]);

                return redirect()->route('tecnico-portal.index')->with('success', 'Ticket resuelto y protocolo completado.');

            default:
                return back()->with('error', 'Paso desconocido.');
        }

        return redirect()->route('tecnico-portal.show', $ticket)->with('success', 'Paso guardado correctamente.');
    }
}
