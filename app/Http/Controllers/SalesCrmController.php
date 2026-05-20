<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Models\Client;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesCrmController extends Controller
{
    public function create(): \Illuminate\View\View
    {
        $technicians = User::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $plans = \App\Models\ContractType::where('is_active', true)->get();
        $materials = \App\Models\Material::withSum('batches', 'quantity')
            ->orderBy('name')
            ->get();

        return view('pages.crm.sales.create', [
            'title' => 'Nueva Venta',
            'technicians' => $technicians,
            'plans' => $plans,
            'materials' => $materials,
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
                'installed_at' => $log->installed_at?->format('d/m/Y'),
                'group' => $log->unified_group ?? $log->original_group,
            ] : null,
            'gps' => $gps ? [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'brand' => $gps->brand,
                'model' => $gps->model,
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
            $log = \App\Models\InstallationLog::where('imei', strtoupper(trim($validated['imei'])))->latest('installed_at')->first();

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
            $results = \App\Models\InstallationLog::where('imei', 'LIKE', '%'.$q.'%')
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

        $sim = \App\Models\SimCard::where('iccid', strtoupper(trim($validated['iccid'])))->first();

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

        $results = \App\Models\SimCard::where('iccid', 'LIKE', '%'.$q.'%')
            ->where('sim_status', 'stock')
            ->limit(10)
            ->get(['id', 'iccid'])
            ->map(fn ($s) => [
                'value' => $s->iccid,
                'text' => $s->iccid,
            ]);

        return response()->json($results);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'sale_type' => ['required', 'in:prospecto,venta,servicio'],
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'account_type' => ['nullable', 'in:misma_cuenta,cuenta_diferente'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'vehicle_model' => ['nullable', 'string', 'max:255'],
            'referred_by' => ['nullable', 'integer', 'exists:users,id'],
            'gps_device_id' => ['nullable', 'integer', 'exists:gps_devices,id'],
            'sim_card_id' => ['nullable', 'integer', 'exists:sim_cards,id'],
            'contract_type_id' => ['nullable', 'required_if:sale_type,venta,servicio', 'exists:contract_types,id'],
            'amount' => ['nullable', 'required_if:sale_type,venta,servicio', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['nullable', 'array'],
            'materials.*.id' => ['required_with:materials', 'exists:materials,id'],
            'materials.*.quantity' => ['required_with:materials', 'integer', 'min:1'],
        ]);

        // Validar ICCID si se está asignando una nueva SIM
        if (! empty($validated['sim_card_id']) && ! empty($validated['gps_device_id'])) {
            $sim = \App\Models\SimCard::findOrFail($validated['sim_card_id']);
            if ($sim->sim_status !== 'stock') {
                return back()->withErrors(['sim_card_id' => 'La SIM seleccionada ya no está disponible.'])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            // 1. Determinar el cliente (Existente o Nuevo)
            $client = null;
            $isVentaOrServicio = in_array($validated['sale_type'], ['venta', 'servicio']);

            if ($validated['existing_client_id'] && ($validated['account_type'] ?? 'misma_cuenta') === 'misma_cuenta') {
                $client = Client::findOrFail($validated['existing_client_id']);
                // Actualizamos info básica si cambió
                $client->update([
                    'phone' => $validated['phone'] ?: $client->phone,
                    'whatsapp_number' => $validated['whatsapp_number'] ?: $client->whatsapp_number,
                    'email' => $validated['email'] ?: $client->email,
                ]);
            } else {
                // Crear nuevo perfil de cliente
                $initialStatus = $isVentaOrServicio ? CrmStatus::ProcesoCreacion : CrmStatus::Prospecto;

                $finalNotes = $validated['notes'] ?? '';
                if ($validated['sale_type'] === 'prospecto') {
                    $pPlate = $validated['vehicle_plate'] ?? 'N/A';
                    $pModel = $validated['vehicle_model'] ?? 'N/A';
                    $pImei = $request->input('gps_imei_manual', 'N/A');
                    if ($pPlate !== 'N/A' || $pImei !== 'N/A') {
                        $finalNotes = trim($finalNotes."\n\n[Datos Recopilados]\nVehículo: {$pPlate} ({$pModel})\nIMEI: {$pImei}");
                    }
                }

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
            if ($isVentaOrServicio && ! empty($validated['contract_type_id'])) {
                $plan = \App\Models\ContractType::findOrFail($validated['contract_type_id']);

                $contract = \App\Models\ClientContract::create([
                    'client_id' => $client->id,
                    'contract_type_id' => $plan->id,
                    'gps_device_id' => $validated['gps_device_id'] ?? null,
                    'amount' => $validated['amount'],
                    'start_date' => now(),
                    'next_payment_date' => now()->addMonths($plan->billing_period_months),
                    'status' => 'active',
                    'notes' => 'Generado automáticamente desde Nueva Venta.',
                ]);

                // 3. Generar Calendario de Pagos (Installments / One-time / Recurring)
                $this->generatePaymentSchedule($client, $contract, $plan);
            }

            // 4. Vincular Vehículo y SIM al GPS si aplica
            if (! empty($validated['gps_device_id'])) {
                $gps = GpsDevice::findOrFail($validated['gps_device_id']);

                $gpsUpdate = ['status' => 'installed'];
                if (! empty($validated['vehicle_plate'])) {
                    $gpsUpdate['vehicle_plate'] = strtoupper(trim($validated['vehicle_plate']));
                }

                // Vincular SIM si se proporcionó una nueva
                if (! empty($validated['sim_card_id'])) {
                    $gpsUpdate['sim_card_id'] = $validated['sim_card_id'];

                    // Actualizar estado de la SIM
                    $sim = \App\Models\SimCard::findOrFail($validated['sim_card_id']);
                    $sim->update(['sim_status' => 'installed']);
                }

                $gps->update($gpsUpdate);
            }

            // 5. Reducir Materiales del Stock
            if (! empty($validated['materials'])) {
                foreach ($validated['materials'] as $matInput) {
                    $this->deductMaterialFromBatches($matInput['id'], $matInput['quantity']);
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
        $batches = \App\Models\MaterialBatch::where('material_id', $materialId)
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
        $totalAmount = $contract->amount;
        $today = now();

        if ($plan->payment_type === 'one_time') {
            Payment::create([
                'client_id' => $client->id,
                'amount' => $totalAmount,
                'status' => 'pendiente',
                'period' => 'Pago Único',
                'due_date' => $today,
            ]);
        } elseif ($plan->payment_type === 'installments') {
            $count = $plan->installments_count ?: 1;
            $eachAmount = round($totalAmount / $count, 2);

            for ($i = 0; $i < $count; $i++) {
                Payment::create([
                    'client_id' => $client->id,
                    'amount' => $eachAmount,
                    'status' => 'pendiente',
                    'period' => 'Cuota '.($i + 1).' de '.$count,
                    'due_date' => $today->copy()->addMonths($i * $plan->billing_period_months),
                ]);
            }
        } else {
            // Recurrente: Creamos solo el primer pago pendiente
            Payment::create([
                'client_id' => $client->id,
                'amount' => $totalAmount,
                'status' => 'pendiente',
                'period' => $today->format('m/Y'),
                'due_date' => $today,
            ]);
        }
    }

    /**
     * Envía las credenciales y el manual PDF al cliente vía WhatsApp.
     */
    public function sendCredentials(Client $client): JsonResponse
    {
        if (empty($client->platform_username) || empty($client->whatsapp_number)) {
            return response()->json(['status' => 'error', 'message' => 'El cliente no tiene credenciales o número de WhatsApp.'], 422);
        }

        $firstName = trim(explode(' ', $client->name)[0]);
        $company = $client->platform_company ?: 'fleet.fchn';
        $code = $client->platform_code ?: '123456';
        $url = $client->platform_url ?: 'GPS Control';
        $pcUrl = $client->platform_pc_url ?: 'https://gps.gpscontrol.com';
        $mobileUrl = $client->platform_mobile_url ?: 'https://m.gpscontrol.com';

        $message = "Hola, buen día Sr. {$firstName},\n\nLe saluda Darwin Ordoñez del Equipo de Monitoreo de *Multiservice Solutions*.\n\nLe comparto sus credenciales de acceso a la plataforma GPS y los enlaces directos para que pueda ingresar desde su computadora o teléfono móvil.\n\n"
            ."🏢 *Compañía:* {$company}\n"
            ."👤 *Usuario:* {$client->platform_username}\n"
            ."🔑 *Contraseña:* {$client->platform_password}\n"
            ."🔢 *Código de Seguridad:* {$code}\n"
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
        $fileContent .= "🔢 Código: {$code}\n";
        $fileContent .= "🌐 Plataforma: {$url}\n\n";
        $fileContent .= "💻 Acceso PC: {$pcUrl}\n";
        $fileContent .= "📱 Acceso Móvil: {$mobileUrl}\n\n";
        $fileContent .= 'Multiservice Solutions - Monitoreo Satelital';

        $fileBase64 = base64_encode($fileContent);

        try {
            $botUrl = env('BOT_MICROSERVICE_URL', 'http://localhost:3000');
            $botToken = config('services.bot.api_token');

            // 1. Enviar el archivo TXT con las credenciales y el mensaje principal
            $responseTxt = \Illuminate\Support\Facades\Http::withToken($botToken)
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
            if (! \Illuminate\Support\Facades\File::exists($manualDir)) {
                \Illuminate\Support\Facades\File::makeDirectory($manualDir, 0755, true);
            }

            $manualPath = $manualDir.'/Manual_Plataforma_GPS.pdf';
            if (! \Illuminate\Support\Facades\File::exists($manualPath)) {
                $pdfDummy = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length 65 >>\nstream\nBT\n/F1 24 Tf\n100 700 Td\n(Manual de Plataforma GPS - Multiservice Solutions) Tj\nET\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000254 00000 n \n0000000368 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n437\n%%EOF";
                \Illuminate\Support\Facades\File::put($manualPath, $pdfDummy);
            }

            $pdfBase64 = base64_encode(\Illuminate\Support\Facades\File::get($manualPath));

            // Pausa humana de 5 segundos antes de enviar el segundo archivo adjunto (Estrategia Anti-Ban)
            sleep(5);

            $responsePdf = \Illuminate\Support\Facades\Http::withToken($botToken)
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
