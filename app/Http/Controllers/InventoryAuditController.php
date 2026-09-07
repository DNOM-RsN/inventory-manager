<?php

namespace App\Http\Controllers;

use App\Helpers\StatusBadge;
use App\Http\Requests\InventoryAudit\ProcessExcelInventoryAuditRequest;
use App\Http\Requests\InventoryAudit\ProcessScanInventoryAuditRequest;
use App\Http\Requests\InventoryAudit\StoreInventoryAuditRequest;
use App\Models\GpsDevice;
use App\Models\InventoryAudit;
use App\Models\InventoryAuditItem;
use App\Models\SimCard;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;
use Yajra\DataTables\Facades\DataTables;

class InventoryAuditController extends Controller
{
    // ─── Listado Principal ───────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('viewAny', InventoryAudit::class);
        if ($request->ajax()) {
            $audits = InventoryAudit::with('warehouse', 'createdBy')
                ->withCount([
                    'items',
                    'items as matched_count' => fn ($q) => $q->where('status', 'matched'),
                    'items as missing_count' => fn ($q) => $q->where('status', 'missing'),
                    'items as surplus_count' => fn ($q) => $q->where('status', 'surplus'),
                ]);

            return DataTables::of($audits)
                ->addColumn('warehouse_html', fn ($a) => '<span class="text-xs font-black uppercase">'.e($a->warehouse?->name ?? 'N/A').'</span>')
                ->addColumn('status_html', fn ($a) => StatusBadge::render($a->status))
                ->addColumn('progress_html', function ($a) {
                    $total = $a->items_count;
                    $pct = $total > 0 ? round(($a->matched_count / $total) * 100) : 0;
                    $color = $pct === 100 ? 'bg-emerald-500' : 'bg-brand-500';

                    return "<div class='flex items-center gap-2'>
                        <div class='h-1.5 w-24 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden'>
                            <div class='h-full rounded-full {$color}' style='width:{$pct}%'></div>
                        </div>
                        <span class='text-xs font-bold text-gray-500'>{$pct}%</span>
                    </div>";
                })
                ->addColumn('created_at_fmt', fn ($a) => '<span class="text-xs text-gray-400">'.format_date($a->created_at).'</span>')
                ->addColumn('actions', function ($a) {
                    $btn = '<div class="flex justify-end gap-2">';
                    $btn .= '<a href="'.route('inventory-audits.show', $a).'" class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-black text-white hover:bg-brand-500"><span class="material-symbols-outlined !text-sm">visibility</span> Ver</a>';
                    if ($a->isEditable()) {
                        $btn .= '<a href="'.route('inventory-audits.scan', $a).'" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-black text-white hover:bg-emerald-500"><span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Escanear</a>';
                    }
                    $btn .= '</div>';

                    return $btn;
                })
                ->rawColumns(['warehouse_html', 'status_html', 'progress_html', 'created_at_fmt', 'actions'])
                ->make(true);
        }

        return view('pages.inventory.audits.index', ['title' => 'Auditorías de Inventario']);
    }

    // ─── Crear e Iniciar Auditoría ───────────────────────────────

    public function create()
    {
        $this->authorize('create', InventoryAudit::class);
        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.inventory.audits.create', [
            'title' => 'Nueva Auditoría',
            'warehouses' => $warehouses,
        ]);
    }

    public function store(StoreInventoryAuditRequest $request)
    {
        $this->authorize('create', InventoryAudit::class);

        $hasGpsStock = $request->has('audit_gps_stock');
        $hasGpsProgrammed = $request->has('audit_gps_programmed');
        $hasSims = $request->has('audit_sims');

        if (! $hasGpsStock && ! $hasGpsProgrammed && ! $hasSims) {
            return back()->withErrors(['error' => 'Debes seleccionar al menos un sub-tipo a auditar.'])->withInput();
        }

        DB::beginTransaction();
        try {
            $audit = InventoryAudit::create([
                'name' => $request->name,
                'warehouse_id' => $request->warehouse_id,
                'status' => 'in_progress',
                'created_by' => auth()->id(),
                'started_at' => now(),
            ]);

            $now = now();
            $insertData = [];

            // GPS en Stock (almacén físico)
            if ($hasGpsStock) {
                $gpsDevices = GpsDevice::where('warehouse_id', $request->warehouse_id)
                    ->whereIn('status', ['stock', 'pending_check', 'checked', 'damaged'])
                    ->get(['id', 'imei', 'box_code']);

                foreach ($gpsDevices as $d) {
                    $insertData[] = [
                        'inventory_audit_id' => $audit->id,
                        'device_type' => 'App\Models\GpsDevice',
                        'device_id' => $d->id,
                        'expected_identifier' => $d->imei,
                        'box_code' => $d->box_code,
                        'status' => 'missing',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // GPS Programados (listos para instalar, filtrados por almacén)
            if ($hasGpsProgrammed) {
                $gpsProgrammed = GpsDevice::where('warehouse_id', $request->warehouse_id)
                    ->whereIn('status', ['Programado', 'programmed', 'pending_installation'])
                    ->get(['id', 'imei', 'box_code']);

                foreach ($gpsProgrammed as $d) {
                    $insertData[] = [
                        'inventory_audit_id' => $audit->id,
                        'device_type' => 'App\Models\GpsDevice',
                        'device_id' => $d->id,
                        'expected_identifier' => $d->imei,
                        'box_code' => $d->box_code,
                        'status' => 'missing',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Capturamos el estado actual de las Tarjetas SIM en stock
            if ($request->has('audit_sims')) {
                $simCards = SimCard::where('warehouse_id', $request->warehouse_id)
                    ->whereIn('sim_status', ['stock', 'pending_check', 'checked', 'damaged'])
                    ->get(['id', 'iccid']); // Las SIM Cards usan 'box_no' en lugar de 'box_code'

                foreach ($simCards as $s) {
                    $insertData[] = [
                        'inventory_audit_id' => $audit->id,
                        'device_type' => 'App\Models\SimCard',
                        'device_id' => $s->id,
                        'expected_identifier' => $s->iccid,
                        'box_code' => $s->box_no,
                        'status' => 'missing',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($insertData, 500) as $chunk) {
                InventoryAuditItem::insert($chunk);
            }

            DB::commit();

            return redirect()->route('inventory-audits.show', $audit)
                ->with('success', 'Auditoría iniciada con '.count($insertData).' componentes esperados.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Error al crear la auditoría: '.$e->getMessage()])->withInput();
        }
    }

    // ─── Vista de Detalle y Estadísticas ─────────────────────────

    public function show(InventoryAudit $inventoryAudit)
    {
        $this->authorize('view', $inventoryAudit);
        $audit = $inventoryAudit->load('warehouse', 'createdBy');

        // Unificamos las consultas de estadísticas en una sola
        $counts = $audit->items()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats = [
            'total' => array_sum($counts),
            'matched' => $counts['matched'] ?? 0,
            'missing' => $counts['missing'] ?? 0,
            'surplus' => $counts['surplus'] ?? 0,
        ];

        $stats['progress'] = ($stats['total'] - $stats['surplus']) > 0
            ? round(($stats['matched'] / ($stats['total'] - $stats['surplus'])) * 100)
            : 0;

        // Desglose por modelo de dispositivo
        $allItems = $audit->items()->with('device')->get();
        $breakdown = [];
        foreach ($allItems as $item) {
            $modelName = 'Otros';

            if ($item->device_type === 'App\Models\GpsDevice') {
                $modelName = $item->device?->equipmentModel?->name ?? $item->device?->model ?? 'GPS Sin Modelo';
            } elseif ($item->device_type === 'App\Models\SimCard') {
                $modelName = 'Tarjetas SIM';
            }

            if (! isset($breakdown[$modelName])) {
                $breakdown[$modelName] = [
                    'expected' => 0,
                    'matched' => 0,
                    'missing' => 0,
                    'surplus' => 0,
                ];
            }

            if ($item->status !== 'surplus') {
                $breakdown[$modelName]['expected']++;
            }
            $breakdown[$modelName][$item->status]++;
        }

        // Últimos 20 elementos escaneados para mostrar en tiempo real
        $recentItems = $audit->items()
            ->with(['scannedBy'])
            ->where('status', '!=', 'missing')
            ->latest()
            ->take(20)
            ->get();

        return view('pages.inventory.audits.show', compact('audit', 'stats', 'recentItems', 'breakdown') + ['title' => 'Auditoría: '.$audit->name]);
    }

    // ─── Vista del Escáner (Optimizada para Móviles) ─────────────

    public function scanView(InventoryAudit $inventoryAudit)
    {
        $this->authorize('perform', $inventoryAudit);
        abort_unless($inventoryAudit->isEditable(), 403, 'Esta auditoría ya no acepta cambios.');

        return view('pages.inventory.audits.scan', [
            'audit' => $inventoryAudit->load('warehouse'),
            'title' => 'Escáner — '.$inventoryAudit->name,
        ]);
    }

    // ─── Procesar Escaneo Individual (AJAX) ──────────────────────

    public function processScan(ProcessScanInventoryAuditRequest $request, InventoryAudit $inventoryAudit)
    {
        $this->authorize('perform', $inventoryAudit);
        abort_unless($inventoryAudit->isEditable(), 403);

        $code = trim($request->code);

        DB::beginTransaction();
        try {
            $isImei = preg_match('/^\d{15}$/', $code);
            $isIccid = preg_match('/^89\d{16,20}$/', $code);
            $isBoxCode = ! $isImei && ! $isIccid;

            $updatedCount = 0;
            $mode = '';

            if ($isBoxCode) {
                // ─── Modo Código de Caja ─────────────────────────────────
                $mode = 'caja';
                $affected = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                    ->where('box_code', $code)
                    ->where('status', 'missing')
                    ->update([
                        'status' => 'matched',
                        'scanned_identifier' => DB::raw('expected_identifier'),
                        'scanned_by' => auth()->id(),
                        'updated_at' => now(),
                    ]);

                if ($affected === 0) {
                    $exists = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                        ->where('box_code', $code)->exists();
                    if (! $exists) {
                        // GPS en la caja que no estaban en la expectativa (Sobrantes)
                        $surplusDevices = GpsDevice::where('box_code', $code)
                            ->where('warehouse_id', $inventoryAudit->warehouse_id)
                            ->get();
                        foreach ($surplusDevices as $d) {
                            InventoryAuditItem::firstOrCreate(
                                ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $d->imei],
                                [
                                    'device_type' => 'App\Models\GpsDevice',
                                    'device_id' => $d->id,
                                    'scanned_identifier' => $d->imei,
                                    'box_code' => $code,
                                    'status' => 'surplus',
                                    'scanned_by' => auth()->id(),
                                ]
                            );
                            $updatedCount++;
                        }

                        // SIM Cards sobrantes en la caja
                        $surplusSims = SimCard::where('box_no', $code)
                            ->where('warehouse_id', $inventoryAudit->warehouse_id)
                            ->get();
                        foreach ($surplusSims as $s) {
                            InventoryAuditItem::firstOrCreate(
                                ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $s->iccid],
                                [
                                    'device_type' => 'App\Models\SimCard',
                                    'device_id' => $s->id,
                                    'scanned_identifier' => $s->iccid,
                                    'box_code' => $code,
                                    'status' => 'surplus',
                                    'scanned_by' => auth()->id(),
                                ]
                            );
                            $updatedCount++;
                        }

                        if ($updatedCount === 0) {
                            InventoryAuditItem::create([
                                'inventory_audit_id' => $inventoryAudit->id,
                                'device_type' => 'App\Models\GpsDevice',
                                'scanned_identifier' => null,
                                'box_code' => $code,
                                'status' => 'surplus',
                                'scanned_by' => auth()->id(),
                            ]);
                            $updatedCount = 1;
                        }
                    }
                } else {
                    $updatedCount = $affected;
                }
            } else {
                // ─── Modo IMEI / ICCID Individual ────────────────────────
                $mode = $isImei ? 'imei' : 'iccid';
                $item = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                    ->where('expected_identifier', $code)
                    ->first();

                if ($item) {
                    if ($item->status === 'matched') {
                        DB::rollBack();

                        return response()->json(['status' => 'already_scanned', 'message' => "El identificador {$code} ya fue escaneado.", 'count' => 0]);
                    }
                    $item->update([
                        'status' => 'matched',
                        'scanned_identifier' => $code,
                        'scanned_by' => auth()->id(),
                    ]);
                    $updatedCount = 1;
                } else {
                    // IMEI o ICCID Sobrante (No esperado)
                    if ($isImei) {
                        $device = GpsDevice::where('imei', $code)->first();
                        InventoryAuditItem::firstOrCreate(
                            ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $code],
                            [
                                'device_type' => 'App\Models\GpsDevice',
                                'device_id' => $device?->id,
                                'scanned_identifier' => $code,
                                'box_code' => $device?->box_code,
                                'status' => 'surplus',
                                'scanned_by' => auth()->id(),
                            ]
                        );
                    } else {
                        $device = SimCard::where('iccid', $code)->first();
                        InventoryAuditItem::firstOrCreate(
                            ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $code],
                            [
                                'device_type' => 'App\Models\SimCard',
                                'device_id' => $device?->id,
                                'scanned_identifier' => $code,
                                'box_code' => $device?->box_no,
                                'status' => 'surplus',
                                'scanned_by' => auth()->id(),
                            ]
                        );
                    }
                    $updatedCount = 1;
                }
            }

            DB::commit();

            $stats = [
                'total' => $inventoryAudit->items()->count(),
                'matched' => $inventoryAudit->items()->where('status', 'matched')->count(),
                'missing' => $inventoryAudit->items()->where('status', 'missing')->count(),
                'surplus' => $inventoryAudit->items()->where('status', 'surplus')->count(),
            ];

            return response()->json([
                'status' => $updatedCount > 0 ? 'ok' : 'already_scanned',
                'message' => $updatedCount > 0
                    ? ($isBoxCode ? "Caja {$code}: {$updatedCount} equipos marcados." : "IMEI {$code} registrado.")
                    : 'El código ya fue registrado previamente.',
                'count' => $updatedCount,
                'mode' => $mode,
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ─── Procesamiento de Importación por Excel ──────────────────

    public function processExcel(ProcessExcelInventoryAuditRequest $request, InventoryAudit $inventoryAudit)
    {
        $this->authorize('perform', $inventoryAudit);
        abort_unless($inventoryAudit->isEditable(), 403);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $extension = $file->getClientOriginalExtension();

        $reader = SimpleExcelReader::create($path, $extension)->noHeaderRow();

        $codes = [];
        $reader->getRows()->each(function (array $row) use (&$codes) {
            foreach ($row as $cell) {
                $val = trim((string) $cell);
                if (! empty($val)) {
                    $codes[] = $val;
                }
            }
        });

        $codes = array_unique($codes);
        $results = ['matched' => 0, 'surplus' => 0, 'already' => 0];

        DB::beginTransaction();
        try {
            foreach ($codes as $code) {
                $isImei = preg_match('/^\d{15}$/', $code);
                $isIccid = preg_match('/^89\d{16,20}$/', $code);
                $isBoxCode = ! $isImei && ! $isIccid;

                if ($isImei || $isIccid) {
                    $item = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                        ->where('expected_identifier', $code)->first();

                    if ($item) {
                        if ($item->status !== 'matched') {
                            $item->update([
                                'status' => 'matched',
                                'scanned_identifier' => $code,
                                'scanned_by' => auth()->id(),
                            ]);
                            $results['matched']++;
                        } else {
                            $results['already']++;
                        }
                    } else {
                        if ($isImei) {
                            $device = GpsDevice::where('imei', $code)->first();
                            InventoryAuditItem::firstOrCreate(
                                ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $code],
                                [
                                    'device_type' => 'App\Models\GpsDevice',
                                    'device_id' => $device?->id,
                                    'scanned_identifier' => $code,
                                    'box_code' => $device?->box_code,
                                    'status' => 'surplus',
                                    'scanned_by' => auth()->id(),
                                ]
                            );
                        } else {
                            $device = SimCard::where('iccid', $code)->first();
                            InventoryAuditItem::firstOrCreate(
                                ['inventory_audit_id' => $inventoryAudit->id, 'expected_identifier' => $code],
                                [
                                    'device_type' => 'App\Models\SimCard',
                                    'device_id' => $device?->id,
                                    'scanned_identifier' => $code,
                                    'box_code' => $device?->box_no,
                                    'status' => 'surplus',
                                    'scanned_by' => auth()->id(),
                                ]
                            );
                        }
                        $results['surplus']++;
                    }
                } else {
                    // Si es Código de Caja
                    $affected = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                        ->where('box_code', $code)
                        ->where('status', 'missing')
                        ->update([
                            'status' => 'matched',
                            'scanned_identifier' => DB::raw('expected_identifier'),
                            'scanned_by' => auth()->id(),
                            'updated_at' => now(),
                        ]);

                    $results['matched'] += $affected;
                    if ($affected === 0) {
                        $results['already']++;
                    }
                }
            }

            DB::commit();

            $msg = "Excel procesado: {$results['matched']} coincidencias, {$results['surplus']} sobrantes, {$results['already']} ya estaban registrados.";

            return redirect()->route('inventory-audits.show', $inventoryAudit)->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Error al procesar el Excel: '.$e->getMessage()]);
        }
    }

    // ─── Conciliación ────────────────────────────────────────────

    public function reconcile(Request $request, InventoryAudit $inventoryAudit)
    {
        $this->authorize('reconcile', $inventoryAudit);
        abort_unless($inventoryAudit->isEditable(), 403);

        // Validamos la acción elegida para los equipos faltantes
        $missingAction = $request->input('missing_action', 'pending_installation');
        abort_unless(in_array($missingAction, ['lost', 'pending_installation']), 422, 'Acción no válida.');

        // Estados protegidos: estos equipos NUNCA serán modificados por la conciliación
        $protectedStatuses = ['distributed', 'installed', 'Programado'];

        DB::beginTransaction();
        try {
            // ── 1. Equipos FALTANTES ─────────────────────────────
            // Solo se modifican si su estado actual NO es un estado protegido
            $missingItems = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                ->where('status', 'missing')
                ->whereNotNull('device_id')
                ->get();

            $modifiedMissing = 0;
            $skippedProtected = 0;

            foreach ($missingItems as $item) {
                if ($item->device_type === 'App\Models\GpsDevice') {
                    $updated = GpsDevice::where('id', $item->device_id)
                        ->whereNotIn('status', $protectedStatuses)
                        ->update(['status' => $missingAction]);
                    $updated ? $modifiedMissing++ : $skippedProtected++;
                } elseif ($item->device_type === 'App\Models\SimCard') {
                    $updated = SimCard::where('id', $item->device_id)
                        ->whereNotIn('sim_status', $protectedStatuses)
                        ->update(['sim_status' => $missingAction]);
                    $updated ? $modifiedMissing++ : $skippedProtected++;
                }
            }

            // ── 2. Equipos SOBRANTES ──────────────────────────────
            // Los sobrantes regresan a stock en la bodega de la auditoría
            $surplusItems = InventoryAuditItem::where('inventory_audit_id', $inventoryAudit->id)
                ->where('status', 'surplus')
                ->whereNotNull('device_id')
                ->get();

            $returnedToStock = 0;

            foreach ($surplusItems as $item) {
                if ($item->device_type === 'App\Models\GpsDevice') {
                    $updated = GpsDevice::where('id', $item->device_id)
                        ->whereNotIn('status', $protectedStatuses)
                        ->update([
                            'status' => 'stock',
                            'warehouse_id' => $inventoryAudit->warehouse_id,
                        ]);
                    if ($updated) {
                        $returnedToStock++;
                    }
                } elseif ($item->device_type === 'App\Models\SimCard') {
                    $updated = SimCard::where('id', $item->device_id)
                        ->whereNotIn('sim_status', $protectedStatuses)
                        ->update([
                            'sim_status' => 'stock',
                            'warehouse_id' => $inventoryAudit->warehouse_id,
                        ]);
                    if ($updated) {
                        $returnedToStock++;
                    }
                }
            }

            // ── 3. Cerrar la auditoría ────────────────────────────
            $inventoryAudit->update([
                'status' => 'reconciled',
                'completed_by' => auth()->id(),
                'completed_at' => now(),
            ]);

            DB::commit();

            $actionLabel = $missingAction === 'lost' ? 'Extraviado' : 'Pendiente de Instalación';
            $msg = 'Auditoría conciliada. '
                ."{$modifiedMissing} equipos faltantes marcados como «{$actionLabel}», "
                ."{$returnedToStock} sobrantes regresados a stock."
                .($skippedProtected > 0 ? " {$skippedProtected} equipos protegidos (distribuidos/instalados) no fueron modificados." : '');

            return redirect()->route('inventory-audits.show', $inventoryAudit)
                ->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Error al conciliar: '.$e->getMessage()]);
        }
    }
}
