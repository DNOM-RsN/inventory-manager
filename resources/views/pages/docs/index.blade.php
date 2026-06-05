@extends('layouts.app')

@section('content')
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Navigation Sidebar (Internal) -->
        <aside class="w-full lg:w-72 flex-shrink-0">
            <div
                class="sticky top-24 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-6 px-3">Navegación</h3>
                <nav class="space-y-1">
                    <a href="#introduccion"
                        class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                        <span
                            class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">info</span>
                        Introducción
                    </a>
                    <a href="#instalacion"
                        class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                        <span
                            class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">terminal</span>
                        Instalación
                    </a>

                    <div class="pt-6 mt-6 border-t border-gray-100 dark:border-gray-800">
                        <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4 px-3">Módulos Core</h3>
                        <a href="#dashboard" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">dashboard</span> Dashboard
                        </a>
                        <a href="#operaciones" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">settings_suggest</span> Operaciones Técnico
                        </a>
                        <a href="#inventario-log" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">local_shipping</span> Logística & Stock
                        </a>
                        <a href="#tickets" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">confirmation_number</span> Tickets
                        </a>
                        <a href="#portal-tecnico" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">engineering</span> Portal Técnico
                        </a>
                        <a href="#comunicaciones" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">forum</span> Comunicaciones & Bot
                        </a>
                    </div>

                    <div class="pt-6 mt-6 border-t border-gray-100 dark:border-gray-800">
                        <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4 px-3">Administración</h3>
                        <a href="#usuarios" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">group</span> Usuarios & Roles
                        </a>
                        <a href="#ventas" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">shopping_cart</span> Ventas
                        </a>
                        <a href="#audit" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">history</span> Auditoría
                        </a>
                        <a href="#settings" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">settings</span> Ajustes
                        </a>
                        <a href="#api" class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span class="material-symbols-outlined mr-3 text-lg">api</span> API Integración
                        </a>
                    </div>
                </nav>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 max-w-5xl">
            <div class="prose prose-slate dark:prose-invert max-w-none bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-8 lg:p-12 shadow-sm">

                <header class="mb-12 pb-12 border-b border-gray-100 dark:border-gray-800">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400 text-xs font-bold uppercase tracking-wider mb-6">
                        Documentación de Sistema
                    </div>
                    <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 dark:text-white mb-6 tracking-tight">Manual de Usuario</h1>
                    <p class="text-xl text-gray-500 dark:text-gray-400 leading-relaxed max-w-3xl">
                        Guía completa para la administración y operación de la plataforma de inventarios.
                    </p>
                </header>

                <!-- Dashboard -->
                <section id="dashboard" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">1</span>
                        Dashboard Inteligente
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-400 mb-8">
                        El Dashboard proporciona una visión analítica del estado actual de la empresa. Incluye métricas de inventario, gráficos de distribución y alertas de soporte.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/dashboard.png') }}" alt="Dashboard" class="w-full">
                    </div>
                </section>

                <!-- Operaciones Técnicas -->
                <section id="operaciones" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">2</span>
                        Operaciones de Equipamiento
                    </h2>

                    <div class="space-y-12">
                        <!-- Recepción -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Recepción de Equipos</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Módulo para el ingreso físico de unidades al laboratorio. Permite registrar el estado inicial y los accesorios con los que llega cada dispositivo.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg">
                                <img src="{{ asset('images/docs/gps-reception.png') }}" alt="Recepción GPS" class="w-full">
                            </div>
                        </div>

                        <!-- Revisión -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Revisión Técnica (QA)</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Proceso de validación funcional de los equipos. Aquí se determina si el equipo está apto para instalación, requiere reparación o debe ser descartado.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg mb-6">
                                <img src="{{ asset('images/docs/gps-review.png') }}" alt="Revisión GPS" class="w-full">
                            </div>
                            <div class="bg-brand-50 dark:bg-brand-500/5 p-6 rounded-xl border border-brand-100 dark:border-brand-500/20">
                                <h4 class="font-bold text-brand-900 dark:text-brand-300 text-lg flex items-center gap-2 mb-3">
                                    <span class="material-symbols-outlined">qr_code_scanner</span> Registro Manual de GPS
                                </h4>
                                <p class="text-sm text-brand-800 dark:text-brand-200 leading-relaxed">
                                    Nuevo botón para registrar dispositivos GPS que no están en la base de datos. Permite escanear el IMEI con cámara o ingresarlo manualmente, seleccionar marca, modelo y almacén. Valida que el IMEI no sea duplicado antes de registrar.
                                </p>
                            </div>
                        </div>

                        <!-- Programación -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Programación y Vinculación</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Módulo crítico donde se vincula el IMEI del GPS con la SIM Card y se configura la IP/Puerto de comunicación con el servidor central.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg mb-6">
                                <img src="{{ asset('images/docs/gps-programming.png') }}" alt="Programación GPS" class="w-full">
                            </div>
                            <div class="bg-orange-50 dark:bg-orange-500/5 p-6 rounded-xl border border-orange-100 dark:border-orange-500/20">
                                <h4 class="font-bold text-orange-900 dark:text-orange-300 text-lg flex items-center gap-2 mb-3">
                                    <span class="material-symbols-outlined">save_as</span> Borradores de Programación
                                </h4>
                                <p class="text-sm text-orange-800 dark:text-orange-200 leading-relaxed">
                                    Si el proceso de programación es interrumpido o falta un dato, el sistema guarda un <strong>Borrador (Draft)</strong> de forma automática, permitiendo reanudar la vinculación en cualquier momento sin perder progreso.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Inventario y Logística -->
                <section id="inventario-log" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">3</span>
                        Logística & Existencias
                    </h2>

                    <div class="space-y-12">
                        <!-- Stock -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Existencias (Stock Real)</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Visualización en tiempo real de todo el inventario disponible, clasificado por estado (Nuevo, Usado, Reparado) y ubicación.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg">
                                <img src="{{ asset('images/docs/inventory-stock.png') }}" alt="Stock de Inventario" class="w-full">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <!-- Almacenes -->
                            <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                                <h4 class="font-bold mb-3">Ubicaciones (Almacenes)</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Gestión de depósitos físicos donde se resguarda la mercadería.</p>
                                <img src="{{ asset('images/docs/warehouses.png') }}" alt="Almacenes" class="rounded-lg shadow">
                            </div>

                            <!-- Puntos de Distribución -->
                            <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                                <h4 class="font-bold mb-3">Puntos de Distribución</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Centros logísticos secundarios o técnicos asignados para despacho.</p>
                                <img src="{{ asset('images/docs/distribution-points.png') }}" alt="Puntos de Distribución" class="rounded-lg shadow">
                            </div>
                        </div>
                        
                        <!-- SIM Batches -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Lotes de SIM Cards (Batches)</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Módulo para la carga masiva y administración de conectividad. Incluye métricas visuales para comparar las unidades vinculadas contra el stock libre del lote, y utiliza validación de permisos estricta.</p>
                        </div>

                        <!-- Distribución -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Distribución y Despachos</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Control de salida de equipos mediante manifiestos de despacho con firma digital.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg">
                                <img src="{{ asset('images/docs/distributions.png') }}" alt="Distribuciones" class="w-full">
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Tickets -->
                <section id="tickets" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">5</span>
                        Sistema de Tickets
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Módulo para el seguimiento de garantías, reparaciones y soporte técnico de los dispositivos en campo.
                    </p>
                    <div class="mb-8 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/tickets.png') }}" alt="Tickets" class="w-full">
                    </div>

                    <div class="bg-brand-50 dark:bg-brand-500/5 p-8 rounded-2xl border border-brand-100 dark:border-brand-500/20 shadow-sm mt-8">
                        <h4 class="font-bold text-brand-900 dark:text-brand-300 text-lg flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined">pending_actions</span> Panel del Técnico - Tickets Activos vs Completados
                        </h4>
                        <p class="text-sm text-brand-800 dark:text-brand-200 leading-relaxed mb-4">
                            El portal del técnico ahora muestra una interfaz mejorada con separación clara entre tickets activos y completados:
                        </p>
                        <ul class="list-disc pl-5 text-sm text-brand-800 dark:text-brand-200 space-y-2 font-medium">
                            <li><strong>Tabs de Navegación:</strong> Dos pestañas para cambiar entre "Activos" y "Completados" con conteo en tiempo real.</li>
                            <li><strong>Tickets Activos:</strong> Solo muestran los tickets asignados al técnico con estado pendiente (open, in_progress, waiting_client, planned_review, revision_process, reopened).</li>
                            <li><strong>Tickets Completados:</strong> Sección separada para tickets resueltos/cerrados, permitiendo revisar el historial sin interferir con el trabajo actual.</li>
                            <li><strong>Organización por Prioridad:</strong> Los tickets activos se agrupan por nivel de urgencia (Urgente, Alta, Media, Baja) para facilitar la priorización.</li>
                        </ul>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 p-8 rounded-2xl border border-blue-100 dark:border-blue-800/30 shadow-sm mt-8">
                        <h4 class="font-bold text-blue-900 dark:text-blue-300 text-lg flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined">bolt</span> Actualizaciones en Tiempo Real
                        </h4>
                        <p class="text-sm text-blue-800 dark:text-blue-200 leading-relaxed mb-4">
                            El sistema de tickets de Fuelcheck HN cuenta con un motor de actualizaciones en vivo (<i>AJAX Polling Inteligente</i>). Funcionalidades asíncronas soportadas:
                        </p>
                        <ul class="list-disc pl-5 text-sm text-blue-800 dark:text-blue-200 space-y-2 font-medium">
                            <li><strong>Panel General de Casos:</strong> Recarga la tabla de datos de forma discreta si un técnico u operador abre un nuevo ticket o modifica un estado.</li>
                            <li><strong>Chat de Soporte (Admin):</strong> Los mensajes nuevos aparecen de forma continua y automática, desplazando la ventana para no perder hilo de la conversación (tipo WhatsApp).</li>
                            <li><strong>Sincronización de Protocolos:</strong> El portal del técnico (aplicación en terreno) es capaz de ver si una solicitud de cambio físico de hardware fue validada/rechazada por un supervisor y recargar el paso exacto en tiempo real.</li>
                        </ul>
                    </div>
                </section>

                <!-- Portal Técnico -->
                <section id="portal-tecnico" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">6</span>
                        Portal del Técnico
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Espacio de trabajo exclusivo para técnicos donde gestionan sus tickets asignados, generan nuevos casos de revisión y acceden a herramientas de campo.
                    </p>

                    <div class="space-y-8">
                        <!-- Panel de Tickets -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Mi Panel de Tickets</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Interfaz mejorada con separación de tickets activos y completados para mayor organización y productividad.</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-lg mb-6">
                                <img src="{{ asset('images/docs/tickets.png') }}" alt="Panel de Tickets" class="w-full">
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bg-emerald-50 dark:bg-emerald-500/5 p-6 rounded-xl border border-emerald-100 dark:border-emerald-500/20">
                                    <h4 class="font-bold text-emerald-900 dark:text-emerald-300 mb-2">Tickets Activos</h4>
                                    <p class="text-sm text-emerald-800 dark:text-emerald-200">Solo muestran casos pendientes asignados al técnico, organizados por prioridad.</p>
                                </div>
                                <div class="bg-gray-100 dark:bg-gray-700/30 p-6 rounded-xl border border-gray-200 dark:border-gray-600">
                                    <h4 class="font-bold text-gray-900 dark:text-gray-200 mb-2">Tickets Completados</h4>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">Historial de casos resueltos para referencia sin interferir con el trabajo actual.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Generación de Tickets -->
                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4">Generación de Tickets</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">Formulario para crear nuevos tickets de revisión directamente desde el campo, con verificación automática de placas.</p>
                            <div class="bg-brand-50 dark:bg-brand-500/5 p-6 rounded-xl border border-brand-100 dark:border-brand-500/20">
                                <ul class="list-disc pl-5 text-sm text-brand-800 dark:text-brand-200 space-y-2 font-medium">
                                    <li>Verificación de placa en base de datos de instalaciones</li>
                                    <li>Autocompletado de modelo, financiera y fecha de instalación</li>
                                    <li>Selección de tipo de revisión (Domicilio/Financiera) y prioridad</li>
                                    <li>Registro automático de IMEI si está disponible</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Materiales -->
                <section id="materiales" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black">6</span>
                        Materiales y Repuestos
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Gestione el stock de accesorios, cables y repuestos necesarios para la instalación de equipos GPS.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/materials.png') }}" alt="Materiales" class="w-full">
                    </div>
                </section>

                <!-- Administración -->
                <section id="usuarios" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-gray-700 text-white flex items-center justify-center mr-4 shadow-lg font-black">8</span>
                        Usuarios y Permisos
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Controle el acceso al sistema mediante roles granulares. Puede definir qué módulos son visibles para cada tipo de usuario.
                    </p>
                    <div class="mb-6 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/users.png') }}" alt="Usuarios" class="w-full">
                    </div>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/roles.png') }}" alt="Roles" class="w-full">
                    </div>
                </section>

                <!-- Ventas -->
                <section id="ventas" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-gray-700 text-white flex items-center justify-center mr-4 shadow-lg font-black">9</span>
                        Ventas y Clientes
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Administración de contratos, planes de servicio y facturación de equipos instalados.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/sales.png') }}" alt="Ventas" class="w-full">
                    </div>
                </section>

                <!-- Auditoría -->
                <section id="audit" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-gray-700 text-white flex items-center justify-center mr-4 shadow-lg font-black">10</span>
                        Auditoría de Sistema
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Registro histórico de todas las acciones importantes realizadas en la plataforma por cualquier usuario.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/audit.png') }}" alt="Auditoría" class="w-full">
                    </div>
                </section>

                <!-- Ajustes -->
                <section id="settings" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-gray-700 text-white flex items-center justify-center mr-4 shadow-lg font-black">11</span>
                        Personalización
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Configure la identidad visual de su plataforma, incluyendo logos, favicons, nombre del sistema y zona horaria.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/settings.png') }}" alt="Ajustes" class="w-full">
                    </div>
                </section>

                <!-- API Integración -->
                <section id="api" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">12</span>
                        API de Integración
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        Fuelcheck HN ofrece endpoints de datos optimizados para integraciones de terceros o aplicaciones móviles. Todas las peticiones deben incluir el header <code>Accept: application/json</code>.
                    </p>

                    <div class="space-y-8">
                        <!-- Global Search -->
                        <div class="bg-gray-900 rounded-2xl p-8 border border-gray-800">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-brand-400 font-bold font-mono text-lg">GET /api/global-search</h4>
                                <span class="px-2 py-1 bg-emerald-500/10 text-emerald-400 text-[10px] font-bold rounded border border-emerald-500/20">PUBLIC*</span>
                            </div>
                            <p class="text-gray-400 text-sm mb-6">Busca en tiempo real tickets, dispositivos GPS, SIMs y clientes.</p>
                            <div class="space-y-4">
                                <div class="bg-black/30 p-4 rounded-xl border border-white/5">
                                    <p class="text-gray-500 text-xs font-bold uppercase mb-2">Parámetros Query</p>
                                    <ul class="text-xs text-gray-300 space-y-1">
                                        <li><code>q</code> (string): Término de búsqueda (mín. 3 caracteres).</li>
                                    </ul>
                                </div>
                                <div class="bg-black/30 p-4 rounded-xl border border-white/5">
                                    <p class="text-gray-500 text-xs font-bold uppercase mb-2">Respuesta (JSON)</p>
                                    <pre class="text-[10px] text-blue-300 overflow-x-auto">
{
  "Tickets": [
    { "type": "Tickets", "title": "...", "url": "..." }
  ],
  "Tarjetas SIM": [ ... ]
}</pre>
                                </div>
                            </div>
                        </div>

                        <!-- SIM Batches -->
                        <div class="bg-gray-900 rounded-2xl p-8 border border-gray-800">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-brand-400 font-bold font-mono text-lg">GET /api/sim-cards/batches</h4>
                                <span class="px-2 py-1 bg-blue-500/10 text-blue-400 text-[10px] font-bold rounded border border-blue-500/20">AUTH</span>
                            </div>
                            <p class="text-gray-400 text-sm mb-6">Lista de lotes de SIM Cards con metadatos de progreso y conteos.</p>
                            <div class="space-y-4">
                                <div class="bg-black/30 p-4 rounded-xl border border-white/5">
                                    <p class="text-gray-500 text-xs font-bold uppercase mb-2">Campos de Datos</p>
                                    <ul class="text-xs text-gray-300 space-y-1">
                                        <li><code>name_html</code>: Nombre del lote con enlace interno.</li>
                                        <li><code>devices_html</code>: Total de unidades vinculadas.</li>
                                        <li><code>received_html</code>: Unidades ya activas en stock.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Comunicaciones -->
                <section id="comunicaciones" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">13</span>
                        Comunicaciones y Notificaciones
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">
                        El sistema incluye herramientas avanzadas para mantener informados a los usuarios y técnicos de forma asíncrona.
                    </p>

                    <div class="space-y-8">
                        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-8 rounded-2xl border border-emerald-100 dark:border-emerald-800/30 shadow-sm">
                            <h4 class="font-bold text-emerald-900 dark:text-emerald-300 text-lg flex items-center gap-2 mb-3">
                                <span class="material-symbols-outlined">mark_chat_unread</span> Microservicio Bot de WhatsApp
                            </h4>
                            <p class="text-sm text-emerald-800 dark:text-emerald-200 leading-relaxed mb-4">
                                Un servicio independiente en Node.js se encarga de procesar trabajos en segundo plano (Jobs) para notificar vía WhatsApp sobre eventos importantes como:
                            </p>
                            <ul class="list-disc pl-5 text-sm text-emerald-800 dark:text-emerald-200 space-y-2 font-medium">
                                <li>Asignación de nuevos tickets al teléfono del técnico responsable.</li>
                                <li>Alertas automatizadas sobre planes de servicio.</li>
                            </ul>
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/30 p-8 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h3 class="text-xl font-bold mb-4 flex items-center gap-2"><span class="material-symbols-outlined text-brand-500">notifications_active</span> WebPush y SweetAlert2</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-6">La plataforma emite notificaciones asíncronas para resolver tickets sin necesidad de recargar la página. Además, utiliza <strong>SweetAlert2</strong> para proporcionar retroalimentación visual no intrusiva al interactuar con acciones críticas de inventario.</p>
                        </div>
                    </div>
                </section>

                <!-- PWA -->
                <section id="pwa" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">14</span>
                        PWA & Instalación
                    </h2>
                    <div class="space-y-6">
                        <p class="text-gray-600 dark:text-gray-400">El sistema está optimizado para funcionar como una
                            <strong>PWA (Progressive Web App)</strong>.
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="p-8 bg-brand-600 rounded-2xl text-white shadow-xl">
                                <span class="material-symbols-outlined text-4xl mb-4">phonelink_setup</span>
                                <h4 class="font-bold text-xl mb-2">Pasos para Instalar</h4>
                                <ol class="text-sm space-y-2 opacity-90">
                                    <li>1. Abre el sitio en Chrome/Safari móvil.</li>
                                    <li>2. Pulsa en "Añadir a pantalla de inicio".</li>
                                    <li>3. El icono aparecerá en tu menú de apps.</li>
                                </ol>
                            </div>
                            <div
                                class="p-8 bg-gray-900 rounded-2xl text-brand-400 font-mono text-xs border border-gray-800 shadow-xl">
                                <p class="mb-4">// Generar Assets PWA</p>
                                <p>pnpm run build</p>
                                <p class="mt-4">// Archivos Clave:</p>
                                <p>- public/manifest.json</p>
                                <p>- public/sw.js (Generado)</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Despliegue -->
                <section id="despliegue" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">15</span>
                        Guía de Despliegue
                    </h2>
                    <div class="bg-gray-900 rounded-2xl p-8 border border-gray-800 font-mono text-sm text-gray-300">
                        <p class="text-brand-500 mb-4 font-bold">// Comandos de Producción</p>
                        <p>composer install --optimize-autoloader --no-dev</p>
                        <p>php artisan optimize</p>
                        <p>php artisan migrate --force</p>
                        <p class="mt-4 text-emerald-500">// Frontend</p>
                        <p>pnpm install</p>
                        <p>pnpm run build</p>
                    </div>
                </section>

                <footer
                    class="mt-20 pt-10 border-t border-gray-100 dark:border-gray-800 text-center text-sm text-gray-400">
                    &copy; {{ date('Y') }} FUELCHECK HN. Todos los derechos reservados.
                </footer>
            </div>
        </main>
    </div>
@endsection

@push('styles')
    <style>
        .prose h2 {
            border-bottom: 2px solid #f8fafc;
            padding-bottom: 0.75rem;
        }

        .dark .prose h2 {
            border-bottom-color: #1f2937;
        }

        html {
            scroll-behavior: smooth;
        }
    </style>
@endpush
