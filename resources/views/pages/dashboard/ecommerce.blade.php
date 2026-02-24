@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="dashboardLayout()" x-init="initSortable()">
        <!-- SortableJS -->
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
        <!-- Header -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                    Dashboard General
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Resumen de operaciones e inventario en tiempo real.
                </p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-4" id="quick-actions-container">
            @can('distributions.create')
                <div data-id="action-entregar">
                    <a href="{{ route('inventory.distributions.create') }}"
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:border-brand-300 hover:shadow-md dark:border-gray-800 dark:bg-gray-900 group cursor-move">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-xl">local_shipping</span>
                        </div>
                        <span
                            class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-tight">Entregar</span>
                    </a>
                </div>
            @endcan

            @can('gps_devices.create')
                <div data-id="action-programar">
                    <a href="{{ route('inventory.gps-devices.programming') }}"
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:border-blue-300 hover:shadow-md dark:border-gray-800 dark:bg-gray-900 group cursor-move">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-xl">settings_input_component</span>
                        </div>
                        <span
                            class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-tight">Programar</span>
                    </a>
                </div>
            @endcan

            @can('tickets.view')
                <div data-id="action-ticket">
                    <a href="{{ route('tickets.index', ['create' => 1]) }}"
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:border-red-300 hover:shadow-md dark:border-gray-800 dark:bg-gray-900 group cursor-move">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-xl">confirmation_number</span>
                        </div>
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-tight">Ticket</span>
                    </a>
                </div>
            @endcan

            @can('audit.view')
                <div data-id="action-auditoria">
                    <a href="{{ route('audit.index') }}"
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:border-purple-300 hover:shadow-md dark:border-gray-800 dark:bg-gray-900 group cursor-move">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400 group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-xl">analytics</span>
                        </div>
                        <span
                            class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-tight">Auditoría</span>
                    </a>
                </div>
            @endcan
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" id="metrics-container">
            <!-- GPS Metric -->
            <div data-id="metric-gps"
                class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                <div
                    class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-brand-50/50 blur-2xl transition-all group-hover:bg-brand-500/10 dark:bg-brand-900/10">
                </div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total GPS</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($gpsTotal) }}
                        </h3>
                    </div>
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="h-6 w-6">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                    </div>
                </div>
                <div class="relative mt-4 flex items-center gap-3 text-xs font-medium">
                    <span
                        class="flex items-center gap-1 rounded-full bg-green-50 px-2 py-1 text-green-700 dark:bg-green-500/10 dark:text-green-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                        {{ $gpsStock }} Stock
                    </span>
                    <span
                        class="flex items-center gap-1 rounded-full bg-blue-50 px-2 py-1 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        {{ $gpsDistributed }} Asignados
                    </span>
                </div>
            </div>

            <!-- SIM Metric -->
            <div data-id="metric-sim"
                class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                <div
                    class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-orange-50/50 blur-2xl transition-all group-hover:bg-orange-500/10 dark:bg-orange-900/10">
                </div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total SIM Cards</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($simTotal) }}
                        </h3>
                    </div>
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="h-6 w-6">
                            <rect width="18" height="12" x="3" y="4" rx="2" ry="2" />
                            <line x1="3" x2="21" y1="10" y2="10" />
                        </svg>
                    </div>
                </div>
                <div class="relative mt-4 flex items-center gap-3 text-xs font-medium">
                    <span
                        class="flex items-center gap-1 rounded-full bg-green-50 px-2 py-1 text-green-700 dark:bg-green-500/10 dark:text-green-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                        {{ $simStock }} Disponibles
                    </span>
                </div>
            </div>

            <!-- Tickets Metric -->
            <div data-id="metric-tickets"
                class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                <div
                    class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-red-50/50 blur-2xl transition-all group-hover:bg-red-500/10 dark:bg-red-900/10">
                </div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Soporte</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                            {{ number_format($ticketOpen + $ticketResolved) }}</h3>
                    </div>
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="h-6 w-6">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <path d="M16 13H8" />
                            <path d="M16 17H8" />
                            <path d="M10 9H8" />
                        </svg>
                    </div>
                </div>
                <div class="relative mt-4 flex items-center gap-3 text-xs font-medium">
                    <span
                        class="flex items-center gap-1 rounded-full bg-red-50 px-2 py-1 text-red-700 dark:bg-red-500/10 dark:text-red-400">
                        {{ $ticketOpen }} Abiertos
                    </span>
                    <span
                        class="flex items-center gap-1 rounded-full bg-gray-100 px-2 py-1 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                        {{ $ticketResolved }} Cerrados
                    </span>
                </div>
            </div>

            <!-- Alerts Metric -->
            <div data-id="metric-alerts"
                class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                <div
                    class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-yellow-50/50 blur-2xl transition-all group-hover:bg-yellow-500/10 dark:bg-yellow-900/10">
                </div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Alertas Stock</p>
                        <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                            {{ $lowStockMaterials->count() }}
                        </h3>
                    </div>
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-yellow-50 text-yellow-600 dark:bg-yellow-500/10 dark:text-yellow-400">
                        <svg xmlns="http://www.w3.org/2000/xl" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="h-6 w-6">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                            <line x1="12" x2="12" y1="9" y2="13" />
                            <line x1="12" x2="12.01" y1="17" y2="17" />
                        </svg>
                    </div>
                </div>
                <div class="relative mt-4 flex items-center gap-3 text-xs font-medium">
                    @if ($lowStockMaterials->count() > 0)
                        <span class="text-red-500 flex items-center gap-1">
                            Requiere Atención
                        </span>
                    @else
                        <span class="text-green-500 flex items-center gap-1">
                            Todo en orden
                        </span>
                    @endif
                </div>
            </div>

            @can('sales.view')
                <!-- Sales Metric -->
                <div data-id="metric-sales"
                    class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                    <div
                        class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-emerald-50/50 blur-2xl transition-all group-hover:bg-emerald-500/10 dark:bg-emerald-900/10">
                    </div>
                    <div class="relative flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ventas (Mes)</p>
                            <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($salesCount) }}
                            </h3>
                        </div>
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <span class="material-symbols-outlined text-2xl">shopping_cart</span>
                        </div>
                    </div>
                    <div class="relative mt-4 flex items-center gap-3 text-xs font-medium">
                        <span class="text-emerald-500 font-bold">$ {{ number_format($salesRevenue, 2) }}</span>
                    </div>
                </div>

                <!-- Revenue Metric -->
                <div data-id="metric-revenue"
                    class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-800 dark:bg-gray-900 cursor-move">
                    <div
                        class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-indigo-50/50 blur-2xl transition-all group-hover:bg-indigo-500/10 dark:bg-indigo-900/10">
                    </div>
                    <div class="relative flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ingresos (Mes)</p>
                            <h3 class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">$
                                {{ number_format($salesRevenue, 2) }}</h3>
                        </div>
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <span class="material-symbols-outlined text-2xl">payments</span>
                        </div>
                    </div>
                </div>
            @endcan
        </div>

        <!-- Main Content Area (Sortable) -->
        <div id="content-container" class="space-y-6">
            <!-- Charts Row 1 -->
            <div data-id="row-charts-1" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                @can('inventory.view')
                    <!-- Distributions Chart -->
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-2">
                        <div class="mb-6 flex items-center justify-between">
                            <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <span class="material-symbols-outlined text-brand-500">trending_up</span>
                                Distribuciones (Últimos 7 Días)
                            </h3>
                        </div>
                        <div class="relative min-h-[300px] w-full">
                            <div id="distributionsChart"
                                class="[&_.apexcharts-tooltip]:!bg-white [&_.apexcharts-tooltip]:!border-gray-200 [&_.apexcharts-tooltip]:!shadow-xl [&_.apexcharts-tooltip]:dark:!bg-gray-800 [&_.apexcharts-tooltip]:dark:!border-gray-700 [&_.apexcharts-tooltip.apexcharts-theme-light_.apexcharts-tooltip-title]:!bg-gray-50 [&_.apexcharts-tooltip.apexcharts-theme-light_.apexcharts-tooltip-title]:!border-b-gray-200 [&_.apexcharts-tooltip.apexcharts-theme-dark_.apexcharts-tooltip-title]:!bg-gray-700 [&_.apexcharts-tooltip.apexcharts-theme-dark_.apexcharts-tooltip-title]:!border-b-gray-600">
                            </div>
                        </div>
                    </div>
                @endcan

                @can('tickets.view')
                    <!-- Support Priority Chart -->
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 {{ !auth()->user()->hasPermission('inventory.view') ? 'lg:col-span-3' : '' }}">
                        <div class="mb-6 flex items-center justify-between">
                            <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <span class="material-symbols-outlined text-red-500">priority_high</span>
                                Prioridad de Soporte
                            </h3>
                        </div>
                        <div class="flex min-h-[300px] items-center justify-center">
                            <div id="priorityChart" class="w-full flex justify-center"></div>
                        </div>
                    </div>
                @endcan
            </div>

            @canany(['inventory.view', 'gps_devices.create'])
                <!-- Leaderboards Section -->
                <div data-id="section-leaderboards" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    @can('inventory.view')
                        <!-- Top Technicians (Distributions) -->
                        <div
                            class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <div class="mb-6 flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                                <h3
                                    class="font-bold text-gray-900 dark:text-white flex items-center gap-2 uppercase tracking-tight text-sm">
                                    <span class="material-symbols-outlined text-amber-500">workspace_premium</span>
                                    Ranking de Entregas (Técnicos)
                                </h3>
                            </div>
                            <div class="space-y-4">
                                @forelse($topTechnicians as $index => $tech)
                                    <div class="flex items-center justify-between group">
                                        <div class="flex items-center gap-3">
                                            <div class="relative">
                                                <div
                                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden border-2 {{ $index === 0 ? 'border-amber-400' : 'border-transparent' }}">
                                                    @if ($tech->avatar)
                                                        <img src="{{ asset('storage/' . $tech->avatar) }}"
                                                            class="h-full w-full object-cover">
                                                    @else
                                                        <span
                                                            class="text-sm font-bold text-gray-500">{{ substr($tech->name, 0, 1) }}</span>
                                                    @endif
                                                </div>
                                                @if ($index < 3)
                                                    <div
                                                        class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full border-2 border-white bg-{{ $index === 0 ? 'amber-400' : ($index === 1 ? 'slate-300' : 'orange-400') }} text-[10px] font-bold text-white dark:border-gray-900">
                                                        {{ $index + 1 }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $tech->name }}</p>
                                                <p
                                                    class="text-[10px] text-gray-500 uppercase font-black tracking-widest leading-none">
                                                    Certificado</p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm font-black text-gray-900 dark:text-white">{{ $tech->count }}</p>
                                            <p class="text-[10px] text-gray-500 uppercase font-bold tracking-tight">Envíos</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-500 text-center py-4 italic">No hay datos suficientes.</p>
                                @endforelse
                            </div>
                        </div>
                    @endcan

                    @canany(['gps_devices.create', 'inventory.view'])
                        <!-- Top Programmers (GPS) -->
                        <div
                            class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 {{ !auth()->user()->hasPermission('inventory.view') ? 'lg:col-span-2' : '' }}">
                            <div class="mb-6 flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                                <h3
                                    class="font-bold text-gray-900 dark:text-white flex items-center gap-2 uppercase tracking-tight text-sm">
                                    <span class="material-symbols-outlined text-blue-500">settings_input_component</span>
                                    Ranking de Programación GPS
                                </h3>
                            </div>
                            <div class="space-y-4">
                                @forelse($topProgrammers as $index => $prog)
                                    <div class="flex items-center justify-between group">
                                        <div class="flex items-center gap-3">
                                            <div class="relative">
                                                <div
                                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden border-2 {{ $index === 0 ? 'border-blue-400' : 'border-transparent' }}">
                                                    @if ($prog->avatar)
                                                        <img src="{{ asset('storage/' . $prog->avatar) }}"
                                                            class="h-full w-full object-cover">
                                                    @else
                                                        <span
                                                            class="text-sm font-bold text-gray-500">{{ substr($prog->name, 0, 1) }}</span>
                                                    @endif
                                                </div>
                                                @if ($index < 3)
                                                    <div
                                                        class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full border-2 border-white bg-{{ $index === 0 ? 'blue-400' : ($index === 1 ? 'slate-300' : 'blue-300') }} text-[10px] font-bold text-white dark:border-gray-900">
                                                        {{ $index + 1 }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $prog->name }}</p>
                                                <p
                                                    class="text-[10px] text-gray-500 uppercase font-black tracking-widest leading-none">
                                                    Línea Técnica</p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm font-black text-gray-900 dark:text-white">{{ $prog->count }}</p>
                                            <p class="text-[10px] text-gray-500 uppercase font-bold tracking-tight">Equipos</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-500 text-center py-4 italic">Sin actividad de programación.</p>
                                @endforelse
                            </div>
                        </div>
                    @endcan
                </div>
            </div>
        @endcanany

        <!-- Charts Row 2 -->
        <div data-id="row-charts-2" class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Donut Chart -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 {{ !auth()->user()->hasPermission('inventory.view') ? 'lg:col-span-3' : '' }}">
                <div class="mb-6">
                    <h3 class="font-bold text-gray-900 dark:text-white">Estado de Stock GPS</h3>
                </div>
                <div class="flex min-h-[300px] items-center justify-center">
                    <div id="gpsStatusChart" class="w-full flex justify-center"></div>
                </div>
            </div>
        </div>

        <!-- Tables Section -->
        <div data-id="section-tables" class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            @can('inventory.view')
                <!-- Recent Distributions List -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 xl:col-span-2">
                    <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-gray-900 dark:text-white">Últimas Distribuciones</h3>
                            <a href="{{ route('inventory.distributions.index') }}"
                                class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                Ver todas
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
                                <tr>
                                    <th class="px-6 py-4 font-medium">Destino / Técnico</th>
                                    <th class="px-6 py-4 font-medium">Items</th>
                                    <th class="px-6 py-4 font-medium">Estado</th>
                                    <th class="px-6 py-4 font-medium text-right">Fecha</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($recentDistributions as $dist)
                                    <tr class="transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900 dark:text-white">
                                                {{ $dist->recipient->name ?? 'N/A' }}</div>
                                            <div class="text-xs text-gray-500">{{ $dist->destination }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                            {{ $dist->items->sum('quantity') }} items
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $total = 0;
                                                $delivered = 0;
                                                if ($dist->items) {
                                                    foreach ($dist->items as $item) {
                                                        $total += $item->quantity;
                                                        $delivered += $item->returned_to_stock;
                                                        if ($item->dropItems) {
                                                            foreach ($item->dropItems as $di) {
                                                                if (
                                                                    $di->drop &&
                                                                    ($di->drop->status === 'delivered' ||
                                                                        $di->drop->confirmed_at)
                                                                ) {
                                                                    $delivered += $di->quantity;
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                                $percent = $total > 0 ? round(($delivered / $total) * 100) : 0;
                                            @endphp
                                            <div class="flex flex-col items-start gap-1.5 min-w-[120px]">
                                                @if ($percent < 100 && $dist->status !== 'distributed')
                                                    <span
                                                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm shadow-amber-200 dark:shadow-none">
                                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>
                                                        En Ruta
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm shadow-emerald-200 dark:shadow-none">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                                        Completado
                                                    </span>
                                                @endif

                                                @if ($percent < 100 && $dist->status !== 'distributed')
                                                    <div class="flex w-full flex-col gap-1">
                                                        <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400">
                                                            Progreso: {{ $delivered }}/{{ $total }}
                                                        </span>
                                                        <div
                                                            class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                                            <div class="h-full bg-blue-500 transition-all duration-500"
                                                                style="width: {{ $percent }}%"></div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right text-gray-500 dark:text-gray-400">
                                            {{ $dist->created_at->diffForHumans() }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">No hay datos recientes.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endcan

            @can('sales.view')
                <!-- Recent Sales List -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 xl:col-span-2">
                    <div class="border-b border-gray-100 p-6 dark:border-gray-800">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-500">payments</span>
                                Últimas Ventas
                            </h3>
                            <a href="{{ route('sales.index') }}"
                                class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                Ver todas
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
                                <tr>
                                    <th class="px-6 py-4 font-medium">Cliente</th>
                                    <th class="px-6 py-4 font-medium text-right">Monto</th>
                                    <th class="px-6 py-4 font-medium">Estado</th>
                                    <th class="px-6 py-4 font-medium text-right">Fecha</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($recentSales as $sale)
                                    <tr class="transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900 dark:text-white">
                                                {{ $sale->client->name ?? 'N/A' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-right font-black text-emerald-600 dark:text-emerald-400">
                                            ${{ number_format($sale->total_amount, 2) }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $sale->status === 'completed' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-400' }}">
                                                {{ ucfirst($sale->status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right text-gray-500 dark:text-gray-400">
                                            {{ $sale->created_at->diffForHumans() }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500 italic">No hay ventas
                                            recientes.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endcan

            <!-- Activity & Alerts Column -->
            <div class="flex flex-col gap-6">
                <!-- Alerts -->
                @can('inventory.view')
                    @if ($lowStockMaterials->isNotEmpty())
                        <div class="rounded-2xl border border-red-100 bg-red-50 p-6 dark:border-red-900/30 dark:bg-red-900/10">
                            <h3 class="flex items-center gap-2 font-bold text-red-900 dark:text-red-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 9v4" />
                                    <path d="M12 17h.01" />
                                    <path
                                        d="M3.32 12.5a1.99 1.99 0 0 1 .42-2.19l8.63-10.25a2 2 0 0 1 3.26 0l8.63 10.25a1.99 1.99 0 0 1 .42 2.19 2 2 0 0 1-1.79 1.5H3.11a2 2 0 0 1-1.79-1.5z" />
                                </svg>
                                Stock Crítico
                            </h3>
                            <div class="mt-4 space-y-3">
                                @foreach ($lowStockMaterials as $mat)
                                    <div
                                        class="flex items-center justify-between rounded-lg bg-white p-3 shadow-sm dark:bg-gray-800">
                                        <span
                                            class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $mat->name }}</span>
                                        <span
                                            class="rounded bg-red-100 px-2 py-0.5 text-xs font-bold text-red-700 dark:bg-red-900/40 dark:text-red-300">
                                            {{ $mat->quantity }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endcan

                @can('audit.view')
                    <!-- Activity Log -->
                    <div
                        class="flex-1 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <h3 class="mb-4 font-bold text-gray-900 dark:text-white">Actividad Reciente</h3>
                        <div class="relative space-y-6 pl-2">
                            <!-- Vertical Line -->
                            <div class="absolute bottom-0 left-2 top-2 w-0.5 bg-gray-100 dark:bg-gray-800"></div>

                            @forelse($recentActivity as $act)
                                <div class="relative flex gap-4">
                                    <div
                                        class="relative z-10 mt-1 flex h-2.5 w-2.5 flex-shrink-0 items-center justify-center rounded-full bg-white ring-2 ring-gray-200 dark:bg-gray-900 dark:ring-gray-700">
                                        @if ($act->action === 'create')
                                            <div class="h-1.5 w-1.5 rounded-full bg-green-500"></div>
                                        @elseif($act->action === 'update')
                                            <div class="h-1.5 w-1.5 rounded-full bg-blue-500"></div>
                                        @elseif($act->action === 'delete')
                                            <div class="h-1.5 w-1.5 rounded-full bg-red-500"></div>
                                        @else
                                            <div class="h-1.5 w-1.5 rounded-full bg-gray-400"></div>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span
                                                class="font-bold text-gray-900 dark:text-white">{{ $act->user->name ?? 'Sistema' }}</span>
                                            <span class="text-gray-500">{{ $act->description }}</span>
                                        </p>
                                        <span class="text-xs text-gray-400">{{ $act->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Sin actividad.</p>
                            @endforelse
                        </div>
                        <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800">
                            <a href="{{ route('audit.index') }}"
                                class="block text-center text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                Ver historial completo
                            </a>
                        </div>
                    </div>
                @endcan
            </div>
        </div> <!-- End content-container -->
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Colors from Controller or Defaults
            const gpsColors = @json($gpsChartData['colors'] ?? ['#10B981', '#3B82F6', '#6B7280']);
            const gpsLabels = @json($gpsChartData['labels'] ?? []);
            const gpsData = @json($gpsChartData['data'] ?? []);

            const distDates = @json($distributionChartData['categories'] ?? []);
            const distCounts = @json($distributionChartData['data'] ?? []);

            const getChartColors = (isDark) => {
                return {
                    text: isDark ? '#94a3b8' : '#64748B',
                    grid: isDark ? '#334155' : '#e2e8f0',
                    donutTotal: isDark ? '#F8FAFC' : '#1E293B',
                    tooltipBg: isDark ? '#1e293b' : '#ffffff',
                    tooltipBorder: isDark ? '#334155' : '#e2e8f0',
                };
            };

            let isDark = document.documentElement.classList.contains('dark');
            let themeColors = getChartColors(isDark);

            // --- GPS Chart ---
            const gpsOptions = {
                series: gpsData,
                labels: gpsLabels,
                chart: {
                    type: 'donut',
                    height: 350,
                    fontFamily: 'Outfit, sans-serif',
                    background: 'transparent',
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 800,
                    }
                },
                colors: gpsColors,
                plotOptions: {
                    pie: {
                        donut: {
                            size: '75%',
                            labels: {
                                show: true,
                                name: {
                                    show: true,
                                    fontSize: '14px',
                                    fontWeight: 500,
                                    color: themeColors.text,
                                    offsetY: -10,
                                },
                                value: {
                                    show: true,
                                    fontSize: '30px',
                                    fontWeight: 700,
                                    color: themeColors.donutTotal,
                                    offsetY: 10,
                                    formatter: function(val) {
                                        return val;
                                    }
                                },
                                total: {
                                    show: true,
                                    label: 'Total',
                                    fontWeight: 500,
                                    fontSize: '14px',
                                    color: themeColors.text,
                                    formatter: function(w) {
                                        return w.globals.seriesTotals.reduce((a, b) => {
                                            return a + b
                                        }, 0)
                                    }
                                }
                            }
                        }
                    }
                },
                dataLabels: {
                    enabled: false
                },
                legend: {
                    position: 'bottom',
                    fontFamily: 'Outfit, sans-serif',
                    markers: {
                        radius: 12,
                    },
                    itemMargin: {
                        horizontal: 10,
                        vertical: 5
                    }
                },
                stroke: {
                    show: false
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    style: {
                        fontSize: '12px',
                        fontFamily: 'Outfit, sans-serif',
                    },
                    y: {
                        formatter: function(val) {
                            return val + " unidades"
                        }
                    }
                },
                theme: {
                    mode: isDark ? 'dark' : 'light',
                }
            };

            const gpsEl = document.querySelector("#gpsStatusChart");
            if (gpsEl) {
                const gpsChart = new ApexCharts(gpsEl, gpsOptions);
                gpsChart.render();
                window.gpsChart = gpsChart;
            }

            // --- Distributions Chart ---
            const distOptions = {
                series: [{
                    name: 'Distribuciones',
                    data: distCounts
                }],
                chart: {
                    type: 'area',
                    height: 320,
                    fontFamily: 'Outfit, sans-serif',
                    toolbar: {
                        show: false
                    },
                    background: 'transparent',
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 800,
                    }
                },
                colors: ['#6366f1'], // Indigo 500
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.4,
                        opacityTo: 0.05,
                        stops: [0, 90, 100]
                    }
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    curve: 'smooth',
                    width: 3,
                    lineCap: 'round'
                },
                xaxis: {
                    categories: distDates,
                    axisBorder: {
                        show: false
                    },
                    axisTicks: {
                        show: false
                    },
                    labels: {
                        style: {
                            colors: themeColors.text,
                            fontSize: '12px',
                            fontFamily: 'Outfit, sans-serif',
                        }
                    },
                    tooltip: {
                        enabled: false,
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: themeColors.text,
                            fontSize: '12px',
                            fontFamily: 'Outfit, sans-serif',
                        }
                    }
                },
                grid: {
                    borderColor: themeColors.grid,
                    strokeDashArray: 4,
                    yaxis: {
                        lines: {
                            show: true
                        }
                    },
                    xaxis: {
                        lines: {
                            show: false
                        }
                    },
                    padding: {
                        top: 0,
                        right: 0,
                        bottom: 0,
                        left: 10
                    }
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    style: {
                        fontSize: '12px',
                        fontFamily: 'Outfit, sans-serif',
                    },
                    x: {
                        show: true,
                    },
                    marker: {
                        show: true,
                    },
                },
                theme: {
                    mode: isDark ? 'dark' : 'light',
                }
            };

            const distEl = document.querySelector("#distributionsChart");
            if (distEl) {
                const distChart = new ApexCharts(distEl, distOptions);
                distChart.render();
                window.distChart = distChart;
            }

            // --- Priority Chart ---
            const priorityColors = @json($priorityChartData['colors'] ?? ['#10B981', '#F59E0B', '#EF4444']);
            const priorityLabels = @json($priorityChartData['labels'] ?? []);
            const priorityData = @json($priorityChartData['data'] ?? []);

            const priorityOptions = {
                series: priorityData,
                labels: priorityLabels,
                chart: {
                    type: 'donut',
                    height: 300,
                    fontFamily: 'Outfit, sans-serif',
                },
                colors: priorityColors,
                plotOptions: {
                    pie: {
                        donut: {
                            size: '65%',
                            labels: {
                                show: true,
                                name: {
                                    show: true
                                },
                                value: {
                                    show: true,
                                    color: themeColors.donutTotal,
                                    fontSize: '24px',
                                    fontWeight: 700
                                },
                                total: {
                                    show: true,
                                    label: 'Tickets',
                                    color: themeColors.text
                                }
                            }
                        }
                    }
                },
                legend: {
                    position: 'bottom'
                },
                theme: {
                    mode: isDark ? 'dark' : 'light'
                }
            };

            const priorityEl = document.querySelector("#priorityChart");
            if (priorityEl) {
                const priorityChart = new ApexCharts(priorityEl, priorityOptions);
                priorityChart.render();
                window.priorityChart = priorityChart;
            }

            // --- Dynamic Dark Mode Handler ---
            const updateCharts = () => {
                isDark = document.documentElement.classList.contains('dark');
                themeColors = getChartColors(isDark);

                // Update GPS Chart
                if (window.gpsChart) {
                    window.gpsChart.updateOptions({
                        plotOptions: {
                            pie: {
                                donut: {
                                    labels: {
                                        name: {
                                            color: themeColors.text
                                        },
                                        value: {
                                            color: themeColors.donutTotal
                                        },
                                        total: {
                                            color: themeColors.text
                                        }
                                    }
                                }
                            }
                        },
                        theme: {
                            mode: isDark ? 'dark' : 'light'
                        },
                        tooltip: {
                            theme: isDark ? 'dark' : 'light'
                        }
                    });
                }

                // Update Priority Chart
                if (window.priorityChart) {
                    window.priorityChart.updateOptions({
                        plotOptions: {
                            pie: {
                                donut: {
                                    labels: {
                                        name: {
                                            color: themeColors.text
                                        },
                                        value: {
                                            color: themeColors.donutTotal
                                        },
                                        total: {
                                            color: themeColors.text
                                        }
                                    }
                                }
                            }
                        },
                        theme: {
                            mode: isDark ? 'dark' : 'light'
                        }
                    });
                }

                // Update Distributions Chart
                if (window.distChart) {
                    window.distChart.updateOptions({
                        xaxis: {
                            labels: {
                                style: {
                                    colors: themeColors.text
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: themeColors.text
                                }
                            }
                        },
                        grid: {
                            borderColor: themeColors.grid
                        },
                        theme: {
                            mode: isDark ? 'dark' : 'light'
                        },
                        tooltip: {
                            theme: isDark ? 'dark' : 'light'
                        }
                    });
                }
            };

            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.attributeName === "class") {
                        updateCharts();
                    }
                });
            });

            observer.observe(document.documentElement, {
                attributes: true
            });
        });

        // Dashboard Layout Persistence
        function dashboardLayout() {
            return {
                initSortable() {
                    const containers = ['quick-actions-container', 'metrics-container', 'content-container'];

                    containers.forEach(id => {
                        const el = document.getElementById(id);
                        if (!el) return;

                        Sortable.create(el, {
                            animation: 150,
                            ghostClass: 'bg-brand-50',
                            dragClass: 'opacity-50',
                            onEnd: (evt) => {
                                const order = Array.from(el.children).map(child => child.getAttribute(
                                    'data-id')).filter(Boolean);
                                localStorage.setItem('dashboard-layout-' + id, JSON.stringify(order));
                            }
                        });

                        // Restore Order
                        const saved = localStorage.getItem('dashboard-layout-' + id);
                        if (saved) {
                            try {
                                const order = JSON.parse(saved);
                                order.forEach(itemId => {
                                    const itemEl = el.querySelector(`[data-id="${itemId}"]`);
                                    if (itemEl) el.appendChild(itemEl);
                                });
                            } catch (e) {
                                console.error('Error parsing layout for ' + id, e);
                            }
                        }
                    });
                }
            }
        }
    </script>
@endpush
