<?php

namespace App\Services;

use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\SimpleExcel\SimpleExcelReader;

class GpsIngestionService
{
    /**
     * Limpia y normaliza un IMEI.
     */
    public function normalizeImei(string $imei): string
    {
        return trim($imei);
    }

    /**
     * Intenta parsear una fecha en varios formatos comunes.
     */
    public function parseDate(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            // Intentar parseo atómico con Carbon
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Unifica los nombres de grupos/puntos basados en prefijos estándar (F1, F2, etc.)
     */
    public function unifyGroupName(string $originalName): string
    {
        $mapping = [
            'F1' => 'F1 - CREDI RAPID(Cogasa)',
            'F2' => 'F2 - PRESTA YA (SPS)',
            'F3' => 'F3 - PRESTA AUTO (SPS)',
            'F4' => 'F4 - CREDI MOVIL (SPS)',
            'F5' => 'F5 - CREDI RAPID(Foresta)',
            'F6' => 'F6 - PRESTA YA(TGU)',
            'F7' => 'F7 - PRESTA AUTO(TGU)',
            'F8' => 'F8 - CREDI MOVIL(TGU)',
            'F9' => 'F9 - CREDI RAPID(TGU)',
            'F10' => 'F10 - PRESTA AUTO (CBA)',
            'F11' => 'F11 - PRESTAYA LA ENTRADA',
        ];

        if (preg_match('/^(F\d+)\b/', $originalName, $matches)) {
            $prefix = $matches[1];

            return $mapping[$prefix] ?? $originalName;
        }

        return $originalName;
    }

    /**
     * Busca un punto de distribución mediante coincidencia exacta o amigable (limpieza de prefijos).
     */
    public function matchDistributionPoint(string $name, Collection $allPoints): ?DistributionPoint
    {
        if (empty($name)) {
            return null;
        }

        // 1. Coincidencia exacta
        $point = $allPoints->firstWhere('name', $name);
        if ($point) {
            return $point;
        }

        // 2. Coincidencia limpia (Eliminando prefijos tipo "F3 - ")
        $cleanName = trim(preg_replace('/^[A-Z0-9]+\s*-\s*/', '', $name));
        if (! empty($cleanName)) {
            $point = $allPoints->first(function ($p) use ($cleanName) {
                return stripos($p->name, $cleanName) !== false;
            });
            if ($point) {
                return $point;
            }
        }

        return null;
    }

    /**
     * Identifica qué IMEIs de una lista ya existen en la base de datos.
     */
    public function validateExistingDevices(array $imeis): Collection
    {
        return GpsDevice::whereIn('imei', $imeis)->select('id', 'imei', 'status')->get()->keyBy('imei');
    }

    /**
     * Parser maestro para extraer datos de equipos (IMEI + Caja) desde un Request.
     */
    public function parseInputFromRequest(Request $request, string $textField = 'imeis'): array
    {
        $deviceData = [];

        // 1. Prioridad: Texto Pegado (Textarea / QR Manual)
        if ($request->filled($textField)) {
            $deviceData = $this->parseTextInput($request->input($textField));
        }

        // 2. Prioridad: Archivo Excel / CSV
        $fileKey = $request->hasFile('file') ? 'file' : ($request->hasFile('excel_file') ? 'excel_file' : null);

        if ($fileKey) {
            $file = $request->file($fileKey);
            $extension = strtolower($file->getClientOriginalExtension());
            $path = $file->getRealPath();

            $reader = SimpleExcelReader::create($path, $extension);
            if ($extension === 'xls') {
                // xls legacy no soporta headers automáticos bien en Spatie, usamos fallback
                $rows = $this->parseExcelFile($file);
                foreach ($rows as $rowData) {
                    $imei = null;
                    foreach ($rowData as $val) {
                        if (preg_match('/^\d{15}$/', trim((string) $val))) {
                            $imei = trim((string) $val);
                            break;
                        }
                    }
                    if ($imei) {
                        $deviceData[$imei] = ['imei' => $imei, 'box_code' => null];
                    }
                }
            } else {
                $reader->getRows()->each(function (array $row) use (&$deviceData) {
                    $findKey = function ($targets) use ($row) {
                        foreach (array_keys($row) as $key) {
                            $clean = strtolower(str_replace(['.', ' '], '', trim($key)));
                            foreach ($targets as $t) {
                                if ($clean === strtolower(str_replace(['.', ' '], '', $t))) {
                                    return $key;
                                }
                            }
                        }

                        return null;
                    };

                    $boxKey = $findKey(['Box No', 'Caja', 'Codigo Caja', 'Codigo de Caja']);
                    $imeiKey = $findKey(['IMEI']);

                    if (! $imeiKey) {
                        $keys = array_keys($row);
                        $vals = array_values($row);
                        if (count($vals) >= 2 && preg_match('/^\d{15}$/', trim((string) $vals[1]))) {
                            $boxKey = $keys[0];
                            $imeiKey = $keys[1];
                        } elseif (count($vals) >= 2 && preg_match('/^\d{15}$/', trim((string) $vals[0]))) {
                            $imeiKey = $keys[0];
                            if (! empty(trim((string) $vals[1])) && ! preg_match('/^\d{15}$/', trim((string) $vals[1]))) {
                                $boxKey = $keys[1];
                            }
                        } elseif (count($vals) == 1 && preg_match('/^\d{15}$/', trim((string) $vals[0]))) {
                            $imeiKey = $keys[0];
                        }
                    }

                    if ($imeiKey) {
                        $imei = trim((string) ($row[$imeiKey] ?? ''));
                        $boxCode = $boxKey ? trim((string) ($row[$boxKey] ?? '')) : null;
                        if (preg_match('/^\d{15}$/', $imei)) {
                            $deviceData[$imei] = [
                                'imei' => substr($imei, 0, 50),
                                'box_code' => ($boxCode && ! preg_match('/^\d{15}$/', $boxCode)) ? substr($boxCode, 0, 50) : null,
                            ];
                        }
                    }
                });
            }
        }

        return array_values($deviceData);
    }

    /**
     * Parser de texto pegado (textarea / QR scan).
     */
    public function parseTextInput(string $text): array
    {
        $lines = preg_split('/[\r\n]+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $deviceData = [];
        $activeBox = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            $imei = null;
            if (preg_match('/(\d{15})/', $line, $imeiMatch)) {
                $imei = $imeiMatch[1];
                $line = trim(preg_replace('/[\s\t,;]*'.preg_quote($imei, '/').'[\s\t,;]*/', ' ', $line));
            }

            $boxCodeFound = null;
            if (! empty($line)) {
                $ignoredHeaders = ['no', 'no.', 'imei', 'box', 'caja', 'box no', 'box no.', 'codigo', 'código'];
                if (! in_array(strtolower($line), $ignoredHeaders, true)) {
                    if (preg_match('/(?:BOX\s*NO\.?\s*[:#]?|CAJA\s*NO\.?\s*[:#]?|Box\s*[:#]?|Caja\s*[:#]?)\s*([A-Za-z0-9\-\._]+)/i', $line, $boxM)) {
                        $candidate = trim($boxM[1]);
                        if (! in_array(strtolower($candidate), $ignoredHeaders, true)) {
                            $boxCodeFound = $candidate;
                        }
                    } elseif (preg_match('/^[A-Za-z0-9\-\._]+$/', $line) && ! preg_match('/^\d{15}$/', $line)) {
                        $boxCodeFound = $line;
                    }
                }
            }

            if ($boxCodeFound) {
                $activeBox = $boxCodeFound;
            }

            if ($imei) {
                $deviceData[$imei] = [
                    'imei' => $imei,
                    'box_code' => $boxCodeFound ?: $activeBox,
                ];
            } elseif ($boxCodeFound) {
                $deviceData['box_'.$boxCodeFound] = [
                    'imei' => null,
                    'box_code' => $boxCodeFound,
                ];
            }
        }

        return array_values($deviceData);
    }

    /**
     * Parser de archivos .xls legacy via PhpSpreadsheet.
     */
    private function parseExcelFile($file): Collection
    {
        $path = $file->getRealPath();
        $rows = collect();
        $spreadsheet = IOFactory::load($path);
        $worksheet = $spreadsheet->getActiveSheet();

        foreach ($worksheet->getRowIterator() as $rIndex => $rowModel) {
            if ($worksheet->getRowDimension($rIndex)->getVisible() === false) {
                continue;
            }

            $cellIterator = $rowModel->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) {
                $val = $cell->getValue();
                $rowData[] = $val !== null ? (string) $val : '';
            }

            if (count(array_filter($rowData, 'strlen')) > 0) {
                $rows->push($rowData);
            }
        }

        return $rows;
    }
}
