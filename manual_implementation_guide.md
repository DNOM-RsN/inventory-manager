# Guía de Implementación Manual: Wizard de Instalación

Aquí tienes el plan de trabajo detallado con código de ejemplo para que puedas construir el Wizard paso a paso tú mismo. 

Dado que acordamos **no listar los borradores por ahora**, pero sí tener un **flujo estricto** de validación progresiva, el enfoque será utilizar múltiples mini-formularios controlados por **Alpine.js** y peticiones **AJAX**.

---

## 🏗️ Fase 1: Backend (Rutas y Controlador)

### 1. Actualizar Rutas (`routes/web.php`)
En lugar de una sola ruta de guardado, divide el proceso. El paso 1 crea el acta y te devuelve un `ID`. Los siguientes pasos actualizan ese `ID`.

```php
Route::prefix('portal-tecnico/installation')->name('tecnico-portal.installation.')->group(function () {
    Route::get('/', [TechnicianPortalController::class, 'createInstallation'])->name('create');
    
    // Rutas del Wizard (AJAX)
    Route::post('/step-1', [TechnicianPortalController::class, 'storeStep1'])->name('step1');
    Route::post('/step-2/{id}', [TechnicianPortalController::class, 'storeStep2'])->name('step2');
    Route::post('/step-3/{id}', [TechnicianPortalController::class, 'storeStep3'])->name('step3');
    Route::post('/step-4/{id}', [TechnicianPortalController::class, 'storeStep4'])->name('step4');
    Route::post('/step-5/{id}', [TechnicianPortalController::class, 'storeStep5'])->name('step5');
});
```

### 2. Actualizar Controlador (`TechnicianPortalController.php`)
Vas a necesitar crear métodos dedicados para cada paso. Aquí tienes la estructura básica de cómo debería verse la lógica:

```php
// Ejemplo para el Paso 1: Crea el acta como 'pending'
public function storeStep1(Request $request)
{
    // 1. Aquí validas (is_new_client, client_id, document_name_alias_text, etc.)
    $request->validate([
        'document_work_type' => 'required',
        'document_name_alias_text' => 'required',
    ]);

    // 2. Creas el cliente si es nuevo, o buscas el existente
    
    // 3. Creas el acta en estado 'pending' (Asegúrate de que tus migraciones permitan nulos en las fotos temporalmente)
    $installation = InstallationDocument::create([
        'client_id' => $clientId,
        'technical_id' => Auth::id(),
        'document_work_type' => $request->document_work_type,
        'document_name_alias_text' => $request->document_name_alias_text,
        'status' => 'pending',
    ]);

    return response()->json([
        'success' => true, 
        'document_id' => $installation->id // Fundamental devolver el ID
    ]);
}

// Ejemplo para el Paso 2: Recibe el ID y sube las fotos
public function storeStep2(Request $request, $id)
{
    $installation = InstallationDocument::findOrFail($id);
    
    $request->validate([
        'document_vehicle_front' => 'required|image|max:10240',
        // ... validar las demás fotos
    ]);

    // 1. Generar rutas
    // 2. Guardar archivos con $request->file(...)->store(...)
    // 3. Actualizar el registro: $installation->update(['document_vehicle_front' => $path, ...]);

    return response()->json(['success' => true]);
}

// Haz lo mismo para el Paso 3 (Fotos GPS) y Paso 4 (Sensores)

// Ejemplo para el Paso 5: Finalización
public function storeStep5(Request $request, $id)
{
    $installation = InstallationDocument::findOrFail($id);
    
    $installation->update([
        'document_observation_general' => $request->document_observation_general,
        'status' => 'completed',
    ]);

    return response()->json(['success' => true, 'redirect' => route('tecnico-portal.index')]);
}
```

> [!WARNING]
> Dado que en el Paso 1 estás creando el registro `InstallationDocument` pero aún no tienes las fotos, deberás asegurarte de que tu base de datos y tu modelo permitan que los campos de fotos sean `NULL` temporalmente, de lo contrario la base de datos lanzará un error de integridad. 

---

## 🎨 Fase 2: Frontend (Alpine.js y Fetch API)

### 1. Estructura General en `create.blade.php`
Vas a eliminar el único `<form>` que envuelve todo y crearás un estado global en Alpine.js que controle en qué paso estás y qué `ID` se está modificando.

```blade
<div class="space-y-6" x-data="installationWizard()">

    <!-- Barra de Progreso Visual (Opcional pero recomendada) -->
    <div class="flex gap-2 mb-6">
        <div :class="step >= 1 ? 'bg-brand-500' : 'bg-gray-200'" class="h-2 w-full rounded"></div>
        <div :class="step >= 2 ? 'bg-brand-500' : 'bg-gray-200'" class="h-2 w-full rounded"></div>
        <!-- etc... -->
    </div>

    <!-- PASO 1 -->
    <div x-show="step === 1" x-transition>
        <form @submit.prevent="submitStep1">
            <!-- Inputs del cliente y tipo de trabajo -->
            
            <button type="submit" :disabled="isLoading">Siguiente</button>
        </form>
    </div>

    <!-- PASO 2 -->
    <div x-show="step === 2" x-transition style="display: none;">
        <form @submit.prevent="submitStep2">
            <!-- Inputs de fotos del vehículo -->
            
            <button type="submit" :disabled="isLoading">Siguiente</button>
        </form>
    </div>

    <!-- Y así sucesivamente para los pasos 3, 4 y 5 -->
</div>
```

### 2. Lógica JavaScript (Alpine.js)
Agrega este bloque al final de tu vista o en un archivo JS para manejar la subida de los archivos y la navegación entre pasos sin recargar la página.

```html
<script>
    function installationWizard() {
        return {
            step: 1,
            documentId: null,
            isLoading: false,

            // Función para el Paso 1
            async submitStep1(event) {
                this.isLoading = true;
                const form = event.target;
                const formData = new FormData(form);

                try {
                    const response = await fetch('{{ route("tecnico-portal.installation.step1") }}', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    
                    if(data.success) {
                        this.documentId = data.document_id; // Guardamos el ID en memoria
                        this.step = 2; // Avanzamos al paso 2
                    } else {
                        alert('Error de validación, revisa los campos.');
                    }
                } catch (error) {
                    alert('Ocurrió un error en el servidor.');
                } finally {
                    this.isLoading = false;
                }
            },

            // Función genérica para los demás pasos (ej: Paso 2)
            async submitStep2(event) {
                this.isLoading = true;
                const form = event.target;
                const formData = new FormData(form);
                
                // La ruta ahora es dinámica porque depende de documentId
                const url = `/portal-tecnico/installation/step-2/${this.documentId}`;

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        body: formData, // FormData automáticamente maneja los input type="file"
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    
                    if(data.success) {
                        this.step = 3; // Avanzamos al paso 3
                    }
                } catch (error) {
                    console.error(error);
                } finally {
                    this.isLoading = false;
                }
            }
            // Debes hacer una función similar para submitStep3, submitStep4, y submitStep5
        }
    }
</script>
```

---

## 🚀 Resumen del Flujo de Trabajo para ti:
1. Asegúrate de que las fotos en la migración `installation_documents` tengan el atributo `->nullable()` ya que el Paso 1 creará el registro vacío de imágenes. Si no lo tienen, crea una migración para hacerlas `nullable`.
2. Separa las rutas en `web.php` como te indiqué.
3. Toma la lógica de validación actual y repártela en 5 métodos de controlador diferentes.
4. Aplica el layout de múltiples `<form>` con el objeto `installationWizard()` en la vista.
