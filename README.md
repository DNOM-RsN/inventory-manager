# Inventory Manager v4.0.11 - Sistema de Gestión de Inventarios y GPS

**Inventory Manager** es una plataforma moderna y robusta diseñada para la gestión integral de dispositivos GPS, tarjetas SIM, ventas y distribución de equipos. Construida sobre **Laravel 12**, **PHP 8.3+** y **Tailwind CSS v4**, ofrece una experiencia de usuario fluida, interfaces responsivas y herramientas avanzadas para la administración de flotas y contratos.

![Dashboard Preview](./public/images/docs/dashboard.png)
![Documentation Preview](./public/images/docs/docs-preview.png)

## 📍 Tabla de Contenidos

- [✨ Características Principales](#-características-principales)
- [📋 Requisitos del Sistema](#-requisitos-del-sistema)
- [🚀 Instalación y Despliegue](#-instalación-y-despliegue)
- [🛠️ Documentación Técnica](#-documentación-técnica)
- [🤖 WhatsApp Bot Microservice](#-whatsapp-bot-microservice)
- [📖 Glosario de Términos](#-glosario-de-términos)
- [🔄 Historial de Versiones](#-historial-de-versiones)
- [📄 Licencia](#-licencia)

---

## ✨ Características Principales

### 🛰️ Gestión de GPS y SIMs

- **Inventario Detallado:** Control de lotes y unidades individuales con seguimiento de IMEI/ICCID.
- **Ciclo de Vida:** Trazabilidad completa desde `stock` -> `programado` -> `instalado` -> `mantenimiento`.
- **Validación Inteligente:** Sistemas de escaneo QR y validación de formatos (IMEI/Sim Card).

### 💼 Ventas y Contratos

- **CRM de Clientes:** Gestión de cartera de clientes con historial de compras.
- **Planes Recurrentes:** Configuración flexible de tipos de contratos y ciclos de facturación.
- **Flujo de Venta:** Proceso unificado para venta de hardware y activación de servicios, con asignación automática de fechas de corte.

### 🚚 Distribución y Logística

- **Asignación de Equipos:** Despacho de material a técnicos e instaladores.
- **Puntos de Distribución:** Gestión de inventario en múltiples ubicaciones (Dealer, Financiera, Almacén Central).
- **Drops y Retornos:** Confirmación digital de entregas y devoluciones de material sobrante.

### 🎫 Soporte y Tickets

- **Mesa de Ayuda:** Sistema de tickets para gestionar incidencias técnicas.
- **Flujo de Estados:** Seguimiento desde `abierto` hasta `resuelto` con prioridades.
- **Evidencias:** Adjunto de imágenes y detalles del vehículo/corte.
- **Notificaciones Asíncronas:** Sondeo en segundo plano que detecta cuando un técnico resuelve un ticket. Actualiza de manera asíncrona el badge de estado y los formularios, y notifica al usuario/supervisor con **SweetAlert** sin recargar la página.

### 🔐 Seguridad y Auditoría

- **RBAC:** Control de acceso basado en roles (Admin, Supervisor, Empleado).
- **Log de Auditoría:** Registro detallado de acciones críticas.

---

## 📋 Requisitos del Sistema

- **PHP 8.3+** (Requerido para dependencias y despliegue)
- **Composer**
- **Node.js 18+** & **pnpm** (recomendado para instalación rápida)
- **MySQL 8.0+** / **MariaDB 10+**
- **Extensión PHP Zip** (Requerido para reportes Excel)
- **Laravel Boost** (Herramienta de desarrollo acelerado)
- **Pest PHP** (Framework de testing)

---

## ☁️ Requerimientos para Servidor de Producción / Pruebas

Para el despliegue del sistema Inventory Manager (incluyendo web y microservicio de WhatsApp), se recomiendan las siguientes especificaciones técnicas para el servidor (basadas en AWS):

| Especificación           | Detalle Recomendado                                                                                                                                                                                                                                                                                                                                     |
| :----------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Sistema Operativo**    | **Linux Ubuntu** (22.04 LTS o 24.04 LTS). Se recomienda Linux por sobre Windows Server para evitar costos de licenciamiento y por su excelente rendimiento nativo con el ecosistema (PHP/Node).                                                                                                                                                         |
| **CPU Requerida**        | Mínimo **2 vCPU** (sugerido para pruebas). Para soportar procesos web, base de datos local, bot de WhatsApp y colas en segundo plano.                                                                                                                                                                                                                   |
| **Memoria RAM**          | Mínimo **4 GB RAM**                                                                                                                                                                                                                                                                                                                                     |
| **Disco Duro**           | **100 GB** SSD (gp3). Espacio suficiente para código, base de datos, logs, backups y almacenamiento de evidencias.                                                                                                                                                                                                                                      |
| **Base de Datos**        | **MySQL 8.0+** o **MariaDB 10+** (Es el motor actualmente configurado en el sistema).                                                                                                                                                                                                                                                                   |
| **Servicios y Entorno**  | • Servidor Web: **Apache** (Recomendado) o Nginx.<br>• **PHP 8.3+** (con extensiones PDO, Zip, GD, etc).<br>• **Node.js 18+** y pnpm (para el microservicio del Bot y Vite).<br>• **Composer**.<br>• **Supervisor / PM2** (Para procesos en segundo plano de Laravel y Node.js).<br>• _Opcional:_ **Redis** (para manejo de caché y colas optimizadas). |
| **Puertos y Accesos**    | • **80** (HTTP) y **443** (HTTPS) abiertos para web.<br>• **22** (SSH) restringido al equipo de desarrollo y soporte técnico.<br>• **3000** (Interno para el bot).                                                                                                                                                                                      |
| **Dominio / Subdominio** | Se requiere un **subdominio público** (ej. `test.midominio.com`) con certificado **SSL (HTTPS)** activo. (Obligatorio para notificaciones WebPush y funciones PWA).                                                                                                                                                                                     |
| **Repositorio**          | Acceso al repositorio de código principal (ej. Fuel Check) para realizar despliegues ordenados mediante control de versiones en lugar de cargas manuales.                                                                                                                                                                                               |

---

## 🚀 Instalación y Despliegue

Sigue estos pasos para configurar el entorno de desarrollo local.

### 1️⃣ Clonar el Repositorio

```bash
git clone https://github.com/tu-usuario/inventory-manager.git
cd inventory-manager
```

### 2️⃣ Instalación de Dependencias

Asegúrate de tener instalados **Composer** y **Node.js**:

```bash
# Instalar dependencias del Backend (Laravel)
composer install

# Instalar dependencias del Frontend (Vite + Tailwind)
pnpm install
```

> [!TIP]
> **Nota sobre `pnpm`:** Si al instalar ves la advertencia _"Ignored build scripts"_, puedes ejecutar `pnpm approve-builds` para permitir la ejecución de scripts en dependencias confiables (ej. `esbuild`, `@whiskeysockets/baileys`).
> 
> **Nota para Windows (PowerShell):** Si recibes un error indicando que _"la ejecución de scripts está deshabilitada"_ al usar npm o pnpm, abre tu terminal como Administrador o para tu usuario y ejecuta: `Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned`.

### 3️⃣ Configuración de Entorno

Copia el archivo de ejemplo y genera la clave de cifrado de la aplicación:

```bash
cp .env.example .env
php artisan key:generate
```

> [!IMPORTANT]
> Configura las credenciales de tu base de datos en el archivo `.env` antes de proceder.

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_manager
DB_USERNAME=root
DB_PASSWORD=
```

### 4️⃣ Preparación de Base de Datos

Ejecuta las migraciones para crear las tablas y los seeders para cargar los datos base (Roles, Permisos y configuraciones):

```bash
php artisan migrate:fresh --seed
```

### 5️⃣ Servidor de Desarrollo

Inicia el servidor de desarrollo completo usando Laravel Boost:

```bash
# Inicia servidor Artisan, queue listener, logs y Vite simultáneamente
composer dev
```

La aplicación estará disponible en [http://localhost:8000](http://localhost:8000).

### 6️⃣ Ejecutar Tests

El proyecto utiliza **Pest PHP** como framework de testing:

```bash
# Ejecutar todos los tests
composer test

# O directamente con Pest
./vendor/bin/pest
```

### ⚙️ Configuración de Servidor (Producción)

Para asegurar la estabilidad y el correcto funcionamiento en un entorno de producción (Linux Ubuntu), se deben configurar los siguientes componentes a nivel de sistema operativo:

#### 1. Permisos de Directorios

Laravel y el servidor web (usualmente `www-data` en Ubuntu) necesitan permisos de escritura en los directorios de almacenamiento temporal y caché:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

#### 2. Tareas Programadas (Cron)

El sistema depende del programador de tareas para ejecutar acciones recurrentes (cálculos de ciclo de vida de GPS, revisión de facturación, limpiezas y mantenimientos). Agrega el siguiente registro al `crontab` del usuario que gestiona la aplicación web (`crontab -e`):

```cron
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

#### 3. Procesamiento Asíncrono de Colas (Supervisor)

Para manejar tareas demandantes o lentas en segundo plano (como notificaciones WebPush, envíos de correo, y comunicación con el microservicio del Bot de WhatsApp) debes utilizar **Supervisor** para mantener a los "workers" de Laravel en ejecución continua.

Crea un archivo de configuración en `/etc/supervisor/conf.d/inventory-worker.conf`:

```ini
[program:inventory-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /ruta/al/proyecto/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/ruta/al/proyecto/storage/logs/worker.log
stopwaitsecs=3600
```

Posteriormente, recarga Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start inventory-worker:*
```

#### 4. Script de Pase a Producción y Levantamiento en Servidor (cPanel / VPS)

##### A. Configuración previa del `.env` en producción
Asegúrate de configurar las variables de entorno del servidor antes de levantar la aplicación:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.com
```

##### B. Document Root y `.htaccess` (Hosting Compartido / cPanel)
1. **Opción recomendada:** En **cPanel → Domains → Manage**, apunta el *Document Root* del dominio/subdominio directamente a la carpeta **`/public`** (ej. `/home/usuario/tu-sitio/public`). **No** uses la herramienta *cPanel → Redirects* para esto.
2. **Si el Document Root apunta a la carpeta raíz** (por ejemplo, si el navegador muestra el listado de archivos `Index of /`): ejecuta el comando con la opción `--root-htaccess` (más abajo) para generar automáticamente el `.htaccess` en la raíz que redirige hacia `public/`, manteniendo intacto `public/.htaccess`.

##### C. Archivos subidos (Vouchers, Facturas e Instalaciones)
Las imágenes de instalaciones, tickets, **vouchers (`public/vouchers`)**, **facturas (`public/invoices`)** y comprobantes se almacenan directamente bajo `public/` mediante `MediaService`, por lo que **no dependen del symlink `public/storage`** en hosting compartido. Al migrar de servidor, respalda y copia esas subcarpetas de `public/`.

##### D. Comandos de levantamiento y actualización (orden obligatorio)
En cada despliegue o actualización en el servidor (dentro de la raíz del proyecto, activando tu entorno de Node.js si usas cPanel `nodevenv`), ejecuta en este orden:

```bash
# 1. Descargar cambios del repositorio
git pull origin main

# 2. Instalar dependencias backend (Optimizado)
composer install --optimize-autoloader --no-dev

# 3. Instalar dependencias frontend y compilar Vite/PWA
# (El proyecto incluye pnpm-workspace.yaml con blockExoticSubdeps: false para pnpm 11/12+)
pnpm install
pnpm run build

# 4. Crear carpetas requeridas de storage/public y limpiar cachés previas
# Agrega --root-htaccess SOLO si cPanel apunta a la raíz en lugar de /public
php artisan app:hosting-deploy-command

# 5. Aplicar migraciones pendientes de BD de forma segura (sin borrar datos)
php artisan migrate --force

# 6. Verificar que el sitio responde correctamente (esperado HTTP 302 -> /dashboard o 200)
curl -I https://tu-dominio.com/
```

> [!WARNING]
> **Evita `php artisan route:cache` si usas subcarpetas o proxies complejos sin verificar antes `/`**; si tras un despliegue ves `MethodNotAllowedHttpException` en `/`, ejecuta `rm -f bootstrap/cache/*.php && php artisan optimize:clear`.
> Si ves `View path not found`, `php artisan app:hosting-deploy-command` crea automáticamente `storage/framework/views` y todas las carpetas necesarias.

---

## 🛠️ Documentación Técnica

- 📄 [Flujo de Instalaciones (Técnico vs Admin)](./docs/installations_workflow.md) - Documentación detallada del proceso de instalación.

### 🏗️ Estructura del Proyecto

El proyecto sigue una arquitectura modular y separada en servicios:

```mermaid
graph TD
    Client[📱 Web Client PWA] -->|HTTPS| WebServer[🌐 Nginx / Apache]
    WebServer -->|PHP-FPM| Laravel[⚡ Laravel 12 App]
    Laravel -->|Lectura / Escritura| DB[(🐬 MySQL / MariaDB)]
    Laravel -->|Cola de Tareas| Redis[(🔴 Redis / DB Queue)]
    Redis -->|Procesa Jobs| Worker[⚙️ Laravel Worker]
    Worker -.->|API REST| WhatsApp[🤖 Node.js WhatsApp Bot]
    WhatsApp -.->|Webhooks| Laravel
    Worker -.->|Notificaciones| WebPush[📨 WebPush Service]
```

La estructura de carpetas principal es la siguiente:

```
inventory-manager/
├── app/
│   ├── Actions/             # Acciones reutilizables
│   ├── Http/Controllers/    # Lógica de negocio (Sales, GpsDevice, Ticket, CRM)
│   ├── Models/              # 43 modelos Eloquent con relaciones y scopes
│   ├── Observers/           # Auditoría automática
│   ├── Jobs/                # Tareas asíncronas (WhatsApp, Importación)
│   ├── Services/            # Lógica de servicio compartida
│   └── Helpers/             # Funciones helper personalizadas
├── database/
│   ├── migrations/          # Esquema de base de datos unificado
│   └── seeders/             # Datos semilla (Roles, Permisos, Configuraciones)
├── resources/
│   ├── js/                  # Alpine.js + Lógica PWA
│   └── views/               # Blade Templates + Componentes Tailwind
├── tests/                   # Tests con Pest PHP
├── .agents/skills/          # Skills de desarrollo (Fortify, Laravel, Pest, Tailwind)
├── whatsapp-microservice/   # Microservicio Node.js para WhatsApp
└── vite.config.js           # Configuración de Build y PWA
```

### 🧪 Tecnologías Principales

**Backend:**

- **Laravel 12** - Framework PHP
- **Laravel Fortify** - Autenticación headless
- **Laravel Boost** - Herramienta de desarrollo acelerado
- **Pest PHP** - Framework de testing elegante
- **MySQL 8.0+ / MariaDB 10+** - Base de datos relacional

**Frontend:**

- **Tailwind CSS v4** - Framework CSS utilitario
- **Alpine.js** - Framework JavaScript ligero
- **Vite** - Build tool rápido
- **Vite Plugin PWA** - Soporte Progressive Web App

**Librerías PHP:**

- **Yajra Laravel DataTables** - Tablas dinámicas
- **Laravel DOMPDF** - Generación de PDF
- **PhpSpreadsheet** - Exportación Excel
- **Spatie Simple Excel** - Importación/Exportación simplificada
- **Laravel Notification Channels WebPush** - Notificaciones push

**Librerías JavaScript:**

- **FullCalendar** - Calendario interactivo
- **ApexCharts** - Gráficos y visualizaciones
- **Swiper** - Sliders y carousels
- **HTML5-QRCode** - Escaneo de códigos QR
- **Flatpickr** - Selector de fechas
- **Tom Select** - Selects mejorados

**Microservicios:**

- **Baileys** - Biblioteca para WhatsApp Web API

### 📱 PWA (Progressive Web App)

La aplicación es instalable y soporta funcionamiento offline básico gracias a **Vite Plugin PWA**.

- **Service Worker:** Registrado automáticamente en `resources/js/app.js`.
- **Assets:** Iconos generados en `public/` para compatibilidad móvil.
- **Configuración:** Definida en `vite.config.js` (Estrategia `NetworkFirst` para datos críticos).

### 👨‍💻 Guía para el Desarrollador

#### Convenciones

- **Modelos:** Singular, PascalCase (`Sale`, `ClientContract`).
- **Migraciones:** Unificadas por módulo para evitar dispersión.
- **Estilos:** Usar utilidades de Tailwind. Modo oscuro habilitado vía clase `dark`.
- **Testing:** Usar Pest PHP para todos los tests. Aplicar TDD cuando sea posible.
- **DRY:** Evitar repetición de código. Crear helpers, services y actions reutilizables.
- **Laravel Boost:** Utilizar para acelerar el desarrollo con comandos optimizados.

#### Skills de Desarrollo

El proyecto incluye skills especializados en `.agents/skills/` para guiar el desarrollo:

- **developing-with-fortify:** Autenticación headless con Laravel Fortify
- **laravel-best-practices:** Mejores prácticas de Laravel (controladores, modelos, queries, caching)
- **pest-testing:** Testing con Pest PHP (unitarios, feature, browser, arquitectura)
- **tailwindcss-development:** Desarrollo con Tailwind CSS (layouts, componentes, dark mode)

#### Flujo de Estados GPS

El ciclo de vida de un dispositivo GPS (y de las SIM Cards) sigue este flujo estricto:

```mermaid
stateDiagram-v2
    [*] --> Stock: Registro / Compra
    Stock --> In_Transit: Despacho a Técnico/Sucursal
    In_Transit --> Distributed: Recepción Confirmada
    Distributed --> Installed: Vinculación a Vehículo/Contrato
    Installed --> Stock: Desinstalación / Baja
    In_Transit --> Stock: Rechazo / Retorno
    Distributed --> Stock: Retorno a Almacén Central
```

1.  **Stock:** Creado en lote o individual (Almacén central).
2.  **In Transit:** En proceso de envío en una distribución hacia un técnico.
3.  **Distributed:** En manos de un técnico (Inventario móvil).
4.  **Installed:** Asociado a un vehículo y a una Venta/Contrato activo.

#### Flujo del Sistema de Tickets

El ciclo de vida de una incidencia o solicitud de soporte técnico:

```mermaid
stateDiagram-v2
    [*] --> Abierto: Creación de Ticket
    Abierto --> En_Progreso: Asignación a Técnico
    En_Progreso --> Esperando_Cliente: Falta información
    Esperando_Cliente --> En_Progreso: Cliente Responde
    En_Progreso --> Revision_Planeada: Visita agendada
    Revision_Planeada --> En_Revision: Técnico en sitio
    En_Revision --> Resuelto: Falla solucionada
    Resuelto --> Cerrado: Supervisor aprueba
    Cerrado --> Reabierto: Incidencia persiste
    Reabierto --> En_Progreso: Reasignado
```

#### Flujo de Distribución y Logística

El proceso de asignación de equipos desde almacén central hacia el personal en campo:

```mermaid
stateDiagram-v2
    [*] --> Borrador: Creación de Manifiesto
    Borrador --> En_Transito: Despacho a Técnico
    En_Transito --> Recibido: Firma y Confirmación (Técnico)
    Recibido --> Devolucion: Material Sobrante (Drop)
    Devolucion --> Validado: Almacén reintegra stock
    Validado --> [*]
```

#### Flujo de Portal Técnico (Protocolo)

El flujo de trabajo estándar de un técnico en campo al resolver un caso de revisión:

```mermaid
flowchart TD
    Inicio[Inicio de Jornada] --> Panel{Revisar Mi Portal}
    Panel --> Activos[Tickets Activos Priorizados]
    Panel --> Historial[Tickets Completados]
    Activos --> Protocolo[Iniciar Protocolo de Revisión]
    Protocolo --> Check1[1. Revisión de Corriente/Voltaje]
    Check1 --> Check2[2. Estado de Antenas y Led]
    Check2 --> Eval{¿Requiere Cambio de GPS?}
    Eval -->|Sí| Solicitud[Solicitar Reemplazo en App]
    Solicitud --> Super[Supervisor Aprueba/Rechaza]
    Eval -->|No| Falla[Solucionar Falla Menor]
    Super -->|Aprobado| Reemplazo["Vincular Nuevo GPS (Stock Técnico)"]
    Super -->|Rechazado| Justificar["Ver Notas de Rechazo"]
    Reemplazo --> Cierre["Resolver Ticket con Evidencias"]
    Falla --> Cierre
    Cierre --> Historial
```

---

## 🤖 WhatsApp Bot Microservice

El sistema incluye un microservicio independiente en Node.js (ubicado en `whatsapp-microservice/`) para la conexión con WhatsApp Web mediante Baileys.

### 🏠 Configuración Local

1.  **Instalar dependencias:**
    ```bash
    cd whatsapp-microservice && pnpm install
    ```
2.  **Configurar `.env`:** Crea un archivo `.env` dentro de la carpeta del microservicio:
    ```env
    BOT_API_TOKEN=tu_token_seguro
    APP_URL=http://localhost:8000
    ```
3.  **Iniciar el Bot:**
    ```bash
    pnpm run bot
    ```

### 🚀 Despliegue en cPanel (Passenger)

Este bot está optimizado para hostings compartidos que usan Phusion Passenger.

1.  **Crear App Node.js:** En cPanel → Node.js App, usa `index.js` como archivo de inicio.
2.  **Variables de Entorno:** Configura `NODE_ENV=production` y los mismos tokens que en Laravel.
3.  **URL de Vinculación:** En el `.env` de **Laravel**, apunta a la URL pública del bot:
    ```env
    BOT_MICROSERVICE_URL=https://tu-dominio-bot.com/bot
    ```
4.  **Persistencia:** El bot usa la carpeta `auth_info_baileys` para guardar la sesión. Asegúrate de que el hosting tenga permisos de escritura.

---

## 📖 Glosario de Términos

Para asegurar una comunicación técnica precisa, se definen los siguientes términos clave utilizados en la plataforma:

| Término         | Definición                                                                                                                                                              |
| :-------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **IMEI**        | _International Mobile Equipment Identity_. Código de 15 dígitos pregrabado por el fabricante para identificar cada unidad GPS a nivel mundial.                          |
| **ICCID**       | _Integrated Circuit Card ID_. Número de serie único de 19 o 20 dígitos que identifica a la tarjeta SIM físicamente.                                                     |
| **MSISDN**      | El número de teléfono asociado a la tarjeta SIM del dispositivo GPS.                                                                                                    |
| **Stock**       | Estado inicial de un dispositivo en el almacén, disponible para ser asignado o programado.                                                                              |
| **In Transit**  | Dispositivo que ha sido despachado desde el almacén central pero aún no ha sido confirmado por el receptor (técnico o punto de venta).                                  |
| **Distributed** | Equipo que se encuentra bajo la custodia y responsabilidad de un técnico o punto de distribución externo.                                                               |
| **Installed**   | Estado final del ciclo de vida donde el equipo está operando en un vehículo y vinculado a un contrato de cliente activo.                                                |
| **RBAC**        | _Role-Based Access Control_. Método de regulación de acceso a recursos basado en los roles de usuarios individuales dentro de la organización.                          |
| **PWA**         | _Progressive Web App_. Aplicación web que utiliza capacidades modernas del navegador para ofrecer una experiencia similar a una app nativa, incluyendo soporte offline. |

---

## 🔄 Historial de Versiones

### [2026-12-20] - v4.0.11

- ✅ **Feature (Certificados GPS y QR):** Implementado generador de constancia y certificado de instalación/monitoreo GPS con vínculo automático al acta de instalación (`InstallationDocument`), código QR con ruta pública firmada (`/certificado-gps/{contrato}`), vista pública del acta vinculada (`/certificado-gps/{contrato}/acta/{installation}`) y página dedicada para contratos vencidos/suspendidos.
- ✅ **Feature (CRM / Renovaciones y Pagos):** Habilitada la renovación con cambio de plan en contratos, botón **Dar de Baja** desde Alertas de Cobro Activas, visualización de VIN/Chasis en detalles del cliente/contrato y modal unificado de registro de pagos (`Registrar Pago`).
- ✅ **Fix (UI / TailAdmin y Actas PDF):** Corrección de clases Tailwind v4 en tarjetas y buscadores del CRM, diseño TailAdmin en edición/detalle/renovación de contratos, respaldo de IMEI desde contrato y mayúsculas normalizadas en actas PDF de instalación.

### [2026-12-20] - v4.0.10

- ✅ **Feature (Portal Técnico):** Habilitada la edición de datos y reemplazo de fotos en actas de instalación y revisión (`editInstallation` / `updateInstallation`), además de salto rápido entre pasos en los wizards.
- ✅ **Refactor (CRM / Hosting):** Migración de almacenamiento de vouchers, facturas y comprobantes a `MediaService` directamente en `public/` (`public/vouchers`, `public/invoices`, `public/comprobantes`) y actualización de vistas a `media_url()`, evitando bloqueos de `storage` en hosting compartido.
- ✅ **Fix (Lotes GPS):** Corrección en `GpsIngestionService` y `GpsBatchController` para ignorar encabezados (`Box No.`) y evitar inserciones con `imei` nulo.
- ✅ **Chore & Deploy:** Añadido `pnpm-workspace.yaml` para compatibilidad con `pnpm 12+`, restaurados directorios de `storage/` e imágenes base (`logo`, `user`, `docs`), e implementado comando `php artisan app:hosting-deploy-command` con guía actualizada para cPanel/VPS.

### [2026-09-11] - v4.0.6

- ✅ **Feature:** Actualizaciones en módulo de Ventas, Tickets e Instalaciones (Portal Técnico y Admin).
- ✅ **Docs:** Agregada documentación del flujo de instalaciones y configuraciones locales.
- ✅ **Fix:** Resolución de error de scripts en PowerShell y configuración de dependencias pnpm.

### [2026-05-20] - v1.3.0

- ✅ **Feature:** Script `composer dev` para iniciar servidor, queue, logs y vite simultáneamente.
- ✅ **Feature:** Script `composer test` para ejecutar tests de Pest.
- ✅ **Docs:** Actualización completa del README con nuevas tecnologías y convenciones.
- ✅ **Feature:** Notificaciones asíncronas vía **SweetAlert** al resolver tickets sin recarga de página.

### [2026-02-20] - v1.2.0 (Stable Deploy)

- ✅ **Fix:** Actualización a PHP 8.3 para compatibilidad con Railway.
- ✅ **Feature:** Módulo completo de Ventas y Contratos recurrentes.
- ✅ **Refactor:** Unificación masiva de migraciones de base de datos.
- ✅ **Docs:** Refactorización completa del README y documentación técnica.

### [2026-02-19] - v1.1.0

- Implementación de PWA y Service Workers.
- Dashboard 2.0 con métricas en tiempo real.

---

## 📄 Licencia

Este proyecto es software privado. Todos los derechos reservados.
Basado en DNOM-RsN.
