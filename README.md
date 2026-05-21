# Inventory Manager - Sistema de Gestión de Inventarios y GPS

**Inventory Manager** es una plataforma moderna y robusta diseñada para la gestión integral de dispositivos GPS, tarjetas SIM, ventas y distribución de equipos. Construida sobre **Laravel 12**, **PHP 8.3+** y **Tailwind CSS v4**, ofrece una experiencia de usuario fluida, interfaces responsivas y herramientas avanzadas para la administración de flotas y contratos.

![Dashboard Preview](./public/tailadmin-laravel.png)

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
- **Node.js 18+** & **npm**
- **MySQL 8.0+** / **MariaDB 10+**
- **Extensión PHP Zip** (Requerido para reportes Excel)
- **Laravel Boost** (Herramienta de desarrollo acelerado)
- **Pest PHP** (Framework de testing)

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
npm install
```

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

---

## 🛠️ Documentación Técnica

### 🏗️ Estructura del Proyecto

El proyecto sigue una arquitectura modular sobre Laravel 12:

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

1.  **Stock:** Creado en lote o individual.
2.  **In Transit:** En proceso de envío en una distribución.
3.  **Distributed:** En manos de un técnico.
4.  **Installed:** Asociado a una Venta Activa.

---

## 🤖 WhatsApp Bot Microservice

El sistema incluye un microservicio independiente en Node.js (ubicado en `whatsapp-microservice/`) para la conexión con WhatsApp Web mediante Baileys.

### 🏠 Configuración Local
1.  **Instalar dependencias:**
    ```bash
    cd whatsapp-microservice && npm install
    ```
2.  **Configurar `.env`:** Crea un archivo `.env` dentro de la carpeta del microservicio:
    ```env
    BOT_API_TOKEN=tu_token_seguro
    APP_URL=http://localhost:8000
    ```
3.  **Iniciar el Bot:**
    ```bash
    npm run bot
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

| Término | Definición |
| :--- | :--- |
| **IMEI** | *International Mobile Equipment Identity*. Código de 15 dígitos pregrabado por el fabricante para identificar cada unidad GPS a nivel mundial. |
| **ICCID** | *Integrated Circuit Card ID*. Número de serie único de 19 o 20 dígitos que identifica a la tarjeta SIM físicamente. |
| **MSISDN** | El número de teléfono asociado a la tarjeta SIM del dispositivo GPS. |
| **Stock** | Estado inicial de un dispositivo en el almacén, disponible para ser asignado o programado. |
| **In Transit** | Dispositivo que ha sido despachado desde el almacén central pero aún no ha sido confirmado por el receptor (técnico o punto de venta). |
| **Distributed** | Equipo que se encuentra bajo la custodia y responsabilidad de un técnico o punto de distribución externo. |
| **Installed** | Estado final del ciclo de vida donde el equipo está operando en un vehículo y vinculado a un contrato de cliente activo. |
| **RBAC** | *Role-Based Access Control*. Método de regulación de acceso a recursos basado en los roles de usuarios individuales dentro de la organización. |
| **PWA** | *Progressive Web App*. Aplicación web que utiliza capacidades modernas del navegador para ofrecer una experiencia similar a una app nativa, incluyendo soporte offline. |

---

## 🔄 Historial de Versiones

### [2026-05-20] - v1.3.0

- ✅ **Feature:** Integración de **Laravel Boost** para desarrollo acelerado.
- ✅ **Feature:** Implementación de **Pest PHP** como framework de testing.
- ✅ **Feature:** Sistema de **Skills de Desarrollo** (.agents/skills/) para guiar el desarrollo.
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
Basado en [TailAdmin Laravel](https://tailadmin.com).
