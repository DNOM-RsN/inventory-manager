<?php

namespace App\Http\Controllers\Crm;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsappMessageJob;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\CrmTemplate;
use App\Models\Payment;
use App\Models\User;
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
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:clients.view', only: ['index', 'show', 'counts']),
            new Middleware('can:clients.edit', except: ['index', 'show', 'counts']),
        ];
    }

    /**
     * Show CRM dashboard (optional, can be handled elsewhere).
     */
    public function index(Request $request): View
    {
        $today = now()->startOfDay();

        // 1. Calcular KPIs Financieros y de Control
        $totalMRR = ClientContract::where('status', 'active')->sum('amount');

        // Sumar cuotas vencidas en payments + contratos vencidos sin cuotas pendientes en payments
        $pendingPaymentsOverdueSum = Payment::where('status', 'pendiente')
            ->whereDate('due_date', '<=', $today)
            ->sum('amount');

        $contractsOverdueWithoutPendingPaymentsSum = ClientContract::whereIn('status', ['active', 'suspended'])
            ->whereDate('next_payment_date', '<', $today)
            ->whereDoesntHave('payments', function ($pq) use ($today) {
                $pq->where('status', 'pendiente')->whereDate('due_date', '<=', $today);
            })
            ->sum('amount');

        $totalOverdueAmount = $pendingPaymentsOverdueSum + $contractsOverdueWithoutPendingPaymentsSum;

        $totalClientsCount = Client::count();

        $activePromisesCount = Client::where('crm_status', CrmStatus::PromesaPago)
            ->whereNotNull('payment_promise_date')
            ->count();

        // 2. Colecciones de Alertas de Cobro
        // Incluye contratos activos y suspendidos cuya fecha esté vencida o tengan cuotas pendientes vencidas en payments
        $overdueContracts = ClientContract::with(['client', 'contractType', 'gpsDevice', 'externalDevice', 'payments'])
            ->whereIn('status', ['active', 'suspended'])
            ->where(function ($q) use ($today) {
                $q->whereDate('next_payment_date', '<', $today)
                    ->orWhereHas('payments', function ($pq) use ($today) {
                        $pq->where('status', 'pendiente')
                            ->whereDate('due_date', '<=', $today);
                    });
            })
            ->orderBy('next_payment_date')
            ->get();

        $upcomingContracts = ClientContract::with(['client', 'contractType', 'gpsDevice', 'externalDevice', 'payments'])
            ->whereIn('status', ['active', 'suspended'])
            ->where(function ($q) use ($today) {
                $q->whereBetween('next_payment_date', [$today, $today->copy()->addDays(7)])
                    ->orWhereHas('payments', function ($pq) use ($today) {
                        $pq->where('status', 'pendiente')
                            ->whereBetween('due_date', [$today, $today->copy()->addDays(7)]);
                    });
            })
            ->whereNotIn('id', $overdueContracts->pluck('id'))
            ->orderBy('next_payment_date')
            ->get();

        $paymentPromises = Client::with(['contracts.contractType', 'contracts.gpsDevice', 'contracts.externalDevice', 'contracts.payments'])
            ->where('crm_status', CrmStatus::PromesaPago)
            ->whereNotNull('payment_promise_date')
            ->orderBy('payment_promise_date')
            ->get();

        // 3. Centralizar listado de todos los contratos y pagos
        $allContracts = ClientContract::with(['client', 'contractType', 'gpsDevice', 'externalDevice'])
            ->where('status', 'active')
            ->latest()
            ->get();

        $cancelledContracts = ClientContract::with(['client', 'contractType', 'gpsDevice', 'externalDevice'])
            ->where('status', 'cancelled')
            ->latest()
            ->get();

        $allPayments = Payment::with('client')
            ->where('status', '!=', 'pendiente')
            ->orderBy('created_at', 'desc')
            ->get();

        // 4. Listado General de Clientes (con filtros y paginación)
        $query = Client::with(['referrer', 'contracts.gpsDevice', 'contracts.contractType', 'contracts.externalDevice']);

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('whatsapp_number', 'like', "%{$search}%")
                    ->orWhereHas('contracts.gpsDevice', function ($sq) use ($search) {
                        $sq->where('vehicle_plate', 'like', "%{$search}%")
                            ->orWhere('imei', 'like', "%{$search}%");
                    })
                    ->orWhereHas('contracts.externalDevice', function ($sq) use ($search) {
                        $sq->where('vehicle_plate', 'like', "%{$search}%")
                            ->orWhere('gps_imei', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('crm_status')) {
            $query->where('crm_status', $request->get('crm_status'));
        }

        if ($request->filled('referred_by')) {
            $query->where('referred_by', $request->get('referred_by'));
        }

        $clients = $query->latest()->get();

        $technicians = User::whereHas('role', fn ($q) => $q->where('name', 'Tecnico'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $counts = $this->getStatusCounts();

        return view('pages.crm.index', [
            'title' => 'Ventas y Cobros',
            'totalMRR' => $totalMRR,
            'totalOverdueAmount' => $totalOverdueAmount,
            'totalClientsCount' => $totalClientsCount,
            'activePromisesCount' => $activePromisesCount,

            'overdueContracts' => $overdueContracts,
            'upcomingContracts' => $upcomingContracts,
            'paymentPromises' => $paymentPromises,
            'allContracts' => $allContracts,
            'cancelledContracts' => $cancelledContracts,
            'allPayments' => $allPayments,

            'clients' => $clients,
            'technicians' => $technicians,
            'statuses' => CrmStatus::cases(),
            'counts' => $counts,
        ]);
    }

    /**
     * Show detailed client view.
     */
    public function show(Client $client): View
    {
        $client->generatePlatformCredentials();
        $client->load(['referrer', 'statusHistories.changer', 'payments.validator', 'contracts.contractType', 'contracts.gpsDevice', 'contracts.externalDevice']);

        return view('pages.crm.show', [
            'title' => 'Seguimiento: '.$client->name,
            'client' => $client,
            'statuses' => CrmStatus::cases(),
        ]);
    }

    /**
     * Update platform credentials for a client.
     */
    public function updateCredentials(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'platform_username' => ['required', 'string', 'max:255'],
            'platform_password' => ['required', 'string', 'max:255'],
            'platform_code' => ['nullable', 'string', 'max:255'],
            'contract_id' => ['nullable', 'integer', 'exists:client_contracts,id'],
        ]);

        $client->update([
            'platform_username' => $validated['platform_username'],
            'platform_password' => $validated['platform_password'],
        ]);

        if (! empty($validated['contract_id']) && isset($validated['platform_code'])) {
            $contract = $client->contracts()->find($validated['contract_id']);
            if ($contract) {
                $contract->update(['platform_code' => $validated['platform_code']]);
            }
        }

        $client->changeStatus(CrmStatus::Entregado, auth()->id() ?: null, 'Credenciales registradas manualmente.');

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Credenciales de plataforma actualizadas correctamente.');
    }

    /**
     * Change client status.
     */
    /**
     * Return status counts as JSON (used for AJAX polling).
     */
    public function counts(): JsonResponse
    {
        return response()->json($this->getStatusCounts());
    }

    /**
     * Add a log entry to a client.
     */
    public function addLog(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
            'client_contract_id' => ['nullable', 'integer', 'exists:client_contracts,id'],
        ]);
        $client->statusHistories()->create([
            'client_contract_id' => $validated['client_contract_id'] ?? null,
            'changed_by' => Auth::id(),
            'old_status' => $client->crm_status?->value,
            'new_status' => $client->crm_status?->value,
            'notes' => $validated['notes'],
        ]);

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Observación registrada correctamente.');
    }

    public function changeStatus(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'crm_status' => ['required', new Enum(CrmStatus::class)],
            'payment_promise_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = CrmStatus::from($validated['crm_status']);

        if (array_key_exists('payment_promise_date', $validated)) {
            $client->payment_promise_date = $validated['payment_promise_date'];
            $client->save();
        }

        $client->changeStatus($newStatus, Auth::id(), $validated['notes'] ?? null);

        if ($request->has('redirect_to_dashboard')) {
            return redirect()
                ->route('crm.index')
                ->with('success', 'Promesa de pago y estado actualizados correctamente.');
        }

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Estado actualizado correctamente.');
    }

    /**
     * Send payment notification via WhatsApp.
     */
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
        $code = $client->platform_code ?: '1353';
        $url = $client->platform_url ?: 'GPS Control';
        $pcUrl = $client->platform_pc_url ?: 'https://gps.gpscontrol.com';
        $mobileUrl = $client->platform_mobile_url ?: 'https://m.gpscontrol.com';

        $message = "Hola, buen día Sr. {$firstName},\n\nLe saluda del Equipo de Monitoreo de *Multiservice Solutions*.\n\nLe comparto sus credenciales de acceso a la plataforma GPS y los enlaces directos para que pueda ingresar desde su computadora o teléfono móvil.\n\n"
            ."🏢 *Compañía:* {$company}\n"
            ."👤 *Usuario:* {$client->platform_username}\n"
            ."🔑 *Contraseña:* {$client->platform_password}\n"
            ."🔢 *Código de dispositivo:* {$code}\n"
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
        $fileContent .= "🔢 Código de dispositivo: {$code}\n";
        $fileContent .= "🌐 Plataforma: {$url}\n\n";
        $fileContent .= "💻 Acceso PC: {$pcUrl}\n";
        $fileContent .= "📱 Acceso Móvil: {$mobileUrl}\n\n";
        $fileContent .= 'Multiservice Solutions - Monitoreo Satelital';

        $fileBase64 = base64_encode($fileContent);

        if ($request->input('mode') === 'manual') {
            return response()->json([
                'status' => 'success',
                'message_text' => $message,
                'phone' => $client->whatsapp_number,
                'message' => 'Texto generado para envío manual.',
            ]);
        }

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
                $pdfDummy = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length 65 >>\nstream\nBT\n/F1 24 Tf\n100 700 Td\n(Manual de Plataforma GPS - Multiservice Solutions) Tj\nET\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\nxref\n0 6\n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000254 00000 n \n0000000368 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n437\n%%EOF";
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
                $client->changeStatus(CrmStatus::Entregado, auth()->id() ?: null, 'Credenciales y Manual PDF enviados por WhatsApp.');

                return response()->json([
                    'status' => 'success',
                    'message' => 'Credenciales y Manual PDF enviados correctamente por WhatsApp.',
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'Credenciales enviadas, pero hubo un error con el Manual PDF: '.$responsePdf->body()], 500);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Fallo de conexión con el Bot: '.$e->getMessage()], 500);
        }
    }

    /**
     * Send payment notification via WhatsApp.
     */
    public function sendPaymentNotification(Client $client): JsonResponse
    {
        if (empty($client->whatsapp_number)) {
            return response()->json(['status' => 'error', 'message' => 'El cliente no tiene un número de WhatsApp registrado.'], 422);
        }
        $contract = $client->contracts()->where('status', 'active')->first();
        $today = now()->startOfDay();
        $amountFormat = $contract ? format_currency($contract->amount) : format_currency(0);
        if ($contract && $contract->next_payment_date) {
            $template = CrmTemplate::getRotative('contract_renewal')
                ?? CrmTemplate::where('category', 'contract_renewal')->first();
            $paymentDate = Carbon::parse($contract->next_payment_date)->startOfDay();
            if ($paymentDate->isSameDay($today)) {
                $contextPrefix = "⚠️ *RECORDATORIO DE PAGO HOY*\n\n";
            } elseif ($paymentDate->isPast()) {
                $contextPrefix = "🚨 *AVISO DE PAGO VENCIDO*\n\n";
            } else {
                $contextPrefix = "📅 *PRÓXIMO VENCIMIENTO DE CONTRATO*\n\n";
            }
            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $contract->next_payment_date->format('d/m/Y'),
                'vehiculo' => $contract->gpsDevice?->vehicle_plate ?? 'tu unidad',
            ]) : "Hola {$client->name}, te recordamos que el pago de tu contrato por un monto de {$amountFormat} tiene como fecha límite el ".$contract->next_payment_date->format('d/m/Y').'.';
            $message = $contextPrefix.$baseMessage;
        } elseif ($client->crm_status === CrmStatus::PromesaPago && $client->payment_promise_date) {
            $template = CrmTemplate::getRotative('promise_followup')
                ?? CrmTemplate::where('category', 'promise_followup')->first();
            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $client->payment_promise_date->format('d/m/Y'),
            ]) : "Hola {$client->name}, te recordamos el acuerdo de promesa de pago programado por un monto de {$amountFormat} para el ".$client->payment_promise_date->format('d/m/Y').'.';
            $message = "⚠️ *RECORDATORIO DE PROMESA DE PAGO*\n\n".$baseMessage;
        } else {
            $template = CrmTemplate::getRotative('payment_reminder')
                ?? CrmTemplate::where('category', 'payment_reminder')->first();
            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $client->payment_promise_date?->format('d/m/Y') ?? now()->addDays(3)->format('d/m/Y'),
            ]) : "Hola {$client->name}, te recordamos que tienes un saldo pendiente de {$amountFormat} en tu cuenta. Te invitamos a regularizar tu pago lo antes posible.";
            $message = "🚨 *RECORDATORIO DE PAGO PENDIENTE*\n\n".$baseMessage;
        }
        try {
            SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message);
            $client->update(['last_followup_at' => now()]);

            return response()->json([
                'status' => 'success',
                'message' => 'Notificación de pago enviada correctamente a '.$client->whatsapp_number,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error al encolar la notificación: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper to get status counts (used by index).
     */
    private function getStatusCounts(): array
    {
        $rows = Client::select('crm_status', DB::raw('count(*) as total'))
            ->groupBy('crm_status')
            ->pluck('total', 'crm_status')
            ->toArray();
        $counts = [];
        foreach (CrmStatus::cases() as $status) {
            $counts[$status->value] = $rows[$status->value] ?? 0;
        }

        return $counts;
    }
}
