<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\GpsProgramming\LinkGpsProgrammingRequest;
use App\Http\Requests\GpsProgramming\MassGpsProgrammingRequest;
use App\Http\Requests\GpsProgramming\SearchGpsProgrammingRequest;
use App\Http\Requests\GpsProgramming\SearchSimProgrammingRequest;
use App\Models\GpsDevice;
use App\Models\GpsProgrammingDraft;
use App\Models\SimCard;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsProgrammingController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->get();

        return view('pages.inventory.gps-devices.programming', compact('users'));
    }

    public function searchGps(SearchGpsProgrammingRequest $request)
    {
        $gps = GpsDevice::with('simCard')
            ->where('imei', $request->imei)
            ->first();

        if (! $gps) {
            return response()->json([
                'status' => 'error',
                'message' => 'No se encontró un Equipo GPS con ese IMEI.',
            ], 404);
        }

        if ($gps->status === 'pending_reception') {
            return response()->json([
                'status' => 'error',
                'message' => 'Este Equipo GPS está pendiente de recepción. Debe validarlo primero.',
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'model' => $gps->model,
                'brand' => $gps->brand,
                'status' => $gps->status,
                'current_sim' => $gps->simCard ? $gps->simCard->iccid : null,
            ],
        ]);
    }

    public function searchSim(SearchSimProgrammingRequest $request)
    {
        $iccid = rtrim($request->iccid, 'Ff');
        $sim = SimCard::where('iccid', $iccid)->first();

        if (! $sim) {
            return response()->json([
                'status' => 'error',
                'message' => 'La SIM Card no existe en el sistema.',
            ], 404);
        }

        if ($sim->sim_status === 'pending_reception') {
            return response()->json([
                'status' => 'error',
                'message' => 'Esta SIM Card está pendiente de recepción. Debe validarla primero.',
            ], 400);
        }

        // Debe estar disponible (ya verificamos que el estado es stock)
        // Se puede ajustar si existe otra columna que indique el estado de uso de la SIM
        $isLinked = GpsDevice::where('sim_card_id', $sim->id)->exists();

        if ($isLinked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Esta SIM Card ya está enlazada a otro equipo GPS.',
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $sim->id,
                'iccid' => $sim->iccid,
                'status' => $sim->sim_status ?? 'Stock',
            ],
        ]);
    }

    public function autocompleteGps(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $gpsList = GpsDevice::where('imei', 'LIKE', '%'.$query.'%')
            ->limit(15)
            ->get(['id', 'imei', 'brand', 'model']);

        $results = $gpsList->map(function ($gps) {
            return [
                'value' => $gps->imei,
                'text' => $gps->imei.' ('.($gps->brand ?? 'N/A').' '.($gps->model ?? 'N/A').')',
            ];
        });

        return response()->json($results);
    }

    public function autocompleteSim(Request $request)
    {
        $query = rtrim($request->get('q', ''), 'Ff');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        // Solo devolvemos las tarjetas SIM que no estén enlazadas a otro GPS
        $linkedSimIds = GpsDevice::whereNotNull('sim_card_id')->pluck('sim_card_id')->toArray();

        $simList = SimCard::where('iccid', 'LIKE', '%'.$query.'%')
            ->whereNotIn('id', $linkedSimIds)
            ->limit(15)
            ->get(['id', 'iccid', 'sim_status']);

        $results = $simList->map(function ($sim) {
            return [
                'value' => $sim->iccid,
                'text' => $sim->iccid.' - '.($sim->sim_status ?? 'Stock'),
            ];
        });

        return response()->json($results);
    }

    public function link(LinkGpsProgrammingRequest $request)
    {
        try {
            DB::beginTransaction();

            $linkedCount = 0;
            $userId = auth()->id();
            $now = now();

            foreach ($request->links as $linkData) {
                // Instanciamos el modelo del equipo GPS desde la base de datos
                $gps = GpsDevice::findOrFail($linkData['gps_id']);

                // Verificamos estricitamente si la tarjeta SIM no fue asignada a otro GPS diferente
                // (Manejo de concurrencia y carrera de datos)
                $simTaken = GpsDevice::where('sim_card_id', $linkData['sim_id'])
                    ->where('id', '!=', $gps->id)
                    ->exists();

                if ($simTaken) {
                    throw new \Exception('La SIM Card ingresada ya está siendo ocupada por otro equipo GPS de la flota.');
                }

                // Si el equipo GPS ya tenía una tarjeta vinculada diferente a la nueva,
                // la desvinculamos y la regresamos a disponibilidad (stock)
                if ($gps->sim_card_id && $gps->sim_card_id !== $linkData['sim_id']) {
                    $oldSim = SimCard::find($gps->sim_card_id);
                    if ($oldSim) {
                        $oldSim->sim_status = 'stock';
                        $oldSim->save();
                    }
                }

                // Aplicamos la vinculación en el equipo GPS
                $gps->sim_card_id = $linkData['sim_id'];

                // Solo actualizamos el estado a 'Programado' si el equipo está en Bodega o nuevo
                if (in_array($gps->status, ['stock', 'new', 'pending_check', null], true)) {
                    $gps->status = 'Programado'; // Marcamos el equipo como Listo para usar
                }

                $gps->programmed_by = $userId; // Trazabilidad: ¿Quién hizo el enlace?
                $gps->programmed_at = $now; // ¿Cuándo lo hizo?
                $gps->save();

                // Damos de baja el estado de la SIM de stock a 'Programada'
                $sim = SimCard::find($linkData['sim_id']);
                if ($sim) {
                    $sim->sim_status = 'Programada';
                    $sim->save();
                }

                $linkedCount++;
            }

            // Si todas las líneas de enlace finalizaron sin problema, persistimos en la Base de Datos
            GpsProgrammingDraft::where('user_id', $userId)->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "¡Lote Procesado! Se vincularon $linkedCount equipos con éxito.",
            ]);

        } catch (\Exception $e) {
            // Anulamos absolutamente todas las modificaciones si ocurre un error lógico a mitad de camino
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Fallo grave en la vinculación por lo que ningún equipo se guardó. Motivo: '.$e->getMessage(),
            ], 400);
        }
    }

    public function massLink(MassGpsProgrammingRequest $request)
    {
        try {
            $lines = explode("\n", $request->data);
            $userId = $request->user_id;
            $now = now();

            $linkedCount = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($lines as $index => $line) {
                $line = trim($line);
                if (empty($line)) {
                    continue;
                }

                // Extract IMEI (usually 15 digits)
                preg_match('/\b\d{15}\b/', $line, $imeiMatches);
                $imei = $imeiMatches[0] ?? null;

                // Extract ICCID (usually 19-22 digits, sometimes ends with F)
                preg_match('/\b\d{18,22}[Ff]?\b/', $line, $iccidMatches);
                $iccid = $iccidMatches[0] ?? null;

                if (! $imei || ! $iccid) {
                    $errors[] = 'Línea '.($index + 1).": Formato inválido. No se detectó IMEI o ICCID en: '{$line}'";

                    continue;
                }

                $iccid = rtrim($iccid, 'Ff');

                $gps = GpsDevice::where('imei', $imei)->first();
                if (! $gps) {
                    $errors[] = 'Línea '.($index + 1).": GPS con IMEI {$imei} no encontrado.";

                    continue;
                }

                $sim = SimCard::where('iccid', $iccid)->first();
                if (! $sim) {
                    $errors[] = 'Línea '.($index + 1).": SIM con ICCID {$iccid} no encontrada.";

                    continue;
                }

                // Check if SIM is already taken by another GPS
                $simTaken = GpsDevice::where('sim_card_id', $sim->id)
                    ->where('id', '!=', $gps->id)
                    ->exists();

                if ($simTaken) {
                    $errors[] = 'Línea '.($index + 1).": La SIM {$iccid} ya está asignada a otro GPS.";

                    continue;
                }

                // Unlink old sim if different
                if ($gps->sim_card_id && $gps->sim_card_id !== $sim->id) {
                    $oldSim = SimCard::find($gps->sim_card_id);
                    if ($oldSim) {
                        $oldSim->sim_status = 'stock';
                        $oldSim->save();
                    }
                }

                // Link
                $gps->sim_card_id = $sim->id;

                if (in_array($gps->status, ['stock', 'new', 'pending_check', null], true)) {
                    $gps->status = 'Programado';
                }

                $gps->programmed_by = $userId;
                $gps->programmed_at = $now;
                $gps->save();

                $sim->sim_status = 'Programada';
                $sim->save();

                $linkedCount++;
            }

            if (count($errors) > 0 && $linkedCount === 0) {
                throw new \Exception(implode('<br>', $errors));
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "¡Proceso Finalizado! Se vincularon $linkedCount equipos con éxito.",
                'errors' => $errors,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Error en la programación masiva: <br>'.$e->getMessage(),
            ], 400);
        }
    }

    /**
     * Devuelve la cola de borradores del usuario autenticado.
     */
    public function draftIndex(): JsonResponse
    {
        $drafts = GpsProgrammingDraft::where('user_id', auth()->id())->get();

        $formatted = $drafts->map(function (GpsProgrammingDraft $draft): array {
            return [
                'id' => $draft->id,
                'gps' => $draft->gps_snapshot,
                'sim' => $draft->sim_snapshot,
            ];
        });

        return response()->json($formatted);
    }

    /**
     * Agrega un par GPS+SIM a la cola de borradores.
     */
    public function draftAdd(Request $request): JsonResponse
    {
        $request->validate([
            'gps_id' => ['required', 'exists:gps_devices,id'],
            'sim_id' => ['required', 'exists:sim_cards,id'],
            'gps_data' => ['required', 'array'],
            'sim_data' => ['required', 'array'],
        ]);

        $userId = auth()->id();

        // Evitar duplicados
        $exists = GpsProgrammingDraft::where('user_id', $userId)
            ->where(function ($query) use ($request) {
                $query->where('gps_device_id', $request->gps_id)
                    ->orWhere('sim_card_id', $request->sim_id);
            })->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Este GPS o SIM ya está en tu lista de borradores.',
            ], 422);
        }

        $draft = GpsProgrammingDraft::create([
            'user_id' => $userId,
            'gps_device_id' => $request->gps_id,
            'sim_card_id' => $request->sim_id,
            'gps_snapshot' => $request->gps_data,
            'sim_snapshot' => $request->sim_data,
        ]);

        return response()->json([
            'status' => 'success',
            'id' => $draft->id,
            'message' => 'Guardado en borrador correctamente.',
        ]);
    }

    /**
     * Elimina un elemento específico de la cola de borradores.
     */
    public function draftRemove(int $id): JsonResponse
    {
        $draft = GpsProgrammingDraft::where('user_id', auth()->id())
            ->where('id', $id)
            ->first();

        if (! $draft) {
            return response()->json([
                'status' => 'error',
                'message' => 'No se encontró el elemento en el borrador.',
            ], 404);
        }

        $draft->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Elemento eliminado del borrador.',
        ]);
    }

    /**
     * Vacia todos los borradores del usuario autenticado.
     */
    public function draftClear(): JsonResponse
    {
        GpsProgrammingDraft::where('user_id', auth()->id())->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Todos los borradores han sido eliminados.',
        ]);
    }
}
