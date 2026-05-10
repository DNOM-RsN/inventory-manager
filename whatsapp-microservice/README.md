# Microservicio WhatsApp (Canal A)

Este es el microservicio puente basado en Node.js y la librería **Baileys** para la integración de WhatsApp Web con el CRM (Laravel).

## Responsabilidades
1. Mantener viva la conexión de WebSockets con WhatsApp (vía escaneo de QR).
2. Recibir Webhooks de Laravel para **enviar** notificaciones proactivas masivas (Promesas de Pago, Postventa, Recordatorios).
3. Escuchar los mensajes y comprobantes de pago entrantes en el teléfono conectado y reenviarlos (Push) hacia Laravel.
4. Informar a Laravel su estado de conexión en tiempo real (`connected`, `disconnected`, `connecting`) para reflejarlo en el Dashboard.

## Seguridad (Doble Vía)
Este servicio utiliza un esquema de seguridad cerrado a través de Bearer Tokens (JWT Simétrico de clave compartida).

* **De Laravel hacia Node:** Laravel debe enviar el `BOT_API_TOKEN` como `Bearer` en el header `Authorization` en cada orden de envío de mensaje.
* **De Node hacia Laravel:** Node.js enviará la variable `API_KEY` como `Bearer Token` para atravesar el middleware de seguridad `BotApiToken` de Laravel.

**Ambas claves (`BOT_API_TOKEN` en Laravel y `API_KEY` en Node.js) DEBEN ser idénticas.**

## Instalación

1. Asegúrate de tener **Node.js v18+** instalado en el servidor.
2. Clona/copia esta carpeta en el servidor.
3. Instala las dependencias:
   ```bash
   npm install
   ```

## Configuración

Copia el archivo de entorno y llénalo:

```bash
cp .env.example .env
```

Abre el archivo `.env`:
* `API_KEY`: Pega aquí el token aleatorio de 64 caracteres.
* `LARAVEL_URL`: Escribe la URL completa de tu backend Laravel (ej. `https://mi-crm.com`).

## Ejecución

### Para Desarrollo / Pruebas:
```bash
npm run dev
```

1. La consola mostrará un **código QR**.
2. Abre WhatsApp en el celular que funcionará como Bot.
3. Ve a "Dispositivos Vinculados" y escanea el código.
4. En el dashboard de Laravel (Módulo WhatsApp), el indicador debería cambiar a verde (**Conectado**).

### Para Producción (Recomendado usar PM2):
```bash
npm install -g pm2
pm2 start index.js --name "whatsapp-bot"
pm2 save
pm2 startup
```

## Solución de Problemas

* **Sesión Cerrada (Logged Out):** Si cerraste sesión desde el celular, debes detener el servicio, borrar la carpeta `auth_info_baileys` que se genera automáticamente, y volver a iniciar para escanear un nuevo QR.
* **Laravel responde con Error 401 o 403:** Revisa que el `API_KEY` del `.env` de esta carpeta sea **idéntico** al `BOT_API_TOKEN` del `.env` de Laravel.
* **Laravel no se da cuenta que el QR conectó:** Revisa que `LARAVEL_URL` esté correctamente escrita sin `/` al final y que el servidor Node tenga salida de red hacia ese dominio/puerto.
