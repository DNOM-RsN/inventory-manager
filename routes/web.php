<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\DistributionPointController;
use App\Http\Controllers\EquipmentModelController;
use App\Http\Controllers\GpsBatchController;
use App\Http\Controllers\GpsDeviceController;
use App\Http\Controllers\GpsMassUpdateController;
use App\Http\Controllers\GpsReviewController;
use App\Http\Controllers\InventoryAuditController;
use App\Http\Controllers\InventoryStockController;
use App\Http\Controllers\InventoryTransferController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SimCardBatchController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// PWA Manifest dinámico
Route::get('/manifest.json', [\App\Http\Controllers\PwaController::class, 'manifest'])->name('pwa.manifest');

// Sirve el logo de la app de forma pública (resuelve rutas de storage y public sin symlink)
Route::get('/app-logo', [\App\Http\Controllers\PwaController::class, 'serveLogo'])->name('pwa.logo');

// Ruta CSRF — limitada a 30 peticiones por minuto
Route::get('/refresh-csrf', function () {
    return csrf_token();
})->middleware('throttle:30,1')->name('csrf.refresh');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifications
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
    Route::post('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');

    // Web Push Subscriptions
    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::delete('/subscriptions', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

    // Página de Calendario
    Route::get('/calendar', function () {
        return view('pages.calender', ['title' => 'Calendar']);
    })->name('calendar');

    // Páginas de Perfil
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile');
    Route::post('/profile/avatar', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update-avatar');

    // Audit
    Route::get('/audit', [\App\Http\Controllers\AuditController::class, 'index'])->name('audit.index');

    // Páginas de Formularios
    Route::get('/form-elements', function () {
        return view('pages.form.form-elements', ['title' => 'Form Elements']);
    })->name('form-elements');

    // Páginas de Tablas DataTables
    Route::get('/basic-tables', function () {
        return view('pages.tables.basic-tables', ['title' => 'Basic Tables']);
    })->name('basic-tables');

    // Usuarios
    Route::resource('users', UserController::class);
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    // Roles de Sistema
    Route::resource('roles', RoleController::class);
    // Almacenes / Depósitos
    Route::resource('warehouses', \App\Http\Controllers\WarehouseController::class);

    // Ajustes Generales / Configuración
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');

    // API interna — limitada a 120 peticiones por minuto para prevenir abuso
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/api/global-search', [\App\Http\Controllers\GlobalSearchController::class, 'search'])->name('search.global');
        Route::get('/api/users/data', [\App\Http\Controllers\Api\UserApiController::class, 'index'])->name('api.users.data');
        Route::get('/api/materials/data', [\App\Http\Controllers\Api\MaterialApiController::class, 'index'])->name('api.materials.data');
        Route::get('/api/distribution-points/data', [\App\Http\Controllers\Api\DistributionPointApiController::class, 'index'])->name('api.distribution-points.data');
        Route::get('/api/distribution-points/{distributionPoint}/history', [\App\Http\Controllers\Api\DistributionPointApiController::class, 'history'])->name('api.distribution-points.history');
        Route::get('/api/tickets/data', [\App\Http\Controllers\Api\TicketApiController::class, 'index'])->name('api.tickets.data');
        Route::get('/api/sim-cards/batches', [\App\Http\Controllers\Api\SimCardApiController::class, 'batches'])->name('api.sim-cards.batches');
        Route::get('/api/sim-cards/{batch}/data', [\App\Http\Controllers\Api\SimCardApiController::class, 'batchSims'])->name('api.sim-cards.data');
        Route::get('/api/gps-devices/data', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'index'])->name('api.gps-devices.data');
        Route::get('/api/gps-devices/search-distribution', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'searchDistributionGps'])->name('api.gps-devices.search-distribution');
        Route::post('/api/gps-devices/search-imeis-bulk', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'searchImeisBulk'])->name('api.gps-devices.search-imeis-bulk');
        Route::get('/api/gps-devices/available-boxes', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'availableBoxes'])->name('api.gps-devices.available-boxes');
        Route::get('/api/gps-devices/by-box', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'getByBox'])->name('api.gps-devices.by-box');
        Route::get('/api/gps-devices/search-imei', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'searchImei'])->name('api.gps-devices.search-imei');
        Route::get('/api/equipment/models', [\App\Http\Controllers\Api\GpsDeviceApiController::class, 'getModelsByBrand'])->name('api.equipment.models');
        Route::get('/api/gps-devices/review/pending', [\App\Http\Controllers\Api\GpsReviewApiController::class, 'pending'])->name('api.gps-devices.review.pending');
        Route::get('/api/gps-devices/review/damaged', [\App\Http\Controllers\Api\GpsReviewApiController::class, 'damaged'])->name('api.gps-devices.review.damaged');
        Route::get('/api/gps-devices/review/unknown', [\App\Http\Controllers\Api\GpsReviewApiController::class, 'unknown'])->name('api.gps-devices.review.unknown');
        Route::get('/api/gps-devices/review/history', [\App\Http\Controllers\Api\GpsReviewApiController::class, 'history'])->name('api.gps-devices.review.history');
    });

    // Gestión de Dispositivos GPS
    Route::middleware('permission:gps_devices.view')->group(function () {
        Route::get('/gps-devices/programming', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'index'])->name('inventory.gps-devices.programming');
        Route::post('/gps-devices/programming/search-gps', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'searchGps'])->name('inventory.gps-devices.search');
        Route::post('/gps-devices/programming/autocomplete-gps', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'autocompleteGps'])->name('inventory.gps-devices.autocomplete');
        Route::post('/gps-devices/programming/search-sim', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'searchSim'])->name('inventory.sim-cards.search');
        Route::post('/gps-devices/programming/autocomplete-sim', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'autocompleteSim'])->name('inventory.sim-cards.autocomplete');
        Route::post('/gps-devices/programming/link', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'link'])->name('inventory.gps-devices.link');
        Route::get('/gps-devices/programming/draft', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'draftIndex'])->name('inventory.gps-devices.draft.index');
        Route::post('/gps-devices/programming/draft', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'draftAdd'])->name('inventory.gps-devices.draft.add');
        Route::delete('/gps-devices/programming/draft', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'draftClear'])->name('inventory.gps-devices.draft.clear');
        Route::delete('/gps-devices/programming/draft/{id}', [\App\Http\Controllers\Inventory\GpsProgrammingController::class, 'draftRemove'])->name('inventory.gps-devices.draft.remove');
        Route::get('/gps-devices/programming/history', [\App\Http\Controllers\Inventory\GpsProgrammingHistoryController::class, 'index'])->name('inventory.gps-devices.programming-history');
        Route::get('/gps-devices/programming/history/{date}/{user_id}', [\App\Http\Controllers\Inventory\GpsProgrammingHistoryController::class, 'show'])->name('inventory.gps-devices.programming-history.show');
        Route::get('/gps-devices', [GpsDeviceController::class, 'index'])->name('gps-devices.index');

        // Sincronización con Plataforma (Pulse Sync)
        Route::prefix('gps-devices/sync')->name('gps-devices.sync.')->group(function () {
            Route::get('/', [\App\Http\Controllers\GpsSyncController::class, 'index'])->name('index');
            Route::post('/preview', [\App\Http\Controllers\GpsSyncController::class, 'preview'])->name('preview');
            Route::post('/process', [\App\Http\Controllers\GpsSyncController::class, 'process'])->name('process');
        });

        // Módulo de Revisión de GPS (Técnico Interno)
        Route::get('/gps-devices/review', [GpsReviewController::class, 'index'])->name('gps-devices.review.index')->middleware('permission:gps_devices.validate');
        Route::get('/gps-devices/review/history', [GpsReviewController::class, 'history'])->name('gps-devices.review.history')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/{device}/review', [GpsReviewController::class, 'updateStatus'])->name('gps-devices.review.update')->middleware('permission:gps_devices.validate');
        Route::get('/gps-devices/review/unknown/{return_id}/register', [GpsReviewController::class, 'createUnknownRegistration'])->name('gps-devices.review.register-unknown-view')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/review/unknown/{return_id}', [GpsReviewController::class, 'registerUnknown'])->name('gps-devices.review.register-unknown')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/review/register-manual', [GpsReviewController::class, 'registerManual'])->name('gps-devices.review.register-manual')->middleware('permission:gps_devices.validate');

        Route::middleware('permission:gps_batches.view')->group(function () {
            Route::get('/gps-batches', [GpsBatchController::class, 'index'])->name('gps-batches.index');
            Route::get('/gps-batches/create', [GpsBatchController::class, 'create'])->name('gps-batches.create')->middleware('permission:gps_batches.create');
            Route::post('/gps-batches', [GpsBatchController::class, 'store'])->name('gps-batches.store')->middleware('permission:gps_batches.create');
            Route::get('/gps-batches/{gpsBatch}', [GpsBatchController::class, 'show'])->name('gps-batches.show');
            Route::get('/gps-batches/{gpsBatch}/edit', [GpsBatchController::class, 'edit'])->name('gps-batches.edit')->middleware('permission:gps_batches.edit');
            Route::put('/gps-batches/{gpsBatch}', [GpsBatchController::class, 'update'])->name('gps-batches.update')->middleware('permission:gps_batches.edit');
            Route::delete('/gps-batches/{gpsBatch}', [GpsBatchController::class, 'destroy'])->name('gps-batches.destroy')->middleware('permission:gps_batches.delete');

            Route::get('/gps-batches/{gpsBatch}/validate', [GpsBatchController::class, 'validateView'])->name('gps-batches.validate')->middleware('permission:gps_devices.validate');
            Route::post('/gps-batches/{gpsBatch}/validate-box', [GpsBatchController::class, 'validateBox'])->name('gps-batches.validate-box')->middleware('permission:gps_devices.validate');
        });
    });

    // Auditorías de Inventario (Conteos Físicos)
    Route::resource('inventory-audits', InventoryAuditController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/inventory-audits/{inventoryAudit}/scan', [InventoryAuditController::class, 'scanView'])->name('inventory-audits.scan');
    Route::post('/inventory-audits/{inventoryAudit}/scan', [InventoryAuditController::class, 'processScan'])->name('inventory-audits.scan.process');
    Route::post('/inventory-audits/{inventoryAudit}/excel', [InventoryAuditController::class, 'processExcel'])->name('inventory-audits.excel');
    Route::post('/inventory-audits/{inventoryAudit}/reconcile', [InventoryAuditController::class, 'reconcile'])->name('inventory-audits.reconcile');

    // Tarjetas SIM (Chip)
    Route::get('/sim-cards', [SimCardBatchController::class, 'index'])->name('sim-cards.index');
    Route::get('/sim-cards/create', [SimCardBatchController::class, 'create'])->name('sim-cards.create');
    Route::post('/sim-cards', [SimCardBatchController::class, 'store'])->name('sim-cards.store');
    Route::get('/sim-cards/{batch}', [SimCardBatchController::class, 'show'])->name('sim-cards.show');
    Route::get('/sim-cards/{batch}/validate', [SimCardBatchController::class, 'validateView'])->name('sim-cards.validate');
    Route::post('/sim-cards/{batch}/validate', [SimCardBatchController::class, 'validateAction'])->name('sim-cards.validate.action');
    Route::delete('/sim-cards/{batch}', [SimCardBatchController::class, 'destroy'])->name('sim-cards.destroy');

    // Módulo de Materiales
    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
    Route::resource('material-batches', \App\Http\Controllers\MaterialBatchController::class);

    // Inventario Físico (Stock) y Distribución
    Route::get('/inventory/stock', [InventoryStockController::class, 'index'])->name('inventory.stock.index');
    Route::get('/inventory/distributions', [DistributionController::class, 'index'])->name('inventory.distributions.index');
    Route::get('/inventory/distributions/create', [DistributionController::class, 'create'])->name('inventory.distributions.create');
    Route::post('/inventory/distributions', [DistributionController::class, 'store'])->name('inventory.distributions.store');
    Route::prefix('inventory/distributions/{distribution}')->name('inventory.distributions.')->group(function () {
        Route::get('/', [DistributionController::class, 'show'])->name('show');
        Route::post('/reconcile', [DistributionController::class, 'reconcile'])->name('reconcile');
        Route::post('/return-stock', [DistributionController::class, 'returnStock'])->name('returnStock');
        Route::get('/drops/create', [DistributionController::class, 'createDrop'])->name('drops.create');
        Route::post('/drops', [DistributionController::class, 'storeDrop'])->name('drops.store');
        Route::get('/export-returns', [\App\Http\Controllers\DistributionReportController::class, 'exportReturnsExcel'])->name('export-returns-excel');
        Route::get('/print', [DistributionController::class, 'printManifest'])->name('print');
    });

    Route::get('/inventory/drops/{drop}/validate', [DistributionController::class, 'validateDropView'])->name('inventory.drops.validate');
    Route::post('/inventory/drops/{drop}/confirm', [DistributionController::class, 'confirmDrop'])->name('inventory.drops.confirm');

    // Transferencias Rápidas
    Route::get('/inventory/traslados', [InventoryTransferController::class, 'index'])->name('inventory.traslados.index');
    Route::post('/inventory/traslados/process', [InventoryTransferController::class, 'process'])->name('inventory.traslados.process');

    // Módulo Técnicos
    Route::prefix('tecnicos')->name('tecnicos.')->group(function () {
        Route::get('/', [TechnicianController::class, 'index'])->name('index')->middleware('permission:users.view,tecnicos.lista');
        Route::get('/{user}', [TechnicianController::class, 'show'])->name('show');
        Route::get('/{user}/asignar', [TechnicianController::class, 'assignForm'])->name('assign')->middleware('permission:users.view,tecnicos.asignar');
        Route::post('/{user}/asignar', [TechnicianController::class, 'assignStore'])->name('assign.store')->middleware('permission:users.view,tecnicos.asignar');
        Route::post('/items/{item}/devolver', [TechnicianController::class, 'returnItem'])->name('item.return')->middleware('permission:users.view,tecnicos.asignar');
    });

    Route::get('/mi-perfil-tecnico', function () {
        return redirect()->route('tecnicos.show', auth()->user());
    })->name('tecnicos.mi-perfil');

    // Distribution Points (Ubicaciones)
    Route::resource('inventory/distribution-points', DistributionPointController::class)->names('distribution-points');
    Route::post('inventory/distribution-points/{distribution_point}/mass-transfer', [DistributionPointController::class, 'massTransfer'])->name('distribution-points.mass-transfer');

    // Marcas y Modelos de Equipos
    Route::resource('inventory/brands', BrandController::class);
    Route::resource('inventory/equipment-models', EquipmentModelController::class)->except(['show']);
    Route::get('/crm/catalogo', [EquipmentModelController::class, 'catalog'])->name('crm.catalog.index');

    // Actualización masiva de GPS
    Route::get('/inventory/gps-devices/mass-install', [GpsMassUpdateController::class, 'index'])->name('gps-devices.mass-install.index');
    Route::post('/inventory/gps-devices/mass-install', [GpsMassUpdateController::class, 'uploadInstalled'])->name('gps-devices.mass-install.process');

    // Módulo de Clientes y Ventas
    Route::resource('clients', \App\Http\Controllers\ClientController::class);
    Route::resource('contract-types', \App\Http\Controllers\ContractTypeController::class);
    Route::resource('sales', \App\Http\Controllers\SaleController::class);

    // Páginas estáticas / plantillas
    Route::get('/blank', function () {
        return view('pages.blank', ['title' => 'Blank']);
    })->name('blank');

    // Páginas de gráficos
    Route::get('/line-chart', function () {
        return view('pages.chart.line-chart', ['title' => 'Line Chart']);
    })->name('line-chart');

    Route::get('/bar-chart', function () {
        return view('pages.chart.bar-chart', ['title' => 'Bar Chart']);
    })->name('bar-chart');

    // Páginas de elementos de Interfaz (UI)
    Route::get('/alerts', function () {
        return view('pages.ui-elements.alerts', ['title' => 'Alerts']);
    })->name('alerts');

    Route::get('/avatars', function () {
        return view('pages.ui-elements.avatars', ['title' => 'Avatars']);
    })->name('avatars');

    Route::get('/badge', function () {
        return view('pages.ui-elements.badges', ['title' => 'Badges']);
    })->name('badges');

    Route::get('/buttons', function () {
        return view('pages.ui-elements.buttons', ['title' => 'Buttons']);
    })->name('buttons');

    Route::get('/image', function () {
        return view('pages.ui-elements.images', ['title' => 'Images']);
    })->name('images');

    Route::get('/videos', function () {
        return view('pages.ui-elements.videos', ['title' => 'Videos']);
    })->name('videos');

    // Documentation
    Route::prefix('docs')->name('docs.')->group(function () {
        Route::get('/', function () {
            return view('pages.docs.index', ['title' => 'Documentación']);
        })->name('index');
    });

    // ─── Módulo de Tickets (Admin/Supervisor) ─────────────────────────
    Route::prefix('gestion-tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::get('/create', [TicketController::class, 'create'])->name('create');
        Route::get('/check-plate', [TicketController::class, 'checkPlateHistory'])->name('check-plate');
        Route::post('/', [TicketController::class, 'store'])->name('store');
        Route::get('/report/pdf', [TicketController::class, 'reportPdf'])->name('report.pdf');
        Route::get('/check-index-updates', [TicketController::class, 'checkIndexUpdates'])->name('check-index-updates');
        Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');
        Route::put('/{ticket}', [TicketController::class, 'update'])->name('update');
        Route::delete('/{ticket}', [TicketController::class, 'destroy'])->name('destroy');
        Route::post('/{ticket}/message', [TicketController::class, 'addMessage'])->name('message');
        Route::delete('/{ticket}/message/{message}', [TicketController::class, 'deleteMessage'])->name('message.delete')->middleware('permission:tickets.delete_message');
        Route::post('/{ticket}/attachments', [TicketController::class, 'storeAttachment'])->name('attachments.store');
        Route::post('/{ticket}/reopen', [TicketController::class, 'reopen'])->name('reopen');
        Route::get('/{ticket}/pdf', [TicketController::class, 'generatePdf'])->name('pdf');
        Route::get('/{ticket}/check-updates', [TicketController::class, 'checkUpdates'])->name('check-updates');

        // Validación y Rechazo de Protocolos (Admin)
        Route::post('/{ticket}/validate-close', [TicketController::class, 'validateAndClose'])->name('validate_close');
        Route::post('/{ticket}/protocol/reject', [TicketController::class, 'rejectProtocol'])->name('protocol.reject');

        // Aprobación de Reemplazos de GPS (Admin)
        Route::post('/{ticket}/replacement/approve', [\App\Http\Controllers\TicketReplacementController::class, 'approve'])->name('replacement.approve');
        Route::post('/{ticket}/replacement/reject', [\App\Http\Controllers\TicketReplacementController::class, 'reject'])->name('replacement.reject');
        // Solicitud de Reemplazo de GPS (Técnico)
        Route::post('/{ticket}/replacement', [\App\Http\Controllers\TicketReplacementController::class, 'store'])->name('replacement.store');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/installations', [\App\Http\Controllers\InstallationReportController::class, 'index'])->name('installations.index');
        Route::get('/installations/export', [\App\Http\Controllers\InstallationReportController::class, 'exportBilling'])->name('installations.export');
        Route::get('/installations/export-daily', [\App\Http\Controllers\InstallationReportController::class, 'exportDaily'])->name('installations.export_daily');
        Route::post('/installations/import', [\App\Http\Controllers\InstallationReportController::class, 'importHistory'])->name('installations.import');
        Route::post('/installations/reprocess/{massLog}', [\App\Http\Controllers\InstallationReportController::class, 'reprocessLog'])->name('installations.reprocess');
        Route::get('/installations/mass-logs/{massLog}', [\App\Http\Controllers\InstallationReportController::class, 'showMassLog'])->name('installations.mass_logs.show');
        Route::get('/installations/mass-logs', [\App\Http\Controllers\InstallationReportController::class, 'massLogsData'])->name('installations.mass_logs.data_index');
        Route::get('/installations/mass-logs/{massLog}/data', [\App\Http\Controllers\InstallationReportController::class, 'massLogData'])->name('installations.mass_logs.data');
    });

    // ─── Portal del Técnico ───────────────────────────────────────────
    Route::prefix('portal-tecnico')->name('tecnico-portal.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TechnicianPortalController::class, 'index'])->name('index');
        Route::get('/check-installation-plate', [\App\Http\Controllers\TechnicianPortalController::class, 'checkInstallationPlate'])->name('check-installation-plate');
        Route::post('/generate-ticket', [\App\Http\Controllers\TechnicianPortalController::class, 'storeTicket'])->name('generate-ticket');
        Route::get('/{ticket}', [\App\Http\Controllers\TechnicianPortalController::class, 'show'])->name('show');
        Route::post('/{ticket}/protocol/start', [\App\Http\Controllers\TicketProtocolController::class, 'start'])->name('protocol.start');
        Route::post('/{ticket}/protocol/step', [\App\Http\Controllers\TicketProtocolController::class, 'storeStep'])->name('protocol.step');
    });

    // ─── Módulo Nueva Venta CRM ───────────────────────────────────────────────
    Route::prefix('crm/ventas')->name('crm.ventas.')->group(function () {
        Route::get('/crear', [\App\Http\Controllers\SalesCrmController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\SalesCrmController::class, 'store'])->name('store');
        Route::get('/buscar-placa', [\App\Http\Controllers\SalesCrmController::class, 'searchPlate'])->name('search-plate');
        Route::get('/buscar-gps', [\App\Http\Controllers\SalesCrmController::class, 'searchGps'])->name('search-gps');
        Route::get('/buscar-sim', [\App\Http\Controllers\SalesCrmController::class, 'searchSim'])->name('search-sim');
        Route::get('/autocomplete-gps', [\App\Http\Controllers\SalesCrmController::class, 'autocompleteGps'])->name('autocomplete-gps');
        Route::get('/autocomplete-sim', [\App\Http\Controllers\SalesCrmController::class, 'autocompleteSim'])->name('autocomplete-sim');
        Route::get('/autocomplete-clients', [\App\Http\Controllers\SalesCrmController::class, 'autocompleteClients'])->name('autocomplete-clients');
    });

    // ─── Módulo CRM ──────────────────────────────────────────────────────────
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Crm\ClientController::class, 'index'])->name('index');
        Route::get('/counts', [\App\Http\Controllers\Crm\ClientController::class, 'counts'])->name('counts');

        // Planes de Servicio (Usando ContractType)
        Route::resource('planes', \App\Http\Controllers\Crm\PlanController::class);
        // Contratos (Usando ClientContract)
        Route::resource('contratos', \App\Http\Controllers\Crm\ContractController::class);

        Route::get('/{client}', [\App\Http\Controllers\Crm\ClientController::class, 'show'])->name('show');
        Route::post('/{client}/status', [\App\Http\Controllers\Crm\ClientController::class, 'changeStatus'])->name('update-status');
        Route::post('/{client}/log', [\App\Http\Controllers\Crm\ClientController::class, 'addLog'])->name('add-log');
        Route::post('/{client}/credentials', [\App\Http\Controllers\Crm\ClientController::class, 'updateCredentials'])->name('update-credentials');
        Route::post('/{client}/send-payment-notification', [\App\Http\Controllers\Crm\ClientController::class, 'sendPaymentNotification'])->name('send-payment-notification');
        Route::post('/{client}/send-credentials', [\App\Http\Controllers\Crm\ClientController::class, 'sendCredentials'])->name('send-credentials');
    });

    // ─── Módulo WhatsApp (Admin) ──────────────────────────────────────
    Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WhatsappController::class, 'index'])->name('index');
        Route::put('/credentials', [\App\Http\Controllers\WhatsappController::class, 'updateCredentials'])->name('credentials.update');
        Route::post('/toggle', [\App\Http\Controllers\WhatsappController::class, 'toggleAutomation'])->name('toggle');
        Route::get('/qr-status', [\App\Http\Controllers\WhatsappController::class, 'getQrStatus'])->name('qr-status');
        Route::post('/test-message', [\App\Http\Controllers\WhatsappController::class, 'sendTestMessage'])->name('test-message');
        Route::get('/logs', [\App\Http\Controllers\WhatsappController::class, 'getLogs'])->name('logs');
        Route::post('/logout', [\App\Http\Controllers\WhatsappController::class, 'logout'])->name('logout');
        Route::post('/pairing-code', [\App\Http\Controllers\WhatsappController::class, 'requestPairingCode'])->name('pairing-code');
        Route::post('/cancel-pairing', [\App\Http\Controllers\WhatsappController::class, 'cancelPairingCode'])->name('cancel-pairing');
        Route::post('/upload-manual', [\App\Http\Controllers\WhatsappController::class, 'uploadManual'])->name('upload-manual');
    });

});

// ─── Webhooks del Bot WhatsApp (Sin autenticación web, protegidos por Token) ─
Route::prefix('api/bot')->name('api.bot.')->middleware(['throttle:60,1', 'bot-api-token'])->group(function () {
    Route::post('/webhook/message', [\App\Http\Controllers\Api\BotWebhookController::class, 'receiveMessage'])->name('webhook.message');
    Route::post('/webhook/media', [\App\Http\Controllers\Api\BotWebhookController::class, 'receiveMedia'])->name('webhook.media');
    Route::post('/webhook/status', [\App\Http\Controllers\Api\BotWebhookController::class, 'updateStatus'])->name('webhook.status');
});

// Páginas de error (Públicas)
Route::get('/error-404', function () {
    return view('pages.errors.error-404', ['title' => 'Error 404']);
})->name('error-404');
