<?php

use App\Http\Controllers\AccessoryBatchController;
use App\Http\Controllers\AccessoryController;
use App\Http\Controllers\AccessoryTypeController;
use App\Http\Controllers\Api\AccessoryTypeApiController;
use App\Http\Controllers\Api\BotWebhookController;
use App\Http\Controllers\Api\DistributionPointApiController;
use App\Http\Controllers\Api\GpsDeviceApiController;
use App\Http\Controllers\Api\GpsReviewApiController;
use App\Http\Controllers\Api\MaterialApiController;
use App\Http\Controllers\Api\SimCardApiController;
use App\Http\Controllers\Api\TicketApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientInstallationReportController;
use App\Http\Controllers\CommissionReportController;
use App\Http\Controllers\ContractTypeController;
use App\Http\Controllers\Crm\ContractController;
use App\Http\Controllers\Crm\PaymentController;
use App\Http\Controllers\Crm\PlanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\DistributionPointController;
use App\Http\Controllers\DistributionReportController;
use App\Http\Controllers\EquipmentModelController;
use App\Http\Controllers\GlobalInventoryController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\GpsBatchController;
use App\Http\Controllers\GpsDeviceController;
use App\Http\Controllers\GpsMassUpdateController;
use App\Http\Controllers\GpsReviewController;
use App\Http\Controllers\GpsSyncController;
use App\Http\Controllers\InstallationDocumentController;
use App\Http\Controllers\InstallationReportController;
use App\Http\Controllers\Inventory\GpsProgrammingController;
use App\Http\Controllers\Inventory\GpsProgrammingHistoryController;
use App\Http\Controllers\InventoryAuditController;
use App\Http\Controllers\InventoryStockController;
use App\Http\Controllers\InventoryTransferController;
use App\Http\Controllers\MaterialBatchController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesCrmController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SimCardBatchController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\TechnicianPortalController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketProtocolController;
use App\Http\Controllers\TicketReplacementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// PWA Manifest dinámico
Route::get('/manifest.json', [PwaController::class, 'manifest'])->name('pwa.manifest');

// Sirve el logo de la app de forma pública (resuelve rutas de storage y public sin symlink)
Route::get('/app-logo', [PwaController::class, 'serveLogo'])->name('pwa.logo');

// Ruta CSRF — limitada a 30 peticiones por minuto
Route::get('/refresh-csrf', function () {
    return csrf_token();
})->middleware('throttle:30,1')->name('csrf.refresh');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifications
    Route::get('/notificaciones', [NotificationController::class, 'page'])->name('notifications.page');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');

    // Web Push Subscriptions
    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::delete('/subscriptions', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

    // Página de Calendario
    Route::get('/calendar', function () {
        return view('pages.calender', ['title' => 'Calendar']);
    })->name('calendar');

    // Páginas de Perfil
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile/avatar', [ProfileController::class, 'update'])->name('profile.update-avatar');

    // Audit
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    // Usuarios
    Route::resource('users', UserController::class);
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    // Roles de Sistema
    Route::resource('roles', RoleController::class);
    // Almacenes / Depósitos
    Route::resource('warehouses', WarehouseController::class);

    // Ajustes Generales / Configuración
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // API interna — limitada a 120 peticiones por minuto para prevenir abuso
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/api/global-search', [GlobalSearchController::class, 'search'])->name('search.global');
        Route::get('/api/users/data', [UserApiController::class, 'index'])->name('api.users.data');
        Route::get('/api/materials/data', [MaterialApiController::class, 'index'])->name('api.materials.data');
        Route::get('/api/accessory-types/data', [AccessoryTypeApiController::class, 'index'])->name('api.accessory-types.data');
        Route::get('/api/distribution-points/data', [DistributionPointApiController::class, 'index'])->name('api.distribution-points.data');
        Route::get('/api/distribution-points/{distributionPoint}/history', [DistributionPointApiController::class, 'history'])->name('api.distribution-points.history');
        Route::get('/api/tickets/data', [TicketApiController::class, 'index'])->name('api.tickets.data');
        Route::get('/api/sim-cards/batches', [SimCardApiController::class, 'batches'])->name('api.sim-cards.batches');
        Route::get('/api/sim-cards/{batch}/data', [SimCardApiController::class, 'batchSims'])->name('api.sim-cards.data');
        Route::get('/api/gps-devices/data', [GpsDeviceApiController::class, 'index'])->name('api.gps-devices.data');
        Route::get('/api/gps-devices/search-distribution', [GpsDeviceApiController::class, 'searchDistributionGps'])->name('api.gps-devices.search-distribution');
        Route::post('/api/gps-devices/search-imeis-bulk', [GpsDeviceApiController::class, 'searchImeisBulk'])->name('api.gps-devices.search-imeis-bulk');
        Route::get('/api/gps-devices/available-boxes', [GpsDeviceApiController::class, 'availableBoxes'])->name('api.gps-devices.available-boxes');
        Route::get('/api/gps-devices/by-box', [GpsDeviceApiController::class, 'getByBox'])->name('api.gps-devices.by-box');
        Route::get('/api/gps-devices/search-imei', [GpsDeviceApiController::class, 'searchImei'])->name('api.gps-devices.search-imei');
        Route::get('/api/equipment/models', [GpsDeviceApiController::class, 'getModelsByBrand'])->name('api.equipment.models');
        Route::get('/api/gps-devices/review/pending', [GpsReviewApiController::class, 'pending'])->name('api.gps-devices.review.pending');
        Route::get('/api/gps-devices/review/damaged', [GpsReviewApiController::class, 'damaged'])->name('api.gps-devices.review.damaged');
        Route::get('/api/gps-devices/review/unknown', [GpsReviewApiController::class, 'unknown'])->name('api.gps-devices.review.unknown');
        Route::get('/api/gps-devices/review/history', [GpsReviewApiController::class, 'history'])->name('api.gps-devices.review.history');
    });

    // Gestión de Dispositivos GPS
    Route::middleware('permission:gps_devices.view')->group(function () {
        Route::get('/gps-devices/programming', [GpsProgrammingController::class, 'index'])->name('inventory.gps-devices.programming');
        Route::post('/gps-devices/programming/search-gps', [GpsProgrammingController::class, 'searchGps'])->name('inventory.gps-devices.search');
        Route::post('/gps-devices/programming/autocomplete-gps', [GpsProgrammingController::class, 'autocompleteGps'])->name('inventory.gps-devices.autocomplete');
        Route::post('/gps-devices/programming/search-sim', [GpsProgrammingController::class, 'searchSim'])->name('inventory.sim-cards.search');
        Route::post('/gps-devices/programming/autocomplete-sim', [GpsProgrammingController::class, 'autocompleteSim'])->name('inventory.sim-cards.autocomplete');
        Route::post('/gps-devices/programming/link', [GpsProgrammingController::class, 'link'])->name('inventory.gps-devices.link');
        Route::post('/gps-devices/programming/mass-link', [GpsProgrammingController::class, 'massLink'])->name('inventory.gps-devices.mass-link');
        Route::get('/gps-devices/programming/draft', [GpsProgrammingController::class, 'draftIndex'])->name('inventory.gps-devices.draft.index');
        Route::post('/gps-devices/programming/draft', [GpsProgrammingController::class, 'draftAdd'])->name('inventory.gps-devices.draft.add');
        Route::delete('/gps-devices/programming/draft', [GpsProgrammingController::class, 'draftClear'])->name('inventory.gps-devices.draft.clear');
        Route::delete('/gps-devices/programming/draft/{id}', [GpsProgrammingController::class, 'draftRemove'])->name('inventory.gps-devices.draft.remove');
        Route::get('/gps-devices/programming/history', [GpsProgrammingHistoryController::class, 'index'])->name('inventory.gps-devices.programming-history');
        Route::get('/gps-devices/programming/history/{date}/{user_id}', [GpsProgrammingHistoryController::class, 'show'])->name('inventory.gps-devices.programming-history.show');
        Route::get('/gps-devices', [GpsDeviceController::class, 'index'])->name('gps-devices.index');

        // Sincronización con Plataforma (Pulse Sync)
        Route::prefix('gps-devices/sync')->name('gps-devices.sync.')->group(function () {
            Route::get('/', [GpsSyncController::class, 'index'])->name('index');
            Route::post('/preview', [GpsSyncController::class, 'preview'])->name('preview');
            Route::post('/process', [GpsSyncController::class, 'process'])->name('process');
        });

        // Módulo de Revisión de GPS (Técnico Interno)
        Route::get('/gps-devices/review', [GpsReviewController::class, 'index'])->name('gps-devices.review.index')->middleware('permission:gps_devices.validate');
        Route::get('/gps-devices/review/history', [GpsReviewController::class, 'history'])->name('gps-devices.review.history')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/{device}/review', [GpsReviewController::class, 'updateStatus'])->name('gps-devices.review.update')->middleware('permission:gps_devices.validate');
        Route::get('/gps-devices/review/unknown/{return_id}/register', [GpsReviewController::class, 'createUnknownRegistration'])->name('gps-devices.review.register-unknown-view')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/review/unknown/{return_id}', [GpsReviewController::class, 'registerUnknown'])->name('gps-devices.review.register-unknown')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/review/register-manual', [GpsReviewController::class, 'registerManual'])->name('gps-devices.review.register-manual')->middleware('permission:gps_devices.validate');
        Route::post('/gps-devices/review/register-massive', [GpsReviewController::class, 'registerMassive'])->name('gps-devices.review.register-massive')->middleware('permission:gps_devices.validate');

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

    // Tareas
    Route::post('tasks/{task}/return-leftovers', [TaskController::class, 'returnLeftovers'])->name('tasks.return-leftovers');
    Route::get('tasks/client-inventory/{client}', [TaskController::class, 'getClientInventory'])->name('tasks.client-inventory');
    Route::resource('tasks', TaskController::class);

    // Inventario Global
    Route::get('global-inventory', [GlobalInventoryController::class, 'index'])->name('global-inventory.index');

    Route::resource('material-batches', MaterialBatchController::class);

    // Módulo de Accesorios
    Route::resource('accessory-types', AccessoryTypeController::class)->except(['show']);
    Route::resource('accessory-batches', AccessoryBatchController::class)->except(['edit', 'update']);
    Route::resource('accessories', AccessoryController::class)->only(['index']);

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
        Route::get('/export-returns', [DistributionReportController::class, 'exportReturnsExcel'])->name('export-returns-excel');
        Route::get('/export-excel', [DistributionController::class, 'exportExcel'])->name('export-excel');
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
    Route::redirect('distribution-points', '/inventory/distribution-points');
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
    Route::get('clients/data', [ClientController::class, 'data'])->name('clients.data');
    Route::resource('clients', ClientController::class);
    Route::resource('contract-types', ContractTypeController::class);
    Route::resource('sales', SaleController::class);
    Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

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
        Route::put('/{ticket}/message/{message}', [TicketController::class, 'updateMessage'])->name('message.update');
        Route::post('/{ticket}/attachments', [TicketController::class, 'storeAttachment'])->name('attachments.store');
        Route::post('/{ticket}/reopen', [TicketController::class, 'reopen'])->name('reopen');
        Route::get('/{ticket}/pdf', [TicketController::class, 'generatePdf'])->name('pdf');
        Route::get('/{ticket}/check-updates', [TicketController::class, 'checkUpdates'])->name('check-updates');

        // Validación y Rechazo de Protocolos (Admin)
        Route::post('/{ticket}/validate-close', [TicketController::class, 'validateAndClose'])->name('validate_close');
        Route::post('/{ticket}/protocol/reject', [TicketController::class, 'rejectProtocol'])->name('protocol.reject');
        Route::put('/{ticket}/protocol/comment/{field}', [TicketController::class, 'updateProtocolComment'])->name('protocol.comment.update');

        // Aprobación de Reemplazos de GPS (Admin)
        Route::post('/{ticket}/replacement/approve', [TicketReplacementController::class, 'approve'])->name('replacement.approve');
        Route::post('/{ticket}/replacement/reject', [TicketReplacementController::class, 'reject'])->name('replacement.reject');
        // Solicitud de Reemplazo de GPS (Técnico)
        Route::post('/{ticket}/replacement', [TicketReplacementController::class, 'store'])->name('replacement.store');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/commissions', [CommissionReportController::class, 'index'])->name('commissions.index');
        Route::post('/commissions/{commission}/pay', [CommissionReportController::class, 'markAsPaid'])->name('commissions.pay');

        Route::get('/installations', [InstallationReportController::class, 'index'])->name('installations.index');
        Route::get('/installations/export', [InstallationReportController::class, 'exportBilling'])->name('installations.export');
        Route::get('/installations/export-daily', [InstallationReportController::class, 'exportDaily'])->name('installations.export_daily');
        Route::post('/installations/import', [InstallationReportController::class, 'importHistory'])->name('installations.import');
        Route::post('/installations/reprocess/{massLog}', [InstallationReportController::class, 'reprocessLog'])->name('installations.reprocess');
        Route::get('/installations/mass-logs/{massLog}', [InstallationReportController::class, 'showMassLog'])->name('installations.mass_logs.show');
        Route::get('/installations/mass-logs', [InstallationReportController::class, 'massLogsData'])->name('installations.mass_logs.data_index');
        Route::get('/installations/mass-logs/{massLog}/data', [InstallationReportController::class, 'massLogData'])->name('installations.mass_logs.data');

        // Client Installations Report
        Route::get('/client-installations', [ClientInstallationReportController::class, 'index'])->name('client-installations.index');
        Route::get('/client-installations/{client}', [ClientInstallationReportController::class, 'show'])->name('client-installations.show');

        // Sales Report
        Route::get('/sales', [SalesReportController::class, 'index'])->name('sales.index');
        Route::get('/sales/export', [SalesReportController::class, 'export'])->name('sales.export');
    });

    // ─── Portal del Técnico ───────────────────────────────────────────
    Route::prefix('portal-tecnico')->name('tecnico-portal.')->group(function () {
        Route::get('/', [TechnicianPortalController::class, 'index'])->name('index');
        Route::get('/tickets', [TechnicianPortalController::class, 'tickets'])->name('tickets');
        Route::get('/installations', [TechnicianPortalController::class, 'installationsIndex'])->name('installations')->middleware('can:tecnico_installations.view');
        Route::get('/installations-data', [TechnicianPortalController::class, 'installationsData'])->name('installations.data')->middleware('can:tecnico_installations.view');
        Route::get('/commissions', [TechnicianPortalController::class, 'commissions'])->name('commissions');

        // Tareas del Técnico
        Route::get('/tasks', [TechnicianPortalController::class, 'tasksIndex'])->name('tasks.index');
        Route::get('/tasks/{task}', [TechnicianPortalController::class, 'tasksShow'])->name('tasks.show');
        Route::post('/tasks/{task}/report', [TechnicianPortalController::class, 'tasksReportUsage'])->name('tasks.report');
        Route::get('/check-installation-plate', [TechnicianPortalController::class, 'checkInstallationPlate'])->name('check-installation-plate');
        Route::post('/generate-ticket', [TechnicianPortalController::class, 'storeTicket'])->name('generate-ticket');
        Route::get('/installation', [TechnicianPortalController::class, 'createInstallation'])->name('installation.create');
        Route::post('/installation', [TechnicianPortalController::class, 'storeInstallation'])->name('installation.store');
        Route::get('/{ticket}', [TechnicianPortalController::class, 'show'])->name('show');
        Route::post('/{ticket}/protocol/start', [TicketProtocolController::class, 'start'])->name('protocol.start');
        Route::post('/{ticket}/protocol/step', [TicketProtocolController::class, 'storeStep'])->name('protocol.step');
    });

    // ─── 3. Módulo de Instalaciones (Portal Técnico) ──────────────────
    Route::prefix('portal-tecnico/installation')
        ->name('tecnico-portal.installation.')
        ->middleware('can:tecnico_installations.create')
        ->group(function () {
            Route::get('/', [TechnicianPortalController::class, 'createInstallation'])->name('create');
            Route::get('/{installation}/show', [TechnicianPortalController::class, 'showInstallation'])->name('show');
            Route::get('/{installation}/edit', [TechnicianPortalController::class, 'editInstallation'])->name('edit');
            Route::put('/{installation}', [TechnicianPortalController::class, 'updateInstallation'])->name('update');

            // Endpoints AJAX nuevos para Validación y Monitoreo (Paso 1)
            Route::get('/clients-by-type', [TechnicianPortalController::class, 'clientsByType'])->name('clients-by-type');
            Route::get('/client-units', [TechnicianPortalController::class, 'clientUnits'])->name('client-units');
            Route::post('/check-imei', [TechnicianPortalController::class, 'checkImeiAvailability'])->name('check-imei');
            Route::get('/check-monitoring-auth/{id}', [TechnicianPortalController::class, 'checkMonitoringAuth'])->name('check-monitoring-auth');

            // Rutas del Wizard (AJAX)
            Route::post('/step-1', [TechnicianPortalController::class, 'faseOneDocument'])->name('step1');
            Route::post('/step-2/{id}', [TechnicianPortalController::class, 'faseTwoDocument'])->name('step2');
            Route::post('/step-3/{id}', [TechnicianPortalController::class, 'faseThreeDocument'])->name('step3');
            Route::post('/step-4/{id}', [TechnicianPortalController::class, 'faseFourDocument'])->name('step4');
            Route::post('/step-5/{id}', [TechnicianPortalController::class, 'faseFiveDocument'])->name('step5');
            Route::post('/step-6/{id}', [TechnicianPortalController::class, 'faseSixDocument'])->name('step6');
            Route::post('/step-7/{id}', [TechnicianPortalController::class, 'faseSevenDocument'])->name('step7');
            Route::post('/step-8/{id}', [TechnicianPortalController::class, 'faseEightDocument'])->name('step8');
            Route::post('/step-9/{id}', [TechnicianPortalController::class, 'faseNineDocument'])->name('step9');
            Route::post('/step-10/{id}', [TechnicianPortalController::class, 'faseTenDocument'])->name('step10');
            Route::post('/step-11/{id}', [TechnicianPortalController::class, 'faseElevenDocument'])->name('step11');
            Route::delete('/sensor/{id}', [TechnicianPortalController::class, 'deleteSensor'])->name('sensor.delete');

            // ─── Wizard Ligero de Revisiones / Mantenimientos ───
            Route::get('/revision', [TechnicianPortalController::class, 'createRevision'])->name('revision.create');
            Route::post('/revision/step-1', [TechnicianPortalController::class, 'revisionStepOne'])->name('revision.step1');
            Route::post('/revision/step-2/{id}', [TechnicianPortalController::class, 'revisionStepTwo'])->name('revision.step2');
            Route::post('/revision/step-3/{id}', [TechnicianPortalController::class, 'revisionStepThree'])->name('revision.step3');
            Route::post('/revision/step-4/{id}', [TechnicianPortalController::class, 'revisionStepFour'])->name('revision.step4');
            Route::delete('/{installation}/delete-pending', [TechnicianPortalController::class, 'deletePendingInstallation'])->name('delete-pending');
        });

    // ─── 4. Módulo Backoffice Actas de Instalación (Monitoreo/Admins) ────
    Route::prefix('admin-installations')->name('installation-documents.')->group(function () {
        Route::get('/', [InstallationDocumentController::class, 'index'])->name('index');
        Route::get('/data', [InstallationDocumentController::class, 'data'])->name('data');
        Route::get('/stats', [InstallationDocumentController::class, 'stats'])->name('stats');
        Route::get('/{installation}', [InstallationDocumentController::class, 'show'])->name('show');
        Route::get('/{installation}/pdf', [InstallationDocumentController::class, 'downloadPdf'])->name('pdf');
        Route::post('/{installation}/authorize', [InstallationDocumentController::class, 'authorizeInstallation'])->name('authorize');
        Route::delete('/{installation}/reject', [InstallationDocumentController::class, 'rejectInstallation'])->name('reject');
        // Admin management routes
        Route::get('/{installation}/edit', [InstallationDocumentController::class, 'edit'])->name('edit');
        Route::put('/{installation}', [InstallationDocumentController::class, 'update'])->name('update');
        Route::post('/{installation}/close', [InstallationDocumentController::class, 'close'])->name('close');
        Route::post('/{installation}/reassign', [InstallationDocumentController::class, 'reassign'])->name('reassign');
        Route::delete('/{installation}', [InstallationDocumentController::class, 'destroy'])->name('destroy');
    });

    // ─── Módulo Nueva Venta CRM ───────────────────────────────────────────────
    Route::prefix('crm/ventas')->name('crm.ventas.')->group(function () {
        Route::get('/crear', [SalesCrmController::class, 'create'])->name('create');
        Route::post('/', [SalesCrmController::class, 'store'])->name('store');
        Route::get('/buscar-placa', [SalesCrmController::class, 'searchPlate'])->name('search-plate');
        Route::get('/buscar-gps', [SalesCrmController::class, 'searchGps'])->name('search-gps');
        Route::get('/buscar-sim', [SalesCrmController::class, 'searchSim'])->name('search-sim');
        Route::get('/autocomplete-gps', [SalesCrmController::class, 'autocompleteGps'])->name('autocomplete-gps');
        Route::get('/autocomplete-sim', [SalesCrmController::class, 'autocompleteSim'])->name('autocomplete-sim');
        Route::get('/autocomplete-clients', [SalesCrmController::class, 'autocompleteClients'])->name('autocomplete-clients');
    });

    // ─── Módulo CRM ──────────────────────────────────────────────────────────
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/', [App\Http\Controllers\Crm\ClientController::class, 'index'])->name('index');
        Route::get('/counts', [App\Http\Controllers\Crm\ClientController::class, 'counts'])->name('counts');

        // Planes de Servicio (Usando ContractType)
        Route::resource('planes', PlanController::class);
        // Contratos (Usando ClientContract)
        Route::post('contratos/{contrato}/payment', [PaymentController::class, 'store'])->name('contratos.payment.store');
        Route::post('contratos/{contrato}/cancel', [ContractController::class, 'cancel'])->name('contratos.cancel');
        Route::get('contratos/{contrato}/renew', [ContractController::class, 'renew'])->name('contratos.renew');
        Route::post('contratos/{contrato}/renew', [ContractController::class, 'postRenew'])->name('contratos.renew.post');
        Route::get('contratos/{contrato}/edit', [ContractController::class, 'edit'])->name('contratos.edit');
        Route::put('contratos/{contrato}', [ContractController::class, 'update'])->name('contratos.update');
        Route::get('contratos/{contrato}', [ContractController::class, 'show'])->name('contratos.show');
        Route::get('contratos', function () {
            return redirect()->route('crm.index');
        })->name('contratos.index');

        Route::get('/{client}', [App\Http\Controllers\Crm\ClientController::class, 'show'])->name('show');
        Route::post('/{client}/status', [App\Http\Controllers\Crm\ClientController::class, 'changeStatus'])->name('update-status');
        Route::post('/{client}/log', [App\Http\Controllers\Crm\ClientController::class, 'addLog'])->name('add-log');
        Route::post('/{client}/credentials', [App\Http\Controllers\Crm\ClientController::class, 'updateCredentials'])->name('update-credentials');
        Route::post('/{client}/send-payment-notification', [App\Http\Controllers\Crm\ClientController::class, 'sendPaymentNotification'])->name('send-payment-notification');
        Route::post('/{client}/send-credentials', [App\Http\Controllers\Crm\ClientController::class, 'sendCredentials'])->name('send-credentials');
    });

    // ─── Módulo WhatsApp (Admin) ──────────────────────────────────────
    Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', [WhatsappController::class, 'index'])->name('index');
        Route::put('/credentials', [WhatsappController::class, 'updateCredentials'])->name('credentials.update');
        Route::post('/toggle', [WhatsappController::class, 'toggleAutomation'])->name('toggle');
        Route::get('/qr-status', [WhatsappController::class, 'getQrStatus'])->name('qr-status');
        Route::post('/test-message', [WhatsappController::class, 'sendTestMessage'])->name('test-message');
        Route::get('/logs', [WhatsappController::class, 'getLogs'])->name('logs');
        Route::post('/logout', [WhatsappController::class, 'logout'])->name('logout');
        Route::post('/pairing-code', [WhatsappController::class, 'requestPairingCode'])->name('pairing-code');
        Route::post('/cancel-pairing', [WhatsappController::class, 'cancelPairingCode'])->name('cancel-pairing');
        Route::post('/upload-manual', [WhatsappController::class, 'uploadManual'])->name('upload-manual');

        // ─── CRMCC Multi-Sesión & Cuentas ──────────────────────────────────
        Route::post('/accounts', [WhatsappController::class, 'storeAccount'])->name('accounts.store');
        Route::delete('/accounts/{account}', [WhatsappController::class, 'destroyAccount'])->name('accounts.destroy');
        Route::post('/accounts/{account}/start', [WhatsappController::class, 'startAccountSession'])->name('accounts.start');
        Route::get('/accounts/{account}/status', [WhatsappController::class, 'getAccountStatus'])->name('accounts.status');
        Route::post('/accounts/{account}/pairing-code', [WhatsappController::class, 'requestAccountPairingCode'])->name('accounts.pairing-code');
        Route::post('/accounts/{account}/logout', [WhatsappController::class, 'logoutAccount'])->name('accounts.logout');

        // ─── CRMCC Plantillas Spintax ─────────────────────────────────────
        Route::post('/templates', [WhatsappController::class, 'storeTemplate'])->name('templates.store');
        Route::put('/templates/{template}', [WhatsappController::class, 'updateTemplate'])->name('templates.update');
        Route::delete('/templates/{template}', [WhatsappController::class, 'destroyTemplate'])->name('templates.destroy');
        Route::post('/templates/preview', [WhatsappController::class, 'previewTemplate'])->name('templates.preview');

        // ─── CRMCC Configuración de IA ────────────────────────────────────
        Route::post('/ai-settings', [WhatsappController::class, 'updateAiSettings'])->name('ai-settings.update');

        // ─── CRMCC Bandeja de Entrada / Live Chat CRM ─────────────────────
        Route::get('/chats/list', [WhatsappController::class, 'getChatsList'])->name('chats.list');
        Route::get('/chats/{chat}/messages', [WhatsappController::class, 'getChatMessages'])->name('chats.messages');
        Route::post('/chats/{chat}/reply', [WhatsappController::class, 'sendChatReply'])->name('chats.reply');
        Route::post('/chats/{chat}/typing', [WhatsappController::class, 'sendChatTyping'])->name('chats.typing');
        Route::post('/chats/{chat}/toggle-ai', [WhatsappController::class, 'toggleChatAi'])->name('chats.toggle-ai');
        Route::post('/chats/{chat}/toggle-status', [WhatsappController::class, 'toggleChatStatus'])->name('chats.toggle-status');

        // ─── CRMCC Ficha de Clientes & Seguimientos en Chat ───────────────
        Route::post('/chats/{chat}/create-client', [WhatsappController::class, 'createAndAssignClient'])->name('chats.create-client');
        Route::post('/chats/{chat}/assign-client', [WhatsappController::class, 'assignExistingClient'])->name('chats.assign-client');
        Route::post('/clients/{client}/crm-status', [WhatsappController::class, 'updateClientCrmStatus'])->name('clients.crm-status');
        Route::post('/clients/{client}/update', [WhatsappController::class, 'updateClient'])->name('clients.update-data');
        Route::post('/clients/{client}/credentials', [WhatsappController::class, 'saveClientCredentials'])->name('clients.credentials');
        Route::post('/chats/{chat}/followups', [WhatsappController::class, 'scheduleFollowup'])->name('chats.followup.store');
        Route::post('/chats/{chat}/quick-double-followup', [WhatsappController::class, 'scheduleDoubleFollowup'])->name('chats.followup.double');
        Route::delete('/followups/{followup}', [WhatsappController::class, 'cancelFollowup'])->name('followups.cancel');
        Route::post('/followups/{followup}/send-now', [WhatsappController::class, 'sendFollowupNow'])->name('followups.send-now');
    });

});

// ─── Webhooks del Bot WhatsApp (Sin autenticación web, protegidos por Token) ─
Route::prefix('api/bot')->name('api.bot.')->middleware(['throttle:60,1', 'bot-api-token'])->group(function () {
    Route::post('/webhook/message', [BotWebhookController::class, 'receiveMessage'])->name('webhook.message');
    Route::post('/webhook/media', [BotWebhookController::class, 'receiveMedia'])->name('webhook.media');
    Route::post('/webhook/status', [BotWebhookController::class, 'updateStatus'])->name('webhook.status');
});

// Páginas de error (Públicas)
Route::get('/error-404', function () {
    return view('pages.errors.error-404', ['title' => 'Error 404']);
})->name('error-404');
