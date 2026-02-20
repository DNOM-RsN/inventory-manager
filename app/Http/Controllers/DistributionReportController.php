<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Distribution;
use App\Models\DistributionReturn;
use Spatie\SimpleExcel\SimpleExcelWriter;

class DistributionReportController extends Controller
{
    public function exportReturnsExcel(Distribution $distribution)
    {
        $fileName = "Reporte_Revision_GPS_Control_" . str_pad($distribution->id, 6, '0', STR_PAD_LEFT) . ".xlsx";

        // Create a temporary file
        $tempFile = tempnam(sys_get_temp_dir(), 'inv_mgr_export_');
        $tempPath = $tempFile . '.xlsx';
        // Rename for extension clarity though Spatie handles format via extension usually
        rename($tempFile, $tempPath);

        // Write to the temporary file
        $writer = SimpleExcelWriter::create($tempPath);

        // Header mapping
        $writer->addRow([
            'IMEI / Dispositivo',
            'Punto de Recolección',
            'Motivo',
            'Notas / ID Desconocido',
            'Fecha Reporte',
            'Estado Recepción',
            'Fecha Recepción'
        ]);

        $returns = DistributionReturn::whereHas('drop', function ($q) use ($distribution) {
            $q->where('distribution_id', $distribution->id);
        })->with(['drop', 'item'])->get();

        foreach ($returns as $ret) {
            $writer->addRow([
                $ret->item->imei ?? 'N/A',
                $ret->drop->location_name,
                strtoupper($ret->reason ?? 'REVISION'),
                $ret->notes ?? 'Sin notas',
                $ret->created_at->format('d/m/Y H:i'),
                $ret->confirmed_at ? 'RECIBIDO EN OFICINA' : 'PENDIENTE DE ENTREGA',
                $ret->confirmed_at ? $ret->confirmed_at->format('d/m/Y H:i') : '---'
            ]);
        }

        $writer->close();

        // Serve the file and delete after sending
        return response()->download($tempPath, $fileName)->deleteFileAfterSend(true);
    }
}
