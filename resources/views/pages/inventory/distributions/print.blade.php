<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" href="{{ app_favicon_url() }}">
    <link rel="shortcut icon" href="{{ app_favicon_url() }}">

    <title>Despacho #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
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
                min-height: 279mm;
                padding: 10mm 15mm;
                page-break-after: always;
            }

            .page-landscape {
                width: 279mm;
                height: 216mm;
                padding: 10mm;
                page-break-after: always;
            }

            .no-print {
                display: none !important;
            }

            @page {
                margin: 0;
                size: Letter portrait;
            }

            @page landscape-page {
                size: Letter landscape;
            }

            .landscape-section {
                page: landscape-page;
            }
        }

        /* Excel-style compact tables */
        .compact-table th,
        .compact-table td {
            padding: 4px 8px !important;
            font-size: 9pt !important;
            border: 1px solid #e5e7eb !important;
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
            width: 85%;
            margin: 2rem auto 0.5rem auto;
        }
    </style>
</head>

<body x-data="{ showMaterials: true, copyFilter: 'all' }">

    <!-- Floating Print Button -->
    <div class="no-print"
        style="position: fixed; top: 20px; right: 20px; z-index: 50; display: flex; flex-direction: column; gap: 8px;">
        <button onclick="window.print()"
            style="background-color: #2563eb; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-weight: 700; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background-color 0.2s;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Imprimir / Guardar PDF
        </button>

        <a href="{{ route('inventory.distributions.export-excel', $distribution) }}"
            download="Despacho_{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}.xlsx"
            style="background-color: #059669; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); text-decoration: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background-color 0.2s;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="13"></line>
                <line x1="8" y1="17" x2="16" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            Descargar Excel (.xlsx)
        </a>

        <!-- Selector Original / Copia -->
        <div
            style="background: white; border-radius: 8px; padding: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; gap: 4px; font-size: 11px; font-weight: 700;">
            <button type="button" @click="copyFilter = 'all'"
                :class="copyFilter === 'all' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                style="flex: 1; padding: 6px 8px; border-radius: 6px; border: none; cursor: pointer; transition: all 0.15s;">
                Original + Copia
            </button>
            <button type="button" @click="copyFilter = 'original'"
                :class="copyFilter === 'original' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                style="padding: 6px 8px; border-radius: 6px; border: none; cursor: pointer; transition: all 0.15s;">
                Original
            </button>
            <button type="button" @click="copyFilter = 'copy'"
                :class="copyFilter === 'copy' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                style="padding: 6px 8px; border-radius: 6px; border: none; cursor: pointer; transition: all 0.15s;">
                Copia
            </button>
        </div>

        <button @click="showMaterials = !showMaterials"
            style="background-color: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background-color 0.2s;">
            <span x-text="showMaterials ? 'Ocultar Materiales' : 'Mostrar Materiales'"></span>
        </button>
    </div>

    @php
        $manifestCopies = [
            [
                'type' => 'original',
                'title' => 'ORIGINAL',
                'badge_class' => 'bg-blue-600 text-white',
                'signature_label' => 'Recibido Conforme (Encargado)',
                'legend' =>
                    '● ORIGINAL — Firmado por el encargado receptor para constancia de entrega y retorno al emisor.',
            ],
            [
                'type' => 'copy',
                'title' => 'COPIA',
                'badge_class' => 'bg-gray-800 text-white',
                'signature_label' => 'Recibido Conforme (Copia Receptor)',
                'legend' => '● COPIA — Ejemplar entregado al punto receptor para su archivo y resguardo.',
            ],
        ];
    @endphp

    @foreach ($manifestCopies as $copy)
        <div class="page flex flex-col" x-show="copyFilter === 'all' || copyFilter === '{{ $copy['type'] }}'"
            :class="{ 'no-print': copyFilter !== 'all' && copyFilter !== '{{ $copy['type'] }}' }">
            <!-- Letterhead (Membrete) -->
            <div class="absolute top-0 left-0 w-full h-4 bg-yellow-400"></div>

            <div class="flex justify-between items-start mb-6 pt-4 border-b-2 border-yellow-400 pb-4">
                <div class="flex items-center gap-4">
                    <!-- Logo -->
                    <div class="h-16 flex items-center justify-center">
                        <img src="{{ asset('images/logo/pwa-512x512.png') }}" alt="Logo"
                            class="h-14 w-auto object-contain">
                    </div>

                    <div>
                        <h1 class="text-3xl font-black text-black tracking-tight uppercase" style="line-height: 1;">
                            {{ $globalAppName ?? 'SPS FUELCHECK' }}</h1>
                        <div class="text-[10px] text-gray-400 mt-2 font-medium">
                            San Pedro Sula, Honduras<br>
                            Sistema de Gestión de Inventario
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg p-3 text-right">
                        <div class="flex items-center justify-end gap-2 mb-1.5">
                            <span
                                class="px-2.5 py-0.5 rounded text-[11px] font-black tracking-widest uppercase {{ $copy['badge_class'] }}">
                                {{ $copy['title'] }}
                            </span>
                        </div>
                        <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Guía de Despacho
                        </div>
                        <div class="text-3xl font-black text-black">
                            #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</div>
                        <div class="text-[10px] text-gray-500 mt-1 font-medium">{{ now()->format('d/m/Y - h:i A') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sender & Recipient -->
            <div class="grid grid-cols-2 gap-8 mb-6">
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
                    <span class="box-title">Cliente</span>
                    <div class="font-bold text-gray-900 text-sm">{{ $distribution->recipient->name }}</div>
                    {{-- <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                        <span class="font-semibold">ID:</span>
                        #{{ str_pad($distribution->recipient->id, 4, '0', STR_PAD_LEFT) }}
                    </div> --}}
                    <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                        <span class="font-semibold">Ruta:</span> <span
                            class="uppercase font-bold text-gray-700">{{ $distribution->type }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                        <span class="font-semibold">Tel:</span> {{ $distribution->recipient->phone ?? '---' }}
                    </div>
                </div>
            </div>

            <!-- Route Details -->
            @if ($distribution->drops->count() > 0)
                <div class="mb-6">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-3">Ruta de Distribución
                        Asignada
                    </h3>
                    <div class="rounded border border-gray-200 bg-white">
                        <table class="w-full text-sm">
                            <thead
                                class="bg-gray-50 text-xs text-gray-500 uppercase font-bold border-b border-gray-200">
                                <tr>
                                    <th class="py-2 px-3 text-left">#</th>
                                    <th class="py-2 px-3 text-left">Punto de Entrega</th>
                                    <th class="py-2 px-3 text-center">GPS</th>
                                    <th x-show="showMaterials" class="py-2 px-3 text-center">Material</th>
                                    <th class="py-2 px-3 text-center">Código Validación</th>
                                    {{-- <th class="py-2 px-3 text-right">Estado</th> --}}
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($distribution->drops as $index => $drop)
                                    <tr>
                                        <td class="py-2 px-3 text-gray-500 font-medium w-8">{{ $index + 1 }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-bold text-gray-800">{{ $drop->location_name }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-center font-bold text-blue-600">
                                            {{ $drop->gps_count }}</td>
                                        <td x-show="showMaterials"
                                            class="py-2 px-3 text-center font-bold text-emerald-600">
                                            {{ $drop->material_count }}
                                        </td>
                                        <td
                                            class="py-2 px-3 text-center font-mono font-bold text-gray-900 tracking-wider">
                                            {{ $drop->verification_code ?? '---' }}
                                        </td>
                                        {{-- <td class="py-2 px-3 text-right">
                                            @if ($drop->status == 'delivered')
                                                <span
                                                    class="text-xs font-bold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-700">
                                                    ENTREGADO
                                                </span>
                                            @else
                                                <div class="flex items-center justify-end gap-2">
                                                    <span
                                                        class="text-[10px] text-gray-400 uppercase font-medium">Entregado</span>
                                                    <div class="w-4 h-4 border-2 border-gray-400 rounded bg-white">
                                                    </div>
                                                </div>
                                            @endif
                                        </td> --}}
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Notes -->
            @if ($distribution->notes)
                <div class="mb-6">
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-1">Observaciones</h3>
                    <div class="text-xs text-gray-600 italic border-l-2 border-gray-300 pl-3">
                        "{{ $distribution->notes }}"
                    </div>
                </div>
            @endif

            <!-- Footer Signatures -->
            <div class="mt-auto break-inside-avoid pt-6 pb-2">
                <div class="flex justify-center">
                    <div class="text-center w-96">
                        <div class="signature-line mb-3 border-t-2 border-black"></div>
                        <div class="text-xs font-bold text-gray-900 tracking-widest uppercase">
                            {{ $copy['signature_label'] }}
                        </div>
                        <div class="text-base font-bold text-gray-900 mt-1">{{ $receivingContact }}</div>
                        <div class="text-xs font-bold text-gray-700 uppercase mt-0.5">{{ $receivingCompany }}</div>
                        @if ($receivingPhone)
                            <div class="text-xs text-gray-500 font-semibold mt-1">
                                Contacto: {{ $receivingPhone }}
                            </div>
                        @endif
                        <div class="text-[10px] font-bold text-gray-400 mt-2 tracking-wide">
                            {{ $copy['legend'] }}
                        </div>
                    </div>
                </div>

                <div class="text-center px-8 mt-5">
                    <div class="text-[10px] text-gray-400">
                        Inventory Manager Pro &bull; Ejemplar {{ $copy['title'] }} &bull; Documento Generado
                        {{ now()->format('Y-m-d H:i:s') }}
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Sheet 2: Items Annex -->
    <div class="page flex flex-col" style="page-break-before: always; border-top-width: 0;">
        <div class="mb-4">
            <div class="flex justify-between items-center mb-3">
                <h3 class="text-base font-bold text-gray-900 uppercase tracking-wide">Anexo: Detalle de Encomienda</h3>
                <span class="text-xs font-bold text-gray-500 bg-gray-100 px-2 py-1 rounded">Total Items:
                    <span x-show="showMaterials">{{ $totalItemsCount }}</span>
                    <span x-show="!showMaterials">{{ $totalGpsCount }}</span>
                </span>
            </div>

            <!-- Context Info Header for Sheet 2 -->
            <div class="flex gap-6 text-[10px] text-gray-500 bg-gray-50 p-2 rounded-lg border border-gray-200 mb-4">
                <div><span class="font-bold text-gray-700 uppercase">Guía:</span>
                    #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div><span class="font-bold text-gray-700 uppercase">Técnico:</span>
                    {{ $distribution->recipient->name }}</div>
                <div><span class="font-bold text-gray-700 uppercase">Fecha:</span>
                    {{ $distribution->created_at->format('d/m/Y') }}</div>
            </div>

            <div class="border border-gray-200 rounded overflow-hidden">
                <table class="compact-table">
                    <thead class="bg-gray-100 border-b border-gray-300">
                        <tr>
                            <th width="10%">Tipo</th>
                            <th width="35%">Identificador / Descripción</th>
                            <th width="20%">Modelo / Ref</th>
                            <th width="25%">Destino / Punto de Entrega</th>
                            <th width="10%" class="text-right">Cant.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($allDropItems as $di)
                            <tr x-show="showMaterials || {{ $di->is_gps ? 'true' : 'false' }}">
                                <td>
                                    <span
                                        class="font-bold uppercase {{ $di->is_gps ? 'text-blue-700' : 'text-emerald-700' }}">
                                        {{ $di->type_label }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-bold text-gray-900">
                                        {{ $di->item_name }}
                                    </div>
                                    @if ($di->box_code)
                                        <div class="text-[8px] uppercase font-bold text-gray-400">Box:
                                            {{ $di->box_code }}</div>
                                    @endif
                                </td>
                                <td class="text-gray-600">
                                    {{ $di->item_model }}
                                </td>
                                <td class="font-semibold text-gray-800 italic">
                                    {{ $di->location_name }}
                                </td>
                                <td class="text-right font-black text-gray-900 bg-gray-50/50">
                                    {{ $di->quantity }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-auto pt-4 text-center text-[9px] text-gray-400 border-t border-gray-100">
            Inventory Manager Pro &bull; Hoja Anexa de Detalle &bull; Generado {{ now()->format('Y-m-d H:i:s') }}
        </div>
    </div>

    <!-- Sheet 3: Large Format (Landscape) -->
    <div class="page page-landscape landscape-section flex flex-col bg-white"
        style="page-break-before: always; margin: 0 auto; padding: 10mm 15mm;">
        <!-- Logo and Header -->
        <div class="flex justify-between items-center mb-6 border-b-8 border-yellow-400 pb-4">
            <div class="flex items-center gap-6">
                <!-- Logo -->
                <div class="h-20 flex items-center justify-center">
                    <img src="{{ asset('images/logo/pwa-512x512.png') }}" alt="Logo"
                        class="h-20 w-auto object-contain">
                </div>

                <div>
                    <h1 class="text-5xl font-black text-black tracking-tight uppercase" style="line-height: 1;">
                        {{ $globalAppName ?? 'SPS FUELCHECK' }}</h1>
                </div>
            </div>
            <div class="text-right">
                <div class="text-3xl font-black text-black">
                    Guía #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div class="text-xl text-gray-500 mt-1 font-medium">{{ now()->format('d/m/Y') }}</div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="grid grid-cols-2 gap-x-12 gap-y-6 mt-4">

            <!-- Origen -->
            <div class="bg-gray-50 border-2 border-gray-200 rounded-2xl p-6 relative">
                <div
                    class="absolute -top-5 left-6 bg-black text-white px-4 py-1.5 text-lg font-black uppercase tracking-widest rounded-lg">
                    ORIGEN</div>

                <div class="mt-2">
                    <p class="text-3xl font-black text-gray-900 uppercase">SAN PEDRO SULA</p>
                    <p class="text-xl font-bold text-gray-500 uppercase mt-1">{{ $globalAppName ?? 'SPS FUELCHECK' }}
                    </p>
                </div>

                <div class="mt-6 pt-6 border-t-2 border-gray-200">
                    <p class="text-lg font-bold text-gray-400 uppercase tracking-wide">Emitido Por:</p>
                    <p class="text-2xl font-black text-gray-800 uppercase mt-1">{{ $distribution->issuer->name }}</p>

                    @if ($distribution->issuer->phone)
                        <div class="mt-4 flex items-center gap-3 text-xl font-bold text-gray-600">
                            <span class="material-symbols-outlined text-2xl">call</span>
                            <span>{{ $distribution->issuer->phone }}</span>
                        </div>
                    @else
                        <div class="mt-4 flex items-center gap-3 text-xl font-bold text-gray-600">
                            <span class="material-symbols-outlined text-2xl">call</span>
                            <span>TEL: No registrado</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Destino -->
            <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl p-6 relative">
                <div
                    class="absolute -top-5 left-6 bg-blue-600 text-white px-4 py-1.5 text-lg font-black uppercase tracking-widest rounded-lg">
                    DESTINO</div>

                <div class="mt-2">
                    <p class="text-lg font-bold text-gray-400 uppercase tracking-wide">Ruta / Distribución:</p>
                    <p class="text-3xl font-black text-gray-900 uppercase mt-1">{{ $distribution->type }}</p>
                </div>

                <div class="mt-6 pt-6 border-t-2 border-blue-200">
                    <p class="text-lg font-bold text-blue-400 uppercase tracking-wide">Cliente:</p>
                    <p class="text-2xl font-black text-blue-900 uppercase mt-1">{{ $distribution->recipient->name }}
                    </p>

                    @if ($distribution->recipient->phone)
                        <div class="mt-4 flex items-center gap-3 text-xl font-bold text-blue-800">
                            <span class="material-symbols-outlined text-2xl">call</span>
                            <span>{{ $distribution->recipient->phone }}</span>
                        </div>
                    @else
                        <div class="mt-4 flex items-center gap-3 text-xl font-bold text-blue-800">
                            <span class="material-symbols-outlined text-2xl">call</span>
                            <span>TEL: No registrado</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>

    </div>
</body>

</html>
