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
     * Iniciar el proceso de revisión de un ticket.
     */
    public function start(Ticket $ticket)
    {
        abort_unless($ticket->assigned_to === Auth::id(), 403, 'No tienes acceso a este ticket.');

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
        abort_unless($ticket->assigned_to === Auth::id(), 403);
        $protocol = $ticket->protocol;
        abort_unless($protocol, 400, 'El protocolo no ha sido iniciado.');

        $step = $request->input('step');

        // Prevenir envío de pasos en desorden o fuera de secuencia
        if ($step !== $protocol->step_current) {
            return back()->with('error', 'Paso incorrecto o fuera de secuencia.');
        }

        switch ($step) {
            case 'exterior':
                $request->validate([
                    'photo_front'        => 'required|image|max:5120',
                    'photo_rear'         => 'required|image|max:5120',
                    'photo_left'         => 'required|image|max:5120',
                    'photo_right'        => 'required|image|max:5120',
                    'photo_tachometer'   => 'nullable|image|max:5120',
                    'tachometer_comment' => 'nullable|string|max:255',
                ]);

                $data = [
                    'front'              => $request->file('photo_front')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                    'rear'               => $request->file('photo_rear')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                    'left'               => $request->file('photo_left')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                    'right'              => $request->file('photo_right')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                    'tachometer'         => $request->hasFile('photo_tachometer') ? $request->file('photo_tachometer')->store($ticket->getStoragePath('protocolo/evidencia'), 'public') : null,
                    'tachometer_comment' => $request->input('tachometer_comment'),
                ];

                $protocol->update([
                    'exterior_photos' => $data,
                    'step_current'    => 'reception',
                ]);
                break;

            case 'reception':
                $request->validate([
                    'photo'   => 'required|image|max:5120',
                    'comment' => 'required|string',
                ]);

                $protocol->update([
                    'reception_observations' => [
                        'photo'   => $request->file('photo')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                        'comment' => $request->input('comment'),
                    ],
                    'step_current' => 'installation',
                ]);
                break;

            case 'installation':
                $request->validate([
                    'photos'    => 'required|array|min:1',
                    'photos.*'  => 'image|max:5120',
                    'comment'   => 'required|string',
                ]);

                $photos = [];
                foreach ($request->file('photos') as $file) {
                    $photos[] = $file->store($ticket->getStoragePath('protocolo/evidencia'), 'public');
                }

                $protocol->update([
                    'installation_photos' => [
                        'photos'  => $photos,
                        'comment' => $request->input('comment'),
                    ],
                    'step_current' => 'diagnostic',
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
                    'step_current' => $isRequestingReplacement ? 'replacement' : 'solution',
                ]);

                // Crear solicitud de reemplazo si fue solicitado
                if ($isRequestingReplacement) {
                    TicketDeviceReplacement::create([
                        'ticket_id'        => $ticket->id,
                        'old_imei'         => $request->input('old_imei'),
                        'reason'           => $request->input('replace_reason'),
                        'imei_photo_path'  => $request->hasFile('imei_photo_path') ? $request->file('imei_photo_path')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public') : null,
                        'iccid_photo_path' => $request->hasFile('iccid_photo_path') ? $request->file('iccid_photo_path')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public') : null,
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
                    $updateData['old_imei_visible_photo'] = $request->file('old_imei_photo')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public');
                    $updateData['new_imei_visible_photo'] = $request->file('new_imei_photo')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public');
                }
                if ($reqSim) {
                    $updateData['old_iccid_visible_photo'] = $request->file('old_iccid_photo')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public');
                    $updateData['new_iccid_visible_photo'] = $request->file('new_iccid_photo')->store($ticket->getStoragePath('protocolo/reemplazos'), 'public');
                }

                if (!empty($updateData)) {
                    $replacement->update($updateData);
                }

                $protocol->update(['step_current' => 'solution']);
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
                    'step_current' => 'connections',
                ]);
                break;

            case 'connections':
                $request->validate([
                    'has_new'  => 'required|boolean',
                    'photos'   => 'required_if:has_new,1|array',
                    'photos.*' => 'image|max:30120',
                ]);

                $photos = [];
                if ($request->input('has_new') && $request->hasFile('photos')) {
                    foreach ($request->file('photos') as $file) {
                        $photos[] = $file->store($ticket->getStoragePath('protocolo/evidencia'), 'public');
                    }
                }

                $protocol->update([
                    'new_connections' => [
                        'has_new' => $request->input('has_new'),
                        'photos'  => $photos,
                    ],
                    'step_current' => 'final',
                ]);
                break;

            case 'final':
                $request->validate([
                    'photo_gps_location'       => 'required|image|max:30120',
                    'photo_dashboard_assembly' => 'required|image|max:30120',
                    'photo_final_tachometer'   => 'required|image|max:30120',
                ]);

                $protocol->update([
                    'final_photos' => [
                        'gps_location'       => $request->file('photo_gps_location')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                        'dashboard_assembly' => $request->file('photo_dashboard_assembly')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                        'final_tachometer'   => $request->file('photo_final_tachometer')->store($ticket->getStoragePath('protocolo/evidencia'), 'public'),
                    ],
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
