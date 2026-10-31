import path from 'path';
import fs from 'fs';
import { fileURLToPath } from 'url';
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
import qrcode from 'qrcode';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const SESSIONS_BASE_DIR = path.join(__dirname, 'auth_sessions');

export class SessionManager {
    constructor(laravelClient) {
        this.laravelClient = laravelClient;
        this.sessions = new Map();

        if (!fs.existsSync(SESSIONS_BASE_DIR)) {
            fs.mkdirSync(SESSIONS_BASE_DIR, { recursive: true });
        }
    }

    getSessionDir(sessionId) {
        const cleanId = sessionId.replace(/[^a-zA-Z0-9_\-]/g, '_');
        const dir = path.join(SESSIONS_BASE_DIR, cleanId);
        if (!fs.existsSync(dir)) {
            fs.mkdirSync(dir, { recursive: true });
        }
        return dir;
    }

    getSession(sessionId) {
        return this.sessions.get(sessionId) || null;
    }

    getAllSessions() {
        const list = [];
        for (const [id, session] of this.sessions.entries()) {
            list.push({
                sessionId: id,
                status: session.status,
                phone: session.phone || null,
                hasQr: !!session.qr,
                pairingCode: session.pairingCode || null,
            });
        }
        return list;
    }

    async initAllSavedSessions() {
        try {
            if (!fs.existsSync(SESSIONS_BASE_DIR)) return;
            const entries = fs.readdirSync(SESSIONS_BASE_DIR, { withFileTypes: true });
            for (const entry of entries) {
                if (entry.isDirectory()) {
                    const credsFile = path.join(SESSIONS_BASE_DIR, entry.name, 'creds.json');
                    if (fs.existsSync(credsFile)) {
                        console.log(`[SESSION] Restaurando sesión existente: ${entry.name}`);
                        await this.startSession(entry.name);
                    }
                }
            }
        } catch (err) {
            console.error('[SESSION] Error restaurando sesiones existentes:', err.message);
        }
    }

    async startSession(sessionId, options = {}) {
        if (this.sessions.has(sessionId)) {
            const existing = this.sessions.get(sessionId);
            if (existing.status === 'connected' || existing.status === 'connecting') {
                return existing;
            }
        }

        const sessionDir = this.getSessionDir(sessionId);
        const { state, saveCreds } = await useMultiFileAuthState(sessionDir);

        let version = [2, 3000, 1037641644];
        try {
            const { fetchLatestBaileysVersion } = await import('@whiskeysockets/baileys');
            const { version: latestVersion } = await fetchLatestBaileysVersion();
            version = latestVersion;
        } catch {
            // fallback
        }

        const sessionData = {
            sessionId,
            sock: null,
            status: 'connecting',
            qr: null,
            pairingCode: null,
            isPairingMode: !!options.isPairingMode,
            pairingPhone: options.pairingPhone || null,
            phone: null,
        };

        this.sessions.set(sessionId, sessionData);

        const sock = makeWASocket({
            version,
            auth: {
                creds: state.creds,
                keys: makeCacheableSignalKeyStore(state.keys, pino({ level: 'silent' })),
            },
            browser: Browsers.appropriate('Chrome'),
            printQRInTerminal: false,
            logger: pino({ level: 'silent' }),
            connectTimeoutMs: 60_000,
            defaultQueryTimeoutMs: 0,
        });

        sessionData.sock = sock;

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr && !sessionData.isPairingMode) {
                try {
                    sessionData.qr = await qrcode.toDataURL(qr, { scale: 8 });
                    sessionData.status = 'disconnected';
                    console.log(`[QR] Nuevo QR generado para sesión [${sessionId}]`);
                    this.notifyStatus(sessionId, 'disconnected', sessionData.qr);
                } catch (err) {
                    console.error(`[QR] Error generando Base64 para [${sessionId}]:`, err.message);
                }
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const shouldReconnect = statusCode !== DisconnectReason.loggedOut && statusCode !== 405 && statusCode !== 401;
                console.log(`[SESSION ${sessionId}] Conexión cerrada. Razón: ${statusCode}`);

                if (shouldReconnect) {
                    sessionData.status = 'connecting';
                    this.notifyStatus(sessionId, 'connecting');
                    const delay = (statusCode === 440 || statusCode === 503) ? 10000 : 5000;
                    setTimeout(() => {
                        this.startSession(sessionId);
                    }, delay);
                } else {
                    console.log(`[SESSION ${sessionId}] Sesión cerrada o inválida (401/405).`);
                    sessionData.status = 'disconnected';
                    sessionData.qr = null;
                    this.notifyStatus(sessionId, 'disconnected');

                    setTimeout(() => {
                        fs.rmSync(sessionDir, { recursive: true, force: true });
                        this.startSession(sessionId);
                    }, 5000);
                }
            } else if (connection === 'open') {
                console.log(`✅ [SESSION ${sessionId}] Conexión establecida`);
                sessionData.status = 'connected';
                sessionData.qr = null;
                sessionData.isPairingMode = false;

                const userJid = sock.user?.id;
                if (userJid) {
                    sessionData.phone = userJid.split(':')[0] || userJid.split('@')[0];
                }

                this.notifyStatus(sessionId, 'connected', null, sessionData.phone);
            }
        });

        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (type !== 'notify') return;

            const msg = messages[0];
            if (!msg.message || msg.key.fromMe) return;

            const remoteJid = msg.key.remoteJid;
            // Ignorar mensajes de grupos para evitar spam y loops de IA
            if (remoteJid.endsWith('@g.us')) return;

            const phone = remoteJid.split('@')[0];
            const senderName = msg.pushName || null;

            // 1. Mensaje de imagen
            const isImage = msg.message.imageMessage || msg.message.extendedTextMessage?.contextInfo?.quotedMessage?.imageMessage;
            if (isImage) {
                try {
                    const buffer = await downloadMediaMessage(
                        msg,
                        'buffer',
                        {},
                        { logger: pino({ level: 'silent' }), reuploadRequest: sock.updateMediaMessage }
                    );

                    await this.laravelClient.post('/media', {
                        session_id: sessionId,
                        phone,
                        contact_name: senderName,
                        media_b64: buffer.toString('base64'),
                        media_type: 'image/jpeg',
                        channel: 'qr_baileys',
                    });
                } catch (err) {
                    console.error(`[MEDIA] Error descargando imagen en sesión [${sessionId}]:`, err.message);
                }
                return;
            }

            // 2. Mensaje de texto
            const text = msg.message.conversation || msg.message.extendedTextMessage?.text;
            if (text) {
                console.log(`[RECIBIDO][${sessionId}] De ${phone}: ${text}`);
                try {
                    await this.laravelClient.post('/message', {
                        session_id: sessionId,
                        phone,
                        contact_name: senderName,
                        message: text,
                        channel: 'qr_baileys',
                    });
                } catch (err) {
                    console.error(`[WEBHOOK] Error enviando mensaje a Laravel desde [${sessionId}]:`, err.message);
                }
            }
        });

        return sessionData;
    }

    async requestPairingCode(sessionId, phone) {
        console.log(`[PAIRING] Solicitando código para sesión [${sessionId}] y teléfono [${phone}]`);
        const sessionDir = this.getSessionDir(sessionId);

        // Limpiar socket existente si había
        if (this.sessions.has(sessionId)) {
            const current = this.sessions.get(sessionId);
            if (current.sock) {
                try {
                    current.sock.ev.removeAllListeners();
                    current.sock.end();
                } catch (e) {}
            }
        }
        if (fs.existsSync(sessionDir)) {
            fs.rmSync(sessionDir, { recursive: true, force: true });
        }

        const cleanPhone = phone.replace(/\D/g, '');
        const sessionData = await this.startSession(sessionId, {
            isPairingMode: true,
            pairingPhone: cleanPhone,
        });

        return new Promise((resolve, reject) => {
            setTimeout(async () => {
                try {
                    if (!sessionData.sock) {
                        throw new Error('Socket no disponible para pairing');
                    }
                    const code = await sessionData.sock.requestPairingCode(cleanPhone);
                    sessionData.pairingCode = code;
                    console.log(`[PAIRING] Código generado para [${sessionId}]: ${code}`);
                    resolve(code);
                } catch (err) {
                    console.error(`[PAIRING] Error generando código en [${sessionId}]:`, err.message);
                    reject(err);
                }
            }, 5000);
        });
    }

    async logoutSession(sessionId) {
        console.log(`[LOGOUT] Cerrando sesión [${sessionId}]...`);
        const session = this.sessions.get(sessionId);
        if (session && session.sock) {
            try {
                await session.sock.logout();
            } catch (e) {}
            try {
                session.sock.end();
            } catch (e) {}
        }

        const sessionDir = this.getSessionDir(sessionId);
        if (fs.existsSync(sessionDir)) {
            fs.rmSync(sessionDir, { recursive: true, force: true });
        }

        this.sessions.delete(sessionId);
        this.notifyStatus(sessionId, 'disconnected');
        return true;
    }

    async sendTextMessage(sessionId, phone, message) {
        const session = this.sessions.get(sessionId);
        if (!session || !session.sock || session.status !== 'connected') {
            throw new Error(`Sesión [${sessionId}] no conectada o no inicializada`);
        }

        const jid = phone.includes('@') ? phone : `${phone}@s.whatsapp.net`;

        // 1. Validar existencia del número en WhatsApp (Anti-Ban: no enviar a números inexistentes)
        if (!jid.endsWith('@g.us')) {
            const result = await session.sock.onWhatsApp(jid);
            if (!result || result.length === 0 || !result[0].exists) {
                const notFoundErr = new Error('El número no está registrado en WhatsApp');
                notFoundErr.statusCode = 404;
                throw notFoundErr;
            }
        }

        // 2. Simulación humana de digitación (Anti-Ban)
        await session.sock.sendPresenceUpdate('composing', jid);
        const typingDuration = Math.min(Math.max(message.length * 40, 2000), 4500);
        await new Promise((resolve) => setTimeout(resolve, typingDuration));
        await session.sock.sendPresenceUpdate('paused', jid);

        // 3. Envío del mensaje
        const sentMsg = await session.sock.sendMessage(jid, { text: message });
        return sentMsg;
    }

    async sendDocument(sessionId, phone, message, fileName, fileContentBase64, mimeType) {
        const session = this.sessions.get(sessionId);
        if (!session || !session.sock || session.status !== 'connected') {
            throw new Error(`Sesión [${sessionId}] no conectada o no inicializada`);
        }

        const jid = phone.includes('@') ? phone : `${phone}@s.whatsapp.net`;

        if (!jid.endsWith('@g.us')) {
            const result = await session.sock.onWhatsApp(jid);
            if (!result || result.length === 0 || !result[0].exists) {
                const notFoundErr = new Error('El número no está registrado en WhatsApp');
                notFoundErr.statusCode = 404;
                throw notFoundErr;
            }
        }

        // Simular preparación del adjunto
        await session.sock.sendPresenceUpdate('composing', jid);
        const attachDuration = Math.floor(Math.random() * 2000) + 2500;
        await new Promise((resolve) => setTimeout(resolve, attachDuration));
        await session.sock.sendPresenceUpdate('paused', jid);

        const buffer = Buffer.from(fileContentBase64, 'base64');
        const sentDoc = await session.sock.sendMessage(jid, {
            document: buffer,
            mimetype: mimeType || 'application/octet-stream',
            fileName: fileName,
            caption: message || '',
        });

        return sentDoc;
    }

    async notifyStatus(sessionId, status, qr = null, phone = null) {
        try {
            await this.laravelClient.post('/status', {
                session_id: sessionId,
                status,
                qr,
                phone,
            });
        } catch (err) {
            // Silencioso para evitar saturación de logs si Laravel aún no responde
        }
    }
}

