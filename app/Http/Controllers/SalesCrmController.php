<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Models\Accessory;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ClientInventory;
use App\Models\Commission;
use App\Models\ContractType;
use App\Models\CrmExternalDevice;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SimCard;
use App\Models\User;
use App\Services\MediaService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class SalesCrmController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:sales.create'),
        ];
    }

    public function create(): View
    {
        $technicians = User::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $plans = ContractType::where('is_active', true)->get();
        $materials = Material::withSum('batches', 'quantity')
            ->orderBy('name')
            ->get();

        $gpsDevices = GpsDevice::where('status', 'stock')->get();
        $simCards = SimCard::where('sim_status', 'stock')->get();
        $accessories = Accessory::where('status', 'available')->get();

        return view('pages.crm.sales.create', [
            'title' => 'Nueva Venta',
            'technicians' => $technicians,
            'plans' => $plans,
            'materials' => $materials,
            'gpsDevices' => $gpsDevices,
            'simCards' => $simCards,
            'accessories' => $accessories,
        ]);
    }

    /**
     * Busca el historial de instalación por número de placa.
     * Retorna datos del vehículo y, si existe, el GPS instalado con su SIM.
     */
    public function searchPlate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'min:3', 'max:20'],
        ]);

        $plate = strtoupper(trim($validated['plate']));

        // Buscar en installation_logs
        $log = InstallationLog::where('vehicle_plate', $plate)
            ->latest('installed_at')
            ->first();

        // Buscar GPS activo con esa placa en dispositivos
        $gps = GpsDevice::with('simCard')
            ->where('vehicle_plate', $plate)
            ->first();

        if (! $log && ! $gps) {
            return response()->json([
                'found' => false,
                'message' => 'No se encontró historial de instalación para la placa '.$plate.'.',
            ]);
        }

        $simWarning = null;

        if ($gps && ! $gps->simCard) {
            $simWarning = '⚠️ El GPS de esta placa NO tiene SIM Card asignada. Debes asignar una antes de proceder con la venta.';
        }

        return response()->json([
            'found' => true,
            'plate' => $plate,
            'log' => $log ? [
                'imei' => $log->imei,
                'vehicle_model' => $log->vehicle_model,
                'vehicle_alias' => $log->vehicle_alias,
                'installed_at' => $log->installed_at?->format('d/m/Y'),
                'group' => $log->unified_group ?? $log->original_group,
            ] : null,
            'gps' => $gps ? [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'brand' => $gps->brand,
                'model' => $gps->model,
                'vehicle_model' => $gps->vehicle_model,
                'vehicle_alias' => $gps->vehicle_alias,
                'status' => $gps->status,
                'iccid' => $gps->simCard?->iccid,
            ] : null,
            'sim_warning' => $simWarning,
        ]);
    }

    /**
     * Busca un GPS disponible por IMEI (stock o programado).
     * Rechaza si no tiene SIM Card asignada.
     */
    public function searchGps(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'imei' => ['required', 'string'],
        ]);

        $type = $request->get('type', 'venta');

        if ($type === 'prospecto') {
            $log = InstallationLog::where('imei', strtoupper(trim($validated['imei'])))->latest('installed_at')->first();

            if (! $log) {
                return response()->json(['status' => 'error', 'message' => 'IMEI no encontrado en los reportes de instalación.'], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => null, // No se vincula al inventario de forma estricta aún
                    'imei' => $log->imei,
                    'brand' => 'Reporte Instalación',
                    'model' => 'N/A',
                    'status' => 'installed',
                    'iccid' => 'N/A (Prospecto)',
                ],
            ]);
        }

        $gps = GpsDevice::with('simCard')
            ->where('imei', strtoupper(trim($validated['imei'])))
            ->first();

        if (! $gps) {
            return response()->json(['status' => 'error', 'message' => 'GPS no encontrado en el inventario físico.'], 404);
        }

        // Si no tiene SIM, notificamos que requiere una
        if (! $gps->simCard) {
            return response()->json([
                'status' => 'success',
                'needs_sim' => true,
                'data' => [
                    'id' => $gps->id,
                    'imei' => $gps->imei,
                    'brand' => $gps->brand,
                    'model' => $gps->model,
                    'status' => $gps->status,
                    'iccid' => null,
                ],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'needs_sim' => false,
            'data' => [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'brand' => $gps->brand,
                'model' => $gps->model,
                'status' => $gps->status,
                'iccid' => $gps->simCard->iccid,
            ],
        ]);
    }

    public function autocompleteGps(Request $request): JsonResponse
    {
        $q = $request->get('q', '');
        $type = $request->get('type', 'venta');

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        if ($type === 'prospecto') {
            $results = InstallationLog::where('imei', 'LIKE', '%'.$q.'%')
                ->limit(10)
                ->get(['id', 'imei', 'vehicle_plate', 'vehicle_model'])
                ->map(fn ($log) => [
                    'value' => $log->imei,
                    'text' => $log->imei.' (Placa: '.($log->vehicle_plate ?? 'N/A').')',
                ]);
        } else {
            // Permitir todos los GPS que estén en stock o distribuidos, tengan SIM o no
            $results = GpsDevice::whereIn('status', ['stock', 'distributed', 'Programado'])
                ->where('imei', 'LIKE', '%'.$q.'%')
                ->limit(10)
                ->get(['id', 'imei', 'brand', 'model'])
                ->map(fn ($g) => [
                    'value' => $g->imei,
                    'text' => $g->imei.' ('.($g->brand ?? 'N/A').' '.($g->model ?? 'N/A').')',
                ]);
        }

        return response()->json($results);
    }

    /**
     * Autocomplete de clientes existentes.
     */
    public function autocompleteClients(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = Client::where('name', 'LIKE', '%'.$q.'%')
            ->orWhere('phone', 'LIKE', '%'.$q.'%')
            ->orWhere('whatsapp_number', 'LIKE', '%'.$q.'%')
            ->limit(10)
            ->get(['id', 'name', 'phone', 'whatsapp_number', 'email', 'tax_id', 'platform_username', 'platform_password'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'whatsapp' => $c->whatsapp_number,
                'email' => $c->email,
                'tax_id' => $c->tax_id,
                'has_platform' => ! empty($c->platform_username),
                'username' => $c->platform_username,
                'password' => $c->platform_password,
                'text' => $c->name.' ('.($c->phone ?? 'S/T').')',
            ]);

        return response()->json($results);
    }

    public function searchSim(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'iccid' => ['required', 'string'],
        ]);

        $sim = SimCard::where('iccid', strtoupper(trim($validated['iccid'])))->first();

        if (! $sim) {
            return response()->json(['status' => 'error', 'message' => 'SIM Card no encontrada.'], 404);
        }

        if ($sim->sim_status !== 'stock') {
            return response()->json(['status' => 'error', 'message' => 'Esta SIM no está disponible en stock.'], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $sim->id,
                'iccid' => $sim->iccid,
            ],
        ]);
    }

    public function autocompleteSim(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = SimCard::where('iccid', 'LIKE', '%'.$q.'%')
            ->where('sim_status', 'stock')
            ->limit(10)
            ->get(['id', 'iccid'])
            ->map(fn ($s) => [
                'value' => $s->iccid,
                'text' => $s->iccid,
            ]);

        return response()->json($results);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sale_type' => ['required', 'in:prospecto,venta,servicio,venta_especial'],
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'account_type' => ['nullable', 'in:misma_cuenta,cuenta_diferente'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'vehicle_vin' => [
                'nullable',
                'string',
                'max:50',
                function ($attribute, $value, $fail) use ($request) {
                    $type = $request->input('sale_type');
                    if (in_array($type, ['venta', 'servicio'])) {
                        if ($request->filled('vehicle_plate') || $request->filled('gps_device_id') || $request->filled('gps_imei_manual')) {
                            if (empty($value)) {
                                $fail('El VIN (Chasis) del vehículo es obligatorio para ventas o servicios con placa o dispositivo.');
                            }
                        }
                    }
                },
            ],
            'vehicle_model' => ['nullable', 'string', 'max:255'],
            'vehicle_alias' => ['nullable', 'string', 'max:255'],
            'gps_imei_manual' => ['nullable', 'string', 'regex:/^\d{15}$/'],
            'sim_iccid_manual' => ['nullable', 'string', 'max:255'],
            'referred_by' => ['nullable', 'integer', 'exists:users,id'],
            'gps_device_id' => ['nullable', 'integer', 'exists:gps_devices,id'],
            'sim_card_id' => ['nullable', 'integer', 'exists:sim_cards,id'],
            'contract_type_id' => ['nullable', 'required_if:sale_type,venta,servicio', 'exists:contract_types,id'],
            'amount' => ['nullable', 'required_if:sale_type,venta,servicio', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['nullable', 'array'],
            'materials.*.id' => ['required_with:materials', 'exists:materials,id'],
            'materials.*.quantity' => ['required_with:materials', 'integer', 'min:1'],
            'includes_domicile' => ['nullable', 'string'],
            'includes_transfer' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'next_payment_date' => ['nullable', 'date'],
            'billing_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],

            // Equipos Especiales
            'gps_device_ids' => ['nullable', 'array'],
            'gps_device_ids.*' => ['exists:gps_devices,id'],
            'sim_card_ids' => ['nullable', 'array'],
            'sim_card_ids.*' => ['exists:sim_cards,id'],
            'accessory_ids' => ['nullable', 'array'],
            'accessory_ids.*' => ['exists:accessories,id'],

            'special_items' => ['nullable', 'array'],
            'special_items.*.id' => ['required_with:special_items', 'integer'],
            'special_items.*.type' => ['required_with:special_items', 'string', 'in:gps,sim,accessory,material'],
            'special_items.*.quantity' => ['required_with:special_items', 'integer', 'min:1'],
            'special_items.*.price' => ['required_with:special_items', 'numeric', 'min:0'],
            'special_items.*.discount' => ['nullable', 'numeric', 'min:0', 'max:100'],

            // Campos de pago inmediato (de un solo)
            'immediate_payment' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'payment_voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'invoice_date' => ['nullable', 'date'],
            'payment_invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Validar ICCID si se está asignando una nueva SIM
        if (! empty($validated['sim_card_id']) && ! empty($validated['gps_device_id'])) {
            $sim = SimCard::findOrFail($validated['sim_card_id']);
            if ($sim->sim_status !== 'stock') {
                return back()->withErrors(['sim_card_id' => 'La SIM seleccionada ya no está disponible.'])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            // 1. Determinar el cliente (Existente o Nuevo)
            $client = null;
            $isVentaOrServicio = in_array($validated['sale_type'], ['venta', 'servicio']);

            $finalNotes = $validated['notes'] ?? '';

            if (($validated['existing_client_id'] ?? null) && ($validated['account_type'] ?? 'misma_cuenta') === 'misma_cuenta') {
                $client = Client::findOrFail($validated['existing_client_id']);
                // Actualizamos info básica si cambió
                $client->update([
                    'phone' => ($validated['phone'] ?? null) ?: $client->phone,
                    'whatsapp_number' => ($validated['whatsapp_number'] ?? null) ?: $client->whatsapp_number,
                    'email' => ($validated['email'] ?? null) ?: $client->email,
                ]);
            } else {
                // Crear nuevo perfil de cliente
                $initialStatus = $isVentaOrServicio ? CrmStatus::ProcesoCreacion : CrmStatus::Prospecto;

                if ($validated['sale_type'] === 'prospecto') {
                    $pPlate = $validated['vehicle_plate'] ?? 'N/A';
                    $pModel = $validated['vehicle_model'] ?? 'N/A';
                    $pImei = $request->input('gps_imei_manual', 'N/A');
                    if ($pPlate !== 'N/A' || $pImei !== 'N/A') {
                        $finalNotes = trim($finalNotes."\n\n[Datos Recopilados]\nVehículo: {$pPlate} ({$pModel})\nIMEI: {$pImei}");
                    }
                }
                // Generar credenciales de plataforma

                $client = Client::create([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'] ?? null,
                    'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                    'email' => $validated['email'] ?? null,
                    'tax_id' => $validated['tax_id'] ?? null,
                    'referred_by' => $validated['referred_by'] ?? null,
                    'crm_status' => $initialStatus,
                    'notes' => $finalNotes ?: null,
                    'is_active' => true,

                ]);

                if ($isVentaOrServicio) {
                    $client->generatePlatformCredentials();
                }

                $client->statusHistories()->create([
                    'changed_by' => Auth::id(),
                    'old_status' => null,
                    'new_status' => $client->crm_status->value,
                    'notes' => 'Registro inicial desde Nueva Venta.',
                ]);
            }

            // 2. Crear el Contrato (si es Venta o Servicio)
            // 2. Vincular Vehículo y SIM al GPS si aplica (Antes de crear el contrato para asegurar que el calendario de pagos lea la placa correcta)
            $externalDeviceId = null;
            if (! empty($validated['gps_device_id'])) {
                $gps = GpsDevice::findOrFail($validated['gps_device_id']);

                $gpsUpdate = ['status' => 'installed'];
                if (! empty($validated['vehicle_plate'])) {
                    $gpsUpdate['vehicle_plate'] = strtoupper(trim($validated['vehicle_plate']));
                }
                if (! empty($validated['vehicle_model'])) {
                    $gpsUpdate['vehicle_model'] = $validated['vehicle_model'];
                }
                if (! empty($validated['vehicle_alias'])) {
                    $gpsUpdate['vehicle_alias'] = trim($validated['vehicle_alias']);
                }

                // Vincular SIM si se proporcionó una nueva
                if (! empty($validated['sim_card_id'])) {
                    $gpsUpdate['sim_card_id'] = $validated['sim_card_id'];

                    // Actualizar estado de la SIM
                    $sim = SimCard::findOrFail($validated['sim_card_id']);
                    $sim->update(['sim_status' => 'installed']);
                }

                $gps->update($gpsUpdate);
            } elseif ($isVentaOrServicio && ! empty($validated['vehicle_plate'])) {
                // Registrar dispositivo/vehículo externo
                $extDevice = CrmExternalDevice::create([
                    'client_id' => $client->id,
                    'vehicle_plate' => strtoupper(trim($validated['vehicle_plate'])),
                    'vehicle_model' => $validated['vehicle_model'] ?? null,
                    'vehicle_alias' => $validated['vehicle_alias'] ?? null,
                    'gps_imei' => $validated['gps_imei_manual'] ?? null,
                    'sim_iccid' => $validated['sim_iccid_manual'] ?? null,
                    'status' => 'active',
                ]);
                $externalDeviceId = $extDevice->id;
            }

            // 3. Crear el Contrato (si es Venta o Servicio)
            if ($isVentaOrServicio && ! empty($validated['contract_type_id'])) {
                $plan = ContractType::findOrFail($validated['contract_type_id']);
                $months = $plan->billing_period_months ?: 1;
                $monthlyAmount = round($validated['amount'] / $months, 2);
                $isPaidImmediately = ! empty($validated['immediate_payment']) && ($validated['immediate_payment'] === '1' || $validated['immediate_payment'] === 'on' || $validated['immediate_payment'] === 'true');

                // Si pagó inmediatamente, el cliente pasa a Entregado directamente
                if ($isPaidImmediately) {
                    $client->update(['crm_status' => CrmStatus::Entregado]);
                }

                $contractNotes = 'Generado automáticamente desde Nueva Venta.';
                if (empty($validated['gps_device_id']) && ! empty($validated['vehicle_plate'])) {
                    $contractNotes .= "\n\nVehículo: ".strtoupper(trim($validated['vehicle_plate'])).' ('.($validated['vehicle_model'] ?? 'N/A').')';
                    if (! empty($validated['vehicle_alias'])) {
                        $contractNotes .= "\nAlias: ".trim($validated['vehicle_alias']);
                    }
                    if (! empty($validated['vehicle_vin'])) {
                        $contractNotes .= "\nVIN/Chasis: ".strtoupper(trim($validated['vehicle_vin']));
                    }
                }

                // Generar código de plataforma único (6 dígitos)
                $platformCode = null;
                if (! empty($validated['vehicle_plate']) || ! empty($validated['gps_device_id']) || ! empty($validated['gps_imei_manual'])) {
                    do {
                        $platformCode = (string) random_int(100000, 999999);
                    } while (ClientContract::where('platform_code', $platformCode)->exists());
                }

                // Crear contrato en la plataforma externa
                $contract = ClientContract::create([
                    'client_id' => $client->id,
                    'contract_type_id' => $plan->id,
                    'gps_device_id' => $validated['gps_device_id'] ?? null,
                    'crm_external_device_id' => $externalDeviceId,
                    'amount' => $monthlyAmount,
                    'start_date' => $validated['start_date'] ?? now(),
                    'next_payment_date' => $validated['next_payment_date'] ?? ($isPaidImmediately ? now()->addMonths($months) : now()),
                    'billing_day' => $validated['billing_day'] ?? null,
                    'last_invoiced_at' => $isPaidImmediately && ! empty($validated['invoice_number']) ? ($validated['invoice_date'] ?? now()) : null,
                    'status' => 'active',
                    'notes' => $contractNotes,
                    'platform_code' => $platformCode,
                ]);

                // 4. Generar Calendario de Pagos o Registrar Pago Validado de inmediato
                if ($isPaidImmediately) {
                    $mediaService = app(MediaService::class);
                    $voucherPath = null;
                    if ($request->hasFile('payment_voucher')) {
                        $voucherPath = $mediaService->savePublicly($request->file('payment_voucher'), 'vouchers');
                    }

                    $invoiceFile = $request->file('payment_invoice_file');
                    if (! $invoiceFile) {
                        $invoiceFile = $request->file('invoice_file');
                    }

                    $invoicePath = null;
                    if ($invoiceFile) {
                        $invoicePath = $mediaService->savePublicly($invoiceFile, 'invoices');
                    }

                    if (! $invoicePath && $voucherPath && ! empty($validated['invoice_number'])) {
                        $invoicePath = $voucherPath;
                    } elseif (! $voucherPath && $invoicePath) {
                        $voucherPath = $invoicePath;
                    }

                    // Pago único por el monto TOTAL del plan (el cliente cubre todos los meses de una sola vez)
                    $totalAmount = (float) $validated['amount'];
                    $subtotal = ! empty($validated['invoice_number']) ? round($totalAmount / 1.15, 2) : $totalAmount;
                    $taxAmount = ! empty($validated['invoice_number']) ? round($totalAmount - $subtotal, 2) : 0;
                    $pStart = ! empty($validated['period_start']) ? Carbon::parse($validated['period_start']) : ($contract->start_date ? Carbon::parse($contract->start_date) : now());
                    $pEnd = ! empty($validated['period_end']) ? Carbon::parse($validated['period_end']) : Carbon::parse($contract->next_payment_date);

                    Payment::create([
                        'client_id' => $client->id,
                        'client_contract_id' => $contract->id,
                        'client_name' => $client->name,
                        'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: 'N/A',
                        'plan_name' => $plan->name,
                        'validated_by' => Auth::id(),
                        'amount' => $totalAmount,
                        'subtotal' => $subtotal,
                        'tax_amount' => $taxAmount,
                        'status' => 'validated',
                        'voucher_path' => $voucherPath,
                        'payment_method' => $request->payment_method ?: 'transferencia',
                        'invoice_number' => $request->invoice_number,
                        'invoice_path' => $invoicePath,
                        'invoice_date' => $validated['invoice_date'] ?? ($request->filled('invoice_number') ? now() : null),
                        'notes' => $request->payment_notes,
                        'period' => $months > 1 ? 'Pago único ('.$months.' meses)' : now()->format('m/Y'),
                        'period_start' => $pStart,
                        'period_end' => $pEnd,
                        'due_date' => $contract->start_date ? Carbon::parse($contract->start_date) : now(),
                        'validated_at' => now(),
                    ]);

                    // Bitácora log del pago único
                    $currencySymbol = app_setting('currency_symbol', 'L.');
                    $payNotes = 'Pago único registrado por '.$currencySymbol.' '.number_format($totalAmount, 2).' — Plan '.$plan->name.' ('.$months.' mes(es) cubiertos de una sola vez).';
                    if ($request->payment_method) {
                        $payNotes .= ' Método: '.ucfirst($request->payment_method).'.';
                    }
                    if ($request->invoice_number) {
                        $payNotes .= ' Factura N° '.$request->invoice_number.'.';
                        if (! empty($validated['invoice_date'])) {
                            $payNotes .= ' [Emisión: '.Carbon::parse($validated['invoice_date'])->format('d/m/Y').'].';
                        }
                    }
                    $payNotes .= ' Cobertura: '.$pStart->format('d/m/Y').' al '.$pEnd->format('d/m/Y').'.';
                    $payNotes .= ' Próximo cobro: '.$contract->next_payment_date->format('d/m/Y').'.';

                    $client->statusHistories()->create([
                        'client_contract_id' => $contract->id,
                        'changed_by' => Auth::id(),
                        'old_status' => $client->crm_status?->value,
                        'new_status' => CrmStatus::Entregado->value,
                        'notes' => $payNotes,
                    ]);
                } else {
                    $this->generatePaymentSchedule($client, $contract, $plan);
                }
            }

            // 5. Reducir Materiales del Stock y Añadir a ClientInventory si es Venta Especial
            if (! empty($validated['materials'])) {
                foreach ($validated['materials'] as $matInput) {
                    $this->deductMaterialFromBatches($matInput['id'], $matInput['quantity']);

                    if ($validated['sale_type'] === 'venta_especial') {
                        ClientInventory::create([
                            'client_id' => $client->id,
                            'itemable_type' => Material::class,
                            'itemable_id' => $matInput['id'],
                            'quantity' => $matInput['quantity'],
                            'status' => 'consumed', // Los materiales se consumen de una vez
                        ]);
                    }
                }
            }

            // 6. Registrar en Historial de Ventas (Sale) para retrocompatibilidad y Venta Especial
            if ($isVentaOrServicio || $validated['sale_type'] === 'venta_especial') {
                $totalAmount = 0;
                if ($validated['sale_type'] === 'venta_especial') {
                    if (! empty($validated['special_items'])) {
                        foreach ($validated['special_items'] as $item) {
                            $price = (float) $item['price'];
                            $qty = (int) $item['quantity'];
                            $discount = (float) ($item['discount'] ?? 0);
                            $discountAmount = $price * $qty * ($discount / 100);
                            $totalAmount += ($price * $qty) - $discountAmount;
                        }
                    }
                    // Sumar ISV (15%)
                    $totalAmount = $totalAmount * 1.15;
                } else {
                    $totalAmount = $validated['amount'] ?? 0;
                }

                $sale = Sale::create([
                    'client_id' => $client->id,
                    'user_id' => Auth::id(), // Registrado por
                    'total_amount' => $totalAmount,
                    'status' => 'completed',
                    'sale_type' => $validated['sale_type'],
                    'notes' => $finalNotes ?: null,
                ]);

                if ($isVentaOrServicio) {
                    // Registrar el dispositivo (GPS o Externo)
                    if (! empty($validated['gps_device_id'])) {
                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'itemable_type' => GpsDevice::class,
                            'itemable_id' => $validated['gps_device_id'],
                            'quantity' => 1,
                            'price' => 0,
                        ]);
                    } elseif ($externalDeviceId) {
                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'itemable_type' => CrmExternalDevice::class,
                            'itemable_id' => $externalDeviceId,
                            'quantity' => 1,
                            'price' => 0,
                        ]);
                    }
                } elseif ($validated['sale_type'] === 'venta_especial') {
                    // Procesar Equipos de Venta Especial a través de special_items
                    if (! empty($validated['special_items'])) {
                        foreach ($validated['special_items'] as $item) {
                            $itemId = $item['id'];
                            $type = $item['type'];
                            $qty = (int) $item['quantity'];
                            $price = (float) $item['price'];
                            $discount = (float) ($item['discount'] ?? 0);
                            $discountAmount = $price * $qty * ($discount / 100);
                            $itemTotal = ($price * $qty) - $discountAmount;

                            if ($type === 'gps') {
                                $gps = GpsDevice::findOrFail($itemId);
                                SaleItem::create([
                                    'sale_id' => $sale->id,
                                    'itemable_type' => GpsDevice::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'price' => $price,
                                ]);
                                ClientInventory::create([
                                    'client_id' => $client->id,
                                    'itemable_type' => GpsDevice::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'status' => 'stock',
                                ]);
                                $gps->update(['status' => 'sold_to_client']);
                            } elseif ($type === 'sim') {
                                $sim = SimCard::findOrFail($itemId);
                                SaleItem::create([
                                    'sale_id' => $sale->id,
                                    'itemable_type' => SimCard::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'price' => $price,
                                ]);
                                ClientInventory::create([
                                    'client_id' => $client->id,
                                    'itemable_type' => SimCard::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'status' => 'stock',
                                ]);
                                $sim->update(['sim_status' => 'sold_to_client']);
                            } elseif ($type === 'accessory') {
                                $acc = Accessory::findOrFail($itemId);
                                SaleItem::create([
                                    'sale_id' => $sale->id,
                                    'itemable_type' => Accessory::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'price' => $price,
                                ]);
                                ClientInventory::create([
                                    'client_id' => $client->id,
                                    'itemable_type' => Accessory::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => 1,
                                    'status' => 'stock',
                                ]);
                                $acc->update(['status' => 'sold']);
                            } elseif ($type === 'material') {
                                $this->deductMaterialFromBatches($itemId, $qty);
                                SaleItem::create([
                                    'sale_id' => $sale->id,
                                    'itemable_type' => Material::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => $qty,
                                    'price' => $price,
                                ]);
                                ClientInventory::create([
                                    'client_id' => $client->id,
                                    'itemable_type' => Material::class,
                                    'itemable_id' => $itemId,
                                    'quantity' => $qty,
                                    'status' => 'consumed',
                                ]);
                            }
                        }
                    }

                    // Fallback para compatibilidad anterior (dropdowns)
                    if (! empty($validated['gps_device_ids'])) {
                        foreach ($validated['gps_device_ids'] as $gpsId) {
                            $gps = GpsDevice::find($gpsId);
                            SaleItem::create(['sale_id' => $sale->id, 'itemable_type' => GpsDevice::class, 'itemable_id' => $gpsId, 'quantity' => 1, 'price' => 0]);
                            ClientInventory::create(['client_id' => $client->id, 'itemable_type' => GpsDevice::class, 'itemable_id' => $gpsId, 'quantity' => 1, 'status' => 'stock']);
                            $gps->update(['status' => 'sold_to_client']);
                        }
                    }

                    if (! empty($validated['sim_card_ids'])) {
                        foreach ($validated['sim_card_ids'] as $simId) {
                            $sim = SimCard::find($simId);
                            SaleItem::create(['sale_id' => $sale->id, 'itemable_type' => SimCard::class, 'itemable_id' => $simId, 'quantity' => 1, 'price' => 0]);
                            ClientInventory::create(['client_id' => $client->id, 'itemable_type' => SimCard::class, 'itemable_id' => $simId, 'quantity' => 1, 'status' => 'stock']);
                            $sim->update(['sim_status' => 'sold_to_client']);
                        }
                    }

                    if (! empty($validated['accessory_ids'])) {
                        foreach ($validated['accessory_ids'] as $accId) {
                            $acc = Accessory::find($accId);
                            SaleItem::create(['sale_id' => $sale->id, 'itemable_type' => Accessory::class, 'itemable_id' => $accId, 'quantity' => 1, 'price' => 0]);
                            ClientInventory::create(['client_id' => $client->id, 'itemable_type' => Accessory::class, 'itemable_id' => $accId, 'quantity' => 1, 'status' => 'stock']);
                            $acc->update(['status' => 'sold']);
                        }
                    }

                    if (! empty($validated['materials'])) {
                        foreach ($validated['materials'] as $matInput) {
                            SaleItem::create(['sale_id' => $sale->id, 'itemable_type' => Material::class, 'itemable_id' => $matInput['id'], 'quantity' => $matInput['quantity'], 'price' => 0]);
                        }
                    }
                }

                // Generar Comisiones
                if (! empty($validated['referred_by'])) {
                    $isPaidImmediately = ! empty($validated['immediate_payment']) && ($validated['immediate_payment'] === '1' || $validated['immediate_payment'] === 'on' || $validated['immediate_payment'] === 'true');
                    $commissions = [];

                    if ($validated['sale_type'] === 'servicio') {
                        $commissions[] = ['concept' => 'Servicio', 'amount' => 200];
                    } elseif ($validated['sale_type'] === 'venta') {
                        $commissions[] = ['concept' => 'Equipo', 'amount' => 500];
                        $commissions[] = ['concept' => 'Servicio', 'amount' => 200];
                    }

                    if (! empty($validated['includes_domicile'])) {
                        $commissions[] = ['concept' => 'Domicilio', 'amount' => 300];
                    }

                    if (! empty($validated['includes_transfer'])) {
                        $commissions[] = ['concept' => 'Traslado', 'amount' => 400];
                    }

                    foreach ($commissions as $comm) {
                        $commission = Commission::create([
                            'user_id' => $validated['referred_by'],
                            'sale_id' => $sale->id,
                            'concept' => $comm['concept'],
                            'amount' => $comm['amount'],
                            'client_paid' => $isPaidImmediately,
                            'status' => 'pending',
                        ]);

                        // Enviar notificación al referido
                        app(NotificationService::class)->notifyReferralAdded($commission);
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['general' => 'Error al guardar: '.$e->getMessage()])->withInput();
        }

        return redirect()->route('crm.show', $client)->with('success', 'Registro completado.');
    }

    /**
     * Deduce materiales de los lotes disponibles usando lógica FIFO.
     */
    protected function deductMaterialFromBatches(int $materialId, int $quantityToDeduct)
    {
        $batches = MaterialBatch::where('material_id', $materialId)
            ->where('quantity', '>', 0)
            ->orderBy('received_at', 'asc') // FIFO
            ->get();

        foreach ($batches as $batch) {
            if ($quantityToDeduct <= 0) {
                break;
            }

            if ($batch->quantity >= $quantityToDeduct) {
                $batch->decrement('quantity', $quantityToDeduct);
                $quantityToDeduct = 0;
            } else {
                $quantityToDeduct -= $batch->quantity;
                $batch->update(['quantity' => 0]);
            }
        }
    }

    protected function generatePaymentSchedule($client, $contract, $plan)
    {
        $startDate = $contract->start_date ? Carbon::parse($contract->start_date) : now();
        $gps = $contract->gpsDevice ?: ($contract->gps_device_id ? GpsDevice::find($contract->gps_device_id) : null);
        $ext = $contract->externalDevice ?: ($contract->crm_external_device_id ? CrmExternalDevice::find($contract->crm_external_device_id) : null);
        $plate = $gps?->vehicle_plate ?: ($ext?->vehicle_plate ?: 'N/A');

        $months = $plan->billing_period_months ?: 1;
        $monthlyAmount = $contract->amount;

        if ($plan->payment_type === 'one_time') {
            $periodEnd = $startDate->copy()->addMonths($months);
            Payment::create([
                'client_id' => $client->id,
                'client_contract_id' => $contract->id,
                'client_name' => $client->name,
                'vehicle_plate' => $plate,
                'plan_name' => $plan->name,
                'amount' => $monthlyAmount,
                'status' => 'pendiente',
                'period' => 'Pago Único',
                'period_start' => $startDate,
                'period_end' => $periodEnd,
                'due_date' => $startDate,
            ]);
        } else {
            $billingDay = $contract->billing_day;
            // Recurrente y Cuotas: Se dividen los cobros en mensualidades con su respectivo rango de periodo
            for ($i = 0; $i < $months; $i++) {
                $cycleStart = $startDate->copy()->addMonths($i);
                $cycleEnd = $startDate->copy()->addMonths($i + 1);

                $dueDate = $cycleStart->copy();
                if ($billingDay && $billingDay >= 1 && $billingDay <= 31) {
                    $day = min($billingDay, $dueDate->daysInMonth);
                    $dueDate->setDay($day);
                }

                Payment::create([
                    'client_id' => $client->id,
                    'client_contract_id' => $contract->id,
                    'client_name' => $client->name,
                    'vehicle_plate' => $plate,
                    'plan_name' => $plan->name,
                    'amount' => $monthlyAmount,
                    'status' => 'pendiente',
                    'period' => $months > 1 ? 'Cuota '.($i + 1).' de '.$months : $cycleStart->format('m/Y'),
                    'period_start' => $cycleStart,
                    'period_end' => $cycleEnd,
                    'due_date' => $dueDate,
                ]);
            }
        }
    }

    /**
     * Envía las credenciales y el manual PDF al cliente vía WhatsApp.
     */
    public function sendCredentials(Request $request, Client $client): JsonResponse
    {
        if (empty($client->platform_username) || empty($client->whatsapp_number)) {
            return response()->json(['status' => 'error', 'message' => 'El cliente no tiene credenciales o número de WhatsApp.'], 422);
        }

        $firstName = trim(explode(' ', $client->name)[0]);
        $company = $client->platform_company ?: 'fleet.fchn';

        // Obtener el codigo de contrato para enviar el codigo del dispositivo
        $contractId = $request->query('contract_id');
        $contract = $client->contracts()->find($contractId);
        $code = $contract ? $contract->platform_code : 'N/A';
        // URLs
        $url = $client->platform_url ?: 'GPS Control';
        $pcUrl = $client->platform_pc_url ?: 'https://gps.gpscontrol.com';
        $mobileUrl = $client->platform_mobile_url ?: 'https://m.gpscontrol.com';

        $message = "Hola, buen día Sr. {$firstName},\n\nLe saluda Darwin Ordoñez del Equipo de Monitoreo de *Multiservice Solutions*.\n\nLe comparto sus credenciales de acceso a la plataforma GPS y los enlaces directos para que pueda ingresar desde su computadora o teléfono móvil.\n\n"
            ."🏢 *Compañía:* {$company}\n"
            ."👤 *Usuario:* {$client->platform_username}\n"
            ."🔑 *Contraseña:* {$client->platform_password}\n"
            ."🔢 *Código de Dispositivo:* {$code}\n"
            ."🌐 *Plataforma:* {$url}\n\n"
            ."💻 *Acceso PC:* {$pcUrl}\n"
            ."📱 *Acceso Móvil:* {$mobileUrl}\n\n"
            ."📄 *Adjuntos:* Encontrará un archivo de texto con estas credenciales y el *Manual de Usuario PDF* para apoyarle en el uso del sistema.\n\n"
            ."Aprovecho para consultarle sobre su disponibilidad de tiempo para coordinar la capacitación de forma adecuada según su agenda.\n\n"
            ."Quedo atento a su confirmación.\n\nMuchas gracias y bienvenido a la plataforma. 🚙✨";

        $fileContent = "--- CREDENCIALES DE ACCESO PLATAFORMA GPS ---\n\n";
        $fileContent .= "🏢 Compañía: {$company}\n";
        $fileContent .= "👤 Usuario: {$client->platform_username}\n";
        $fileContent .= "🔑 Contraseña: {$client->platform_password}\n";
        $fileContent .= "🔢 Código del Dispositivo: {$code}\n";
        $fileContent .= "🌐 Plataforma: {$url}\n\n";
        $fileContent .= "💻 Acceso PC: {$pcUrl}\n";
        $fileContent .= "📱 Acceso Móvil: {$mobileUrl}\n\n";
        $fileContent .= 'Multiservice Solutions - Monitoreo Satelital';

        $fileBase64 = base64_encode($fileContent);

        try {
            $botUrl = env('BOT_MICROSERVICE_URL', 'http://localhost:3000');
            $botToken = config('services.bot.api_token');

            // 1. Enviar el archivo TXT con las credenciales y el mensaje principal
            $responseTxt = Http::withToken($botToken)
                ->post("{$botUrl}/api/bot/send-document", [
                    'phone' => $client->whatsapp_number,
                    'message' => $message,
                    'fileName' => "Credenciales_{$firstName}.txt",
                    'fileContentBase64' => $fileBase64,
                    'mimeType' => 'text/plain',
                ]);

            if (! $responseTxt->successful()) {
                return response()->json(['status' => 'error', 'message' => 'Error al enviar archivo de credenciales: '.$responseTxt->body()], 500);
            }

            // 2. Verificar/Crear el PDF del manual y enviarlo
            $manualDir = public_path('manualbot');
            if (! File::exists($manualDir)) {
                File::makeDirectory($manualDir, 0755, true);
            }

            $manualPath = $manualDir.'/Manual_Plataforma_GPS.pdf';
            if (! File::exists($manualPath)) {
                $pdfDummy = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length 65 >>\nstream\nBT\n/F1 24 Tf\n100 700 Td\n(Manual de Plataforma GPS - Multiservice Solutions) Tj\nET\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000254 00000 n \n0000000368 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n437\n%%EOF";
                File::put($manualPath, $pdfDummy);
            }

            $pdfBase64 = base64_encode(File::get($manualPath));

            // Pausa humana de 5 segundos antes de enviar el segundo archivo adjunto (Estrategia Anti-Ban)
            sleep(5);

            $responsePdf = Http::withToken($botToken)
                ->post("{$botUrl}/api/bot/send-document", [
                    'phone' => $client->whatsapp_number,
                    'message' => "📘 *Manual de Usuario Oficial*\nAdjunto le compartimos el manual paso a paso para el uso de la plataforma GPS.",
                    'fileName' => 'Manual_Plataforma_GPS.pdf',
                    'fileContentBase64' => $pdfBase64,
                    'mimeType' => 'application/pdf',
                ]);

            if ($responsePdf->successful()) {
                return response()->json(['status' => 'success', 'message' => 'Credenciales y Manual PDF enviados correctamente por WhatsApp.']);
            }

            return response()->json(['status' => 'error', 'message' => 'Credenciales enviadas, pero hubo un error con el Manual PDF: '.$responsePdf->body()], 500);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Fallo de conexión con el Bot: '.$e->getMessage()], 500);
        }
    }
}
