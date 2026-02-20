# Documentación del Sistema de Gestión de Inventarios (Inventory Manager)

## 1. Introducción

El **Inventory Manager** es una plataforma integral diseñada para la gestión del inventario y conteo de dispositivos de rastreo (GPS), tarjetas SIM y materiales consumibles. El sistema permite controlar desde la importación masiva de equipos hasta su distribución final a clientes o puntos de instalación, asegurando traazabilidad total.

## 2. Tecnologías

El sistema está construido sobre un stack moderno y robusto:

- **Backend:** Laravel 12 (PHP 8.2+)
- **Frontend:** Blade Templates + Tailwind CSS v4
- **Interactividad:** Alpine.js
- **Base de Datos:** MySQL / SQLite
- **Estilos:** TailAdmin Dashboard Template
- **PWA:** Soporte nativo para instalación en móviles y escritorio (VitePluginPWA)

---

## 3. Módulos Principales

### 3.1. Gestión de Dispositivos GPS (`/gps-devices`)

Este es el módulo central para el manejo de hardware rastreable.

#### Funcionalidades Clave:

- **Lotes (Batches):** Agrupación lógica de dispositivos que entran al sistema al mismo tiempo.
- **Importación Masiva:**
    - Soporta archivos Excel (`.xlsx`, `.csv`).
    - Detección automática de columnas para formatos estándar.
- **Validación de Ingreso:** Antes de que un dispositivo entre a `Stock` oficial, debe ser validado físicamente.
    - **Modo Individual:** Escaneo uno a uno de los códigos IMEI.
    - **Modo Caja (Box Validation):** Escaneo de un código QR de caja que valida y da de alta automáticamente todos los dispositivos contenidos en ella (ideal para lotes grandes de Teltonika o Jimi IoT).

**Estados del Dispositivo:**

1. `pending_reception`: El dispositivo fue subido al sistema (Excel) pero no se ha confirmado su recepción física.
2. `stock`: El dispositivo ha sido validado y está disponible en un almacén.
3. `distributed`: El dispositivo ha sido enviado a un cliente o punto de distribución.

### 3.2. Gestión de SIM Cards (`/sim-cards`)

Administración de líneas celulares para los dispositivos GPS.

#### Funcionalidades Clave:

- **Importación "Copy-Paste":** Interfaz optimizada para copiar datos directamente desde Excel y pegarlos en el sistema.
- **Validación de ICCID:** El sistema verifica la integridad de los identificadores únicos.
- **Asignación:** Las SIMs pueden ser asignadas a dispositivos o distribuidas independientemente.

**Formato de Importación Esperado:**
Ver documentación detallada en `storage/app/INSTRUCCIONES_EXCEL_SIMCARDS.md`.

### 3.3. Distribución e Inventario (`/inventory`)

Controla el movimiento de stock desde el almacén central hacia los destinos finales.

#### Conceptos:

- **Stock:** Vista general de existencias por almacén.
- **Puntos de Distribución:** Ubicaciones físicas, técnicos instaladores o clientes finales.
- **Envíos (Distributions):** Orden de traslado de equipos.
- **Drops:** Entregas parciales dentro de una orden de distribución mayor.

#### Flujo de Distribución:

1. **Crear Distribución:** Seleccionar equipos del stock disponible.
2. **Envío:** Los equipos cambian de estado y se asignan al "Punto de Distribución".
3. **Validación de Entrega:** El destinatario o gestor confirma la recepción mediante firma o validación digital.
4. **Reconciliación:** Proceso para devolver equipos no utilizados al stock central.

### 3.4. Materiales (`/materials`)

Gestión de inventario para items no serializados (cables, antenas, consumibles).

- Control de cantidades (Stock numérico).
- Alertas de stock bajo.

### 3.5. Auditoría (`/audit`)

Sistema de logs que registra acciones críticas de los usuarios para seguridad y trazabilidad.

---

## 4. Flujos de Trabajo Comunes

### A. Alta de Nuevo Lote de GPS

1. Ir a **GPS Devices > Lotes**.
2. Crear Nuevo Lote.
3. Subir archivo Excel con columnas `IMEI`, `Modelo`, `Caja` (opcional).
4. El sistema crea el lote en estado "Pendiente".
5. Ir a **Validar Lote**.
6. Usar el escáner para leer los códigos de las cajas o los dispositivos individuales.
7. Al completar, el stock se suma al inventario disponible.

### B. Despacho de Mercadería (Distribución)

1. Ir a **Inventario > Distribuciones**.
2. Crear nueva distribución seleccionando el "Punto de Distribución" (Cliente/Técnico).
3. Seleccionar los dispositivos (GPS o SIMs) a enviar.
4. Generar la orden.
5. Imprimir Manifiesto de Entrega (PDF) para firma.

---

## 5. Roles y Permisos

El sistema implementa control de acceso basado en roles (RBAC):

- **Admin:** Acceso total a configuración, usuarios y logs.
- **Almacenista:** Acceso a recepción, validación y despacho.
- **Técnico/Audit:** Acceso de lectura o funciones limitadas de confirmación.

## 6. Soporte

Para problemas con la importación de archivos, revisar siempre que las columnas del Excel no tengan caracteres especiales y sigan el orden sugerido en las plantillas de descarga.

## 7. Acceso Móvil e Instalación (PWA)

El sistema soporta funcionalidad **PWA (Progressive Web App)**, permitiendo su instalación como aplicación nativa en dispositivos móviles y de escritorio.

### Funcionalidades:

- **Instalación sin Store:** No requiere descarga desde App Store / Play Store.
- **Acceso Rápido:** Icono en la pantalla de inicio del dispositivo.
- **Modo Standalone:** Se ejecuta sin barra de navegación del navegador (experiencia de app nativa).
- **Caché Inteligente:** Carga instantánea de recursos estáticos (CSS, JS, Logos).

### Cómo Instalar:

1. **Android (Chrome):** Abrir el menú de tres puntos > "Instalar aplicación" o "Agregar a pantalla principal".
2. **iOS (Safari):** Botón Compartir (Share) > "Agregar a Inicio" (Add to Home Screen).
3. **Escritorio (Chrome/Edge):** Icono de instalación (+) en la barra de direcciones.

**Nota:** Para entornos de producción, se requiere que el sitio se sirva bajo protocolo **HTTPS** para que las funciones de PWA se activen correctamente.
