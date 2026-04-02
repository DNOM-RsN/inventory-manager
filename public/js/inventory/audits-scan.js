document.addEventListener('DOMContentLoaded', () => {
    if (!window.auditConfig) return;

    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const SCAN_URL = window.auditConfig.scanUrl;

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
    const manualForm = document.getElementById('manualForm');
    if(manualForm) {
        manualForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('manualInput');
            sendCode(input.value);
            input.value = '';
            input.focus();
        });
    }

    // ─── Initial Stats Load ───────────────────────────────────
    fetch(window.auditConfig.dashboardUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
});
