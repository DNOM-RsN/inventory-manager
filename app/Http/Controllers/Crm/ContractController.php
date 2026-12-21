<?php

namespace App\Http\Controllers\Crm;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use App\Models\GpsDevice;
use App\Models\InstallationDocument;
use App\Models\Payment;
use App\Models\SimCard;
use App\Services\MediaService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder as QrEncoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ContractController extends Controller
{
    /**
     * Display a listing of the contracts.
     */
    public function index(Request $request)
    {
        return redirect()->route('crm.index');
    }

    /**
     * Show the form for creating a new contract.
     */
    public function create()
    {
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $types = ContractType::orderBy('name')->get(['id', 'name', 'price', 'billing_period_months']);
        $gps = GpsDevice::orderBy('imei')->get(['id', 'imei']);

        return view('pages.crm.contratos.create', [
            'title' => 'Nuevo Contrato',
            'clients' => $clients,
            'types' => $types,
            'plans' => $types,
            'gpsDevices' => $gps,
        ]);
    }

    /**
     * Store a newly created contract in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'contract_type_id' => ['required', 'exists:contract_types,id'],
            'gps_device_id' => ['nullable', 'exists:gps_devices,id'],
            // 'amount' will be calculated for recurring plans
            'start_date' => ['required', 'date'],
            'next_payment_date' => ['required', 'date'],
            'status' => ['required', 'string'],
        ]);

        // Retrieve the selected contract type
        $contractType = ContractType::findOrFail($validated['contract_type_id']);

        // Determine if the plan is a one‑time payment or recurring
        if ($contractType->payment_type !== 'unico') {
            // Calculate monthly amount based on total price and installment count
            $installments = $contractType->installments_count ?: 1;
            $monthlyAmount = $contractType->price / $installments;
            $validated['amount'] = $monthlyAmount;

            // Set the next payment date according to the billing period (months per cycle)
            $validated['next_payment_date'] = Carbon::parse($validated['start_date'])
                ->addMonths((int) $contractType->billing_period_months)
                ->format('Y-m-d');
        }

        ClientContract::create($validated);

        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato creado correctamente.');
    }

    /**
     * Display the specified contract.
     */
    public function show(ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice', 'externalDevice', 'payments']);

        return view('pages.crm.contratos.show', [
            'title' => 'Detalle de Contrato',
            'contrato' => $contrato,
        ]);
    }

    /**
     * Show the form for editing the specified contract.
     */
    public function edit(ClientContract $contrato)
    {
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $types = ContractType::where('is_active', true)
            ->orWhere('id', $contrato->contract_type_id)
            ->orderBy('billing_period_months')
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'billing_period_months', 'is_active']);
        $gps = GpsDevice::orderBy('imei')->get(['id', 'imei']);

        return view('pages.crm.contratos.edit', [
            'title' => 'Editar Contrato',
            'contrato' => $contrato,
            'clients' => $clients,
            'types' => $types,
            'gpsDevices' => $gps,
        ]);
    }

    /**
     * Update the specified contract in storage.
     */
    public function update(Request $request, ClientContract $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'contract_type_id' => ['nullable', 'exists:contract_types,id'],
            'gps_device_id' => ['nullable', 'exists:gps_devices,id'],
            'crm_external_device_id' => ['nullable', 'exists:crm_external_devices,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'next_payment_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,cancelled'],
            'notes' => ['nullable', 'string'],
        ]);

        if (empty($validated['client_id'])) {
            $validated['client_id'] = $contrato->client_id;
        }

        if (empty($validated['contract_type_id'])) {
            $validated['contract_type_id'] = $contrato->contract_type_id;
        } else {
            if ((int) $validated['contract_type_id'] !== (int) $contrato->contract_type_id) {
                $newPlan = ContractType::find($validated['contract_type_id']);
                if (! $newPlan || ! $newPlan->is_active) {
                    return back()
                        ->withErrors(['contract_type_id' => 'El plan seleccionado no está activo para activación.'])
                        ->withInput();
                }
            }
        }

        if (empty($validated['start_date'])) {
            $validated['start_date'] = $contrato->start_date;
        }

        $contrato->update($validated);

        return redirect()->route('crm.contratos.show', $contrato)
            ->with('success', 'Contrato actualizado correctamente.');
    }

    /**
     * Remove the specified contract from storage.
     */
    public function destroy(ClientContract $contrato): RedirectResponse
    {
        $contrato->delete();

        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato eliminado.');
    }

    /**
     * Show the contract renewal form.
     */
    public function renew(ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice', 'externalDevice']);

        $types = ContractType::where('is_active', true)
            ->orWhere('id', $contrato->contract_type_id)
            ->orderBy('billing_period_months')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'description',
                'price',
                'payment_type',
                'installments_count',
                'billing_period_months',
                'is_active',
            ]);

        return view('pages.crm.contratos.renew', [
            'title' => 'Renovar Contrato',
            'contrato' => $contrato,
            'types' => $types,
        ]);
    }

    /**
     * Process the contract renewal.
     */
    public function postRenew(Request $request, ClientContract $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'renewal_mode' => ['nullable', 'string', 'in:same,change'],
            'contract_type_id' => ['required', 'exists:contract_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'next_payment_date' => ['nullable', 'date'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],

            // Pago inmediato
            'immediate_payment' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'invoice_date' => ['nullable', 'date'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contrato->loadMissing(['client', 'contractType', 'gpsDevice', 'externalDevice']);

        $contractType = ContractType::findOrFail($validated['contract_type_id']);
        $previousPlanId = $contrato->contract_type_id;
        $previousPlanName = 'Sin plan previo';
        if ($contrato->contractType) {
            $previousPlanName = $contrato->contractType->name;
        }

        $isPlanChanged = (int) $contractType->id !== (int) $previousPlanId;
        if ($isPlanChanged && ! $contractType->is_active) {
            return back()
                ->withErrors(['contract_type_id' => 'El plan seleccionado no está activo para activación.'])
                ->withInput();
        }

        $months = (int) $contractType->billing_period_months;
        if ($months < 1) {
            $months = 1;
        }

        $startDate = Carbon::parse($validated['start_date']);

        if (! empty($validated['period_start'])) {
            $periodStart = Carbon::parse($validated['period_start']);
        } else {
            $periodStart = $startDate->copy();
        }

        if (! empty($validated['period_end'])) {
            $periodEnd = Carbon::parse($validated['period_end']);
        } elseif (! empty($validated['next_payment_date'])) {
            $periodEnd = Carbon::parse($validated['next_payment_date']);
        } else {
            $periodEnd = $startDate->copy()->addMonths($months);
        }

        $newPaymentDate = $periodEnd->format('Y-m-d');
        $isPaidImmediately = $request->boolean('immediate_payment');

        if ($isPaidImmediately) {
            $contractNextPaymentDate = $newPaymentDate;
        } else {
            $contractNextPaymentDate = $validated['start_date'];
        }

        $totalAmount = (float) $validated['amount'];
        if ($months > 1) {
            $monthlyAmount = round($totalAmount / $months, 2);
        } else {
            $monthlyAmount = $totalAmount;
        }

        $contractUpdates = [
            'contract_type_id' => $contractType->id,
            'amount' => $monthlyAmount,
            'start_date' => $validated['start_date'],
            'next_payment_date' => $contractNextPaymentDate,
            'status' => 'active',
        ];

        if ($isPaidImmediately && ! empty($validated['invoice_number'])) {
            if (! empty($validated['invoice_date'])) {
                $contractUpdates['last_invoiced_at'] = Carbon::parse($validated['invoice_date']);
            } else {
                $contractUpdates['last_invoiced_at'] = now();
            }
        }

        $client = $contrato->client;

        $plate = 'N/A';
        if ($contrato->gpsDevice && ! empty($contrato->gpsDevice->vehicle_plate)) {
            $plate = $contrato->gpsDevice->vehicle_plate;
        } elseif ($contrato->externalDevice && ! empty($contrato->externalDevice->vehicle_plate)) {
            $plate = $contrato->externalDevice->vehicle_plate;
        }

        $currencySymbol = app_setting('currency_symbol', 'L.');

        if ($isPlanChanged) {
            $planDetail = 'cambio de plan de '.$previousPlanName.' a '.$contractType->name;
        } else {
            $planDetail = 'mismo plan '.$contractType->name;
        }

        $voucherPath = null;
        $invoicePath = null;
        if ($isPaidImmediately) {
            $mediaService = app(MediaService::class);
            if ($request->hasFile('voucher')) {
                $voucherPath = $mediaService->savePublicly($request->file('voucher'), 'vouchers');
            }

            if ($request->hasFile('invoice_file')) {
                $invoicePath = $mediaService->savePublicly($request->file('invoice_file'), 'invoices');
            }

            if (! $invoicePath && $voucherPath && ! empty($validated['invoice_number'])) {
                $invoicePath = $voucherPath;
            } elseif (! $voucherPath && $invoicePath) {
                $voucherPath = $invoicePath;
            }
        }

        DB::transaction(function () use (
            $contrato,
            $contractUpdates,
            $isPaidImmediately,
            $client,
            $plate,
            $contractType,
            $validated,
            $request,
            $totalAmount,
            $monthlyAmount,
            $months,
            $startDate,
            $periodStart,
            $periodEnd,
            $voucherPath,
            $invoicePath,
            $currencySymbol,
            $planDetail
        ) {
            $contrato->update($contractUpdates);

            if ($isPaidImmediately) {
                if (! empty($validated['invoice_number'])) {
                    $subtotal = round($totalAmount / 1.15, 2);
                    $taxAmount = round($totalAmount - $subtotal, 2);
                } else {
                    $subtotal = $totalAmount;
                    $taxAmount = 0;
                }

                $paymentMethod = 'transferencia';
                if ($request->filled('payment_method')) {
                    $paymentMethod = $request->payment_method;
                }

                $invoiceDate = null;
                if (! empty($validated['invoice_date'])) {
                    $invoiceDate = $validated['invoice_date'];
                } elseif ($request->filled('invoice_number')) {
                    $invoiceDate = now();
                }

                if ($months > 1) {
                    $periodLabel = 'Renovación ('.$months.' meses)';
                } else {
                    $periodLabel = 'Renovación '.$startDate->format('m/Y');
                }

                Payment::create([
                    'client_id' => $client->id,
                    'client_contract_id' => $contrato->id,
                    'client_name' => $client->name,
                    'vehicle_plate' => $plate,
                    'plan_name' => $contractType->name,
                    'validated_by' => Auth::id(),
                    'amount' => $totalAmount,
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'status' => 'validated',
                    'voucher_path' => $voucherPath,
                    'payment_method' => $paymentMethod,
                    'invoice_number' => $request->invoice_number,
                    'invoice_path' => $invoicePath,
                    'invoice_date' => $invoiceDate,
                    'notes' => $request->payment_notes,
                    'period' => $periodLabel,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'due_date' => $validated['start_date'],
                    'validated_at' => now(),
                ]);

                $notes = 'Contrato RENOVADO y PAGADO de un solo ('.$planDetail.', Monto total: '.$currencySymbol.' '.number_format($totalAmount, 2).').';
                if ($request->filled('payment_method')) {
                    $notes .= ' Método: '.ucfirst($paymentMethod).'.';
                }
                if ($request->filled('invoice_number')) {
                    $notes .= ' Factura N° '.$request->invoice_number.'.';
                    if (! empty($validated['invoice_date'])) {
                        $notes .= ' [Emisión: '.Carbon::parse($validated['invoice_date'])->format('d/m/Y').'].';
                    }
                }
                $notes .= ' Cobertura: '.$periodStart->format('d/m/Y').' al '.$periodEnd->format('d/m/Y').'.';
                $notes .= ' Próximo cobro: '.$periodEnd->format('d/m/Y').'.';
            } else {
                if ($contractType->payment_type === 'one_time') {
                    Payment::create([
                        'client_id' => $client->id,
                        'client_contract_id' => $contrato->id,
                        'client_name' => $client->name,
                        'vehicle_plate' => $plate,
                        'plan_name' => $contractType->name,
                        'amount' => $totalAmount,
                        'status' => 'pendiente',
                        'period' => 'Renovación Pago Único',
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'due_date' => $startDate,
                    ]);
                } else {
                    $billingDay = $contrato->billing_day;
                    for ($i = 0; $i < $months; $i++) {
                        $cycleStart = $startDate->copy()->addMonths($i);
                        $cycleEnd = $startDate->copy()->addMonths($i + 1);

                        $dueDate = $cycleStart->copy();
                        if ($billingDay && $billingDay >= 1 && $billingDay <= 31) {
                            $day = min($billingDay, $dueDate->daysInMonth);
                            $dueDate->setDay($day);
                        }

                        if ($months > 1) {
                            $periodLabel = 'Renovación Cuota '.($i + 1).' de '.$months;
                        } else {
                            $periodLabel = 'Renovación '.$cycleStart->format('m/Y');
                        }

                        Payment::create([
                            'client_id' => $client->id,
                            'client_contract_id' => $contrato->id,
                            'client_name' => $client->name,
                            'vehicle_plate' => $plate,
                            'plan_name' => $contractType->name,
                            'amount' => $monthlyAmount,
                            'status' => 'pendiente',
                            'period' => $periodLabel,
                            'period_start' => $cycleStart,
                            'period_end' => $cycleEnd,
                            'due_date' => $dueDate,
                        ]);
                    }
                }

                $notes = 'Contrato RENOVADO (Pago Pendiente, '.$planDetail.', Total: '.$currencySymbol.' '.number_format($totalAmount, 2).', Cuota mensual: '.$currencySymbol.' '.number_format($monthlyAmount, 2).'). Próximo cobro: '.$startDate->format('d/m/Y').'.';
            }

            $oldStatusValue = null;
            if ($client->crm_status) {
                $oldStatusValue = $client->crm_status->value;
            }

            $client->statusHistories()->create([
                'client_contract_id' => $contrato->id,
                'changed_by' => Auth::id(),
                'old_status' => $oldStatusValue,
                'new_status' => CrmStatus::Entregado->value,
                'notes' => $notes,
            ]);

            $client->update(['crm_status' => CrmStatus::Entregado]);
        });

        return redirect()->route('crm.contratos.show', $contrato)
            ->with('success', 'Contrato renovado correctamente.');
    }

    /**
     * Show the GPS service certificate builder for a contract.
     */
    public function certificate(ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice.equipmentModel.brand', 'externalDevice', 'payments']);

        $matchedInstallation = $contrato->findMatchingInstallationDocument();
        $clientInstallations = InstallationDocument::with('technical')
            ->where(function ($q) use ($contrato, $matchedInstallation) {
                $q->where('client_id', $contrato->client_id);
                if ($matchedInstallation) {
                    $q->orWhere('id', $matchedInstallation->id);
                }
            })
            ->latest('id')
            ->get();

        $statusInfo = $this->resolveContractServiceStatus($contrato);
        $defaults = $this->buildCertificateDefaults($contrato, $matchedInstallation);

        return view('pages.crm.contratos.certificate', [
            'title' => 'Constancia de Servicio GPS',
            'contrato' => $contrato,
            'matchedInstallation' => $matchedInstallation,
            'clientInstallations' => $clientInstallations,
            'statusInfo' => $statusInfo,
            'defaults' => $defaults,
        ]);
    }

    /**
     * Render printable GPS service certificate or download as PDF.
     */
    public function renderCertificate(Request $request, ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice.equipmentModel.brand', 'externalDevice']);

        $validated = $request->validate([
            'installation_document_id' => ['nullable', 'integer', 'exists:installation_documents,id'],
            'output' => ['nullable', 'string', 'in:print,pdf'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', 'string', 'max:50'],
            'vehicle_brand' => ['nullable', 'string', 'max:120'],
            'vehicle_model_year' => ['nullable', 'string', 'max:120'],
            'vehicle_plate' => ['nullable', 'string', 'max:60'],
            'vehicle_vin' => ['nullable', 'string', 'max:120'],
            'unit_type' => ['nullable', 'string', 'max:120'],
            'vehicle_color' => ['nullable', 'string', 'max:80'],
            'gps_brand' => ['nullable', 'string', 'max:120'],
            'gps_model' => ['nullable', 'string', 'max:120'],
            'gps_imei' => ['nullable', 'string', 'max:120'],
            'installation_date' => ['nullable', 'string', 'max:50'],
            'platform_domain' => ['nullable', 'string', 'max:150'],
            'platform_url' => ['nullable', 'string', 'max:255'],
            'service_status' => ['nullable', 'string', 'max:60'],
            'service_validity' => ['nullable', 'string', 'max:200'],
            'installation_type' => ['nullable', 'string', 'max:255'],
            'constancy_text' => ['nullable', 'string', 'max:1200'],
            'intro_text' => ['nullable', 'string', 'max:1200'],
            'footer_address' => ['nullable', 'string', 'max:255'],
            'footer_phone_one' => ['nullable', 'string', 'max:60'],
            'footer_email' => ['nullable', 'string', 'max:150'],
            'footer_email_two' => ['nullable', 'string', 'max:150'],
        ]);

        $installation = null;
        if (! empty($validated['installation_document_id'])) {
            $installation = InstallationDocument::with('technical')
                ->where('id', $validated['installation_document_id'])
                ->where(function ($q) use ($contrato) {
                    $q->where('client_id', $contrato->client_id)
                        ->orWhereNull('client_id');
                })
                ->first();
        } elseif (! $request->isMethod('post') && ! $request->has('installation_document_id')) {
            $installation = $contrato->findMatchingInstallationDocument();
        }

        $defaults = $this->buildCertificateDefaults($contrato, $installation);
        $certificate = [];

        foreach ($defaults as $key => $defaultValue) {
            if (array_key_exists($key, $validated) && $validated[$key] !== null && $validated[$key] !== '') {
                $certificate[$key] = $validated[$key];
            } else {
                $certificate[$key] = $defaultValue;
            }
        }

        if (trim((string) $certificate['vehicle_vin']) === '') {
            $certificate['vehicle_vin'] = 'N/A';
        }
        if (trim((string) $certificate['gps_imei']) === '') {
            $certificate['gps_imei'] = 'N/A';
        }
        if (trim((string) $certificate['gps_brand']) === '') {
            $certificate['gps_brand'] = 'N/A';
        }

        $qrPayload = $this->buildCertificateQrData($contrato, $certificate, $installation);
        $statusInfo = $this->resolveContractServiceStatus($contrato);
        $publicActaUrl = $this->buildPublicActaUrl($contrato, $installation);

        $outputMode = 'print';
        if (! empty($validated['output']) && $validated['output'] === 'pdf') {
            $outputMode = 'pdf';
        }

        $isPdf = $outputMode === 'pdf';

        if ($isPdf) {
            $pdf = Pdf::loadView('pdfs.service-certificate', [
                'contrato' => $contrato,
                'installation' => $installation,
                'certificate' => $certificate,
                'qrDataUri' => $qrPayload['data_uri'],
                'verificationUrl' => $qrPayload['url'],
                'publicActaUrl' => $publicActaUrl,
                'statusInfo' => $statusInfo,
                'isPdf' => true,
                'isVerification' => false,
            ])->setPaper('letter', 'portrait');

            $safePlate = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['vehicle_plate']);
            if (empty($safePlate) || $safePlate === 'N_A') {
                $safePlate = 'Contrato_'.$contrato->id;
            }

            return $pdf->download('Constancia_Servicio_GPS_'.$safePlate.'.pdf');
        }

        return view('pdfs.service-certificate', [
            'contrato' => $contrato,
            'installation' => $installation,
            'certificate' => $certificate,
            'qrDataUri' => $qrPayload['data_uri'],
            'verificationUrl' => $qrPayload['url'],
            'publicActaUrl' => $publicActaUrl,
            'statusInfo' => $statusInfo,
            'isPdf' => false,
            'isVerification' => false,
        ]);
    }

    /**
     * Public signed route displaying the live certificate from the system when scanning the QR.
     */
    public function verifyCertificate(Request $request, ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice.equipmentModel.brand', 'externalDevice', 'payments']);

        $installation = null;
        if ($request->filled('acta')) {
            $installation = InstallationDocument::with('technical')
                ->where('id', (int) $request->query('acta'))
                ->where(function ($q) use ($contrato) {
                    $q->where('client_id', $contrato->client_id)
                        ->orWhereNull('client_id');
                })
                ->first();
        } else {
            $installation = $contrato->findMatchingInstallationDocument();
        }

        $certificate = $this->buildCertificateDefaults($contrato, $installation);

        if ($request->filled('color')) {
            $certificate['vehicle_color'] = mb_strtoupper(trim((string) $request->query('color')), 'UTF-8');
        }
        if ($request->filled('brand')) {
            $certificate['vehicle_brand'] = mb_strtoupper(trim((string) $request->query('brand')), 'UTF-8');
        }
        if ($request->filled('unit')) {
            $certificate['unit_type'] = mb_strtoupper(trim((string) $request->query('unit')), 'UTF-8');
        }
        if ($request->filled('gps_brand')) {
            $certificate['gps_brand'] = mb_strtoupper(trim((string) $request->query('gps_brand')), 'UTF-8');
        }
        if (trim((string) $certificate['gps_brand']) === '') {
            $certificate['gps_brand'] = 'N/A';
        }

        $statusInfo = $this->resolveContractServiceStatus($contrato);

        if ($statusInfo['is_attention_needed']) {
            return view('pdfs.service-certificate-inactive', [
                'contrato' => $contrato,
                'installation' => $installation,
                'certificate' => $certificate,
                'statusInfo' => $statusInfo,
            ]);
        }

        $qrPayload = $this->buildCertificateQrData($contrato, $certificate, $installation);
        $publicActaUrl = $this->buildPublicActaUrl($contrato, $installation);

        return view('pdfs.service-certificate', [
            'contrato' => $contrato,
            'installation' => $installation,
            'certificate' => $certificate,
            'qrDataUri' => $qrPayload['data_uri'],
            'verificationUrl' => $qrPayload['url'],
            'publicActaUrl' => $publicActaUrl,
            'statusInfo' => $statusInfo,
            'isPdf' => false,
            'isVerification' => true,
        ]);
    }

    /**
     * Public signed route allowing the client to view the linked installation document on the web.
     */
    public function viewPublicInstallation(ClientContract $contrato, InstallationDocument $installation)
    {
        if ($installation->client_id !== null && (int) $installation->client_id !== (int) $contrato->client_id) {
            abort(404);
        }

        $contrato->load(['client', 'contractType', 'gpsDevice.equipmentModel.brand', 'externalDevice', 'payments']);
        $statusInfo = $this->resolveContractServiceStatus($contrato);

        if ($statusInfo['is_attention_needed']) {
            $certificate = $this->buildCertificateDefaults($contrato, $installation);

            return view('pdfs.service-certificate-inactive', [
                'contrato' => $contrato,
                'installation' => $installation,
                'certificate' => $certificate,
                'statusInfo' => $statusInfo,
            ]);
        }

        $installation->load(['client', 'technical', 'sensors']);
        $appName = app_setting('app_name', config('app.name'));
        $resolvedImei = $installation->resolveServiceImei($contrato);

        return view('pdfs.installation-document', [
            'installation' => $installation,
            'appName' => $appName,
            'resolvedImei' => $resolvedImei,
        ]);
    }

    /**
     * Build signed public URL for viewing the linked installation document, if any.
     */
    protected function buildPublicActaUrl(ClientContract $contrato, ?InstallationDocument $installation): ?string
    {
        if (! $installation) {
            return null;
        }

        return URL::signedRoute('certificates.acta', [
            'contrato' => $contrato->id,
            'installation' => $installation->id,
        ]);
    }

    /**
     * Resolve live contract status considering active, overdue payments, suspended, and cancelled states.
     *
     * @return array{label: string, tone: string, message: string, is_attention_needed: bool}
     */
    protected function resolveContractServiceStatus(ClientContract $contrato): array
    {
        if ($contrato->status === 'cancelled') {
            return [
                'label' => 'CANCELADO',
                'tone' => 'danger',
                'message' => 'Este contrato fue dado de baja o cancelado.',
                'is_attention_needed' => true,
            ];
        }

        if ($contrato->status === 'suspended') {
            return [
                'label' => 'SUSPENDIDO',
                'tone' => 'warning',
                'message' => 'El servicio de monitoreo se encuentra suspendido.',
                'is_attention_needed' => true,
            ];
        }

        $today = now()->startOfDay();
        $isDateOverdue = false;
        if ($contrato->next_payment_date && $contrato->next_payment_date->copy()->startOfDay()->isBefore($today)) {
            $isDateOverdue = true;
        }

        $hasOverduePendingPayment = false;
        if ($contrato->relationLoaded('payments')) {
            foreach ($contrato->payments as $payment) {
                if ($payment->status === 'pendiente' && $payment->due_date && $payment->due_date->copy()->startOfDay()->isBefore($today)) {
                    $hasOverduePendingPayment = true;
                    break;
                }
            }
        } else {
            $hasOverduePendingPayment = $contrato->payments()
                ->where('status', 'pendiente')
                ->whereDate('due_date', '<', $today)
                ->exists();
        }

        if ($isDateOverdue || $hasOverduePendingPayment) {
            $dueLabel = $contrato->next_payment_date ? $contrato->next_payment_date->format('d/m/Y') : 'fecha vencida';

            return [
                'label' => 'VENCIDO',
                'tone' => 'danger',
                'message' => 'El servicio presenta pago vencido desde '.$dueLabel.'.',
                'is_attention_needed' => true,
            ];
        }

        return [
            'label' => 'ACTIVO',
            'tone' => 'success',
            'message' => 'Servicio activo y al día en plataforma FUELCHECK.',
            'is_attention_needed' => false,
        ];
    }

    /**
     * Build QR image data URI (PNG via GD for DomPDF & print compatibility) and signed verification URL.
     *
     * @param  array<string, string>  $certificate
     * @return array{url: string, data_uri: string}
     */
    protected function buildCertificateQrData(ClientContract $contrato, array $certificate, ?InstallationDocument $installation): array
    {
        $routeParams = ['contrato' => $contrato->id];
        if ($installation) {
            $routeParams['acta'] = $installation->id;
        }
        if (! empty($certificate['vehicle_color']) && $certificate['vehicle_color'] !== 'N/D') {
            $routeParams['color'] = $certificate['vehicle_color'];
        }
        if (! empty($certificate['vehicle_brand']) && $certificate['vehicle_brand'] !== 'N/D') {
            $routeParams['brand'] = $certificate['vehicle_brand'];
        }
        if (! empty($certificate['unit_type']) && $certificate['unit_type'] !== 'VEHÍCULO') {
            $routeParams['unit'] = $certificate['unit_type'];
        }
        if (! empty($certificate['gps_brand']) && $certificate['gps_brand'] !== 'N/A') {
            $routeParams['gps_brand'] = $certificate['gps_brand'];
        }

        $verificationUrl = URL::signedRoute('certificates.verify', $routeParams);

        if (extension_loaded('gd')) {
            $qrCode = QrEncoder::encode($verificationUrl, ErrorCorrectionLevel::M(), 'UTF-8');
            $matrix = $qrCode->getMatrix();
            $matrixWidth = $matrix->getWidth();
            $matrixHeight = $matrix->getHeight();
            $scale = 5;
            $margin = 2 * $scale;
            $imgWidth = ($matrixWidth * $scale) + ($margin * 2);
            $imgHeight = ($matrixHeight * $scale) + ($margin * 2);

            $image = imagecreatetruecolor($imgWidth, $imgHeight);
            $white = imagecolorallocate($image, 255, 255, 255);
            $darkNavy = imagecolorallocate($image, 15, 23, 42);
            imagefill($image, 0, 0, $white);

            for ($y = 0; $y < $matrixHeight; $y++) {
                for ($x = 0; $x < $matrixWidth; $x++) {
                    if ($matrix->get($x, $y) === 1) {
                        imagefilledrectangle(
                            $image,
                            $margin + ($x * $scale),
                            $margin + ($y * $scale),
                            $margin + (($x + 1) * $scale) - 1,
                            $margin + (($y + 1) * $scale) - 1,
                            $darkNavy
                        );
                    }
                }
            }

            ob_start();
            imagepng($image);
            $pngData = ob_get_clean();
            imagedestroy($image);

            return [
                'url' => $verificationUrl,
                'data_uri' => 'data:image/png;base64,'.base64_encode((string) $pngData),
            ];
        }

        $renderer = new ImageRenderer(
            new RendererStyle(140, 1),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($verificationUrl, 'UTF-8');

        return [
            'url' => $verificationUrl,
            'data_uri' => 'data:image/svg+xml;base64,'.base64_encode($svg),
        ];
    }

    /**
     * Build pre-filled certificate fields from the contract and optional technician installation document.
     *
     * @return array<string, string>
     */
    protected function buildCertificateDefaults(ClientContract $contrato, ?InstallationDocument $installation): array
    {
        $clientName = 'N/A';
        if ($contrato->client && ! empty($contrato->client->name)) {
            $clientName = mb_strtoupper(trim($contrato->client->name), 'UTF-8');
        }

        $issueDate = now()->format('d / m / Y');

        $vehicleBrand = 'N/D';
        $vehicleModelYear = 'N/D';
        $vehiclePlate = 'N/D';
        $vehicleVin = 'N/A';
        $unitType = 'VEHÍCULO';
        $vehicleColor = 'N/D';

        $gpsBrand = '';
        $gpsModel = 'N/D';
        $gpsImei = 'N/A';
        $installationDate = $contrato->start_date ? $contrato->start_date->format('d / m / Y') : now()->format('d / m / Y');
        $installationType = 'Localización vehicular y monitoreo GPS.';

        if ($contrato->gpsDevice) {
            if (! empty($contrato->gpsDevice->vehicle_plate)) {
                $vehiclePlate = strtoupper(trim($contrato->gpsDevice->vehicle_plate));
            }
            if (! empty($contrato->gpsDevice->vehicle_model)) {
                $vehicleModelYear = strtoupper(trim($contrato->gpsDevice->vehicle_model));
            }
            if (! empty($contrato->gpsDevice->imei)) {
                $gpsImei = trim($contrato->gpsDevice->imei);
            }
            if (! empty($contrato->gpsDevice->brand)) {
                $gpsBrand = strtoupper(trim($contrato->gpsDevice->brand));
            } elseif ($contrato->gpsDevice->equipmentModel && $contrato->gpsDevice->equipmentModel->brand) {
                $gpsBrand = strtoupper(trim($contrato->gpsDevice->equipmentModel->brand->name));
            }
            if (! empty($contrato->gpsDevice->model)) {
                $gpsModel = strtoupper(trim($contrato->gpsDevice->model));
            } elseif ($contrato->gpsDevice->equipmentModel) {
                $gpsModel = strtoupper(trim($contrato->gpsDevice->equipmentModel->name));
            }
            if ($contrato->gpsDevice->platform_installed_at) {
                $installationDate = $contrato->gpsDevice->platform_installed_at->format('d / m / Y');
            }
        } elseif ($contrato->externalDevice) {
            if (! empty($contrato->externalDevice->vehicle_plate)) {
                $vehiclePlate = strtoupper(trim($contrato->externalDevice->vehicle_plate));
            }
            if (! empty($contrato->externalDevice->vehicle_model)) {
                $vehicleModelYear = strtoupper(trim($contrato->externalDevice->vehicle_model));
            }
            if (! empty($contrato->externalDevice->gps_imei)) {
                $gpsImei = trim($contrato->externalDevice->gps_imei);
            }
        }

        if (! empty($contrato->notes)) {
            $normalizedNotes = str_replace(['\\r\\n', '\\n'], "\n", $contrato->notes);
            if (preg_match('/(?:VIN\/Chasis|Chasis|VIN)\s*:\s*([A-Za-z0-9\-]+)/i', $normalizedNotes, $matches) === 1) {
                $extractedVin = strtoupper(trim($matches[1]));
                if ($extractedVin !== '' && $extractedVin !== 'N/A') {
                    $vehicleVin = $extractedVin;
                }
            }
        }

        if ($vehicleBrand === 'N/D' && $vehicleModelYear !== 'N/D' && str_contains($vehicleModelYear, ' ')) {
            $parts = preg_split('/\s+/', $vehicleModelYear, 2);
            if ($parts && count($parts) === 2) {
                $vehicleBrand = $parts[0];
                $vehicleModelYear = $parts[1];
            }
        }

        if ($installation) {
            if (! empty($installation->document_brand)) {
                $vehicleBrand = strtoupper(trim($installation->document_brand));
            }

            $modelParts = [];
            if (! empty($installation->document_model)) {
                $modelParts[] = strtoupper(trim($installation->document_model));
            }
            if (! empty($installation->document_year)) {
                $modelParts[] = trim((string) $installation->document_year);
            }
            if (count($modelParts) > 0) {
                $vehicleModelYear = implode(' ', $modelParts);
            }

            if (! empty($installation->document_plate)) {
                $vehiclePlate = strtoupper(trim($installation->document_plate));
            }
            if (! empty($installation->document_type)) {
                $unitType = strtoupper(trim($installation->document_type));
            }
            if (! empty($installation->document_device_type)) {
                $gpsBrand = strtoupper(trim($installation->document_device_type));
            }
            if (! empty($installation->document_device_model)) {
                $gpsModel = strtoupper(trim($installation->document_device_model));
            }
            if ($installation->created_at) {
                $installationDate = $installation->created_at->format('d / m / Y');
            }
            if (! empty($installation->document_cut_type)) {
                $cutNormalized = mb_strtolower(trim($installation->document_cut_type), 'UTF-8');
                if (str_contains($cutNormalized, 'sin') || str_contains($cutNormalized, 'ning')) {
                    $installationType = 'Localización vehicular satelital GPS.';
                } else {
                    $installationType = 'Localización vehicular y paro de motor.';
                }
            }
        }

        $months = 1;
        if ($contrato->contractType && (int) $contrato->contractType->billing_period_months > 0) {
            $months = (int) $contrato->contractType->billing_period_months;
        }

        if ($contrato->start_date) {
            $vigencyStart = $contrato->start_date->copy();
        } else {
            $vigencyStart = now();
        }

        $vigencyEnd = $vigencyStart->copy()->addMonths($months);
        if ($contrato->next_payment_date && $contrato->next_payment_date->greaterThan($vigencyStart)) {
            $vigencyEnd = $contrato->next_payment_date->copy();
        }

        if ($months === 1) {
            $monthsLabel = '1 MES';
        } else {
            $monthsLabel = $months.' MESES';
        }

        $serviceValidity = $monthsLabel.' - '.$vigencyStart->format('d / m / Y').' - '.$vigencyEnd->format('d / m / Y');

        $statusInfo = $this->resolveContractServiceStatus($contrato);
        $serviceStatus = $statusInfo['label'];

        $platformUrl = 'https://fuelcheckgps.com/';
        $defaultPcUrl = app_setting('platform_default_pc_url');
        $platformDomain = 'ms.sherutgps.com';
        if (! empty($defaultPcUrl)) {
            $parsedHost = parse_url($defaultPcUrl, PHP_URL_HOST);
            if (! empty($parsedHost)) {
                $platformDomain = $parsedHost;
            }
        }

        $footerAddress = app_setting('app_address');
        if (empty($footerAddress)) {
            $footerAddress = '7a. Avenida 6-53 zona 4, Edificio El Triángulo 13 nivel of. 144. A';
        }

        $footerPhoneOne = app_setting('app_phone');
        if (empty($footerPhoneOne)) {
            $footerPhoneOne = '(504) 8939 2420';
        }

        $footerEmail = app_setting('app_email');
        if (empty($footerEmail)) {
            $footerEmail = 'informatica5@fuelcheck.net';
        }

        return [
            'client_name' => $clientName,
            'issue_date' => $issueDate,
            'vehicle_brand' => $vehicleBrand,
            'vehicle_model_year' => $vehicleModelYear,
            'vehicle_plate' => $vehiclePlate,
            'vehicle_vin' => $vehicleVin,
            'unit_type' => $unitType,
            'vehicle_color' => $vehicleColor,
            'gps_brand' => $gpsBrand,
            'gps_model' => $gpsModel,
            'gps_imei' => $gpsImei,
            'installation_date' => $installationDate,
            'platform_domain' => $platformDomain,
            'platform_url' => $platformUrl,
            'service_status' => $serviceStatus,
            'service_validity' => $serviceValidity,
            'installation_type' => $installationType,
            'intro_text' => 'Por medio del presente se hace constar que la unidad descrita en este documento cuenta con un dispositivo de localización GPS instalado y configurado para su operación dentro de la plataforma '.$platformUrl.' La instalación fue realizada de acuerdo con los procedimientos técnicos establecidos, por personal capacitado y el equipo fue verificado al momento de la entrega.',
            'constancy_text' => 'Se extiende el presente certificado para los fines que al interesado convengan, a la fecha de emisión del presente documento, la unidad identificada cuenta con un sistema GPS instalado y asociado a la plataforma de monitoreo '.rtrim($platformUrl, '/').' El sistema permite la consulta de información de localización y los servicios contratados, conforme a la configuración y condiciones vigentes del servicio.',
            'footer_address' => $footerAddress,
            'footer_phone_one' => $footerPhoneOne,
            'footer_email' => $footerEmail,
            'footer_email_two' => 'soporteweb1@fuelcheck.net',
        ];
    }

    /**
     * Cancel the contract (Dar de baja).
     */
    public function cancel(Request $request, ClientContract $contrato): RedirectResponse
    {
        $contrato->update([
            'status' => 'cancelled',
        ]);

        $client = $contrato->client;

        // Verificar si el cliente tiene otros contratos activos antes de cambiar su estatus a No Interesado
        $hasActiveContracts = $client->contracts()->where('status', 'active')->exists();
        if (! $hasActiveContracts) {
            $client->update([
                'crm_status' => CrmStatus::NoInteresado,
                'platform_username' => null,
                'platform_password' => null,
            ]);
        }

        $gpsInfo = '';
        // Liberar el GPS
        if ($contrato->gps_device_id) {
            $gps = GpsDevice::find($contrato->gps_device_id);
            if ($gps) {
                $gpsInfo = " (GPS IMEI: {$gps->imei})";
                $gps->update([
                    'status' => 'stock',
                ]);

                // Si el GPS tiene una SIM vinculada, liberarla también
                if ($gps->sim_card_id) {
                    $sim = SimCard::find($gps->sim_card_id);
                    if ($sim) {
                        $sim->update([
                            'sim_status' => 'stock',
                        ]);
                    }
                }
            }
        }

        // Registrar la baja en la bitácora
        $client->statusHistories()->create([
            'client_contract_id' => $contrato->id,
            'changed_by' => Auth::id(),
            'old_status' => $client->crm_status?->value,
            'new_status' => $hasActiveContracts ? $client->crm_status->value : CrmStatus::NoInteresado->value,
            'notes' => 'Contrato cancelado (DADO DE BAJA) voluntariamente por el cliente'.$gpsInfo.'.',
        ]);

        // Cancelar cobros pendientes futuros SÓLO de este contrato
        $contrato->payments()->where('status', 'pendiente')->update([
            'status' => 'rechazado',
            'notes' => 'Cancelado por baja de servicio.',
        ]);

        return redirect()->back()
            ->with('success', 'El contrato ha sido cancelado (dado de baja) correctamente y se han liberado los equipos.');
    }
}
