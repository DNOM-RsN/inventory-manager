# Microservicio WhatsApp (Canal A)

Este es el microservicio puente basado en Node.js y la librería **Baileys** para la integración de WhatsApp Web con el CRM (Laravel).

## Responsabilidades
1. Mantener viva la conexión de WebSockets con WhatsApp (vía escaneo de QR).
2. Recibir Webhooks de Laravel para **enviar** notificaciones proactivas masivas (Promesas de Pago, Postventa, Recordatorios).
3. Escuchar los mensajes y comprobantes de pago entrantes en el teléfono conectado y reenviarlos (Push) hacia Laravel.
4. Informar a Laravel su estado de conexión en tiempo real (`connected`, `disconnected`, `connecting`) para reflejarlo en el Dashboard.

## Seguridad (Doble Vía)
Este servicio utiliza un esquema de seguridad cerrado a través de Bearer Tokens (JWT Simétrico de clave compartida).

* **De Laravel hacia Node:** Laravel envía el `BOT_API_TOKEN` como `Bearer` en el header `Authorization`.
* **De Node hacia Laravel:** Node.js enviará esa misma variable como `Bearer Token` para atravesar el middleware de seguridad `BotApiToken` de Laravel.

## Instalación

1. Asegúrate de tener **Node.js v18+** instalado en el servidor.
2. Clona/copia esta carpeta en el servidor (dentro de la raíz de Laravel).
3. Instala las dependencias:
   ```bash
   npm install
   ```

## Configuración (Integrada con Laravel)

¡No necesitas crear un `.env` nuevo! El microservicio está programado para subir un nivel de carpeta (`../.env`) y **leer el mismo archivo `.env` de Laravel**.

Asegúrate de que en el `.env` raíz de tu proyecto Laravel existan estas variables:
```env
APP_URL=http://localhost:8000
BOT_API_TOKEN=tu_token_secreto_de_64_caracteres_aqui
BOT_PORT=3000 # Opcional, por defecto 3000
```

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
