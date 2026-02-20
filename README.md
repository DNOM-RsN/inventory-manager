# Inventory Manager - Sistema de Gestión de Inventarios y GPS

**Inventory Manager** es una plataforma moderna y robusta diseñada para la gestión integral de dispositivos GPS, tarjetas SIM, ventas y distribución de equipos. Construida sobre **Laravel 12** y **Tailwind CSS v4**, ofrece una experiencia de usuario fluida, interfaces responsivas y herramientas avanzadas para la administración de flotas y contratos.

![Dashboard Preview](./public/tailadmin-laravel.png)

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

---

## 🚀 Instalación y Despliegue

### 1. Clonar Repositorio

```bash
git clone https://github.com/tu-usuario/inventory-manager.git
cd inventory-manager
```

### 2. Instalar Dependencias

```bash
# Backend
composer install

# Frontend
npm install
```

### 3. Configuración de Entorno

```bash
cp .env.example .env
php artisan key:generate
```

Configura tu base de datos en `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_manager
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Base de Datos

Ejecuta las migraciones y seeders para establecer la estructura y datos iniciales (Roles, Permisos):

```bash
php artisan migrate:fresh --seed
```

### 5. Iniciar Desarrollo

```bash
composer run dev
```

Accede a [http://localhost:8000](http://localhost:8000).

---

## 🛠️ Documentación Técnica

### 🏗️ Estructura del Proyecto

El proyecto sigue una arquitectura modular sobre Laravel 12:

```
inventory-manager/
├── app/
│   ├── Http/Controllers/    # Lógica de negocio (Sales, GpsDevice, Ticket)
│   ├── Models/              # Relaciones Eloquent y Scopes
│   └── Observers/           # Auditoría automática (AuditObserver)
├── database/
│   ├── migrations/          # Esquema de base de datos unificado
│   └── seeders/             # Datos semila (RolesAndPermissions)
├── resources/
│   ├── js/                  # Alpine.js + Lógica PWA
│   └── views/               # Blade Templates + Componentes Tailwind
└── vite.config.js           # Configuración de Build y PWA
```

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

#### Flujo de Estados GPS

1.  **Stock:** Creado en lote o individual.
2.  **In Transit:** En proceso de envío en una distribución.
3.  **Distributed:** En manos de un técnico.
4.  **Installed:** Asociado a una Venta Activa.

---

## 🔄 Historial de Versiones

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
