# Flujo de Trabajo de Instalaciones (Técnico vs Admin)

El módulo de instalaciones en **Inventory Manager** divide la responsabilidad entre el personal en campo (Técnicos) y el personal de oficina (Administradores/Validadores). Este documento describe el flujo operativo estándar de ambos roles.

---

## 👨‍🔧 1. Portal Técnico (Trabajo en Campo)

El **Técnico** utiliza una interfaz móvil-friendly para reportar la instalación física del dispositivo en el vehículo del cliente.

### Flujo del Técnico:
1. **Acceso al Portal:** El técnico ingresa a `Portal Técnico > Instalaciones`.
2. **Selección de la Venta/Contrato:** Busca la Venta o Contrato al cual se le va a realizar la instalación. (Usualmente buscando por nombre de cliente, placa o ID de la venta).
3. **Registro de Vehículo y Dispositivo:**
   - Ingresa los datos del vehículo (Placa, Marca, Modelo, Año, VIN/Chasis).
   - Asigna un **Dispositivo GPS** de su inventario local (`Stock Técnico`) a la instalación.
   - Asigna una **Tarjeta SIM** o línea telefónica (si aplica).
4. **Protocolo de Revisión / Evidencia:**
   - Completa el checklist de instalación.
   - Sube las **fotografías de evidencia** (tablero, dispositivo oculto, número de serie, placa, etc.).
   - Registra observaciones técnicas (cortes de corriente, ubicación del botón de pánico).
5. **Cierre y Confirmación:** Al guardar, el sistema cambia el estado del GPS a `Installed` y genera un registro de Instalación pendiente de validación.

> [!NOTE]
> El técnico solo puede asignar dispositivos que estén en su poder (estado `Distributed` y asignados a él) y solo puede ver las ventas que requieren instalación.

---

## 💼 2. Portal Administrativo (Oficina / Validación)

El **Administrador / Supervisor** gestiona el ciclo completo desde la creación del cliente hasta la validación y activación del servicio.

### Flujo del Administrador:
1. **Creación de la Venta (Pre-instalación):**
   - El vendedor o admin crea un nuevo cliente y una Venta/Contrato en el CRM (`Ventas > Crear`).
   - Se agenda la instalación con un técnico, o la venta queda a la espera de que el técnico la seleccione en campo.
2. **Validación de la Instalación (Post-instalación):**
   - El administrador recibe la notificación de que el técnico completó la instalación.
   - Ingresa al detalle de la Venta o a la sección de Instalaciones para revisar el trabajo.
   - **Verifica las evidencias:** Revisa las fotografías y los datos del vehículo cargados por el técnico.
   - **Pruebas en Plataforma:** Confirma que el GPS esté transmitiendo correctamente en la plataforma de rastreo y que los comandos (ej. paro de motor) funcionen.
3. **Aprobación y Activación:**
   - Si todo es correcto, el administrador aprueba la instalación.
   - Se activan las fechas de cobro recurrente en el contrato del cliente.
4. **Gestión de Excepciones:**
   - Si la instalación es defectuosa o las evidencias están incompletas, el Admin puede regresar el trámite al técnico, abrir un *Ticket de Servicio*, o anular la instalación para liberar el GPS y la venta.

---

## 🔄 Diagrama del Flujo

```mermaid
sequenceDiagram
    participant Admin as 💼 Administrador
    participant System as 💻 Sistema (CRM/Inventario)
    participant Tech as 👨‍🔧 Técnico en Campo

    Admin->>System: 1. Crea Venta y Cliente (Requiere Instalación)
    System-->>Tech: 2. Venta disponible en Portal Técnico
    Tech->>System: 3. Registra datos de Vehículo y Asigna GPS (de su inventario)
    Tech->>System: 4. Sube Evidencias (Fotos, protocolo)
    System-->>Admin: 5. Instalación completada, requiere validación
    Admin->>System: 6. Revisa evidencias y confirma transmisión
    Admin->>System: 7. Activa Venta / Contrato
```
