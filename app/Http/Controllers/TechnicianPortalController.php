<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ClientInventory;
use App\Models\Commission;
use App\Models\CrmExternalDevice;
use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use App\Models\InstallationDocument;
use App\Models\InstallationLog;
use App\Models\SensorDocumentInstallation;
use App\Models\SimCard;
use App\Models\Task;
use App\Models\TaskItem;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\MediaService;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TechnicianPortalController extends Controller
{
    /**
     * The technician's new dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $activeStatuses = ['open', 'reopened', 'in_progress', 'waiting_client', 'planned_review', 'revision_process'];

        // Stats
        $activeTicketsCount = Ticket::where('assigned_to', $user->id)
            ->whereIn('status', $activeStatuses)
            ->count();

        $pendingCommissions = Commission::where('user_id', $user->id)
            ->where('client_paid', false)
            ->sum('amount');

        $gpsProgrammedToday = GpsDevice::where('programmed_by', $user->id)
            ->whereDate('programmed_at', today())
            ->count();

        // Recent activity
        $recentTickets = Ticket::where('assigned_to', $user->id)
            ->whereIn('status', $activeStatuses)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return view('pages.portal-tecnico.dashboard', compact(
            'activeTicketsCount',
            'pendingCommissions',
            'gpsProgrammedToday',
            'recentTickets',
            'user'
        ) + ['title' => 'Dashboard Técnico']);
    }

    public function tasksIndex(Request $request)
    {
        $user = Auth::user();
        $tasks = Task::whereHas('technicians', function ($query) use ($user) {
            $query->where('users.id', $user->id);
        })->latest()->get();

        return view('pages.portal-tecnico.tasks.index', compact('tasks') + ['title' => 'Mis Tareas']);
    }

    public function tasksShow(Task $task)
    {
        $user = Auth::user();
        if (! $task->technicians->contains('id', $user->id)) {
            abort(403, 'No tienes permiso para ver esta tarea.');
        }

        $task->load(['items.itemable']);

        return view('pages.portal-tecnico.tasks.show', compact('task') + ['title' => 'Detalle de Tarea']);
    }

    public function tasksReportUsage(Request $request, Task $task)
    {
        $user = Auth::user();
        if (! $task->technicians->contains('id', $user->id)) {
            abort(403);
        }

        $request->validate([
            'usages' => 'required|array',
            'usages.*.used_quantity' => 'required|integer|min:0',
            'usages.*.evidence_photo' => 'nullable|image|max:2048',
            'usages.*.notes' => 'nullable|string',
        ]);

        foreach ($request->usages as $itemId => $data) {
            $taskItem = TaskItem::where('id', $itemId)->where('task_id', $task->id)->first();
            if ($taskItem) {
                $taskItem->used_quantity = $data['used_quantity'];
                if (isset($data['notes'])) {
                    $taskItem->notes = $data['notes'];
                }

                if (isset($data['evidence_photo'])) {
                    $path = app(MediaService::class)->savePublicly(
                        $data['evidence_photo'],
                        'tasks/evidence',
                        'task_'.$task->id.'_evidence_'.time().'.'.$data['evidence_photo']->extension()
                    );
                    $taskItem->evidence_photo_path = $path;
                }

                if ($taskItem->used_quantity > 0) {
                    $taskItem->status = 'used';

                    // Update global inventory status
                    if (class_basename($taskItem->itemable_type) === 'GpsDevice') {
                        $device = GpsDevice::find($taskItem->itemable_id);
                        if ($device) {
                            $device->update(['status' => 'installed']);
                        }
                    } elseif (class_basename($taskItem->itemable_type) === 'SimCard') {
                        $sim = SimCard::find($taskItem->itemable_id);
                        if ($sim) {
                            $sim->update(['sim_status' => 'active']);
                        }
                    } elseif (class_basename($taskItem->itemable_type) === 'Accessory') {
                        $acc = Accessory::find($taskItem->itemable_id);
                        if ($acc) {
                            $acc->update(['status' => 'installed']);
                        }
                    }

                    // Si la tarea tiene un cliente asignado, actualizar o crear en el inventario del cliente
                    if ($task->client_id) {
                        $clientInventory = ClientInventory::where('client_id', $task->client_id)
                            ->where('itemable_type', $taskItem->itemable_type)
                            ->where('itemable_id', $taskItem->itemable_id)
                            ->first();

                        if ($clientInventory) {
                            $clientInventory->update([
                                'status' => 'installed',
                                'quantity' => DB::raw('quantity - '.(int) $taskItem->used_quantity),
                            ]);
                        } else {
                            ClientInventory::create([
                                'client_id' => $task->client_id,
                                'itemable_type' => $taskItem->itemable_type,
                                'itemable_id' => $taskItem->itemable_id,
                                'quantity' => $taskItem->used_quantity,
                                'status' => 'installed',
                            ]);
                        }
                    }
                }
                $taskItem->save();
            }
        }

        $task->update(['status' => 'completed', 'completed_at' => now()]);

        return redirect()->route('tecnico-portal.tasks.index')->with('success', 'Uso reportado exitosamente. Tarea finalizada.');
    }

    /**
     * The technician's ticket list — only shows THEIR tickets.
     */
    public function tickets(Request $request)
    {
        $user = Auth::user();

        $query = Ticket::with(['user'])
            ->when($request->vehicle_plate, function ($q) use ($request) {
                // Si filtra por placa, ver todos los tickets de esa placa sin importar técnico
                $q->where(function ($sub) use ($request) {
                    $sub->where('vehicle_plate', $request->vehicle_plate)
                        ->orWhere('license_plate', $request->vehicle_plate);
                });
            }, function ($q) use ($user) {
                // Si no filtra por placa, solo ver sus tickets
                $q->where('assigned_to', $user->id);
            })
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->orderByDesc('created_at');

        $tickets = $query->get();

        // Separar tickets en activos y completados
        $activeStatuses = ['open', 'reopened', 'in_progress', 'waiting_client', 'planned_review', 'revision_process'];
        $completedStatuses = ['resolved', 'closed'];

        $activeTickets = $tickets->whereIn('status', $activeStatuses);
        $completedTickets = $tickets->whereIn('status', $completedStatuses);

        $stats = [
            'total' => $tickets->count(),
            'active' => $activeTickets->count(),
            'completed' => $completedTickets->count(),
            'open' => $tickets->whereIn('status', ['open', 'reopened'])->count(),
            'in_progress' => $tickets->where('status', 'in_progress')->count(),
            'urgent' => $tickets->where('priority', 'urgent')->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
        ];

        $ticketsByStatus = $tickets->groupBy('status');
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;

        return view('pages.portal-tecnico.index', compact(
            'tickets',
            'activeTickets',
            'completedTickets',
            'stats',
            'ticketsByStatus',
            'statuses',
            'priorities'
        ) + ['title' => 'Mi Panel de Tickets']);
    }

    /**
     * Verifica si una placa existe en el reporte de instalaciones.
     */
    public function checkInstallationPlate(Request $request)
    {
        $plate = strtoupper(trim($request->plate));

        if (! $plate) {
            return response()->json(['exists' => false]);
        }

        $log = InstallationLog::where('vehicle_plate', $plate)->first();

        if (! $log) {
            return response()->json([
                'exists' => false,
                'message' => 'Placa no encontrada en registros de instalación.',
            ]);
        }

        return response()->json([
            'exists' => true,
            'model' => $log->vehicle_model,
            'installed_at' => $log->installed_at ? $log->installed_at->format('d/m/Y') : ($log->created_at ? $log->created_at->format('d/m/Y') : 'N/A'),
            'financiera' => $log->unified_group,
            'imei' => $log->imei,
        ]);
    }

    /**
     * Obtiene las unidades (vehículos) asociadas a un cliente desde todas las fuentes registradas:
     * - Documentos de Instalación previos
     * - Dispositivos externos registrados en CRM / Ventas (crm_external_devices)
     * - Contratos activos del cliente con GPS asignado o externo (client_contracts)
     * - Inventario de GPS asignados al cliente (client_inventories)
     */
    public function clientUnits(Request $request)
    {
        $clientId = $request->client_id;
        if (! $clientId) {
            return response()->json([]);
        }

        $units = [];

        // 1. Documentos de instalación previos del cliente
        $docs = InstallationDocument::where('client_id', $clientId)
            ->whereNotNull('document_plate')
            ->where('document_plate', '!=', '')
            ->latest('id')
            ->get();

        foreach ($docs as $doc) {
            $plate = strtoupper(trim($doc->document_plate));
            if ($plate && ! isset($units[$plate])) {
                $units[$plate] = [
                    'document_plate' => $plate,
                    'document_brand' => $doc->document_brand ?? '',
                    'document_model' => $doc->document_model ?? '',
                    'document_year' => $doc->document_year ?? '',
                    'document_type' => $doc->document_type ?? 'Vehículo',
                    'document_name_alias_text' => $doc->document_name_alias_text ?? $plate,
                    'document_imei_written' => $doc->document_imei_written ?: ($doc->document_imeigps ?? ''),
                ];
            }
        }

        // 2. Dispositivos externos registrados en CRM / Ventas (crm_external_devices)
        $externalDevices = CrmExternalDevice::where('client_id', $clientId)
            ->whereNotNull('vehicle_plate')
            ->where('vehicle_plate', '!=', '')
            ->latest('id')
            ->get();

        foreach ($externalDevices as $ext) {
            $plate = strtoupper(trim($ext->vehicle_plate));
            if (! $plate) {
                continue;
            }

            $modelRaw = trim($ext->vehicle_model ?? '');
            $year = '';
            $brand = '';
            $model = $modelRaw;

            if (preg_match('/\b(19\d\d|20\d\d)\b/', $modelRaw, $m)) {
                $year = $m[1];
                $model = trim(str_replace($year, '', $model));
            }

            $knownBrands = ['TOYOTA', 'NISSAN', 'FORD', 'HONDA', 'CHEVROLET', 'HYUNDAI', 'KIA', 'MITSUBISHI', 'MAZDA', 'ISUZU', 'SUZUKI', 'VOLKSWAGEN', 'VW', 'HINO', 'FREIGHTLINER', 'JEEP', 'MERCEDES', 'BMW', 'AUDI'];
            foreach ($knownBrands as $kb) {
                if (stripos($model, $kb) === 0) {
                    $brand = ucfirst(strtolower($kb));
                    $model = trim(substr($model, strlen($kb)));
                    break;
                }
            }

            if (empty($model) && ! empty($modelRaw)) {
                $model = $modelRaw;
            }

            if (! isset($units[$plate])) {
                $units[$plate] = [
                    'document_plate' => $plate,
                    'document_brand' => $brand,
                    'document_model' => $model,
                    'document_year' => $year,
                    'document_type' => 'Vehículo',
                    'document_name_alias_text' => $plate,
                    'document_imei_written' => $ext->gps_imei ?? '',
                ];
            } else {
                if (empty($units[$plate]['document_imei_written']) && ! empty($ext->gps_imei)) {
                    $units[$plate]['document_imei_written'] = $ext->gps_imei;
                }
                if (empty($units[$plate]['document_model']) && ! empty($model)) {
                    $units[$plate]['document_model'] = $model;
                }
                if (empty($units[$plate]['document_brand']) && ! empty($brand)) {
                    $units[$plate]['document_brand'] = $brand;
                }
                if (empty($units[$plate]['document_year']) && ! empty($year)) {
                    $units[$plate]['document_year'] = $year;
                }
            }
        }

        // 3. Contratos del cliente (client_contracts vinculados a gps_devices o crm_external_devices)
        $contracts = ClientContract::where('client_id', $clientId)
            ->with(['gpsDevice', 'externalDevice'])
            ->latest('id')
            ->get();

        foreach ($contracts as $contract) {
            if ($contract->gpsDevice && ! empty($contract->gpsDevice->vehicle_plate)) {
                $plate = strtoupper(trim($contract->gpsDevice->vehicle_plate));
                if ($plate && ! isset($units[$plate])) {
                    $units[$plate] = [
                        'document_plate' => $plate,
                        'document_brand' => $contract->gpsDevice->brand ?? '',
                        'document_model' => $contract->gpsDevice->vehicle_model ?: ($contract->gpsDevice->model ?? ''),
                        'document_year' => '',
                        'document_type' => 'Vehículo',
                        'document_name_alias_text' => $contract->gpsDevice->vehicle_alias ?: $plate,
                        'document_imei_written' => $contract->gpsDevice->imei ?? '',
                    ];
                } elseif ($plate && isset($units[$plate])) {
                    if (empty($units[$plate]['document_imei_written']) && ! empty($contract->gpsDevice->imei)) {
                        $units[$plate]['document_imei_written'] = $contract->gpsDevice->imei;
                    }
                }
            }

            if ($contract->externalDevice && ! empty($contract->externalDevice->vehicle_plate)) {
                $plate = strtoupper(trim($contract->externalDevice->vehicle_plate));
                if ($plate && ! isset($units[$plate])) {
                    $units[$plate] = [
                        'document_plate' => $plate,
                        'document_brand' => '',
                        'document_model' => $contract->externalDevice->vehicle_model ?? '',
                        'document_year' => '',
                        'document_type' => 'Vehículo',
                        'document_name_alias_text' => $contract->externalDevice->vehicle_alias ?: $plate,
                        'document_imei_written' => $contract->externalDevice->gps_imei ?? '',
                    ];
                }
            }
        }

        // 4. Inventario del cliente (client_inventories de tipo GpsDevice)
        $inventories = ClientInventory::where('client_id', $clientId)
            ->where('itemable_type', GpsDevice::class)
            ->with('itemable')
            ->get();

        foreach ($inventories as $inv) {
            $device = $inv->itemable;
            if ($device && ! empty($device->vehicle_plate)) {
                $plate = strtoupper(trim($device->vehicle_plate));
                if ($plate && ! isset($units[$plate])) {
                    $units[$plate] = [
                        'document_plate' => $plate,
                        'document_brand' => $device->brand ?? '',
                        'document_model' => $device->vehicle_model ?: ($device->model ?? ''),
                        'document_year' => '',
                        'document_type' => 'Vehículo',
                        'document_name_alias_text' => $device->vehicle_alias ?: $plate,
                        'document_imei_written' => $device->imei ?? '',
                    ];
                }
            }
        }

        return response()->json(array_values($units));
    }

    /**
     * Crea un nuevo ticket desde el portal técnico.
     */
    public function storeTicket(Request $request, TicketService $service)
    {
        $request->validate([
            'plate' => 'required|string',
            'reason' => 'required|string',
            'model' => 'nullable|string',
            'financiera' => 'nullable|string',
            'imei' => 'nullable|string',
            'revision_type' => 'nullable|in:Domicilio,Financiera',
            'priority' => 'nullable|in:medium,urgent',
        ]);

        $ticketData = [
            'subject' => 'REVISIÓN - '.strtoupper($request->plate),
            'description' => $request->reason,
            'vehicle_plate' => strtoupper($request->plate),
            'vehicle_model' => $request->model,
            'client_name' => $request->financiera,
            'imei' => $request->imei,
            'asset_type' => $request->revision_type ?? 'Domicilio',
            'priority' => $request->priority ?? 'urgent',
            'status' => 'open',
            'assigned_to' => Auth::id(),
            'user_id' => Auth::id(),
        ];

        // Buscar punto de distribución basado en la financiera
        if ($request->financiera) {
            $distributionPoint = DistributionPoint::where('name', $request->financiera)
                ->orWhere('type', $request->financiera)
                ->first();

            if ($distributionPoint) {
                $ticketData['distribution_point_id'] = $distributionPoint->id;
            }
        }

        // Usamos el servicio para asegurar consistencia (uuid, etc)
        $ticket = $service->createTicket($ticketData);

        return response()->json([
            'success' => true,
            'redirect' => route('tecnico-portal.show', $ticket),
        ]);
    }

    /**
     * Show a specific ticket assigned to the authenticated technician.
     */
    public function show(Ticket $ticket)
    {
        if ($ticket->assigned_to != Auth::id() && ! Auth::user()->hasPermission('tickets.edit')) {
            // Check if current user has any active/historical ticket under the same plate
            $plate = $ticket->vehicle_plate ?? $ticket->license_plate;

            $hasAccess = false;
            if (! empty($plate)) {
                $hasAccess = Ticket::where('assigned_to', Auth::id())
                    ->where(function ($q) use ($plate) {
                        $q->where('vehicle_plate', $plate)
                            ->orWhere('license_plate', $plate);
                    })->exists();
            }

            abort_unless($hasAccess, 403, 'No tienes acceso a este ticket.');
        }

        $ticket->load(['user', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy']);

        return view('pages.portal-tecnico.show', compact('ticket') + [
            'title' => 'Ticket: '.$ticket->subject,
            'statuses' => Ticket::STATUSES,
        ]);
    }

    /**
     * Technician updates the ticket status (limited set).
     */
    public function updateStatus(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->hasPermission('tickets.edit'), 403);

        $request->validate([
            'status' => 'required|in:in_progress,waiting_client,planned_review,resolved',
        ]);

        $data = ['status' => $request->status];
        if ($request->status === 'resolved') {
            $data['resolved_at'] = now();
        }

        $ticket->update($data);

        return back()->with('success', 'Estado del ticket actualizado.');
    }

    /**
     * Technician adds a reply message with optional photo evidence.
     */
    public function addMessage(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id() || Auth::user()->hasPermission('tickets.edit'), 403);

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'attachment_descriptions.*' => 'nullable|string|max:255',
        ]);

        $paths = [];
        $descriptions = [];

        if ($request->hasFile('attachments')) {
            $storageFolder = method_exists($ticket, 'getStoragePath')
                ? $ticket->getStoragePath('evidencia')
                : "archivos_tickets/{$ticket->id}/evidencia";

            foreach ($request->file('attachments') as $i => $file) {
                $ext = $file->getClientOriginalExtension() ?: 'jpg';
                $paths[] = app(MediaService::class)->savePublicly(
                    $file,
                    $storageFolder,
                    'ticket_'.$ticket->id.'_evidencia_'.time().'_'.$i.'.'.$ext
                );
                $descriptions[] = $request->input('attachment_descriptions.'.$i, '');
            }
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => $request->message,
            'is_internal' => false,
            'attachment_paths' => $paths ?: null,
            'attachment_descriptions' => $descriptions ?: null,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Respuesta enviada.']);
        }

        return back()->with('success', 'Respuesta enviada.');
    }

    /**
     * Technician views their referrals and commissions.
     */
    public function commissions()
    {
        $commissions = Commission::with('sale.client')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $stats = [
            'total_amount' => $commissions->sum('amount'),
            'paid_amount' => $commissions->where('client_paid', true)->sum('amount'),
            'pending_amount' => $commissions->where('client_paid', false)->sum('amount'),
        ];

        return view('pages.portal-tecnico.commissions', compact('commissions', 'stats') + [
            'title' => 'Mis Referidos y Comisiones',
        ]);
    }

    /**
     * Technician views their installations (Index).
     */
    public function installationsIndex()
    {
        $hasPending = InstallationDocument::where('technical_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        return view('pages.portal-tecnico.installation.index', [
            'title' => 'Mis Actas de Instalación',
            'hasPending' => $hasPending,
        ]);
    }

    /**
     * Technician views their installations (Data AJAX).
     */
    public function installationsData(Request $request)
    {
        $query = InstallationDocument::with(['client', 'technical'])
            ->withCount('sensors')
            ->where('technical_id', Auth::id())
            ->orderBy('id', 'desc');

        return datatables()->of($query)
            ->addIndexColumn()
            ->addColumn('client_name', function ($row) {
                return $row->client ? $row->client->name : 'N/A';
            })
            ->addColumn('created_at_formatted', function ($row) {
                return format_date($row->updated_at ?? $row->created_at);
            })
            ->editColumn('document_work_type', function ($row) {
                if ($row->document_work_type === 'revision') {
                    $catLabels = [
                        'panic_button' => 'Botón de Pánico',
                        'relocation' => 'Reubicación',
                        'gps_relocation' => 'Reubicación',
                        'device_replacement' => 'Cambio de GPS',
                        'gps_replacement' => 'Cambio de GPS',
                        'sensors' => 'Sensores',
                        'sensor_maintenance' => 'Sensores',
                        'configuration' => 'Reconfiguración',
                        'configuration_change' => 'Reconfiguración',
                        'engine_cut' => 'Corte de Motor',
                        'general_maintenance' => 'Mantenimiento',
                        'general_checkup' => 'Mantenimiento',
                    ];

                    $rawCats = is_array($row->revision_category)
                        ? $row->revision_category
                        : ($row->revision_category ? json_decode($row->revision_category, true) ?? [$row->revision_category] : []);

                    $labels = array_map(function ($c) use ($catLabels) {
                        return $catLabels[$c] ?? ucfirst(str_replace('_', ' ', (string) $c));
                    }, (array) $rawCats);

                    $cat = ! empty($labels) ? implode(', ', $labels) : 'General';

                    return '<div class="flex flex-col gap-0.5"><span class="inline-flex items-center gap-1 font-bold text-amber-700 dark:text-amber-400 text-xs"><span class="material-symbols-outlined text-[14px]">build_circle</span> Revisión</span><span class="text-[10px] text-gray-400" title="'.e($cat).'">'.e($cat).'</span></div>';
                }

                $types = [
                    'new_installation' => 'Nueva Instalación',
                    'migration' => 'Migración',
                    'sensores' => 'Sensores',
                    'maintenance' => 'Mantenimiento',
                    'uninstallation' => 'Desinstalación',
                ];

                $label = $types[$row->document_work_type] ?? ucfirst(str_replace('_', ' ', $row->document_work_type ?? 'N/A'));

                return '<span class="font-medium text-xs text-gray-700 dark:text-gray-300">'.$label.'</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $statusMap = [
                    'completed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/30',
                    'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400 border-amber-200 dark:border-amber-500/30',
                    'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400 border-red-200 dark:border-red-500/30',
                ];
                $statusColor = $statusMap[$row->status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-600';

                $statusLabels = [
                    'completed' => 'Completado',
                    'pending' => 'En Progreso',
                    'cancelled' => 'Cancelado',
                ];
                $labelText = $statusLabels[$row->status] ?? ucfirst($row->status ?? 'Desconocido');

                return '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border '.$statusColor.'">'.$labelText.'</span>';
            })
            ->addColumn('sensors_count_badge', function ($row) {
                return '<span class="inline-flex items-center justify-center bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-400 font-bold px-2 py-0.5 rounded-lg text-xs">'.$row->sensors_count.'</span>';
            })
            ->addColumn('actions', function ($row) {
                $url = route('tecnico-portal.installation.show', $row->id);
                $editUrl = route('tecnico-portal.installation.edit', $row->id);
                $html = '<div class="flex items-center justify-center gap-1">';
                $html .= '<a href="'.$url.'" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-brand-600 hover:bg-brand-50 hover:text-brand-700 transition-colors dark:text-brand-400 dark:hover:bg-brand-500/10" title="Ver Detalles"><span class="material-symbols-outlined text-[18px]">visibility</span></a>';
                $html .= '<a href="'.$editUrl.'" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-amber-600 hover:bg-amber-50 hover:text-amber-700 transition-colors dark:text-amber-400 dark:hover:bg-amber-500/10" title="Editar Acta"><span class="material-symbols-outlined text-[18px]">edit</span></a>';

                if (in_array($row->status, ['pending', 'draft'])) {
                    if ($row->document_work_type === 'revision') {
                        $resumeUrl = route('tecnico-portal.installation.revision.create', ['id' => $row->id]);
                        $html .= '<a href="'.$resumeUrl.'" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-amber-600 hover:bg-amber-50 hover:text-amber-700 transition-colors dark:text-amber-400 dark:hover:bg-amber-500/10" title="Continuar Revisión"><span class="material-symbols-outlined text-[18px]">edit_note</span></a>';
                    } else {
                        $resumeUrl = route('tecnico-portal.installation.create', ['resume' => 1]);
                        $html .= '<a href="'.$resumeUrl.'" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-indigo-600 hover:bg-indigo-50 hover:text-indigo-700 transition-colors dark:text-indigo-400 dark:hover:bg-indigo-500/10" title="Continuar Instalación"><span class="material-symbols-outlined text-[18px]">play_circle</span></a>';
                    }

                    $deleteUrl = route('tecnico-portal.installation.delete-pending', $row->id);
                    $html .= '<button type="button" onclick="deletePendingDraft('.$row->id.', \''.$deleteUrl.'\')" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-red-500 hover:bg-red-50 hover:text-red-700 transition-colors dark:text-red-400 dark:hover:bg-red-500/10" title="Descartar Borrador"><span class="material-symbols-outlined text-[18px]">delete</span></button>';
                }

                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['status_badge', 'actions', 'sensors_count_badge'])
            ->toJson();
    }

    /**
     *  documento de instalación
     */

    // Observacion de ruta de documentacion para creacion
    public function createInstallation(Request $request)
    {
        // Crear formulario en la vista
        $technical_id = Auth::user()->id;

        $clients = Client::orderBy('name', 'asc')->get();

        $pendingInstallation = null;
        if ($request->has('resume')) {
            $pendingInstallation = InstallationDocument::where('technical_id', $technical_id)
                ->where('status', 'pending')
                ->latest()
                ->first();
        }

        return view('pages.portal-tecnico.installation.create', compact('technical_id', 'clients', 'pendingInstallation') + [
            'title' => 'Documento de Instalacion',
        ]);
    }

    // Almacenaje de datos en BD
    public function storeInstallation(Request $request)
    {
        // fotos de la documentacion
        $photoFields = [
            'document_vehicle_front',
            'document_vehicle_rear',
            'document_vehicle_right',
            'document_vehicle_left',
            'document_vehicle_cabin',
            'document_vehicle_tachometer',
            'document_plate_photo',
            'document_vin_photo',
            'document_alias_photo',
            'document_cut_location_photo',
            'document_final_vehicle_front',
            'document_final_vehicle_rear',
            'document_final_vehicle_right',
            'document_final_vehicle_left',
            'document_final_vehicle_cabin',
            'document_final_vehicle_tachometer',
        ];

        // Validacion base para los campos que no son fotos
        $rules = [
            'is_new_client' => 'nullable|boolean',
            'client_id' => 'required_without:is_new_client|nullable|exists:clients,id',
            'client_name' => 'required_if:is_new_client,1|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'client_phone' => 'nullable|string|max:50',
            'client_tax_id' => 'nullable|string|max:50',
            'client_address' => 'nullable|string|max:255',
            'client_notes' => 'nullable|string',

            'document_work_type' => 'required|string|max:50',
            'document_status_tachometer' => 'required|in:functional,non_functional',
            'document_cut_type' => 'required|in:start,ignition,pedal,push_button,bomba',
            'document_cut_location' => 'required|string',
            'document_observation_general' => 'nullable|string',

            // Validación para los sensores dinámicos
            'sensors' => 'nullable|array',
            'sensors.*.sensor_type' => 'required|string',
            'sensors.*.serial_number' => 'nullable|string',
            'sensors.*.photo' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:10240',
        ];
        // Condiciono que toda imagen dentro del arreglo sea en tipo de imagen  con un maximo de 10mb
        foreach ($photoFields as $field) {

            $rules[$field] = 'required|file|image|mimes:jpeg,png,jpg,webp|max:10240';
        }

        $validate = $request->validate($rules);

        // Jalamos el cliente o bien debe estar en BD si el cliente no existe se debe de registrar.
        if (! empty($validate['is_new_client'])) {
            $client = Client::create([
                'name' => $validate['client_name'],
                'email' => $validate['client_email'] ?? null,
                'phone' => $validate['client_phone'] ?? null,
                'tax_id' => $validate['client_tax_id'] ?? null,
                'address' => $validate['client_address'] ?? null,
                'notes' => $validate['client_notes'] ?? null,
                'status' => 'active',
            ]);
            $validate['client_id'] = $client->id;
        } else {
            $client = Client::find($validate['client_id']);
        }
        $clientName = Str::slug($client->name ?? 'cliente');

        $vehicleAlias = Str::slug($validate['document_name_alias_text'] ?? 'vehiculo');
        $folderPath = "installation-documents/{$clientName}/{$vehicleAlias}";

        // Almacenar fotos de forma publica y optimizada con MediaService
        foreach ($photoFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension() ?: 'jpg';
                $path = app(MediaService::class)->savePublicly(
                    $file,
                    $folderPath,
                    "{$field}.{$extension}"
                );
                $validate[$field] = $path;
            }
        }

        $validate['technical_id'] = Auth::id();

        // Mapear nombres de input a los nombres correctos de la base de datos
        if (isset($validate['document_vin_photo'])) {
            $validate['document_vin'] = $validate['document_vin_photo'];
            unset($validate['document_vin_photo']);
        }
        if (isset($validate['document_alias_photo'])) {
            $validate['document_alias'] = $validate['document_alias_photo'];
            unset($validate['document_alias_photo']);
        }

        // Guardamos el acta principal y capturamos la variable para sacar su ID
        $installation = InstallationDocument::create($validate);

        // Guardar sensores si vienen en el request
        if ($request->has('sensors')) {
            foreach ($request->input('sensors') as $index => $sensorData) {
                // Verificamos si viene el archivo de la foto del sensor
                if ($request->hasFile("sensors.{$index}.photo")) {
                    $sensorFile = $request->file("sensors.{$index}.photo");
                    $sensorExt = $sensorFile->getClientOriginalExtension() ?: 'jpg';
                    $sensorPath = app(MediaService::class)->savePublicly(
                        $sensorFile,
                        $folderPath.'/sensors',
                        'sensor_'.time().'_'.$index.'.'.$sensorExt
                    );

                    SensorDocumentInstallation::create([
                        'installation_document_id' => $installation->id,
                        'sensor_type' => $sensorData['sensor_type'],
                        'serial_number' => $sensorData['serial_number'] ?? null,
                        'photo_path' => $sensorPath,
                    ]);
                }
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Documento de instalación guardado.']);
        }

        return redirect()->route('tecnico-portal.index')->with('success', 'Documento de instalación creado exitosamente.');
    }

    /**
     * Muestra la vista de solo lectura del acta de instalación
     */
    public function showInstallation(InstallationDocument $installation)
    {
        // Asegurar que el técnico es el propietario (o si tiene permiso global, pero este controlador es del portal técnico)
        if ($installation->technical_id != Auth::id() && ! Auth::user()->hasPermission('installations.view-all')) {
            abort(403, 'No tienes permiso para ver esta acta.');
        }

        $installation->load(['client', 'technical', 'sensors.configurationPhotos']);

        return view('pages.portal-tecnico.installation.show', compact('installation') + [
            'title' => 'Detalle de Acta de Instalación',
        ]);
    }

    /**
     * Muestra el formulario para editar datos y fotos de un acta en el portal técnico.
     */
    public function editInstallation(InstallationDocument $installation)
    {
        $user = Auth::user();
        if ($installation->technical_id !== $user->id) {
            if (! $user->hasPermission('installations.view-all')) {
                abort(403, 'No tienes permiso para editar esta acta.');
            }
        }

        $installation->load(['client', 'technical', 'sensors']);

        return view('pages.portal-tecnico.installation.edit', [
            'installation' => $installation,
            'title' => 'Editar Acta: '.$installation->formatted_folio,
        ]);
    }

    /**
     * Actualiza datos y/o fotos de un acta desde el portal técnico.
     */
    public function updateInstallation(Request $request, InstallationDocument $installation)
    {
        $user = Auth::user();
        if ($installation->technical_id !== $user->id) {
            if (! $user->hasPermission('installations.view-all')) {
                abort(403, 'No tienes permiso para editar esta acta.');
            }
        }

        $request->validate([
            'document_name_alias_text' => ['nullable', 'string', 'max:255'],
            'document_plate' => ['nullable', 'string', 'max:50'],
            'document_brand' => ['nullable', 'string', 'max:100'],
            'document_model' => ['nullable', 'string', 'max:100'],
            'document_year' => ['nullable', 'string', 'max:20'],
            'document_type' => ['nullable', 'string', 'max:100'],
            'document_device_type' => ['nullable', 'string', 'max:100'],
            'document_device_model' => ['nullable', 'string', 'max:100'],
            'document_imei_written' => ['nullable', 'string', 'max:50'],
            'document_iccid_written' => ['nullable', 'string', 'max:50'],
            'document_cut_type' => ['nullable', 'string', 'max:100'],
            'document_cut_location' => ['nullable', 'string', 'max:255'],
            'document_status_tachometer' => ['nullable', 'string', 'max:50'],
            'document_observation_general' => ['nullable', 'string'],
            'revision_diagnostic' => ['nullable', 'string'],
            'revision_solution' => ['nullable', 'string'],
            // Fotos (todas opcionales para reemplazo individual)
            'document_vehicle_front' => ['nullable', 'image', 'max:10240'],
            'document_vehicle_rear' => ['nullable', 'image', 'max:10240'],
            'document_vehicle_right' => ['nullable', 'image', 'max:10240'],
            'document_vehicle_left' => ['nullable', 'image', 'max:10240'],
            'document_vehicle_cabin' => ['nullable', 'image', 'max:10240'],
            'document_vehicle_tachometer' => ['nullable', 'image', 'max:10240'],
            'document_plate_photo' => ['nullable', 'image', 'max:10240'],
            'document_vin' => ['nullable', 'image', 'max:10240'],
            'document_alias' => ['nullable', 'image', 'max:10240'],
            'document_imeigps' => ['nullable', 'image', 'max:10240'],
            'document_iccid' => ['nullable', 'image', 'max:10240'],
            'document_devicegps_photo' => ['nullable', 'image', 'max:10240'],
            'document_cut_location_photo' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_front' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_rear' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_right' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_left' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_cabin' => ['nullable', 'image', 'max:10240'],
            'document_final_vehicle_tachometer' => ['nullable', 'image', 'max:10240'],
        ]);

        $textFields = [
            'document_name_alias_text',
            'document_plate',
            'document_brand',
            'document_model',
            'document_year',
            'document_type',
            'document_device_type',
            'document_device_model',
            'document_imei_written',
            'document_iccid_written',
            'document_cut_type',
            'document_cut_location',
            'document_status_tachometer',
            'document_observation_general',
            'revision_diagnostic',
            'revision_solution',
        ];

        foreach ($textFields as $field) {
            if ($request->has($field)) {
                $installation->{$field} = $request->input($field);
            }
        }

        $mediaService = app(MediaService::class);
        $clientSlug = 'cliente';
        if ($installation->client) {
            $clientSlug = Str::slug($installation->client->name);
        }

        $vehicleSlug = 'unidad';
        if (! empty($installation->document_plate)) {
            $vehicleSlug = Str::slug($installation->document_plate);
        } elseif (! empty($installation->document_name_alias_text)) {
            $vehicleSlug = Str::slug($installation->document_name_alias_text);
        }

        $folderPath = "installation-documents/{$clientSlug}/{$vehicleSlug}";
        if ($installation->document_work_type === 'revision') {
            $folderPath = "installation-documents/{$clientSlug}/{$vehicleSlug}/revision";
        }

        $photoFields = [
            'document_vehicle_front',
            'document_vehicle_rear',
            'document_vehicle_right',
            'document_vehicle_left',
            'document_vehicle_cabin',
            'document_vehicle_tachometer',
            'document_plate_photo',
            'document_vin',
            'document_alias',
            'document_imeigps',
            'document_iccid',
            'document_devicegps_photo',
            'document_cut_location_photo',
            'document_final_vehicle_front',
            'document_final_vehicle_rear',
            'document_final_vehicle_right',
            'document_final_vehicle_left',
            'document_final_vehicle_cabin',
            'document_final_vehicle_tachometer',
        ];

        foreach ($photoFields as $photoKey) {
            if ($request->hasFile($photoKey)) {
                $file = $request->file($photoKey);
                if (! empty($installation->{$photoKey})) {
                    $mediaService->deleteIfExists($installation->{$photoKey});
                }

                $extension = $file->getClientOriginalExtension();
                if (empty($extension)) {
                    $extension = 'jpg';
                }

                $fileName = $photoKey.'_'.time().'.'.$extension;
                $savedPath = $mediaService->savePublicly($file, $folderPath, $fileName);
                $installation->{$photoKey} = $savedPath;
            }
        }

        $installation->save();

        return redirect()->route('tecnico-portal.installation.show', $installation->id)
            ->with('success', 'Acta actualizada correctamente.');
    }

    public function clientsByType(Request $request)
    {
        $type = $request->get('type', 'personal');

        $query = Client::select('id', 'name', 'phone', 'client_type')
            ->orderBy('name');

        if ($type === 'personal') {
            $query->where(function ($q) {
                $q->where('client_type', 'personal')
                    ->orWhereNull('client_type');
            });
        } elseif ($type === 'empresarial') {
            $query->where(function ($q) {
                $q->where('client_type', 'empresarial')
                    ->orWhereHas('installationDocuments', function ($sub) {
                        $sub->where('client_type', 'empresarial');
                    });
            });
        }
        // Si $type === 'all', retorna todos los clientes sin restricción

        $clients = $query->get();

        return response()->json($clients);
    }

    public function checkImeiAvailability(Request $request)
    {
        $imei = $request->get('imei');

        if (! $imei) {
            return response()->json(['in_inventory' => false]);
        }

        $device = GpsDevice::where('imei', $imei)->first();

        if ($device) {
            return response()->json([
                'in_inventory' => true,
                'has_sim' => ! empty($device->sim_card_id),
                'device_id' => $device->id,
            ]);
        }

        return response()->json([
            'in_inventory' => false,
        ]);
    }

    public function checkMonitoringAuth($id)
    {
        $installation = InstallationDocument::findOrFail($id);

        return response()->json([
            'requires_auth' => $installation->requires_monitoring_auth,
            'authorized' => $installation->monitoring_authorized,
            'status' => $installation->status,
        ]);
    }

    public function faseOneDocument(Request $request)
    {
        $validate = $request->validate([
            'document_id' => 'nullable|exists:installation_documents,id',
            'client_type' => 'required|in:personal,empresarial,all',
            'is_new_client' => 'nullable|boolean',
            'client_id' => 'required_without:is_new_client|nullable|exists:clients,id',
            'client_name' => 'required_if:is_new_client,1|nullable|string|max:255',
            'document_work_type' => 'required',
            'document_name_alias_text' => 'required_unless:document_work_type,sensores',
            'document_device_type' => 'required_unless:document_work_type,sensores',
            'document_device_model' => 'required_unless:document_work_type,sensores',
            'document_plate' => 'required_unless:document_work_type,sensores',
            'document_type' => 'required_unless:document_work_type,sensores',
            'document_brand' => 'required_unless:document_work_type,sensores',
            'document_model' => 'required_unless:document_work_type,sensores',
            'document_year' => 'required_unless:document_work_type,sensores',
            'document_imei_written' => 'nullable|string|max:50',
        ]);

        $resolvedClientType = in_array($validate['client_type'], ['personal', 'empresarial']) ? $validate['client_type'] : 'personal';

        if (! empty($validate['is_new_client'])) {
            $client = Client::create([
                'name' => $validate['client_name'],
                'client_type' => $resolvedClientType,
            ]);
            $clientId = $client->id;
        } else {
            $client = Client::find($validate['client_id']);
            $clientId = $validate['client_id'];
            if ($validate['client_type'] === 'all' && $client?->client_type) {
                $resolvedClientType = $client->client_type;
            }
        }

        $requiresMonitoringAuth = false;
        if ($resolvedClientType === 'empresarial' && ! empty($validate['document_imei_written'])) {
            $device = GpsDevice::where('imei', $validate['document_imei_written'])->first();
            if ($device) {
                $requiresMonitoringAuth = true;
            }
        }

        $data = [
            'client_id' => $clientId,
            'client_type' => $resolvedClientType,
            'technical_id' => Auth::id(),
            'document_work_type' => $request->document_work_type,
            'document_name_alias_text' => $request->document_name_alias_text ?: 'Instalación de Sensores',
            'document_device_type' => $request->document_device_type,
            'document_device_model' => $request->document_device_model,
            'document_plate' => $request->document_plate,
            'document_type' => $request->document_type,
            'document_brand' => $request->document_brand,
            'document_model' => $request->document_model,
            'document_year' => $request->document_year,
            'document_imei_written' => $request->document_imei_written,
            'requires_monitoring_auth' => $requiresMonitoringAuth,
            'status' => 'pending',
        ];

        if ($request->has('document_id') && $request->document_id) {
            $installation = InstallationDocument::findOrFail($request->document_id);
            // Only update monitoring_authorized if it was just changed to requiring auth and wasn't authorized yet
            if ($requiresMonitoringAuth && ! $installation->requires_monitoring_auth) {
                $data['monitoring_authorized'] = false;
                app(NotificationService::class)->notifyMonitoringAuthRequest($installation);
            }
            $installation->update($data);
        } else {
            $data['monitoring_authorized'] = false;
            $installation = InstallationDocument::create($data);

            // Generar folio: idUsuario-idCliente-idActa
            $installation->update([
                'folio' => $installation->technical_id.'-'.$installation->client_id.'-'.$installation->id,
            ]);

            if ($requiresMonitoringAuth) {
                app(NotificationService::class)->notifyMonitoringAuthRequest($installation);
            }
        }

        return response()->json([
            'success' => true,
            'document_id' => $installation->id,
            'requires_auth' => $requiresMonitoringAuth,
        ]);
    }

    private function uploadInstallationFile(Request $request, InstallationDocument $installation, array $fields)
    {
        $data = [];
        $clientName = Str::slug($installation->client->name ?? 'cliente');
        $vehicleAlias = Str::slug($installation->document_name_alias_text ?? 'vehiculo');
        $folderPath = "installation-documents/{$clientName}/{$vehicleAlias}";
        $mediaService = app(MediaService::class);

        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension() ?: 'jpg';
                $fileName = "{$field}.{$extension}";

                if (! empty($installation->{$field})) {
                    $mediaService->deleteIfExists($installation->{$field});
                }

                $data[$field] = $mediaService->savePublicly($file, $folderPath, $fileName);
            } elseif ($request->has($field)) {
                $data[$field] = $request->input($field);
            }
        }

        return $data;
    }

    public function faseTwoDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_imeigps' => $installation->document_imeigps ? 'nullable|image|max:10240' : 'required|image|max:10240',
            'document_iccid' => $installation->document_iccid ? 'nullable|image|max:10240' : 'required|image|max:10240',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_imeigps', 'document_iccid']);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseThreeDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_alias_photo' => $installation->document_alias ? 'nullable|image|max:10240' : 'required|image|max:10240',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_alias_photo']);

        if (isset($data['document_alias_photo'])) {
            $data['document_alias'] = $data['document_alias_photo'];
            unset($data['document_alias_photo']);
        }

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseFourDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $fields = [
            'document_vehicle_front',
            'document_vehicle_rear',
            'document_vehicle_right',
            'document_vehicle_left',
            'document_plate_photo',
        ];

        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = $installation->$field ? 'nullable|image|max:10240' : 'required|image|max:10240';
        }
        $request->validate($rules);

        $data = $this->uploadInstallationFile($request, $installation, $fields);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseFiveDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_vin_photo' => $installation->document_vin ? 'nullable|image|max:10240' : 'required|image|max:10240',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_vin_photo']);

        if (isset($data['document_vin_photo'])) {
            $data['document_vin'] = $data['document_vin_photo'];
            unset($data['document_vin_photo']);
        }

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseSixDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_vehicle_cabin' => $installation->document_vehicle_cabin ? 'nullable|image|max:10240' : 'required|image|max:10240',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_vehicle_cabin']);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseSevenDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_vehicle_tachometer' => $installation->document_vehicle_tachometer ? 'nullable|image|max:10240' : 'required|image|max:10240',
            'document_status_tachometer' => 'required|in:functional,non_functional',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_vehicle_tachometer', 'document_status_tachometer']);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseEightDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $request->validate([
            'document_cut_type' => 'required|in:start,ignition,pedal,push_button,bomba',
            'document_cut_location' => 'required|string',
            'document_cut_location_photo' => $installation->document_cut_location_photo ? 'nullable' : 'required',
        ]);

        $data = $this->uploadInstallationFile($request, $installation, ['document_cut_location_photo', 'document_cut_type', 'document_cut_location']);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseNineDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $request->validate([
            'sensors' => 'nullable|array',
            'sensors.*.sensor_type' => 'required|string',
            'sensors.*.photo' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:10240',
            'sensors.*.config_photos' => 'nullable|array|max:5',
            'sensors.*.config_photos.*' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        if ($request->has('sensors')) {
            $clientName = Str::slug($installation->client->name ?? 'cliente');
            $vehicleAlias = Str::slug($installation->document_name_alias_text ?? 'vehiculo');
            $folderPath = "installation-documents/{$clientName}/{$vehicleAlias}/sensors";
            $mediaService = app(MediaService::class);

            foreach ($request->input('sensors') as $index => $sensorData) {
                if ($request->hasFile("sensors.{$index}.photo")) {
                    $file = $request->file("sensors.{$index}.photo");
                    $extension = $file->getClientOriginalExtension() ?: 'jpg';
                    $fileName = 'sensor_'.time()."_{$index}.{$extension}";
                    $sensorPath = $mediaService->savePublicly($file, $folderPath, $fileName);

                    $sensor = SensorDocumentInstallation::create([
                        'installation_document_id' => $installation->id,
                        'sensor_type' => $sensorData['sensor_type'],
                        'serial_number' => $sensorData['serial_number'] ?? null,
                        'photo_path' => $sensorPath,
                    ]);

                    if ($request->hasFile("sensors.{$index}.config_photos")) {
                        $sensorNameSlug = Str::slug($sensorData['sensor_type']);
                        foreach ($request->file("sensors.{$index}.config_photos") as $configIndex => $configFile) {
                            $configExtension = $configFile->getClientOriginalExtension() ?: 'jpg';
                            $photoNumber = $configIndex + 1;
                            $configFileName = "{$sensorNameSlug}_config_photo_{$photoNumber}_".time().".{$configExtension}";
                            $configPath = $mediaService->savePublicly($configFile, $folderPath, $configFileName);

                            $sensor->configurationPhotos()->create([
                                'photo_path' => $configPath,
                            ]);
                        }
                    }
                }
            }
        }

        return response()->json(['success' => true]);
    }

    public function deleteSensor($id)
    {
        $sensor = SensorDocumentInstallation::findOrFail($id);
        $installation = $sensor->installationDocument;

        if ($installation->technical_id != Auth::id() || $installation->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'No autorizado para eliminar este sensor.'], 403);
        }

        $mediaService = app(MediaService::class);

        // Eliminar fotos si existen
        if ($sensor->photo_path) {
            $mediaService->deleteIfExists($sensor->photo_path);
        }

        foreach ($sensor->configurationPhotos as $configPhoto) {
            if ($configPhoto->photo_path) {
                $mediaService->deleteIfExists($configPhoto->photo_path);
            }
            $configPhoto->delete();
        }

        $sensor->delete();

        return response()->json(['success' => true]);
    }

    public function faseTenDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $fields = [
            'document_final_vehicle_front',
            'document_final_vehicle_rear',
            'document_final_vehicle_right',
            'document_final_vehicle_left',
            'document_final_vehicle_cabin',
            'document_final_vehicle_tachometer',
        ];

        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = $installation->$field ? 'nullable' : 'required';
        }
        $request->validate($rules);

        $data = $this->uploadInstallationFile($request, $installation, $fields);

        if (! empty($data)) {
            $installation->update($data);
        }

        return response()->json(['success' => true]);
    }

    public function faseElevenDocument(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $installation->update([
            'document_observation_general' => $request->input('document_observation_general'),
            'status' => 'completed',
        ]);

        // Vincular el equipo usado al mini-inventario del cliente
        if (! empty($installation->document_imei_written)) {
            $device = GpsDevice::where('imei', $installation->document_imei_written)->first();
            if ($device) {
                $device->update(['status' => 'installed']);

                ClientInventory::updateOrCreate(
                    [
                        'client_id' => $installation->client_id,
                        'itemable_type' => GpsDevice::class,
                        'itemable_id' => $device->id,
                    ],
                    [
                        'quantity' => 1,
                        'status' => 'installed',
                    ]
                );

                // Si tiene sim_card vinculada, agregarla también
                if ($device->sim_card_id) {
                    SimCard::where('id', $device->sim_card_id)->update(['sim_status' => 'active']);
                    ClientInventory::updateOrCreate(
                        [
                            'client_id' => $installation->client_id,
                            'itemable_type' => SimCard::class,
                            'itemable_id' => $device->sim_card_id,
                        ],
                        [
                            'quantity' => 1,
                            'status' => 'installed',
                        ]
                    );
                }
            }
        }

        return response()->json(['success' => true, 'redirect' => route('tecnico-portal.index')]);
    }

    /**
     * Muestra la vista del Wizard Ligero de Revisión/Mantenimiento.
     */
    public function createRevision(Request $request)
    {
        $technical_id = Auth::id();
        $clients = Client::orderBy('name', 'asc')->get();

        $pendingRevision = null;
        if ($request->filled('id')) {
            $pendingRevision = InstallationDocument::where('technical_id', $technical_id)
                ->where('document_work_type', 'revision')
                ->where('status', 'pending')
                ->find($request->id);
        } elseif ($request->has('resume')) {
            $pendingRevision = InstallationDocument::where('technical_id', $technical_id)
                ->where('document_work_type', 'revision')
                ->where('status', 'pending')
                ->latest()
                ->first();
        }

        return view('pages.portal-tecnico.installation.revision', compact('technical_id', 'clients', 'pendingRevision') + [
            'title' => 'Acta de Revisión y Mantenimiento',
        ]);
    }

    /**
     * Elimina un borrador pendiente de instalación o revisión
     */
    public function deletePendingInstallation(InstallationDocument $installation)
    {
        if ($installation->technical_id != Auth::id() && ! Auth::user()->hasPermission('installations.view-all')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        if (! in_array($installation->status, ['pending', 'draft'])) {
            return response()->json(['success' => false, 'message' => 'Solo se pueden eliminar actas pendientes o en borrador.'], 422);
        }

        $installation->sensors()->delete();
        $installation->delete();

        return response()->json(['success' => true, 'message' => 'Borrador descartado correctamente.']);
    }

    /**
     * Paso 1 de Revisión: Identificación de Unidad y Cliente.
     */
    public function revisionStepOne(Request $request)
    {
        $validate = $request->validate([
            'document_id' => 'nullable|exists:installation_documents,id',
            'client_type' => 'required|in:personal,empresarial,all',
            'client_id' => 'required|exists:clients,id',
            'document_plate' => 'required|string|max:50',
            'document_brand' => 'nullable|string|max:100',
            'document_model' => 'nullable|string|max:100',
            'document_year' => 'nullable|string|max:20',
            'document_type' => 'nullable|string|max:100',
            'document_name_alias_text' => 'nullable|string|max:255',
            'current_imei' => 'nullable|string|max:50',
        ]);

        $client = Client::find($validate['client_id']);
        $resolvedClientType = in_array($validate['client_type'], ['personal', 'empresarial'])
            ? $validate['client_type']
            : ($client?->client_type ?: 'personal');

        $data = [
            'technical_id' => Auth::id(),
            'client_id' => $validate['client_id'],
            'client_type' => $resolvedClientType,
            'document_work_type' => 'revision',
            'document_plate' => strtoupper(trim($validate['document_plate'])),
            'document_brand' => $validate['document_brand'] ?? null,
            'document_model' => $validate['document_model'] ?? null,
            'document_year' => $validate['document_year'] ?? null,
            'document_type' => $validate['document_type'] ?? null,
            'document_name_alias_text' => $validate['document_name_alias_text'] ?: ('Revisión '.strtoupper(trim($validate['document_plate']))),
            'document_imei_written' => $validate['current_imei'] ?? null,
            'old_imei' => $validate['current_imei'] ?? null,
            'status' => 'pending',
        ];

        if ($request->filled('document_id')) {
            $installation = InstallationDocument::findOrFail($request->document_id);
            $installation->update($data);
        } else {
            // Reutilizar borrador pendiente existente si es la misma placa y técnico
            $existingPending = InstallationDocument::where('technical_id', Auth::id())
                ->where('document_work_type', 'revision')
                ->where('status', 'pending')
                ->where('document_plate', strtoupper(trim($validate['document_plate'])))
                ->latest()
                ->first();

            if ($existingPending) {
                $installation = $existingPending;
                $installation->update($data);
            } else {
                $installation = InstallationDocument::create($data);
                $installation->update([
                    'folio' => 'REV-'.$installation->technical_id.'-'.$installation->client_id.'-'.$installation->id,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'document_id' => $installation->id,
        ]);
    }

    /**
     * Paso 2 de Revisión: Motivo, Diagnóstico y Causa.
     */
    public function revisionStepTwo(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $request->validate([
            'revision_category' => 'required',
            'revision_diagnostic' => 'required|string|min:5',
            'new_imei' => 'nullable|string|max:50',
            'new_iccid' => 'nullable|string|max:50',
            'sensor_type' => 'nullable|string|max:100',
            'sensor_type_custom' => 'nullable|string|max:100',
            'sensor_serial' => 'nullable|string|max:100',
        ]);

        $rawCats = $request->input('revision_category');
        if (is_string($rawCats)) {
            $rawCats = explode(',', $rawCats);
        }
        $categories = is_array($rawCats) ? array_values(array_filter($rawCats)) : [];

        $validCats = ['panic_button', 'relocation', 'device_replacement', 'configuration', 'engine_cut', 'general_maintenance', 'sensors'];
        $categories = array_values(array_intersect($categories, $validCats));

        if (empty($categories)) {
            return response()->json(['success' => false, 'message' => 'Debe seleccionar al menos un tipo de revisión.'], 422);
        }

        $finalSensorType = null;
        if (in_array('sensors', $categories)) {
            $finalSensorType = $request->sensor_type === '__other__'
                ? $request->sensor_type_custom
                : $request->sensor_type;
        }

        $updateData = [
            'revision_category' => $categories,
            'revision_diagnostic' => $request->revision_diagnostic,
        ];

        if (in_array('device_replacement', $categories)) {
            $updateData['new_imei'] = $request->new_imei ? trim($request->new_imei) : null;
            if ($request->filled('new_iccid')) {
                $updateData['document_iccid_written'] = trim($request->new_iccid);
            }
        }

        $installation->update($updateData);

        if ($finalSensorType) {
            $sensor = $installation->sensors()->first();
            if ($sensor) {
                $sensor->update([
                    'sensor_type' => $finalSensorType,
                    'serial_number' => $request->sensor_serial,
                ]);
            } else {
                $installation->sensors()->create([
                    'sensor_type' => $finalSensorType,
                    'serial_number' => $request->sensor_serial,
                ]);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Paso 3 de Revisión: Carga de Evidencias Dinámicas.
     */
    public function revisionStepThree(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);
        $categories = (array) ($installation->revision_category ?? []);
        $mediaService = app(MediaService::class);

        $rules = [
            'photo_odometer' => $installation->document_vehicle_tachometer ? 'nullable|image|max:10240' : 'required|image|max:10240',
        ];

        if (in_array('panic_button', $categories)) {
            $rules['photo_panic_button'] = 'nullable|image|max:10240';
        }
        if (in_array('relocation', $categories)) {
            $rules['photo_new_location'] = 'nullable|image|max:10240';
        }
        if (in_array('device_replacement', $categories)) {
            $rules['photo_old_device'] = 'nullable|image|max:10240';
            $rules['photo_new_device'] = 'nullable|image|max:10240';
            $rules['photo_new_iccid'] = 'nullable|image|max:10240';
        }
        if (in_array('sensors', $categories)) {
            $rules['photo_sensor_evidence'] = 'nullable|image|max:10240';
            $rules['photo_sensor_extra'] = 'nullable|image|max:10240';
        }
        if (in_array('engine_cut', $categories)) {
            $rules['photo_cut_relay'] = 'nullable|image|max:10240';
        }
        if (in_array('configuration', $categories)) {
            $rules['photo_config_evidence'] = 'nullable|image|max:10240';
        }
        if (in_array('general_maintenance', $categories)) {
            $rules['photo_extra'] = 'nullable|image|max:10240';
        }

        $request->validate($rules);

        $clientSlug = Str::slug($installation->client->name ?? 'cliente');
        $plateSlug = Str::slug($installation->document_plate ?? 'unidad');
        $folderPath = "installation-documents/{$clientSlug}/{$plateSlug}/revision";

        $evidences = $installation->revision_evidence_photos ?? [];

        // Odómetro / Tablero general
        if ($request->hasFile('photo_odometer')) {
            $file = $request->file('photo_odometer');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $saved = $mediaService->savePublicly($file, $folderPath, 'odometro_tablero_'.time().'.'.$ext);
            $installation->document_vehicle_tachometer = $saved;
            $installation->document_final_vehicle_tachometer = $saved;
        }

        // Fotos específicas según categoría
        $evidenceFields = [
            'photo_panic_button' => 'boton_panico',
            'photo_new_location' => 'nueva_ubicacion',
            'photo_old_device' => 'gps_anterior',
            'photo_new_device' => 'gps_nuevo',
            'photo_new_iccid' => 'iccid_simcard_nuevo',
            'photo_sensor_evidence' => 'sensor_instalado',
            'photo_sensor_extra' => 'sensor_conexion',
            'photo_cut_relay' => 'rele_corte',
            'photo_config_evidence' => 'evidencia_configuracion',
            'photo_extra' => 'extra',
        ];

        foreach ($evidenceFields as $inputKey => $labelKey) {
            if ($request->hasFile($inputKey)) {
                $file = $request->file($inputKey);
                $ext = $file->getClientOriginalExtension() ?: 'jpg';
                $saved = $mediaService->savePublicly($file, $folderPath, $labelKey.'_'.time().'.'.$ext);
                $evidences[$labelKey] = $saved;

                if ($inputKey === 'photo_new_iccid') {
                    $installation->document_iccid = $saved;
                }
                if ($inputKey === 'photo_new_device') {
                    $installation->document_imeigps = $saved;
                }
                if ($inputKey === 'photo_sensor_evidence') {
                    $sensor = $installation->sensors()->first();
                    if ($sensor) {
                        $sensor->update(['photo_path' => $saved]);
                    }
                }
            }
        }

        $installation->revision_evidence_photos = $evidences;
        $installation->save();

        return response()->json(['success' => true]);
    }

    /**
     * Paso 4 de Revisión: Solución, Observaciones Finales y Cierre.
     */
    public function revisionStepFour(Request $request, $id)
    {
        $installation = InstallationDocument::findOrFail($id);

        $request->validate([
            'revision_solution' => 'required|string|min:5',
            'document_observation_general' => 'nullable|string',
            'test_monitoreo_passed' => 'nullable|boolean',
        ]);

        $updateData = [
            'revision_solution' => $request->revision_solution,
            'document_observation_general' => $request->document_observation_general,
            'status' => 'completed',
        ];

        $installation->update($updateData);

        // Si fue cambio de GPS (device_replacement) y se especificó un nuevo IMEI
        $revCategories = (array) ($installation->revision_category ?? []);
        if (in_array('device_replacement', $revCategories) && ! empty($installation->new_imei)) {
            $newDevice = GpsDevice::where('imei', $installation->new_imei)->first();
            if ($newDevice) {
                $newDevice->update([
                    'status' => 'installed',
                    'vehicle_plate' => $installation->document_plate,
                    'vehicle_model' => $installation->document_model,
                ]);

                // Asignar en ClientInventory
                ClientInventory::updateOrCreate(
                    [
                        'client_id' => $installation->client_id,
                        'itemable_type' => GpsDevice::class,
                        'itemable_id' => $newDevice->id,
                    ],
                    [
                        'quantity' => 1,
                        'status' => 'installed',
                    ]
                );

                // Si había un GPS anterior, marcarlo para retorno/mantenimiento
                if (! empty($installation->old_imei)) {
                    $oldDevice = GpsDevice::where('imei', $installation->old_imei)->first();
                    if ($oldDevice) {
                        $oldDevice->update([
                            'status' => 'to_repair',
                            'status_reason' => 'Retirado por revisión #'.$installation->id,
                        ]);

                        ClientInventory::where('client_id', $installation->client_id)
                            ->where('itemable_type', GpsDevice::class)
                            ->where('itemable_id', $oldDevice->id)
                            ->delete();
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'redirect' => route('tecnico-portal.installation.show', $installation->id),
        ]);
    }
}
