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
                <input type="text" id="manualInput" placeholder="IMEI (15 dígitos) o Cód. Caja"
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
        const AUDIT_ID = {{ $audit->id }};
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const SCAN_URL = `/inventory-audits/${AUDIT_ID}/scan`;

        // ─── Audio ───────────────────────────────────────────────
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        function beep(freq = 880, type = 'sine', duration = 0.12, vol = 0.4) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.value = freq;
            osc.type = type;
            gain.gain.value = vol;
            osc.start();
            osc.stop(ctx.currentTime + duration);
        }

        // ─── Send Code ───────────────────────────────────────────
        let lastCode = null;
        let processing = false;

        async function sendCode(code) {
            code = code.trim();
            if (!code || processing) return;
            if (code === lastCode) return; // prevent double scan
            lastCode = code;
            processing = true;

            try {
                const resp = await fetch(SCAN_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ code })
                });
                const data = await resp.json();
                showFeedback(data);
                updateStats(data.stats);
                addToFeed(code, data);
                setTimeout(() => { lastCode = null; }, 1800);
            } catch (e) {
                showFeedback({ status: 'error', message: 'Error de red' });
            } finally {
                processing = false;
            }
        }

        // ─── Feedback Banner ─────────────────────────────────────
        function showFeedback(data) {
            const el = document.getElementById('feedback');
            el.classList.remove('hidden', 'bg-emerald-500/20', 'text-emerald-300', 'bg-red-500/20', 'text-red-300', 'bg-amber-500/20', 'text-amber-300');

            if (data.status === 'ok') {
                el.className = 'rounded-2xl p-4 text-center text-sm font-bold bg-emerald-500/20 text-emerald-300';
                beep(880, 'sine', 0.12);
            } else if (data.status === 'already_scanned') {
                el.className = 'rounded-2xl p-4 text-center text-sm font-bold bg-amber-500/20 text-amber-300';
                beep(440, 'square', 0.08);
            } else {
                el.className = 'rounded-2xl p-4 text-center text-sm font-bold bg-red-500/20 text-red-300';
                beep(220, 'sawtooth', 0.12);
            }
            el.textContent = data.message;
            el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 2500);
        }

        // ─── Stats Update ─────────────────────────────────────────
        function updateStats(stats) {
            if (!stats) return;
            document.getElementById('stat-matched').textContent  = stats.matched;
            document.getElementById('stat-missing').textContent  = stats.missing;
            document.getElementById('stat-surplus').textContent  = stats.surplus;
            document.getElementById('counter-matched').textContent = stats.matched;
        }

        // ─── Feed ─────────────────────────────────────────────────
        function addToFeed(code, data) {
            const feed = document.getElementById('scan-feed');
            const color = data.status === 'ok' ? 'emerald' : (data.status === 'already_scanned' ? 'amber' : 'red');
            const icon  = data.status === 'ok' ? 'check_circle' : (data.status === 'already_scanned' ? 'warning' : 'error');
            const div = document.createElement('div');
            div.className = `flex items-center justify-between rounded-xl bg-gray-800 border border-gray-700 px-3 py-2`;
            div.innerHTML = `
                <span class="font-mono text-xs text-gray-300">${code}</span>
                <span class="material-symbols-outlined text-${color}-400 text-sm">${icon}</span>
            `;
            feed.prepend(div);
            if (feed.children.length > 15) feed.lastElementChild.remove();
        }

        // ─── QR / Barcode Scanner ────────────────────────────────
        const html5QrCode = new Html5Qrcode('reader');
        html5QrCode.start(
            { facingMode: 'environment' },
            { fps: 12, qrbox: { width: 280, height: 120 } },
            (decodedText) => sendCode(decodedText),
            () => {}
        ).catch(err => {
            document.getElementById('reader').innerHTML =
                '<p class="text-center text-xs text-red-400 py-6">No se pudo acceder a la cámara. Usa el ingreso manual.</p>';
        });

        // ─── Manual Form ─────────────────────────────────────────
        document.getElementById('manualForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('manualInput');
            sendCode(input.value);
            input.value = '';
            input.focus();
        });

        // ─── Initial Stats Load ───────────────────────────────────
        fetch(`{{ route('inventory-audits.show', $audit) }}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(() => {
            // Stats will refresh after each scan
        });
    </script>
</body>
</html>
