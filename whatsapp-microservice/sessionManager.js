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
        this.messageStore = new Map();
        this.maxStoredMessages = 2500;

        if (!fs.existsSync(SESSIONS_BASE_DIR)) {
            fs.mkdirSync(SESSIONS_BASE_DIR, { recursive: true });
        }
    }

    storeMessage(messageId, messageContent) {
        if (!messageId || !messageContent) return;
        if (this.messageStore.size >= this.maxStoredMessages) {
            const firstKey = this.messageStore.keys().next().value;
            this.messageStore.delete(firstKey);
        }
        this.messageStore.set(messageId, messageContent);
    }

    getMessage(messageId) {
        return this.messageStore.get(messageId) || undefined;
    }

    getSessionDir(sessionId) {
        const cleanId = sessionId.replace(/[^a-zA-Z0-9_\-]/g, '_');
        const dir = path.join(SESSIONS_BASE_DIR, cleanId);
        if (!fs.existsSync(dir)) {
            fs.mkdirSync(dir, { recursive: true });
        }
        return dir;
    }

    getLidMappingsPath(sessionId) {
        return path.join(this.getSessionDir(sessionId), 'lid_mappings.json');
    }

    loadLidMappings(sessionId) {
        const filePath = this.getLidMappingsPath(sessionId);
        try {
            if (fs.existsSync(filePath)) {
                return JSON.parse(fs.readFileSync(filePath, 'utf8'));
            }
        } catch (e) {}
        return {};
    }

    saveLidMapping(sessionId, lid, phone) {
        if (!lid || !phone) return;
        const cleanLid = String(lid).split('@')[0].split(':')[0].replace(/\D/g, '');
        const cleanPhone = String(phone).split('@')[0].split(':')[0].replace(/\D/g, '');
        if (!cleanLid || !cleanPhone || cleanLid === cleanPhone) return;

        const session = this.sessions.get(sessionId);
        if (session) {
            if (!session.lidMap) session.lidMap = {};
            session.lidMap[cleanLid] = cleanPhone;
        }

        try {
            const current = this.loadLidMappings(sessionId);
            current[cleanLid] = cleanPhone;
            fs.writeFileSync(this.getLidMappingsPath(sessionId), JSON.stringify(current, null, 2), 'utf8');
            console.log(`[LID_MAP][${sessionId}] Vinculado LID ${cleanLid} -> Teléfono ${cleanPhone}`);
        } catch (e) {}
    }

    resolveSenderPhone(sessionData, msg) {
        const remoteJid = msg.key?.remoteJid || '';
        if (remoteJid.endsWith('@s.whatsapp.net')) {
            return remoteJid.split('@')[0].split(':')[0].replace(/\D/g, '');
        }

        const rawId = remoteJid.split('@')[0].split(':')[0].replace(/\D/g, '');

        // 1. Revisar si key trae senderPn, participantPn o remoteJidAlt con el número real
        const candidates = [
            msg.key?.senderPn,
            msg.key?.participantPn,
            msg.key?.remoteJidAlt,
            msg.key?.participant
        ];

        for (const cand of candidates) {
            if (!cand) continue;
            const clean = String(cand).split('@')[0].split(':')[0].replace(/\D/g, '');
            if (clean && clean !== rawId && clean.length >= 8) {
                this.saveLidMapping(sessionData.sessionId, rawId, clean);
                console.log(`[LID_MAP][${sessionData.sessionId}] Resuelto de msg.key: LID ${rawId} -> Teléfono ${clean}`);
                return clean;
            }
        }

        // 2. Revisar mapa de LIDs guardado en memoria
        if (sessionData.lidMap && sessionData.lidMap[rawId]) {
            return sessionData.lidMap[rawId];
        }

        // 3. Fallback a mapa en disco
        const diskMap = this.loadLidMappings(sessionData.sessionId);
        if (diskMap && diskMap[rawId]) {
            if (sessionData.lidMap) sessionData.lidMap[rawId] = diskMap[rawId];
            return diskMap[rawId];
        }

        return rawId;
    }

    getLidForPhone(sessionId, phone) {
        if (!phone) return null;
        const cleanPhone = String(phone).replace(/\D/g, '');
        const session = this.sessions.get(sessionId);
        if (session?.lidMap) {
            for (const [lid, ph] of Object.entries(session.lidMap)) {
                if (ph === cleanPhone) return lid;
            }
        }
        const diskMap = this.loadLidMappings(sessionId);
        for (const [lid, ph] of Object.entries(diskMap)) {
            if (ph === cleanPhone) {
                if (session && !session.lidMap) session.lidMap = {};
                if (session) session.lidMap[lid] = ph;
                return lid;
            }
        }
        return null;
    }

    async resolveDestinationJid(session, phone) {
        if (!phone) return null;
        if (phone.includes('@')) return phone;
        const cleanPhone = String(phone).replace(/\D/g, '');

        // 1. Si ya tenemos el LID registrado (WhatsApp Business / iOS)
        const mappedLid = this.getLidForPhone(session.sessionId, cleanPhone);
        if (mappedLid) {
            console.log(`[JID_RESOLVER][${session.sessionId}] Destino LID resuelto: ${mappedLid}@lid para teléfono ${cleanPhone}`);
            return `${mappedLid}@lid`;
        }

        // 2. Si no tenemos LID pero el socket está conectado, consultar onWhatsApp para obtener su LID oficial
        if (session.sock) {
            try {
                const results = await session.sock.onWhatsApp(cleanPhone);
                if (results && results.length > 0 && results[0].exists) {
                    if (results[0].lid) {
                        const lidNumber = results[0].lid.split('@')[0];
                        this.saveLidMapping(session.sessionId, lidNumber, cleanPhone);
                        console.log(`[JID_RESOLVER][${session.sessionId}] Obtenido nuevo LID ${lidNumber}@lid para ${cleanPhone}`);
                        return results[0].lid;
                    }
                    if (results[0].jid) {
                        return results[0].jid;
                    }
                }
            } catch (e) {}
        }

        return `${cleanPhone}@s.whatsapp.net`;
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
        const force = !!options.forceReconnect;

        if (!force && this.sessions.has(sessionId)) {
            const existing = this.sessions.get(sessionId);
            if (existing.status === 'connected' && existing.sock) {
                return existing;
            }
        }

        // Limpiar socket previo para evitar listeners duplicados
        if (this.sessions.has(sessionId)) {
            const prev = this.sessions.get(sessionId);
            if (prev?.sock) {
                try {
                    prev.sock.ev.removeAllListeners();
                    prev.sock.end();
                } catch (e) {}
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

        const prevData = this.sessions.get(sessionId) || {};
        const sessionData = {
            sessionId,
            sock: null,
            status: 'connecting',
            qr: prevData.qr || null,
            pairingCode: prevData.pairingCode || null,
            isPairingMode: options.isPairingMode !== undefined ? !!options.isPairingMode : !!prevData.isPairingMode,
            pairingPhone: options.pairingPhone || prevData.pairingPhone || null,
            phone: prevData.phone || null,
            lidMap: this.loadLidMappings(sessionId),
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
            defaultQueryTimeoutMs: 60_000,
            keepAliveIntervalMs: 25_000,
            markOnlineOnConnect: true,
            syncFullHistory: false,
            generateHighQualityLinkPreview: false,
            getMessage: async (key) => {
                if (key?.id) {
                    const cached = this.getMessage(key.id);
                    if (cached) return cached;
                }
                return undefined;
            },
        });

        sessionData.sock = sock;

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr && !sessionData.isPairingMode) {
                try {
                    sessionData.qr = await qrcode.toDataURL(qr, { scale: 8 });
                    sessionData.status = 'disconnected';
                    console.log(`[QR] Código QR activo y disponible para sesión [${sessionId}]`);
                    this.notifyStatus(sessionId, 'disconnected', sessionData.qr);
                } catch (err) {
                    console.error(`[QR] Error generando Base64 para [${sessionId}]:`, err.message);
                }
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const isLoggedOut = statusCode === DisconnectReason.loggedOut || statusCode === 401 || statusCode === 405;
                const isRestartRequired = statusCode === 515 || statusCode === DisconnectReason.restartRequired;

                console.log(`[SESSION ${sessionId}] Conexión cerrada. Código: ${statusCode} (RestartRequired: ${isRestartRequired}, LoggedOut: ${isLoggedOut})`);

                if (isLoggedOut) {
                    console.log(`[SESSION ${sessionId}] Sesión cerrada en el dispositivo. Limpiando credenciales...`);
                    sessionData.status = 'disconnected';
                    sessionData.qr = null;
                    this.notifyStatus(sessionId, 'disconnected');

                    setTimeout(() => {
                        fs.rmSync(sessionDir, { recursive: true, force: true });
                        this.startSession(sessionId, { forceReconnect: true });
                    }, 3000);
                    return;
                }

                // Si se escaneó el QR exitosamente (código 515) o es reconexión temporal, reconectar
                sessionData.status = 'connecting';
                this.notifyStatus(sessionId, 'connecting');

                const delay = isRestartRequired ? 1200 : ((statusCode === 440 || statusCode === 503) ? 8000 : 3000);
                console.log(`[SESSION ${sessionId}] Reiniciando conexión en ${delay / 1000}s...`);

                setTimeout(() => {
                    this.startSession(sessionId, { forceReconnect: true });
                }, delay);

            } else if (connection === 'open') {
                console.log(`[SESSION ${sessionId}] ¡CONEXIÓN ESTABLECIDA EXITOSAMENTE CON WHATSAPP!`);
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

        // Capturar sincronización de contactos para mapear LIDs a números telefónicos reales
        sock.ev.on('contacts.upsert', (contacts) => {
            for (const c of contacts) {
                if (c.id && c.lid) {
                    this.saveLidMapping(sessionId, c.lid, c.id);
                }
            }
        });

        sock.ev.on('contacts.update', (updates) => {
            for (const c of updates) {
                if (c.id && c.lid) {
                    this.saveLidMapping(sessionId, c.lid, c.id);
                }
            }
        });

        sock.ev.on('chats.phoneNumberShare', ({ lid, jid }) => {
            if (lid && jid) {
                this.saveLidMapping(sessionId, lid, jid);
            }
        });

        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            for (const m of messages) {
                if (m?.key?.id && m?.message) {
                    this.storeMessage(m.key.id, m.message);
                }
            }

            for (const msg of messages) {
                if (!msg?.message || msg.key?.fromMe) continue;

                const remoteJid = msg.key.remoteJid;
                // Ignorar mensajes de grupos para evitar spam y loops de IA
                if (remoteJid && remoteJid.endsWith('@g.us')) continue;

                const phone = this.resolveSenderPhone(sessionData, msg);
                const senderName = msg.pushName || null;

                // Desempaquetar contenido de mensajes especiales (efímeros, ver una vez, etc.)
                const actualMsg = msg.message.ephemeralMessage?.message || 
                                  msg.message.viewOnceMessage?.message || 
                                  msg.message.viewOnceMessageV2?.message || 
                                  msg.message.documentWithCaptionMessage?.message || 
                                  msg.message;

                // 1. Mensaje de imagen
                const isImage = actualMsg.imageMessage || actualMsg.extendedTextMessage?.contextInfo?.quotedMessage?.imageMessage;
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
                    continue;
                }

                // 2. Mensaje de texto
                const text = actualMsg.conversation || actualMsg.extendedTextMessage?.text;
                if (text) {
                    console.log(`[RECIBIDO][${sessionId}] De ${phone} (JID: ${remoteJid}): ${text}`);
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
            forceReconnect: true,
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

    async sendTextMessage(sessionId, phone, message, options = {}) {
        const session = this.sessions.get(sessionId);
        if (!session || !session.sock || session.status !== 'connected') {
            throw new Error(`Sesión [${sessionId}] no conectada o no inicializada`);
        }

        const jid = await this.resolveDestinationJid(session, phone);
        console.log(`[SEND_TEXT][${sessionId}] Despachando a JID: ${jid} (Destinatario original: ${phone})`);
        const isImmediate = options.immediate === true || options.skipTyping === true;
        const shouldVerify = options.verifyExists === true;

        if (shouldVerify && !jid.endsWith('@g.us') && !jid.endsWith('@lid')) {
            const result = await session.sock.onWhatsApp(jid);
            if (!result || result.length === 0 || !result[0].exists) {
                const notFoundErr = new Error('El número no está registrado en WhatsApp');
                notFoundErr.statusCode = 404;
                throw notFoundErr;
            }
        }

        if (isImmediate) {
            // Despacho instantáneo para asesores humanos (Live Chat manual)
            session.sock.sendPresenceUpdate('composing', jid).catch(() => {});
            const sentMsg = await session.sock.sendMessage(jid, { text: message });
            session.sock.sendPresenceUpdate('paused', jid).catch(() => {});
            if (sentMsg?.key?.id && sentMsg?.message) {
                this.storeMessage(sentMsg.key.id, sentMsg.message);
            }
            return sentMsg;
        }

        // Simulación de digitación ultra-ligera (500ms a 1.2s) para no demorar la entrega
        session.sock.sendPresenceUpdate('composing', jid).catch(() => {});
        const typingDuration = Math.min(Math.max(message.length * 15, 500), 1200);
        await new Promise((resolve) => setTimeout(resolve, typingDuration));
        session.sock.sendPresenceUpdate('paused', jid).catch(() => {});

        const sentMsg = await session.sock.sendMessage(jid, { text: message });
        if (sentMsg?.key?.id && sentMsg?.message) {
            this.storeMessage(sentMsg.key.id, sentMsg.message);
        }
        return sentMsg;
    }

    async sendDocument(sessionId, phone, message, fileName, fileContentBase64, mimeType) {
        const session = this.sessions.get(sessionId);
        if (!session || !session.sock || session.status !== 'connected') {
            throw new Error(`Sesión [${sessionId}] no conectada o no inicializada`);
        }

        const jid = await this.resolveDestinationJid(session, phone);
        console.log(`[SEND_DOC][${sessionId}] Despachando documento a JID: ${jid} (Destinatario original: ${phone})`);

        if (!jid.endsWith('@g.us') && !jid.endsWith('@lid')) {
            const result = await session.sock.onWhatsApp(jid);
            if (!result || result.length === 0 || !result[0].exists) {
                const notFoundErr = new Error('El número no está registrado en WhatsApp');
                notFoundErr.statusCode = 404;
                throw notFoundErr;
            }
        }

        session.sock.sendPresenceUpdate('composing', jid).catch(() => {});
        const attachDuration = Math.floor(Math.random() * 400) + 400;
        await new Promise((resolve) => setTimeout(resolve, attachDuration));
        session.sock.sendPresenceUpdate('paused', jid).catch(() => {});

        const buffer = Buffer.from(fileContentBase64, 'base64');
        const sentDoc = await session.sock.sendMessage(jid, {
            document: buffer,
            mimetype: mimeType || 'application/octet-stream',
            fileName: fileName,
            caption: message || '',
        });
        if (sentDoc?.key?.id && sentDoc?.message) {
            this.storeMessage(sentDoc.key.id, sentDoc.message);
        }

        return sentDoc;
    }

    async sendPresence(sessionId, phone, presence = 'composing') {
        const session = this.sessions.get(sessionId);
        if (!session || !session.sock || session.status !== 'connected') {
            return false;
        }

        const jid = await this.resolveDestinationJid(session, phone);
        if (!jid) return false;

        const validPresence = ['composing', 'paused', 'recording', 'available', 'unavailable'].includes(presence)
            ? presence
            : 'composing';

        console.log(`[PRESENCE][${sessionId}] Actualizando presencia '${validPresence}' para JID: ${jid}`);
        try {
            await session.sock.sendPresenceUpdate(validPresence, jid);
            return true;
        } catch (err) {
            console.error(`[PRESENCE][${sessionId}] Error enviando presencia a ${jid}:`, err.message);
            return false;
        }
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
