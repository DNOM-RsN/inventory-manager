import path from 'path';
import { fileURLToPath } from 'url';
import dotenv from 'dotenv';
import express from 'express';
import cors from 'cors';
import https from 'https';
import axios from 'axios';
import { SessionManager } from './sessionManager.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

dotenv.config({ path: path.resolve(__dirname, '../.env') });

const app = express();
app.use(cors());
app.use(express.json({ limit: '20mb' }));

const PORT = process.env.BOT_PORT || 3000;
const API_KEY = (process.env.BOT_API_TOKEN || '').trim();
const LARAVEL_URL = (process.env.APP_URL || '').trim();

if (!API_KEY || !LARAVEL_URL) {
    console.error('ERROR FATAL: No se encontró BOT_API_TOKEN o APP_URL en el archivo .env de Laravel.');
    process.exit(1);
}

const maskedToken = API_KEY.length > 8 
    ? `${API_KEY.substring(0, 4)}...${API_KEY.substring(API_KEY.length - 4)}` 
    : '***';
console.log(`[CRMCC] Microservicio Multi-Sesión iniciado. PORT: ${PORT}, Token: [${maskedToken}]`);

// Middleware de autenticación Bearer Token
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

// Cliente HTTP hacia Laravel
const laravelClient = axios.create({
    baseURL: `${LARAVEL_URL}/api/bot/webhook`,
    headers: {
        'Authorization': `Bearer ${API_KEY}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    },
    timeout: 8000,
    httpsAgent: new https.Agent({ rejectUnauthorized: false })
});

// Inicializador de sesiones múltiples
const sessionManager = new SessionManager(laravelClient);
sessionManager.initAllSavedSessions();

// ─── ENDPOINTS MULTI-SESIÓN (/api/sessions) ──────────────────────────────────

// Listar todas las sesiones
app.get('/api/sessions', authMiddleware, (req, res) => {
    res.json({
        success: true,
        sessions: sessionManager.getAllSessions()
    });
});

// Consultar estado o QR de una sesión específica
app.get('/api/sessions/:id/status', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    let session = sessionManager.getSession(sessionId);

    if (!session) {
        // Inicializar bajo demanda si aún no está en memoria
        session = await sessionManager.startSession(sessionId);
    }

    res.json({
        success: true,
        sessionId,
        status: session.status,
        qr: session.qr || null,
        pairingCode: session.pairingCode || null,
        phone: session.phone || null
    });
});

// Iniciar sesión y generar QR
app.post('/api/sessions/:id/start', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    try {
        const session = await sessionManager.startSession(sessionId);
        res.json({
            success: true,
            sessionId,
            status: session.status,
            qr: session.qr || null
        });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

// Solicitar código de vinculación telefónica
app.post('/api/sessions/:id/pairing-code', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    const { phone } = req.body;

    if (!phone) {
        return res.status(400).json({ error: 'Falta el número de teléfono' });
    }

    try {
        const code = await sessionManager.requestPairingCode(sessionId, phone);
        res.json({ success: true, sessionId, code });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

// Cerrar sesión
app.post('/api/sessions/:id/logout', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    try {
        await sessionManager.logoutSession(sessionId);
        res.json({ success: true, message: `Sesión [${sessionId}] cerrada correctamente` });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

// Enviar mensaje de texto desde una sesión específica
app.post('/api/sessions/:id/send', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    const { phone, message, immediate, skipTyping, verifyExists } = req.body;

    if (!phone || !message) {
        return res.status(400).json({ error: 'Faltan parámetros obligatorios (phone, message)' });
    }

    try {
        await sessionManager.sendTextMessage(sessionId, phone, message, {
            immediate: immediate === true || immediate === 'true' || immediate === 1,
            skipTyping: skipTyping === true || skipTyping === 'true' || skipTyping === 1,
            verifyExists: verifyExists !== false && verifyExists !== 'false' && verifyExists !== 0,
        });
        res.json({ success: true, message: 'Mensaje enviado correctamente' });
    } catch (err) {
        const statusCode = err.statusCode || 500;
        res.status(statusCode).json({ error: err.message });
    }
});

// Enviar documento desde una sesión específica
app.post('/api/sessions/:id/send-document', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    const { phone, message, fileName, fileContentBase64, mimeType } = req.body;

    if (!phone || !fileContentBase64 || !fileName) {
        return res.status(400).json({ error: 'Faltan parámetros obligatorios (phone, fileName, fileContentBase64)' });
    }

    try {
        await sessionManager.sendDocument(sessionId, phone, message, fileName, fileContentBase64, mimeType);
        res.json({ success: true, message: 'Documento enviado correctamente' });
    } catch (err) {
        const statusCode = err.statusCode || 500;
        res.status(statusCode).json({ error: err.message });
    }
});

// Actualizar presencia (composing / paused) hacia un destinatario
app.post('/api/sessions/:id/presence', authMiddleware, async (req, res) => {
    const sessionId = req.params.id;
    const { phone, presence } = req.body;

    if (!phone) {
        return res.status(400).json({ error: 'Falta el parámetro obligatorio: phone' });
    }

    try {
        const success = await sessionManager.sendPresence(sessionId, phone, presence || 'composing');
        res.json({ success, presence: presence || 'composing' });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

// ─── ENDPOINTS LEGACY DE COMPATIBILIDAD (/api/bot/...) ───────────────────────
const DEFAULT_SESSION = 'default';

app.get('/api/bot/status', async (req, res) => {
    let session = sessionManager.getSession(DEFAULT_SESSION);
    if (!session) {
        session = await sessionManager.startSession(DEFAULT_SESSION);
    }
    res.json({
        status: session.status,
        qr: session.qr || null
    });
});

app.post('/api/bot/send', authMiddleware, async (req, res) => {
    const { phone, message, session_id, immediate, skipTyping, verifyExists } = req.body;
    const targetSession = session_id || DEFAULT_SESSION;

    try {
        await sessionManager.sendTextMessage(targetSession, phone, message, {
            immediate: immediate === true || immediate === 'true' || immediate === 1,
            skipTyping: skipTyping === true || skipTyping === 'true' || skipTyping === 1,
            verifyExists: verifyExists !== false && verifyExists !== 'false' && verifyExists !== 0,
        });
        res.json({ success: true, message: 'Mensaje enviado correctamente' });
    } catch (err) {
        res.status(err.statusCode || 500).json({ error: err.message });
    }
});

app.post('/api/bot/send-document', authMiddleware, async (req, res) => {
    const { phone, message, fileName, fileContentBase64, mimeType, session_id } = req.body;
    const targetSession = session_id || DEFAULT_SESSION;

    try {
        await sessionManager.sendDocument(targetSession, phone, message, fileName, fileContentBase64, mimeType);
        res.json({ success: true, message: 'Documento enviado correctamente' });
    } catch (err) {
        res.status(err.statusCode || 500).json({ error: err.message });
    }
});

app.post('/api/bot/logout', authMiddleware, async (req, res) => {
    try {
        await sessionManager.logoutSession(DEFAULT_SESSION);
        res.json({ success: true, message: 'Sesión default cerrada correctamente.' });
    } catch (err) {
        res.status(500).json({ error: err.message });
    }
});

app.post('/api/bot/pairing-code', authMiddleware, async (req, res) => {
    const { phone, session_id } = req.body;
    const targetSession = session_id || DEFAULT_SESSION;
    try {
        const code = await sessionManager.requestPairingCode(targetSession, phone);
        res.json({ success: true, code });
    } catch (err) {
        res.status(500).json({ error: err.message });
    }
});

const FINAL_PORT = process.env.PORT || PORT || 3000;
app.listen(FINAL_PORT, '0.0.0.0', () => {
    console.log(` [CRMCC] Microservicio Node.js multi-sesión escuchando en el puerto ${FINAL_PORT} (0.0.0.0)`);
});

export default app;
