<?php

namespace App\Http\Controllers;

use App\Models\InstallationDocument;
use App\Models\User;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class InstallationDocumentController extends Controller implements HasMiddleware
{
    public function __construct(protected NotificationService $notifications) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:installation_documents.view', only: ['index', 'show', 'data']),
            new Middleware('can:installation_documents.authorize', only: ['authorizeInstallation', 'rejectInstallation']),
            new Middleware('can:installation_documents.manage', only: ['edit', 'update', 'close', 'reassign', 'destroy']),
        ];
    }

    /**
     * Listado de actas (vista backoffice).
     */
    public function index()
    {
        return view('pages.installations.index', [
            'title' => 'Gestión de Instalaciones',
        ]);
    }

    /**
     * AJAX DataTables data endpoint.
     */
    public function data(Request $request)
    {
        $query = InstallationDocument::with(['client', 'technical'])
            ->select('installation_documents.*')
            ->when($request->status, fn ($q) => $q->where('installation_documents.status', $request->status))
            ->when($request->client_type, fn ($q) => $q->where('installation_documents.client_type', $request->client_type))
            ->when($request->requires_auth, fn ($q) => $q->where('installation_documents.requires_monitoring_auth', true)->where('installation_documents.monitoring_authorized', false));

        return datatables()->of($query)
            ->addIndexColumn()
            ->addColumn('folio_formatted', function ($row) {
                return $row->folio;
            })
            ->addColumn('client_name', fn ($row) => $row->client?->name ?? 'N/A')
            ->addColumn('technical_name', fn ($row) => $row->technical?->name ?? 'N/A')
            ->addColumn('client_type_badge', function ($row) {
                $type = $row->client_type ?? 'personal';
                $map = [
                    'empresarial' => 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-400 border-blue-200',
                    'personal' => 'bg-violet-100 text-violet-800 dark:bg-violet-500/20 dark:text-violet-400 border-violet-200',
                ];
                $class = $map[$type] ?? 'bg-gray-100 text-gray-700';
                $label = ucfirst($type);

                return '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border '.$class.'">'.$label.'</span>';
            })
            ->addColumn('status_badge', function ($row) {
                if ($row->requires_monitoring_auth && ! $row->monitoring_authorized) {
                    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-bold border bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400 border-amber-200"><span class="material-symbols-outlined text-[13px]">pending</span> Pend. Autorización</span>';
                }

                $statusMap = [
                    'completed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400 border-emerald-200',
                    'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400 border-amber-200',
                    'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400 border-red-200',
                ];
                $labels = [
                    'completed' => 'Completado',
                    'pending' => 'En Progreso',
                    'cancelled' => 'Cancelado',
                ];
                $class = $statusMap[$row->status] ?? 'bg-gray-100 text-gray-700';
                $label = $labels[$row->status] ?? ($row->status ?? 'Desconocido');

                return '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border '.$class.'">'.$label.'</span>';
            })
            ->addColumn('created_at_formatted', function ($row) {
                return format_date($row->updated_at ?? $row->created_at);
            })
            ->addColumn('actions', function ($row) {
                $showUrl = route('installation-documents.show', $row->id);
                $pdfUrl = route('installation-documents.pdf', $row->id);
                $authHtml = '';

                if ($row->requires_monitoring_auth && ! $row->monitoring_authorized) {
                    $authUrl = route('installation-documents.authorize', $row->id);
                    $rejectUrl = route('installation-documents.reject', $row->id);
                    $authHtml = '
                        <form action="'.$authUrl.'" method="POST" class="inline" onsubmit="return confirm(\'¿Autorizar esta instalación?\')">
                            <input type="hidden" name="_token" value="'.csrf_token().'">
                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors" title="Autorizar">
                                <span class="material-symbols-outlined text-[18px]">verified</span>
                            </button>
                        </form>
                        <form action="'.$rejectUrl.'" method="POST" class="inline" onsubmit="return confirm(\'¿Rechazar esta instalación?\')">
                            <input type="hidden" name="_token" value="'.csrf_token().'">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors" title="Rechazar">
                                <span class="material-symbols-outlined text-[18px]">gps_off</span>
                            </button>
                        </form>';
                }

                return '
                    <div class="flex items-center justify-end gap-1">
                        '.$authHtml.'
                        <a href="'.$showUrl.'" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors" title="Ver detalle">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </a>
                        <a href="'.$pdfUrl.'" target="_blank" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" title="Descargar PDF">
                            <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                        </a>
                    </div>';
            })
            ->rawColumns(['client_type_badge', 'status_badge', 'actions'])
            ->toJson();
    }

    /**
     * Detalle de un acta de instalación.
     */
    public function show(InstallationDocument $installation)
    {
        $installation->load(['client', 'technical', 'sensors.configurationPhotos']);
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('pages.installations.show', [
            'installation' => $installation,
            'users' => $users,
            'title' => 'Detalles de Acta: '.$installation->formatted_folio,
        ]);
    }

    /**
     * Descarga el PDF del acta.
     */
    public function downloadPdf(InstallationDocument $installation)
    {
        $installation->load(['client', 'technical', 'sensors']);
        $appName = app_setting('app_name', config('app.name'));

        return view('pdfs.installation-document', [
            'installation' => $installation,
            'appName' => $appName,
        ]);
    }

    /**
     * Monitoreo autoriza el uso del GPS para la instalación.
     */
    public function authorizeInstallation(InstallationDocument $installation)
    {
        $installation->update([
            'monitoring_authorized' => true,
        ]);

        $this->notifications->notifyMonitoringResult($installation, authorized: true);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => "Instalación #{$installation->id} autorizada."]);
        }
        return back()->with('success', "Instalación #{$installation->id} autorizada. El técnico fue notificado.");
    }

    /**
     * Monitoreo rechaza el uso del GPS para la instalación.
     */
    public function rejectInstallation(InstallationDocument $installation)
    {
        $installation->update([
            'monitoring_authorized' => false,
            'status' => 'cancelled',
        ]);

        $this->notifications->notifyMonitoringResult($installation, authorized: false);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => "Instalación #{$installation->id} rechazada."]);
        }
        return back()->with('error', "Instalación #{$installation->id} rechazada. El técnico fue notificado.");
    }

    /**
     * Vista de edición de un acta (admin).
     */
    public function edit(InstallationDocument $installation)
    {
        $installation->load(['client', 'technical', 'sensors']);

        return view('pages.installations.edit', [
            'installation' => $installation,
            'title' => 'Editar Acta: '.$installation->formatted_folio,
        ]);
    }

    /**
     * Actualiza datos textuales y/o fotos de un acta.
     */
    public function update(Request $request, InstallationDocument $installation)
    {
        $validated = $request->validate([
            'document_name_alias_text' => ['nullable', 'string', 'max:255'],
            'document_plate' => ['nullable', 'string', 'max:50'],
            'document_vin' => ['nullable', 'image', 'max:5120'],
            'document_alias' => ['nullable', 'image', 'max:5120'],
            'document_imeigps' => ['nullable', 'image', 'max:5120'],
            'document_imei_written' => ['nullable', 'string', 'max:50'],
            'document_iccid' => ['nullable', 'image', 'max:5120'],
            'document_iccid_written' => ['nullable', 'string', 'max:50'],
            'document_brand' => ['nullable', 'string', 'max:100'],
            'document_model' => ['nullable', 'string', 'max:100'],
            'document_year' => ['nullable', 'digits:4'],
            'document_device_model' => ['nullable', 'string', 'max:100'],
            'document_work_type' => ['nullable', 'string', 'max:100'],
            'document_observation_general' => ['nullable', 'string'],
            // Photos (all optional)
            'document_vehicle_front' => ['nullable', 'image', 'max:5120'],
            'document_vehicle_rear' => ['nullable', 'image', 'max:5120'],
            'document_vehicle_right' => ['nullable', 'image', 'max:5120'],
            'document_vehicle_left' => ['nullable', 'image', 'max:5120'],
            'document_vehicle_cabin' => ['nullable', 'image', 'max:5120'],
            'document_vehicle_tachometer' => ['nullable', 'image', 'max:5120'],
            'document_plate_photo' => ['nullable', 'image', 'max:5120'],
            'document_vin_photo' => ['nullable', 'image', 'max:5120'],
            'document_alias_photo' => ['nullable', 'image', 'max:5120'],
            'document_devicegps_photo' => ['nullable', 'image', 'max:5120'],
            'document_cut_location_photo' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_front' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_rear' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_right' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_left' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_cabin' => ['nullable', 'image', 'max:5120'],
            'document_final_vehicle_tachometer' => ['nullable', 'image', 'max:5120'],
        ]);

        /** @var array<string,string> $photoFields */
        $photoFields = [
            'document_vehicle_front', 'document_vehicle_rear', 'document_vehicle_right',
            'document_vehicle_left', 'document_vehicle_cabin', 'document_vehicle_tachometer',
            'document_plate_photo', 'document_vin', 'document_alias', 'document_vin_photo', 'document_alias_photo',
            'document_devicegps_photo', 'document_imeigps', 'document_iccid', 'document_cut_location_photo',
            'document_final_vehicle_front', 'document_final_vehicle_rear',
            'document_final_vehicle_right', 'document_final_vehicle_left',
            'document_final_vehicle_cabin', 'document_final_vehicle_tachometer',
        ];

        $data = collect($validated)->except($photoFields)->toArray();

        $clientName = \Illuminate\Support\Str::slug($installation->client->name ?? 'cliente');
        $vehicleAlias = \Illuminate\Support\Str::slug($installation->document_name_alias_text ?? 'vehiculo');
        $folderPath = "installation-documents/{$clientName}/{$vehicleAlias}";

        foreach ($photoFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension();
                $fileName = "{$field}.{$extension}";

                // Remove old file if it exists and is different
                if ($installation->{$field} && file_exists(public_path($installation->{$field})) && $installation->{$field} !== "{$folderPath}/{$fileName}") {
                    @unlink(public_path($installation->{$field}));
                }

                $file->move(public_path($folderPath), $fileName);
                $data[$field] = "{$folderPath}/{$fileName}";
            }
        }

        $installation->update($data);

        return redirect()->route('installation-documents.show', $installation)
            ->with('success', 'Acta actualizada correctamente.');
    }

    /**
     * Cierra un acta de instalación (fuerza status = completed).
     */
    public function close(InstallationDocument $installation)
    {
        $installation->update(['status' => 'completed']);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => "Acta #{$installation->folio} cerrada y marcada como completada."]);
        }
        return back()->with('success', "Acta #{$installation->folio} cerrada y marcada como completada.");
    }

    /**
     * Reasigna el acta a otro técnico.
     */
    public function reassign(Request $request, InstallationDocument $installation)
    {
        $request->validate([
            'technical_id' => ['required', 'exists:users,id'],
        ]);

        $installation->update(['technical_id' => $request->technical_id]);

        return back()->with('success', 'Técnico reasignado correctamente.');
    }

    /**
     * Elimina un acta y sus fotos del directorio público.
     */
    public function destroy(InstallationDocument $installation)
    {
        /** @var array<string> $photoFields */
        $photoFields = [
            'document_vehicle_front', 'document_vehicle_rear', 'document_vehicle_right',
            'document_vehicle_left', 'document_vehicle_cabin', 'document_vehicle_tachometer',
            'document_plate_photo', 'document_vin_photo', 'document_alias_photo',
            'document_devicegps_photo', 'document_cut_location_photo',
            'document_final_vehicle_front', 'document_final_vehicle_rear',
            'document_final_vehicle_right', 'document_final_vehicle_left',
            'document_final_vehicle_cabin', 'document_final_vehicle_tachometer',
        ];

        foreach ($photoFields as $field) {
            if ($installation->{$field} && file_exists(public_path($installation->{$field}))) {
                @unlink(public_path($installation->{$field}));
            }
        }

        $folio = $installation->folio;
        $installation->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => "Acta #{$folio} eliminada correctamente."]);
        }
        return redirect()->route('installation-documents.index')
            ->with('success', "Acta #{$folio} eliminada correctamente.");
    }
}
