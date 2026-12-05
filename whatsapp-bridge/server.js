import 'dotenv/config';
import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import * as baileys from '@whiskeysockets/baileys';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const makeWASocket = baileys.makeWASocket ?? baileys.default;
const { useMultiFileAuthState, DisconnectReason } = baileys;

const PORT = Number(process.env.PORT || 3001);
const BRIDGE_TOKEN = process.env.BRIDGE_TOKEN || '';
const WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || 'http://127.0.0.1:8000/api/webhooks/whatsapp';
const WEBHOOK_TOKEN = process.env.WEBHOOK_TOKEN || '';
const AUTH_DIR = path.join(__dirname, 'auth');

let sock = null;
let connected = false;
let lastQr = null;
let connectedSince = null;
let starting = false;
let restartTimer = null;

function requireToken(req, res, next) {
    if (BRIDGE_TOKEN && req.headers.authorization !== `Bearer ${BRIDGE_TOKEN}`) {
        return res.status(401).json({ error: 'Token del puente inválido.' });
    }

    next();
}

function normalizePhone(value) {
    return String(value ?? '').replace(/\D/g, '');
}

function resolvePhoneJid(key) {
    const jid = key?.remoteJidAlt?.endsWith('@s.whatsapp.net')
        ? key.remoteJidAlt
        : (key?.remoteJid ?? '');

    if (!jid.endsWith('@s.whatsapp.net')) {
        return null;
    }

    return normalizePhone(jid.split('@')[0].split(':')[0]);
}

function unwrapMessage(message) {
    return (
        message?.ephemeralMessage?.message ??
        message?.viewOnceMessage?.message ??
        message?.viewOnceMessageV2?.message ??
        message?.documentWithCaptionMessage?.message ??
        message ??
        {}
    );
}

function extractText(message) {
    const content = unwrapMessage(message);

    return (
        content.conversation ||
        content.extendedTextMessage?.text ||
        content.imageMessage?.caption ||
        content.videoMessage?.caption ||
        content.documentMessage?.caption ||
        ''
    );
}

async function forwardToLaravel(payload) {
    try {
        const response = await fetch(WEBHOOK_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Webhook-Token': WEBHOOK_TOKEN,
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            console.warn('El webhook de Laravel respondió', response.status);
        }
    } catch (error) {
        console.warn('No se pudo enviar la respuesta a Laravel:', error.message);
    }
}

async function clearAuthDir() {
    await fs.rm(AUTH_DIR, { recursive: true, force: true });
    await fs.mkdir(AUTH_DIR, { recursive: true });
}

function resetState() {
    connected = false;
    lastQr = null;
    connectedSince = null;
}

async function stopSocket() {
    const current = sock;
    sock = null;

    if (!current) {
        return;
    }

    try {
        current.ev.removeAllListeners?.();
    } catch {
        // ignore
    }

    try {
        current.end?.(new Error('restart'));
    } catch {
        // ignore
    }

    try {
        current.ws?.close?.();
    } catch {
        // ignore
    }
}

async function start() {
    if (starting) {
        return;
    }

    starting = true;

    try {
        await fs.mkdir(AUTH_DIR, { recursive: true });
        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);

        sock = makeWASocket({
            auth: state,
            logger: pino({ level: 'warn' }),
            browser: ['Evangelio del Día', 'Chrome', '1.0.0'],
            markOnlineOnConnect: false,
            syncFullHistory: false,
        });

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                lastQr = await QRCode.toDataURL(qr, { margin: 1, width: 360 });
                console.log(`QR generado. Abrilo en el panel o en http://localhost:${PORT}/qr`);
            }

            if (connection === 'open') {
                connected = true;
                connectedSince = new Date().toISOString();
                lastQr = null;
                console.log('WhatsApp conectado como', sock.user?.id ?? 'desconocido');
            }

            if (connection === 'close') {
                connected = false;
                starting = false;

                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const loggedOut = statusCode === DisconnectReason.loggedOut;
                console.warn('Conexión cerrada', statusCode, loggedOut ? 'sesión cerrada' : 'reintentando');

                if (!loggedOut) {
                    clearTimeout(restartTimer);
                    restartTimer = setTimeout(start, 3000);
                } else {
                    resetState();
                }
            }
        });

        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (type !== 'notify') {
                return;
            }

            for (const message of messages) {
                if (!message.message || message.key.fromMe) {
                    continue;
                }

                const phone = resolvePhoneJid(message.key);

                if (!phone) {
                    continue;
                }

                const isAudio = Boolean(unwrapMessage(message.message).audioMessage);
                const text = extractText(message.message);

                if (!text.trim() && !isAudio) {
                    continue;
                }

                await forwardToLaravel({
                    phone,
                    name: message.pushName ?? '',
                    text: isAudio ? '🎤 Mensaje de voz' : text,
                    message_id: message.key.id,
                    timestamp: Number(message.messageTimestamp) || Math.floor(Date.now() / 1000),
                    type: isAudio ? 'audio' : 'text',
                });
            }
        });

        sock.ev.on('messages.reaction', async (reactions) => {
            for (const { key, reaction } of reactions) {
                const emoji = reaction?.text ?? '';

                if (!emoji || reaction?.key?.fromMe) {
                    continue;
                }

                const phone = resolvePhoneJid(reaction?.key ?? key);

                if (!phone) {
                    continue;
                }

                await forwardToLaravel({
                    phone,
                    name: reaction?.senderName ?? '',
                    text: `Reaccionó con ${emoji}`,
                    message_id: reaction?.key?.id ?? null,
                    target_message_id: key?.id ?? null,
                    timestamp: Math.floor(Number(reaction?.senderTimestampMs ?? Date.now()) / 1000),
                    type: 'reaction',
                });
            }
        });

        starting = false;
    } catch (error) {
        starting = false;
        console.error('No se pudo iniciar Baileys:', error);
        clearTimeout(restartTimer);
        restartTimer = setTimeout(start, 5000);
    }
}

async function restartConnection() {
    clearTimeout(restartTimer);
    starting = false;
    await stopSocket();
    resetState();
    await clearAuthDir();
    console.log('Sesión de WhatsApp reiniciada. Generando un QR nuevo...');
    start();
}

const app = express();
app.use(express.json({ limit: '1mb' }));

app.get('/', (req, res) => {
    res.type('text/plain').send('Puente de WhatsApp activo. Endpoints: /status, /qr, /send, /restart');
});

app.get('/status', requireToken, (req, res) => {
    res.json({
        connected,
        phone: sock?.user?.id?.split(':')[0] ?? null,
        connected_since: connectedSince,
    });
});

app.get('/qr', requireToken, (req, res) => {
    res.json({
        connected,
        qr: lastQr,
        detail: connected
            ? 'WhatsApp ya está vinculado.'
            : lastQr
              ? 'Escaneá el código desde WhatsApp > Dispositivos vinculados.'
              : 'Generando el código QR, esperá unos segundos.',
    });
});

app.post('/send', requireToken, async (req, res) => {
    const to = normalizePhone(req.body?.to);
    const text = String(req.body?.text ?? '');

    if (!to || !text) {
        return res.status(422).json({ error: 'Faltan los campos to o text.' });
    }

    if (!connected || !sock) {
        return res.status(503).json({ error: 'WhatsApp no está conectado. Escaneá el QR primero.' });
    }

    try {
        const sent = await sock.sendMessage(`${to}@s.whatsapp.net`, { text });

        res.json({
            ok: true,
            message_id: sent?.key?.id ?? null,
        });
    } catch (error) {
        console.error('Error enviando mensaje:', error);
        res.status(500).json({ error: error.message });
    }
});

app.post('/restart', requireToken, async (req, res) => {
    try {
        await restartConnection();
        res.json({
            ok: true,
            detail: 'Conexión reiniciada. En unos segundos va a aparecer un QR nuevo.',
        });
    } catch (error) {
        console.error('Error reiniciando la conexión:', error);
        res.status(500).json({ error: error.message });
    }
});

app.listen(PORT, () => {
    console.log(`Puente de WhatsApp escuchando en http://localhost:${PORT}`);
    start();
});
