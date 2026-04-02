<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Escáner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"/>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #0f172a; color: white; }
        #reader { width: 100% !important; }
        #reader video { border-radius: 16px !important; }
        #reader__scan_region { border-radius: 16px !important; }
    </style>
</head>
<body class="h-full flex flex-col">

    {{-- Header --}}
    <div class="flex items-center justify-between px-4 py-3 bg-gray-900/80 backdrop-blur border-b border-gray-700/50 shrink-0">
        <a href="{{ route('inventory-audits.show', $audit) }}" class="flex items-center gap-2 text-gray-400 hover:text-white transition">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            <span class="text-xs font-bold uppercase">Dashboard</span>
        </a>
        <div class="text-center">
            <p class="text-xs font-black uppercase tracking-wider text-white">{{ $audit->name }}</p>
            <p class="text-[10px] text-gray-400">{{ $audit->warehouse->name }}</p>
        </div>
        <div class="text-right min-w-[80px]">
            <p class="text-xs text-gray-400">Escaneados</p>
            <p class="text-lg font-black text-emerald-400" id="counter-matched">—</p>
        </div>
    </div>

    {{-- Main Scan Area --}}
    <div class="flex-1 overflow-y-auto px-4 pt-4 pb-6 space-y-4">

        {{-- Live Stats Strip --}}
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="rounded-xl bg-gray-800 p-2">
                <p class="text-lg font-black text-emerald-400" id="stat-matched">—</p>
                <p class="text-[9px] uppercase text-gray-500 font-bold">Coincidencias</p>
            </div>
            <div class="rounded-xl bg-gray-800 p-2">
                <p class="text-lg font-black text-red-400" id="stat-missing">—</p>
                <p class="text-[9px] uppercase text-gray-500 font-bold">Faltantes</p>
            </div>
            <div class="rounded-xl bg-gray-800 p-2">
                <p class="text-lg font-black text-amber-400" id="stat-surplus">—</p>
                <p class="text-[9px] uppercase text-gray-500 font-bold">Sobrantes</p>
            </div>
        </div>

        {{-- Camera / QR Reader --}}
        <div class="rounded-2xl overflow-hidden border border-gray-700 bg-gray-900">
            <div id="reader"></div>
        </div>

        {{-- Feedback Banner --}}
        <div id="feedback"
            class="rounded-2xl p-4 text-center text-sm font-bold hidden transition-all">
        </div>

        {{-- Manual Entry Form --}}
        <div class="rounded-2xl bg-gray-800 border border-gray-700 p-4">
            <p class="text-xs font-black uppercase tracking-wider text-gray-400 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">keyboard</span>
                Ingresar Código Manual
            </p>
            <form id="manualForm" class="flex gap-2">
                <input type="text" id="manualInput" placeholder="IMEI/ICCID o Cód. Caja"
                    class="flex-1 rounded-xl bg-gray-700 border border-gray-600 px-4 py-3 text-sm font-mono text-white placeholder:text-gray-500 focus:ring-2 focus:ring-brand-500 focus:outline-none"
                    autocomplete="off" inputmode="text">
                <button type="submit"
                    class="rounded-xl bg-brand-600 px-4 py-3 text-sm font-black text-white hover:bg-brand-500 shrink-0">
                    <span class="material-symbols-outlined text-sm">send</span>
                </button>
            </form>
        </div>

        {{-- Recent Scans Feed --}}
        <div>
            <p class="text-xs font-black uppercase tracking-wider text-gray-500 mb-2">Últimos Escaneados</p>
            <div id="scan-feed" class="space-y-1.5"></div>
        </div>
    </div>

    {{-- Audio beep via Web Audio API --}}
    <script>
        window.auditConfig = {
            auditId: {{ $audit->id }},
            scanUrl: '{{ url("/inventory-audits/" . $audit->id . "/scan") }}',
            dashboardUrl: '{{ route("inventory-audits.show", $audit) }}'
        };
    </script>
    <script src="{{ asset('js/inventory/audits-scan.js') }}?v={{ filemtime(public_path('js/inventory/audits-scan.js')) }}"></script>
</body>
</html>
