# Arquitectura para Sensores y Fotos

Excelente pregunta. Tienes toda la razón en dudar: si cada sensor que seleccione el técnico va a requerir su propia fotografía de evidencia, hacerlo todo en una sola tabla (con columnas estáticas) se vuelve un dolor de cabeza muy rápido (¿qué pasa si instalan 4 sensores y solo tienes 2 columnas de fotos?).

La respuesta corta es: **Sí, es altamente recomendable crear una tabla aparte.**

## ¿Por qué una tabla aparte (One-to-Many)?
1. **Escalabilidad:** El técnico puede instalar 0 sensores o 10 sensores, y la base de datos crecerá dinámicamente sin romper la estructura.
2. **Orden de las Fotos:** Cada fila de la nueva tabla tendrá su propia columna `photo_path`, por lo que cada sensor estará perfectamente emparejado con su evidencia fotográfica.
3. **Números de Serie:** Si en el futuro necesitas registrar el número de serie de cada sensor, ya tienes el espacio perfecto para agregarlo.

---

## Nuevo Plan: Migraciones Recomendadas

Para hacer esto de forma profesional, tu base de datos debe quedar con **dos tablas**.

### 1. La Tabla Principal (La que ya tienes)
Mantén tu migración principal sin las columnas de sensores, dejándola exclusivamente para el protocolo del vehículo y el GPS:

```php
public function up(): void
{
    Schema::create('installation_documents', function (Blueprint $table) {
        $table->id();
        $table->foreignId('technician_id')->constrained('users')->onDelete('cascade');
        $table->foreignId('client_id')->nullable()->constrained()->onDelete('set null');
        
        $table->enum('document_work_type', ['migration', 'new_installation'])->default('new_installation');
        
        // Exteriores
        $table->string('document_vehicle_front')->nullable();
        $table->string('document_vehicle_rear')->nullable();
        $table->string('document_vehicle_right')->nullable();
        $table->string('document_vehicle_left')->nullable();
        $table->string('document_vehicle_cabin')->nullable();
        $table->string('document_vehicle_tachometer')->nullable();
        
        // Datos Vehículo
        $table->string('document_plate');
        $table->string('document_type')->nullable();
        $table->string('document_brand')->nullable();
        $table->string('document_model')->nullable();
        $table->string('document_year')->nullable();
        $table->string('document_vin')->nullable();
        $table->string('document_alias')->nullable();
        
        // Datos GPS
        $table->string('document_devicegps');
        $table->string('document_modelgps');
        $table->string('document_imeigps');
        $table->string('document_iccid');
        
        $table->text('observations')->nullable();
        $table->enum('status', ['draft', 'completed'])->default('draft');
        
        $table->timestamps();
        $table->softDeletes();
    });
}
```

### 2. La Nueva Tabla para los Sensores (Hija)
En tu terminal, crearás una segunda migración:
`php artisan make:model InstallationSensor -m`

Y dentro de esa nueva migración, pondremos:

```php
public function up(): void
{
    Schema::create('installation_sensors', function (Blueprint $table) {
        $table->id();
        // Llave foránea que lo une al acta principal
        $table->foreignId('installation_document_id')->constrained()->onDelete('cascade');
        
        // Nombre o Tipo de sensor (Ej. "Corte de Motor", "Botón de Pánico")
        $table->string('sensor_type'); 
        
        // Número de serie (Opcional, pero muy útil para inventario)
        $table->string('serial_number')->nullable();
        
        // La foto de evidencia de ESTE sensor específicamente
        $table->string('photo_path'); 
        
        $table->timestamps();
    });
}
```

---

### ¿Cómo funcionará en la aplicación?
1. El técnico llena el formulario principal y adjunta las fotos del vehículo.
2. Luego, en la sección "Sensores", le da al botón **"+ Agregar Sensor"**.
3. Selecciona "Botón de pánico" y la app le pide que tome **una foto exclusiva** para ese botón.
4. Si quiere agregar otro, le da de nuevo a "+ Agregar Sensor", selecciona "Corte de motor" y toma **otra foto**.
5. Al guardar, el backend guarda el acta en `installation_documents` y luego guarda cada sensor con su foto en `installation_sensors`.

> [!TIP]
> **Siguiente paso:** Si te parece bien esta arquitectura relacional (que es la más profesional), termina tu primera migración y córrela. Luego genera la segunda (`InstallationSensor`) y córrela también. ¡Avísame cuando termines o si quieres que yo ejecute los comandos por ti!
