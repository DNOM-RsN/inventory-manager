import path from 'path';
import fs from 'fs';
import { fileURLToPath } from 'url';
import dotenv from 'dotenv';
import express from 'express';
import cors from 'cors';
import https from 'https';
import baileys from '@whiskeysockets/baileys';
const {
    default: makeWASocket,
    DisconnectReason,
    useMultiFileAuthState,
    downloadMediaMessage,
    makeCacheableSignalKeyStore,
    Browsers
} = baileys;
import pino from 'pino';
import axios from 'axios';
import qrcode from 'qrcode';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const AUTH_PATH = path.join(__dirname, 'auth_info_baileys');

dotenv.config({ path: path.resolve(__dirname, '../.env') });

const app = express();
app.use(cors());
app.use(express.json({ limit: '10mb' }));

// Tomamos las variables directamente del .env de Laravel
const PORT = process.env.BOT_PORT || 3000;
const API_KEY = (process.env.BOT_API_TOKEN || '').trim();
const LARAVEL_URL = (process.env.APP_URL || '').trim();

if (!API_KEY || !LARAVEL_URL) {
    console.error('❌ ERROR FATAL: No se encontró BOT_API_TOKEN o APP_URL en el archivo .env de Laravel.');
    process.exit(1);
}

const maskedToken = API_KEY.length > 8 
    ? `${API_KEY.substring(0, 4)}...${API_KEY.substring(API_KEY.length - 4)}` 
    : '***';
console.log(`🔑 Bot iniciado. PORT: ${PORT}, LARAVEL_URL: ${LARAVEL_URL}, Token: [${maskedToken}]`);

let sock;
let currentQrUrl = null;
let currentBotStatus = 'disconnected';
let isPairingMode = false;
let pairingPhone = null;
let currentPairingCode = null;

// ─── MIDDLEWARE DE SEGURIDAD ───────────────────────────────────────────
// Bloquea cualquier petición HTTP entrante que no tenga el Bearer Token correcto
const authMiddleware = (req, res, next) => {
    const authHeader = req.headers['authorization'];
    if (!authHeader) {
        return res.status(401).json({ error: 'Falta encabezado de autorización' });
    }

    const token = authHeader.split(' ')[1];
    if (token !== API_KEY) {
        return res.status(403).json({ error: 'Token inválido' });
    }

    next();
};

// ─── COMUNICACIÓN CON LARAVEL (WEBHOOKS) ───────────────────────────────
// Usamos el API_KEY como Bearer Token para que Laravel (BotApiToken middleware) nos acepte
const laravelClient = axios.create({
    baseURL: `${LARAVEL_URL}/api/bot/webhook`,
    headers: {
        'Authorization': `Bearer ${API_KEY}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    },
    timeout: 5000,
    httpsAgent: new https.Agent({ rejectUnauthorized: false })
});

let lastReportTime = 0;
let lastReportStatus = '';

async function notifyLaravelStatus(status) {
    const now = Date.now();

    // Evitamos reportar el mismo estado más de una vez por minuto para no saturar (Rate Limit 429)
    if (status === lastReportStatus && (now - lastReportTime) < 60000) {
        return;
    }

    currentBotStatus = status;
    lastReportStatus = status;
    lastReportTime = now;

    try {
        await laravelClient.post('/status', { status });
        console.log(`[LARAVEL] Estado de conexión reportado: ${status}`);
    } catch (error) {
        console.error('[LARAVEL] Error reportando estado:', error.message);
    }
}

// ─── INICIALIZACIÓN DE WHATSAPP BAILEYS ────────────────────────────────
async function connectToWhatsApp() {
    const { state, saveCreds } = await useMultiFileAuthState(AUTH_PATH);

    // Obtener la versión más reciente del protocolo de WhatsApp
    let version;
    try {
        const { fetchLatestBaileysVersion } = await import('@whiskeysockets/baileys');
        const { version: latestVersion } = await fetchLatestBaileysVersion();
        version = latestVersion;
        console.log(`[BAILEYS] Usando versión de protocolo: ${version.join('.')}`);
    } catch {
        // Fallback a versión conocida como estable
        version = [2, 3000, 1037641644];
        console.log('[BAILEYS] Usando versión de protocolo por defecto (fallback)');
    }

    sock = makeWASocket({
        version,
        auth: {
            creds: state.creds,
            keys: makeCacheableSignalKeyStore(state.keys, pino({ level: 'silent' })),
        },
        browser: Browsers.appropriate('Chrome'), // Baileys elige la mejor firma de Chrome
        printQRInTerminal: false,
        logger: pino({ level: 'silent' }),
        connectTimeoutMs: 60_000,
        defaultQueryTimeoutMs: 0, // Evita timeouts prematuros
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            try {
                currentQrUrl = await qrcode.toDataURL(qr, { scale: 8 });
                if (!isPairingMode) {
                    console.log('--- NUEVO CÓDIGO QR GENERADO (Disponible en el Dashboard) ---');
                    notifyLaravelStatus('disconnected', currentQrUrl);
                }
            } catch (err) {
                console.error('Error generando QR Base64:', err);
            }
        }

        if (connection === 'close') {
            const statusCode = lastDisconnect.error?.output?.statusCode;
            const shouldReconnect = statusCode !== DisconnectReason.loggedOut && statusCode !== 405 && statusCode !== 401;
            console.log('Conexión cerrada. Razón:', statusCode);

            if (shouldReconnect) {
                // Si es un error de stream (440) o servidor (503), esperamos 10 segundos para dejar respirar a la conexión
                const delay = (statusCode === 440 || statusCode === 503) ? 10000 : 5000;
                console.log(`[RECONNECT] Reintentando en ${delay / 1000} segundos...`);

                notifyLaravelStatus('connecting');
                setTimeout(() => {
                    connectToWhatsApp();
                }, delay);
            } else {
                console.log('Sesión inválida o cerrada (401/405). Reiniciando sesión...');
                currentQrUrl = null;
                notifyLaravelStatus('disconnected');

                // Reiniciar automáticamente el proceso limpiando la carpeta en background
                setTimeout(() => {
                    fs.rmSync(AUTH_PATH, { recursive: true, force: true });
                    console.log('Carpeta auth_info_baileys limpiada. Reiniciando bot...');
                    connectToWhatsApp();
                }, 5000);
            }
        } else if (connection === 'open') {
            console.log('✅ Conexión establecida con WhatsApp');
            currentQrUrl = null;
            isPairingMode = false;
            notifyLaravelStatus('connected');
        }
    });

    sock.ev.on('messages.upsert', async ({ messages, type }) => {
        if (type !== 'notify') return;

        const msg = messages[0];
        if (!msg.message || msg.key.fromMe) return;

        const phone = msg.key.remoteJid.split('@')[0];

        // 1. Detectar si es una imagen (comprobante de pago)
        const isImage = msg.message.imageMessage || msg.message.extendedTextMessage?.contextInfo?.quotedMessage?.imageMessage;

        if (isImage) {
            try {
                // Descargar el buffer de la imagen de forma segura
                const buffer = await downloadMediaMessage(
                    msg,
                    'buffer',
                    {},
                    { logger: pino({ level: 'silent' }), reuploadRequest: sock.updateMediaMessage }
                );

                const b64 = buffer.toString('base64');

                console.log(`[RECIBIDO] Imagen de ${phone}`);

                // Enviar la imagen codificada en base64 a Laravel
                await laravelClient.post('/media', {
                    phone: phone,
                    media_b64: b64,
                    media_type: 'image/jpeg',
                    channel: 'qr'
                });

            } catch (err) {
                console.error('Error al descargar/enviar imagen:', err);
            }
            return;
        }

        // 2. Detectar si es un mensaje de texto normal
        const text = msg.message.conversation || msg.message.extendedTextMessage?.text;

        if (text) {
            console.log(`[RECIBIDO] Mensaje de ${phone}: ${text}`);

            try {
                await laravelClient.post('/message', {
                    phone: phone,
                    message: text,
                    channel: 'qr'
                });
            } catch (err) {
                console.error('Error al enviar webhook de texto:', err.message);
            }
        }
    });
}

// ─── API REST (Para que Laravel consulte/ordene) ────────────────────────

// Endpoint para consultar estado y obtener el QR en Base64
app.get('/api/bot/status', (req, res) => {
    res.json({
        status: currentBotStatus,
        qr: currentQrUrl
    });
});

// Endpoint para cerrar sesión (Logout)
app.post('/api/bot/logout', authMiddleware, async (req, res) => {
    // Respondemos de inmediato para evitar que Laravel piense que falló
    res.json({ success: true, message: 'Solicitud de cierre de sesión recibida.' });

    // Ejecutamos la limpieza en segundo plano
    setTimeout(async () => {
        try {
            console.log('[LOGOUT] Procesando limpieza de sesión...');

            if (sock) {
                try {
                    await sock.logout();
                } catch (e) {
                    console.log('[DEBUG] Error menor al desloguear (probablemente ya cerrado).');
                }
                sock.end();
                sock = null;
            }

            if (fs.existsSync(AUTH_PATH)) {
                fs.rmSync(AUTH_PATH, { recursive: true, force: true });
                console.log('[SISTEMA] Carpeta auth_info_baileys eliminada.');
            }

            currentBotStatus = 'disconnected';
            currentQrUrl = null;
            isPairingMode = false;

            notifyLaravelStatus('disconnected');
            console.log('[LOGOUT] Sesión cerrada y lista para nuevo QR.');

            // Reiniciamos para generar nuevo QR
            connectToWhatsApp();

        } catch (error) {
            console.error('[FATAL] Error en segundo plano durante logout:', error.message);
        }
    }, 500);
});

// Endpoint para solicitar código de vinculación por número de teléfono
// Endpoint para solicitar código de vinculación por número de teléfono
app.post('/api/bot/pairing-code', authMiddleware, async (req, res) => {
    let { phone } = req.body;

    if (!phone) {
        return res.status(400).json({ error: 'Falta el número de teléfono' });
    }

    try {
        console.log(`[PAIRING] Iniciando proceso para: ${phone}`);

        // 1. Limpieza total
        if (sock) {
            sock.ev.removeAllListeners();
            sock.end();
            sock = null;
        }
        if (fs.existsSync(AUTH_PATH)) {
            fs.rmSync(AUTH_PATH, { recursive: true, force: true });
        }

        isPairingMode = true;
        currentPairingCode = null;
        pairingPhone = phone.replace(/\D/g, '');

        // 2. Iniciamos el socket
        await connectToWhatsApp();

        // 3. Esperamos estabilidad para pedir el código
        setTimeout(async () => {
            try {
                if (!sock) throw new Error('Socket no disponible');
                console.log(`[PAIRING] Pidiendo código único para ${pairingPhone}...`);
                const code = await sock.requestPairingCode(pairingPhone);
                console.log(`[PAIRING] CÓDIGO FINAL: ${code}`);
                currentPairingCode = code;
                res.json({ success: true, code: code });
            } catch (err) {
                console.error('[ERROR] Fallo al generar código único:', err.message);
                res.status(500).json({ error: 'Error al generar código: ' + err.message });
            }
        }, 5000);

    } catch (error) {
        console.error('[ERROR] Error crítico en pairing:', error.message);
        res.status(500).json({ error: 'Error interno del servidor.' });
    }
});

// Endpoint para cancelar el proceso de vinculación y volver a modo QR
app.post('/api/bot/cancel-pairing', authMiddleware, async (req, res) => {
    try {
        console.log('[PAIRING] Cancelando vinculación y volviendo a modo QR...');
        isPairingMode = false;
        pairingPhone = null;
        currentPairingCode = null;

        if (sock) {
            sock.end();
            sock = null;
        }

        await connectToWhatsApp();
        res.json({ success: true, message: 'Vinculación cancelada. Volviendo a modo QR.' });
    } catch (error) {
        console.error('[ERROR] Error al cancelar pairing:', error.message);
        res.status(500).json({ error: 'Error al cancelar el proceso.' });
    }
});

// Endpoint protegido para enviar mensajes de texto
app.post('/api/bot/send', authMiddleware, async (req, res) => {
    const { phone, message } = req.body;
    console.log(`[PETICIÓN] Recibida orden de envío para: ${phone}`);

    if (!phone || !message) {
        return res.status(400).json({ error: 'Falta número de teléfono o mensaje' });
    }

    if (!sock) {
        console.error('[ERROR] Sock no inicializado');
        return res.status(503).json({ error: 'Servicio de WhatsApp no inicializado' });
    }

    const jid = phone.includes('@') ? phone : `${phone}@s.whatsapp.net`;
    console.log(`[DEBUG] Intentando enviar a JID: ${jid}`);

    try {
        // Validación obligatoria: ¿Existe el número en WhatsApp? (Se omite si es un grupo)
        if (!jid.endsWith('@g.us')) {
            console.log(`[DEBUG] Validando existencia en WhatsApp...`);
            const result = await sock.onWhatsApp(jid);

            if (!result || result.length === 0 || !result[0].exists) {
                console.log(`[BLOQUEADO] El número ${phone} NO existe en WhatsApp (onWhatsApp falló).`);
                return res.status(404).json({ error: 'El número no está registrado en WhatsApp' });
            }
        }

        console.log(`[DEBUG] Destinatario validado. Simulando presencia humana (escribiendo)...`);
        
        // Simular que el bot está escribiendo (Anti-Ban)
        await sock.sendPresenceUpdate('composing', jid);
        
        // Retardo natural basado en la longitud del mensaje (entre 2 y 4 segundos)
        const typingDuration = Math.min(Math.max(message.length * 50, 2000), 4000);
        await new Promise(resolve => setTimeout(resolve, typingDuration));
        
        await sock.sendPresenceUpdate('paused', jid);

        console.log(`[DEBUG] Enviando mensaje de texto...`);
        await sock.sendMessage(jid, { text: message });
        console.log(`[OK] Mensaje enviado exitosamente a ${phone}`);

        res.json({ success: true, message: 'Mensaje enviado correctamente' });
    } catch (error) {
        console.error(`[FATAL] Error en el proceso de envío a ${phone}:`, error.message);
        res.status(500).json({ error: 'Fallo al intentar enviar el mensaje' });
    }
});

// Endpoint protegido para enviar DOCUMENTOS (PDF, TXT, etc)
app.post('/api/bot/send-document', authMiddleware, async (req, res) => {
    const { phone, message, fileName, fileContentBase64, mimeType } = req.body;

    if (!phone || !fileContentBase64 || !fileName) {
        return res.status(400).json({ error: 'Faltan parámetros obligatorios (phone, fileName, fileContentBase64)' });
    }

    if (!sock) {
        return res.status(503).json({ error: 'Servicio de WhatsApp no inicializado' });
    }

    const jid = phone.includes('@') ? phone : `${phone}@s.whatsapp.net`;

    try {
        // Validación obligatoria: ¿Existe el número en WhatsApp? (Se omite si es un grupo)
        if (!jid.endsWith('@g.us')) {
            const result = await sock.onWhatsApp(jid);
            if (!result || result.length === 0 || !result[0].exists) {
                console.log(`[BLOQUEADO] No se puede enviar documento, ${phone} no tiene WhatsApp.`);
                return res.status(404).json({ error: 'El número no está registrado en WhatsApp' });
            }
        }

        console.log(`[DEBUG] Destinatario validado. Simulando preparación de documento (Anti-Ban)...`);
        
        // Simular presencia (composing/recording) para que parezca una acción humana adjuntando archivo
        await sock.sendPresenceUpdate('composing', jid);
        
        // Retardo natural para simular el tiempo que toma adjuntar un archivo (entre 3 y 5 segundos)
        const attachDuration = Math.floor(Math.random() * 2000) + 3000;
        await new Promise(resolve => setTimeout(resolve, attachDuration));
        
        await sock.sendPresenceUpdate('paused', jid);

        const buffer = Buffer.from(fileContentBase64, 'base64');

        await sock.sendMessage(jid, {
            document: buffer,
            mimetype: mimeType || 'text/plain',
            fileName: fileName,
            caption: message || ''
        });

        console.log(`[ENVIADO] Documento ${fileName} enviado a ${phone}`);
        res.json({ success: true, message: 'Documento enviado correctamente' });
    } catch (error) {
        console.error(`[ERROR] Fallo al enviar documento a ${phone}:`, error);
        res.status(500).json({ error: 'Fallo al enviar el documento' });
    }
});

// ─── INICIAR SERVIDOR Y BOT ────────────────────────────────────────────
// IMPORTANTE: Sacamos la conexión fuera para que inicie aunque el hosting gestione el puerto
connectToWhatsApp();

// Para el hosting compartido, a veces el puerto viene definido por el sistema
const FINAL_PORT = process.env.PORT || PORT || 3000;

app.listen(FINAL_PORT, () => {
    console.log(`🚀 Microservicio Node.js levantado en el puerto ${FINAL_PORT}`);
    console.log('🔐 Seguridad activada con API_KEY Bearer Token');
});

// Exportar para Phusion Passenger (Hosting)
export default app;
