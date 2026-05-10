import path from 'path';
import { fileURLToPath } from 'url';
import dotenv from 'dotenv';
import express from 'express';
import cors from 'cors';
import pkg from '@whiskeysockets/baileys';
import pino from 'pino';
import axios from 'axios';
import qrcode from 'qrcode-terminal';

const { default: makeWASocket, DisconnectReason, useMultiFileAuthState, downloadMediaMessage } = pkg;

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

dotenv.config({ path: path.resolve(__dirname, '../.env') });

const app = express();
app.use(cors());
app.use(express.json({ limit: '10mb' }));

// Tomamos las variables directamente del .env de Laravel
const PORT = process.env.BOT_PORT || 3000;
const API_KEY = process.env.BOT_API_TOKEN;
const LARAVEL_URL = process.env.APP_URL;

if (!API_KEY || !LARAVEL_URL) {
    console.error('❌ ERROR FATAL: No se encontró BOT_API_TOKEN o APP_URL en el archivo .env de Laravel.');
    process.exit(1);
}

let sock;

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
    timeout: 5000
});

async function notifyLaravelStatus(status) {
    try {
        await laravelClient.post('/status', { status });
        console.log(`[LARAVEL] Estado de conexión reportado: ${status}`);
    } catch (error) {
        console.error('[LARAVEL] Error reportando estado:', error.message);
    }
}

// ─── INICIALIZACIÓN DE WHATSAPP BAILEYS ────────────────────────────────
async function connectToWhatsApp() {
    const { state, saveCreds } = await useMultiFileAuthState(path.join(__dirname, 'auth_info_baileys'));

    sock = makeWASocket({

        auth: state,
        printQRInTerminal: true,
        logger: pino({ level: 'silent' }), // Evita spam en consola
        browser: ['CRM System', 'Chrome', '1.0.0']
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            console.log('--- ESCANEA EL CÓDIGO QR CON TU WHATSAPP ---');
            qrcode.generate(qr, { small: true });
        }

        if (connection === 'close') {
            const shouldReconnect = lastDisconnect.error?.output?.statusCode !== DisconnectReason.loggedOut;
            console.log('Conexión cerrada. Razón:', lastDisconnect.error?.output?.statusCode);
            
            if (shouldReconnect) {
                console.log('Reconectando...');
                notifyLaravelStatus('connecting');
                connectToWhatsApp();
            } else {
                console.log('Sesión cerrada (Logged Out). Debes borrar la carpeta auth_info_baileys y escanear de nuevo.');
                notifyLaravelStatus('disconnected');
            }
        } else if (connection === 'open') {
            console.log('✅ Conexión establecida con WhatsApp');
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
                    { },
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

// ─── API REST (Para que Laravel ordene envíos) ──────────────────────────

// Endpoint protegido para enviar mensajes de texto
app.post('/api/bot/send', authMiddleware, async (req, res) => {
    const { phone, message } = req.body;

    if (!phone || !message) {
        return res.status(400).json({ error: 'Falta número de teléfono o mensaje' });
    }

    if (!sock) {
        return res.status(503).json({ error: 'Servicio de WhatsApp no inicializado' });
    }

    // Formato de Baileys requiere el @s.whatsapp.net
    const jid = `${phone}@s.whatsapp.net`;

    try {
        // Verificar si el número existe en WhatsApp (opcional pero recomendado)
        const [result] = await sock.onWhatsApp(jid);
        if (!result || !result.exists) {
            return res.status(404).json({ error: 'El número no está registrado en WhatsApp' });
        }

        await sock.sendMessage(jid, { text: message });
        console.log(`[ENVIADO] Mensaje enviado a ${phone}`);
        
        res.json({ success: true, message: 'Mensaje enviado correctamente' });
    } catch (error) {
        console.error(`[ERROR] Fallo al enviar mensaje a ${phone}:`, error);
        res.status(500).json({ error: 'Fallo al intentar enviar el mensaje' });
    }
});

// ─── INICIAR SERVIDOR Y BOT ────────────────────────────────────────────
app.listen(PORT, () => {
    console.log(`🚀 Microservicio Node.js levantado en el puerto ${PORT}`);
    console.log('🔐 Seguridad activada con API_KEY Bearer Token');
    console.log('Iniciando conexión con WhatsApp Web...');
    
    // Iniciar Baileys
    connectToWhatsApp();
});
