<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $appLogo = \App\Models\AppSetting::where('key', 'app_logo')->value('value');
    @endphp
    @if ($appLogo)
        <link rel="icon" type="image/png" href="{{ asset('storage/' . $appLogo) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <title>Despacho #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background: #f3f4f6;
            color: #1f2937;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            width: 216mm;
            /* Letter width */
            min-height: 279mm;
            /* Letter height */
            padding: 15mm 20mm;
            margin: 10mm auto;
            background: white;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            position: relative;
            box-sizing: border-box;
        }

        @media print {
            body {
                background: white;
                margin: 0;
            }

            .page {
                margin: 0;
                box-shadow: none;
                width: 100%;
                min-height: auto;
                padding: 10mm 15mm;
            }

            .no-print {
                display: none !important;
            }

            @page {
                margin: 0;
                size: Letter portrait;
            }
        }

        /* Utility Classes */
        .flex {
            display: flex;
        }

        .justify-between {
            justify-content: space-between;
        }

        .items-center {
            align-items: center;
        }

        .grid {
            display: grid;
        }

        .grid-cols-2 {
            grid-template-columns: 1fr 1fr;
        }

        .gap-8 {
            gap: 2rem;
        }

        .mb-2 {
            margin-bottom: 0.5rem;
        }

        .mb-4 {
            margin-bottom: 1rem;
        }

        .mb-6 {
            margin-bottom: 1.5rem;
        }

        .mt-2 {
            margin-top: 0.5rem;
        }

        .text-right {
            text-align: right;
        }

        .uppercase {
            text-transform: uppercase;
        }

        .font-bold {
            font-weight: 700;
        }

        .text-sm {
            font-size: 0.875rem;
        }

        .text-xs {
            font-size: 0.75rem;
        }

        .text-gray-500 {
            color: #6b7280;
        }

        .text-gray-900 {
            color: #111827;
        }

        .border-b {
            border-bottom: 1px solid #e5e7eb;
        }

        .border-gray-200 {
            border-color: #e5e7eb;
        }

        .bg-gray-50 {
            background-color: #f9fafb;
        }

        .p-4 {
            padding: 1rem;
        }

        .rounded {
            border-radius: 0.375rem;
        }

        /* Custom Styles */
        h1 {
            margin: 0;
            color: #111827;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.025em;
        }

        h2 {
            margin: 0;
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            margin-top: 0.25rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }

        th {
            text-align: left;
            padding: 0.75rem 1rem;
            background: #f3f4f6;
            color: #4b5563;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #e5e7eb;
        }

        td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f3f4f6;
            color: #374151;
            vertical-align: top;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 1.25rem;
        }

        .box-title {
            color: #9ca3af;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.5rem;
            display: block;
        }

        .signature-line {
            border-top: 1px solid #111827;
            width: 80%;
            margin: 3rem auto 0.5rem auto;
        }
    </style>
</head>

<body>

    <!-- Floating Print Button -->
    <div class="no-print" style="position: fixed; top: 20px; right: 20px; z-index: 50;">
        <button onclick="window.print()"
            style="background-color: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background-color 0.2s;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Imprimir / Guardar PDF
        </button>
    </div>

    <div class="page">
        <!-- Letterhead (Membrete) -->
        <div class="absolute top-0 left-0 w-full h-4 bg-yellow-400"></div>

        <div class="flex justify-between items-start mb-10 pt-8 border-b-2 border-yellow-400 pb-6">
            <div class="flex items-center gap-4">
                <!-- Logo -->
                @php
                    $appLogo = \App\Models\AppSetting::where('key', 'app_logo')->value('value');
                    $appName = \App\Models\AppSetting::where('key', 'app_name')->value('value') ?? 'SPS FUELCHECK';
                @endphp

                @if ($appLogo)
                    <div class="w-16 h-16 flex items-center justify-center">
                        <img src="{{ asset('storage/' . $appLogo) }}" alt="Logo"
                            class="max-w-full max-h-full object-contain rounded-lg">
                    </div>
                @else
                    <div class="w-16 h-16 bg-black rounded-lg flex items-center justify-center text-yellow-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                @endif

                <div>
                    <h1 class="text-3xl font-black text-black tracking-tight uppercase" style="line-height: 1;">
                        {{ $appName }}</h1>
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mt-1">Multiservice</h2>
                    <div class="text-[10px] text-gray-400 mt-2 font-medium">
                        San Pedro Sula, Honduras<br>
                        Sistema de Gestión de Inventario
                    </div>
                </div>
            </div>
            <div class="text-right">
                <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg p-3 text-right">
                    <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Guía de Despacho
                    </div>
                    <div class="text-3xl font-black text-black">
                        #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</div>
                    <div class="text-[10px] text-gray-500 mt-1 font-medium">{{ now()->format('d/m/Y - h:i A') }}</div>
                </div>
            </div>
        </div>

        <!-- Sender & Recipient -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-gray-100 px-2 py-1 text-[10px] font-bold text-gray-500 rounded-bl">
                    REMITENTE</div>
                <span class="box-title">Emitido Por</span>
                <div class="font-bold text-gray-900 text-sm">{{ $distribution->issuer->name }}</div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">ID:</span>
                    #{{ str_pad($distribution->issuer->id, 4, '0', STR_PAD_LEFT) }}
                </div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">Email:</span> {{ $distribution->issuer->email }}
                </div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">Tel:</span> {{ $distribution->issuer->phone ?? '---' }}
                </div>
                <div class="text-xs font-bold text-gray-400 mt-2 uppercase tracking-wide">
                    San Pedro Sula
                </div>
            </div>
            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-gray-100 px-2 py-1 text-[10px] font-bold text-gray-500 rounded-bl">
                    DESTINATARIO</div>
                <span class="box-title">Asignado A</span>
                <div class="font-bold text-gray-900 text-sm">{{ $distribution->recipient->name }}</div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">ID:</span>
                    #{{ str_pad($distribution->recipient->id, 4, '0', STR_PAD_LEFT) }}
                </div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">Ruta:</span> <span
                        class="uppercase font-bold text-gray-700">{{ $distribution->type }}</span>
                </div>
                <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                    <span class="font-semibold">Tel:</span> {{ $distribution->recipient->phone ?? '---' }}
                </div>
            </div>
        </div>

        <!-- Distribution Details -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-3">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wide">Detalle de Encomienda</h3>
                <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2 py-1 rounded">Total Items:
                    {{ $distribution->items->sum('quantity') }}</span>
            </div>

            <div class="border border-gray-200 rounded overflow-hidden">
                <table>
                    <thead>
                        <tr>
                            <th width="15%">Tipo</th>
                            <th width="50%">Descripción / Identificador</th>
                            <th width="20%">Modelo/Ref</th>
                            <th width="15%" class="text-right">Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distribution->items as $item)
                            <tr>
                                <td>
                                    <span
                                        class="text-xs font-bold uppercase {{ $item->itemable_type == 'App\Models\GpsDevice' ? 'text-blue-600' : 'text-emerald-600' }}">
                                        {{ $item->itemable_type == 'App\Models\GpsDevice' ? 'GPS' : 'MATERIAL' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-medium text-gray-900">
                                        {{ $item->itemable->imei ?? $item->itemable->name }}</div>
                                    @if ($item->itemable_type == 'App\Models\GpsDevice' && $item->itemable->box_code)
                                        <div class="text-xs text-gray-400 mt-0.5">Caja: {{ $item->itemable->box_code }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-xs text-gray-500">
                                    {{ $item->itemable->model ?? 'N/A' }}
                                </td>
                                <td class="text-right font-bold text-gray-900">
                                    {{ $item->quantity }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Route Details -->
        @if ($distribution->drops->count() > 0)
            <div class="mb-8">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-3">Ruta de Distribución Asignada
                </h3>
                <div class="rounded border border-gray-200 bg-white">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="py-2 px-3 text-left">#</th>
                                <th class="py-2 px-3 text-left">Punto de Entrega</th>
                                <th class="py-2 px-3 text-center">GPS</th>
                                <th class="py-2 px-3 text-center">Material</th>
                                <th class="py-2 px-3 text-center">Código Validación</th>
                                <th class="py-2 px-3 text-right">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($distribution->drops as $index => $drop)
                                @php
                                    $gpsCount = $drop->dropItems
                                        ->filter(
                                            fn($item) => $item->distributionItem &&
                                                $item->distributionItem->itemable_type == 'App\Models\GpsDevice',
                                        )
                                        ->sum('quantity');
                                    $matCount = $drop->dropItems
                                        ->filter(
                                            fn($item) => $item->distributionItem &&
                                                $item->distributionItem->itemable_type == 'App\Models\Material',
                                        )
                                        ->sum('quantity');
                                @endphp
                                <tr>
                                    <td class="py-2 px-3 text-gray-500 font-medium w-8">{{ $index + 1 }}</td>
                                    <td class="py-2 px-3">
                                        <div class="font-bold text-gray-800">{{ $drop->location_name }}</div>
                                    </td>
                                    <td class="py-2 px-3 text-center font-bold text-blue-600">{{ $gpsCount }}</td>
                                    <td class="py-2 px-3 text-center font-bold text-emerald-600">{{ $matCount }}
                                    </td>
                                    <td class="py-2 px-3 text-center font-mono font-bold text-gray-900 tracking-wider">
                                        {{ $drop->verification_code ?? '---' }}
                                    </td>
                                    <td class="py-2 px-3 text-right">
                                        @if ($drop->status == 'delivered')
                                            <span
                                                class="text-xs font-bold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-700">
                                                ENTREGADO
                                            </span>
                                        @else
                                            <div class="flex items-center justify-end gap-2">
                                                <span
                                                    class="text-[10px] text-gray-400 uppercase font-medium">Entregado</span>
                                                <div class="w-4 h-4 border-2 border-gray-400 rounded bg-white"></div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Notes -->
        @if ($distribution->notes)
            <div class="mb-12">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">Observaciones</h3>
                <div class="text-sm text-gray-600 italic border-l-2 border-gray-300 pl-3">
                    "{{ $distribution->notes }}"
                </div>
            </div>
        @endif

        <!-- Footer Signatures -->
        <div class="mt-24 flex justify-center">
            <div class="text-center w-72">
                <div class="signature-line mb-3 border-t-2 border-black"></div>
                <div class="text-xs font-bold text-gray-900 uppercase tracking-widest">Firma Emisor (Autorizado)</div>
                <div class="text-base font-bold text-gray-800 mt-1">{{ $distribution->issuer->name }}</div>
            </div>
        </div>

        <div class="absolute bottom-6 left-0 w-full text-center px-8">
            <div class="text-[10px] text-gray-400 pt-2">
                Inventory Manager Pro &bull; Documento Generado {{ now()->format('Y-m-d H:i:s') }}
            </div>
        </div>
    </div>
</body>

</html>
