<?php

namespace App\Http\Controllers;

use App\Helpers\StatusBadge;
use App\Http\Requests\Ticket\AddMessageTicketRequest;
use App\Http\Requests\Ticket\RejectProtocolTicketRequest;
use App\Http\Requests\Ticket\RejectReplacementTicketRequest;
use App\Http\Requests\Ticket\ReportPdfTicketRequest;
use App\Http\Requests\Ticket\StoreAttachmentTicketRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Requests\Ticket\ValidateCloseTicketRequest;
use App\Models\Client;
use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\MediaService;
use App\Services\TicketReplacementService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    // ─── Listado Principal y Tabla de Datos ───────────────────────────
    public function index(Request $request)
    {
        // La lógica de AJAX se movió a App\Http\Controllers\Api\TicketApiController

        $stats = [
            'total' => Ticket::count(),
            'open' => Ticket::whereIn('status', ['open', 'reopened'])->count(),
            'active' => Ticket::whereIn('status', ['in_progress', 'waiting_client', 'planned_review'])->count(),
            'resolved' => Ticket::whereIn('status', ['resolved', 'closed'])->count(),
            'urgent' => Ticket::where('priority', 'urgent')->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
        ];

        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;
        $revisionTypes = ['Domicilio', 'Financiera'];
        $clients = Client::where('is_active', true)->orderBy('name')->get();

        return view('pages.tickets.index', compact('stats', 'users', 'statuses', 'priorities', 'revisionTypes', 'clients') + ['title' => 'Gestión de Tickets']);
    }

    // ─── Creación y Guardado de Tickets ───────────────────────────────
    public function create()
    {
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;
        $revisionTypes = ['Domicilio', 'Financiera'];
        $gpsDevices = GpsDevice::where('status', 'campo')->orWhere('status', 'stock')->orderBy('imei')->get(['id', 'imei', 'model']);
        $distributionPoints = DistributionPoint::orderBy('name')->get();

        return view('pages.tickets.create', compact('users', 'statuses', 'priorities', 'gpsDevices', 'distributionPoints', 'revisionTypes') + ['title' => 'Nuevo Ticket']);
    }

    public function checkPlateHistory(Request $request)
    {
        $plate = strtoupper(trim($request->plate));
        if (! $plate) {
            return response()->json(['count' => 0]);
        }

        $count = Ticket::where('vehicle_plate', $plate)->count();
        $lastTicket = Ticket::where('vehicle_plate', $plate)->latest()->first();
        $localizedStatus = $lastTicket ? (Ticket::STATUSES[$lastTicket->status] ?? $lastTicket->status) : null;

        $installation = InstallationLog::where('vehicle_plate', $plate)->latest()->first();

        return response()->json([
            'count' => $count,
            'last_ticket_id' => $lastTicket?->id,
            'last_subject' => $lastTicket ? Str::limit($lastTicket->subject, 50) : null,
            'last_date' => $lastTicket ? format_date($lastTicket->created_at, false) : null,
            'last_status' => $localizedStatus,
            'history_url' => route('tickets.index', ['vehicle_plate' => $plate]),
            // Vehicle details from installation log
            'vehicle_model' => $installation?->vehicle_model,
            'imei' => $installation?->imei,
            'client_name' => $installation?->client_name,
        ]);
    }

    public function store(StoreTicketRequest $request, TicketService $service)
    {
        $validated = $request->validated();

        $evidence = $request->file('evidence');
        unset($validated['evidence']);

        $imagePathFile = $request->file('image_path');
        unset($validated['image_path']);

        $service->createTicket($validated, $evidence, $imagePathFile);

        return redirect()->route('tickets.index')->with('success', 'Ticket creado correctamente.');
    }

    // ─── Endpoints para Actualizaciones en Tiempo Real (Polling) ──────
    public function checkIndexUpdates(Request $request)
    {
        $lastChecked = $request->get('last_checked');
        if (! $lastChecked) {
            return response()->json(['has_updates' => false, 'timestamp' => now()->toDateTimeString()]);
        }

        // Verificamos si algún ticket se creó o actualizó desde nuestro último chequeo
        $hasUpdates = Ticket::where('updated_at', '>', $lastChecked)->exists();

        return response()->json([
            'has_updates' => $hasUpdates,
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    public function checkUpdates(Request $request, Ticket $ticket)
    {
        // La política 'TicketPolicy' delega automáticamente el acceso de solo Administradores, Supervisores, Creador o Técnico Asignado
        if ($request->user()->cannot('view', $ticket)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $lastMessageId = $request->get('last_message_id', 0);
        $currentStatus = $request->get('current_status', '');

        // Los técnicos solo ven mensajes externos; admins/supervisores ven todos
        $isTechnician = $ticket->assigned_to === $request->user()->id
            && ! $request->user()->role?->permissions->contains('slug', 'tickets.edit');

        $newMessagesQuery = $ticket->messages()
            ->with(['user'])
            ->where('id', '>', $lastMessageId)
            ->orderBy('id', 'asc');

        $newMessages = $newMessagesQuery->get();

        $html = '';
        $correctionMessage = null;
        if ($newMessages->isNotEmpty()) {
            $html = view('pages.tickets.partials.messages', [
                'messages' => $newMessages,
                'ticket' => $ticket,
                'canDeleteMessages' => $request->user()->hasPermission('tickets.delete_message'),
            ])->render();

            // Buscar si alguno de los mensajes nuevos es una solicitud de corrección
            $lastMsg = $newMessages->last();
            if ($lastMsg->message !== null && Str::startsWith($lastMsg->message, 'CORRECCIÓN SOLICITADA')) {
                $correctionMessage = $lastMsg->message;
            }
        }

        $statusChanged = $ticket->status !== $currentStatus;
        $statusHtml = '';
        if ($statusChanged) {
            $statusHtml = StatusBadge::render($ticket->status);
        }

        // --- Dynamic Protocol & Replacement Render ---
        $protocolUpdatedClient = (string) $request->get('protocol_updated_at', '');
        $replacementUpdatedClient = (string) $request->get('replacement_updated_at', '');

        $protocolUpdated = false;
        $protocolHtml = '';
        $newProtocolTime = '';

        if ($ticket->protocol) {
            $serverProtocolTime = $ticket->protocol->updated_at?->toIso8601String() ?? '';
            if ($serverProtocolTime !== $protocolUpdatedClient) {
                $protocolUpdated = true;
                $newProtocolTime = $serverProtocolTime;
                $protocolHtml = view('pages.tickets.partials.protocol_details', ['ticket' => $ticket])->render();
            }
        } elseif ($protocolUpdatedClient !== '') {
            $protocolUpdated = true;
        }

        $replacementUpdated = false;
        $replacementHtml = '';
        $newReplacementTime = '';

        if ($ticket->replacement) {
            $serverReplacementTime = $ticket->replacement->updated_at?->toIso8601String() ?? '';
            if ($serverReplacementTime !== $replacementUpdatedClient) {
                $replacementUpdated = true;
                $newReplacementTime = $serverReplacementTime;
                $replacementHtml = view('pages.tickets.partials.replacement_details', ['ticket' => $ticket])->render();
            }
        } elseif ($replacementUpdatedClient !== '') {
            $replacementUpdated = true;
            $replacementHtml = view('pages.tickets.partials.replacement_details', ['ticket' => $ticket])->render();
        }

        return response()->json([
            'has_new_messages' => $newMessages->isNotEmpty(),
            'correction_requested' => $correctionMessage !== null,
            'correction_message' => $correctionMessage,
            'html' => $html,
            'latest_id' => $newMessages->last()?->id ?? $lastMessageId,
            'status_changed' => $statusChanged,
            'new_status' => $ticket->status,
            'status_html' => $statusHtml,
            'protocol_updated' => $protocolUpdated,
            'protocol_html' => $protocolHtml,
            'protocol_updated_at' => $newProtocolTime,
            'replacement_updated' => $replacementUpdated,
            'replacement_html' => $replacementHtml,
            'replacement_updated_at' => $newReplacementTime,
        ]);
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'assignedTo', 'protocol', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy', 'replacement.oldGps', 'replacement.newGps']);
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;
        $revisionTypes = ['Domicilio', 'Financiera'];
        $clients = Client::where('is_active', true)->orderBy('name')->get();
        $distributionPoints = DistributionPoint::orderBy('name')->get();

        return view('pages.tickets.show', compact('ticket', 'users', 'statuses', 'priorities', 'revisionTypes', 'clients', 'distributionPoints') + ['title' => 'Ticket #'.substr($ticket->uuid, 0, 8)]);
    }

    // ─── Actualización de Estado y Asignación ─────────────────────────
    public function update(UpdateTicketRequest $request, Ticket $ticket, TicketService $service)
    {
        $validated = $request->validated();

        $evidence = $request->file('evidence');
        $closureReason = $validated['closure_reason'] ?? null;

        unset($validated['evidence'], $validated['closure_reason']);

        $service->updateTicket($ticket, $validated, $evidence, $closureReason);

        return back()->with('success', 'Ticket actualizado.');
    }

    // ─── Añadir Mensajes y Evidencias ─────────────────────────────────
    public function addMessage(AddMessageTicketRequest $request, Ticket $ticket)
    {

        $paths = [];
        $descriptions = [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $i => $file) {
                $paths[] = app(MediaService::class)->savePublicly(
                    $file,
                    $ticket->getStoragePath('mensajes'),
                    'adjunto_'.date('His').'_'.$i.'.'.$file->extension()
                );
                $descriptions[] = $request->input('attachment_descriptions.'.$i, '');
            }
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => $request->message,
            'is_internal' => $request->boolean('is_internal'),
            'attachment_paths' => $paths ?: null,
            'attachment_descriptions' => $descriptions ?: null,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Respuesta agregada correctamente.',
            ]);
        }

        return back()->with('success', 'Respuesta agregada.');
    }

    // ─── Actualizar Mensaje del Chat ───────────────────────────────────
    public function updateMessage(Request $request, Ticket $ticket, TicketMessage $message)
    {
        abort_if($message->ticket_id !== $ticket->id, 404);

        if ($message->user_id !== Auth::id() && ! Auth::user()->hasPermission('tickets.delete_message')) {
            abort(403, 'No tienes permiso para editar este mensaje.');
        }

        $request->validate([
            'message' => 'required|string',
        ]);

        $message->update([
            'message' => $request->message,
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Mensaje actualizado correctamente.');
    }

    // ─── Eliminar Mensaje del Chat (Solo Admin) ───────────────────────
    public function deleteMessage(Ticket $ticket, TicketMessage $message)
    {
        abort_if($message->ticket_id !== $ticket->id, 404);

        $message->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Mensaje eliminado correctamente.');
    }

    // ─── Reabrir Ticket ───────────────────────────────────────────────
    public function reopen(Ticket $ticket)
    {
        abort_unless($ticket->canBeReopened(), 403, 'Este ticket no puede reabrirse.');

        $ticket->update([
            'status' => 'reopened',
            'reopened_at' => now(),
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => 'Ticket reabierto por '.Auth::user()->name.'.',
            'is_internal' => true,
        ]);

        return back()->with('success', 'Ticket reabierto.');
    }

    // ─── Aprobar / Rechazar Reemplazo de GPS ──────────────────────────
    public function approveReplacement(Ticket $ticket, TicketReplacementService $service)
    {
        try {
            $service->approve($ticket);

            return back()->with('success', 'Reemplazo de GPS aprobado.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function rejectReplacement(RejectReplacementTicketRequest $request, Ticket $ticket, TicketReplacementService $service)
    {
        try {
            $service->reject($ticket, $request->rejection_reason);

            return back()->with('success', 'Solicitud de reemplazo rechazada.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // ─── Generación de PDF: Ticket Individual ─────────────────────────
    public function generatePdf(Ticket $ticket)
    {
        $ticket->load([
            'user',
            'assignedTo',
            'protocol',
            'messages.user',
            'replacement.requestedBy',
            'replacement.approvedBy',
            'replacement.oldGps',
            'replacement.newGps',

            'gpsDevice.equipmentModel.brand',
            'distributionPoint',
        ]);

        $appName = app_setting('app_name', config('app.name'));
        $logoPath = app_setting('login_logo', app_setting('logo_path', app_setting('app_logo')));

        $statusLabel = Ticket::STATUSES[$ticket->status] ?? $ticket->status;
        $priorityLabel = Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority;
        $vehicleModel = $ticket->vehicle_model ?? '—';
        $distributionPointName = $ticket->distributionPoint?->name ?? '—';

        return view('pages.tickets.pdf.ticket', compact(
            'ticket',
            'appName',
            'logoPath',
            'statusLabel',
            'priorityLabel',
            'vehicleModel',
            'distributionPointName'
        ));
    }

    // ─── Generación de PDF: Reporte por Rango de Fechas ───────────────
    public function reportPdf(ReportPdfTicketRequest $request)
    {

        $tickets = Ticket::with(['user', 'assignedTo', 'protocol'])
            ->whereDate('created_at', '>=', $request->from_date)
            ->whereDate('created_at', '<=', $request->to_date)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->get();

        $diagnostics = [];
        foreach ($tickets as $t) {
            if ($t->protocol && ! empty($t->protocol->diagnostic['causes'])) {
                foreach ($t->protocol->diagnostic['causes'] as $cause) {
                    if (! isset($diagnostics[$cause])) {
                        $diagnostics[$cause] = 0;
                    }
                    $diagnostics[$cause]++;
                }
            } else {
                $cause = in_array($t->status, ['resolved', 'closed']) ? 'Gestión Administrativa / Remota' : 'Pendiente de Revisión';
                if (! isset($diagnostics[$cause])) {
                    $diagnostics[$cause] = 0;
                }
                $diagnostics[$cause]++;
            }
        }

        $appName = app_setting('app_name', config('app.name'));
        $logoPath = app_setting('login_logo', app_setting('logo_path', app_setting('app_logo')));

        $stats = [
            'status' => $tickets->groupBy('status')->map->count(),
            'priority' => $tickets->groupBy('priority')->map->count(),
            'technicians' => $tickets->groupBy(function ($t) {
                return $t->assignedTo ? $t->assignedTo->name : 'Sin Asignar';
            })->map->count(),
            'ranking' => $tickets->whereIn('status', ['resolved', 'closed'])
                ->groupBy(function ($t) {
                    return $t->assignedTo ? $t->assignedTo->name : 'Sin Asignar';
                })
                ->map->count()
                ->sortDesc(),
            'diagnostics' => $diagnostics,
            'total' => $tickets->count(),
        ];

        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;

        return view('pages.tickets.pdf.report', compact('tickets', 'appName', 'logoPath', 'request', 'stats', 'statuses', 'priorities'));
    }

    public function validateAndClose(ValidateCloseTicketRequest $request, Ticket $ticket)
    {
        $photoPath = null;
        if ($request->hasFile('validation_photo')) {
            $photoPath = app(MediaService::class)->savePublicly(
                $request->file('validation_photo'),
                $ticket->getStoragePath('validacion_admin'),
                'validacion_cierre_'.date('His').'.'.$request->file('validation_photo')->extension()
            );
        }

        // Crea el mensaje visible simulado como el cierre y validación
        $ticket->messages()->create([
            'user_id' => Auth::id(),
            'message' => 'TICKET VALIDADO Y CERRADO. '.($request->message ?? ''),
            'is_internal' => false,
            'attachment_paths' => $photoPath ? [$photoPath] : null,
            'attachment_descriptions' => $photoPath ? ['Captura de Validación GPS en Plataforma'] : null,
        ]);

        // Elimina los mensajes internos para ahorrar espacio antes de cerrar
        $ticket->messages()->where('is_internal', true)->delete();

        $ticket->update(['status' => 'closed']);

        // Crear o actualizar el protocolo con los datos proporcionados por el Admin
        $protocol = $ticket->protocol()->firstOrCreate([]);

        $updateData = [
            'step_current' => 'completed',
            'completed_at' => $protocol->completed_at ?? now(),
        ];

        if ($request->has('diagnostic_causes') && count($request->input('diagnostic_causes', [])) > 0) {
            $updateData['diagnostic'] = [
                'causes' => $request->input('diagnostic_causes', []),
                'comment' => $request->input('diagnostic_comment'),
                'request_gps' => $protocol->diagnostic['request_gps'] ?? '0',
                'request_sim' => $protocol->diagnostic['request_sim'] ?? '0',
            ];
        }

        if (! ($protocol->step_current === 'completed' && ! $request->has('solution_applied'))) {
            $updateData['solution'] = [
                'solutions' => $request->input('solution_applied', $protocol->solution['solutions'] ?? []),
                'comment' => $request->input('message') ?? ($protocol->solution['comment'] ?? ''),
            ];
        }

        $protocol->update($updateData);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ticket validado y cerrado correctamente.',
            ]);
        }

        return back()->with('success', 'El ticket ha sido validado y cerrado correctamente con la foto adjunta.');
    }

    public function rejectProtocol(RejectProtocolTicketRequest $request, Ticket $ticket)
    {

        if ($ticket->protocol) {
            $ticket->protocol->update(['step_current' => $request->step_to_return]);
        }

        // NO MOSTRARA EN PDF
        // Crear nota interna para que el técnico sepa qué corregir
        $ticket->messages()->create([
            'user_id' => Auth::id(),
            'message' => 'CORRECCIÓN SOLICITADA ('.strtoupper($request->step_to_return).'): '.$request->message,
            'is_internal' => true,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Protocolo devuelto para corrección.',
            ]);
        }

        return back()->with('success', 'Protocolo devuelto al técnico para corrección.');
    }

    // ─── Actualizar Comentario del Protocolo ─────────────────────────
    public function updateProtocolComment(Request $request, Ticket $ticket, $field)
    {
        $request->validate(['message' => 'nullable|string']);

        if (! $request->user()->isAdmin() && ! $request->user()->hasPermission('tickets.edit')) {
            abort(403, 'No tienes permiso para editar este protocolo.');
        }

        $protocol = $ticket->protocol;
        if (! $protocol) {
            abort(404, 'Protocolo no encontrado.');
        }

        $fieldsMap = [
            'tachometer' => ['column' => 'exterior_photos', 'key' => 'tachometer_comment'],
            'functionality' => ['column' => 'functionality_check', 'key' => 'observations'],
            'reception' => ['column' => 'reception_observations', 'key' => 'comment'],
            'installation' => ['column' => 'installation_photos', 'key' => 'comment'],
            'diagnostic' => ['column' => 'diagnostic', 'key' => 'comment'],
            'solution' => ['column' => 'solution', 'key' => 'comment'],
        ];

        if (! array_key_exists($field, $fieldsMap)) {
            abort(400, 'Campo inválido.');
        }

        $column = $fieldsMap[$field]['column'];
        $key = $fieldsMap[$field]['key'];

        $data = $protocol->{$column} ?? [];
        $data[$key] = $request->message;

        $protocol->{$column} = $data;
        $protocol->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Comentario actualizado correctamente.',
            ]);
        }

        return back()->with('success', 'Comentario actualizado correctamente.');
    }

    // ─── Añadir Adjunto a Mensaje Interno ─────────────────────────────
    public function storeAttachment(StoreAttachmentTicketRequest $request, Ticket $ticket)
    {

        $msg = TicketMessage::where('ticket_id', $ticket->id)->findOrFail($request->message_id);

        if ($request->hasFile('attachment')) {
            $path = app(MediaService::class)->savePublicly(
                $request->file('attachment'),
                $ticket->getStoragePath('mensajes'),
                'adjunto_extra_'.date('His').'.'.$request->file('attachment')->extension()
            );

            $paths = $msg->attachment_paths ?? [];
            $paths[] = $path;

            $descs = $msg->attachment_descriptions ?? [];
            $descs[] = 'Adjunto';

            $msg->attachment_paths = $paths;
            $msg->attachment_descriptions = $descs;
            $msg->save();
        }

        return back()->with('success', 'Archivo adjuntado correctamente al mensaje interno.');
    }

    // ─── Eliminar Ticket ──────────────────────────────────────────────
    public function destroy(Ticket $ticket)
    {
        $ticket->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Ticket eliminado correctamente.',
            ]);
        }

        return redirect()->route('tickets.index')->with('success', 'Ticket eliminado.');
    }
}
