@extends('layouts.app')

@push('styles')
    {{-- DataTables Core --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    {{-- Buttons Extension --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
        /* UIS DataTables Styling - Matching Materials Style */
        .dataTables_wrapper {
            padding: 1.5rem !important;
            padding-top: 0.5rem !important;
        }

        /* Gradient Separator Line */
        .header-separator {
            height: 1px;
            width: 100%;
            background: linear-gradient(to right, transparent, #e5e7eb, transparent);
        }

        .dark .header-separator {
            background: linear-gradient(to right, transparent, #374151, transparent);
        }

        .dataTables_filter {
            color: #4b5563 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-bottom: 1rem !important;
        }

        .dark .dataTables_filter {
            color: #9ca3af !important;
        }

        .dataTables_filter input {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            padding: 0.5rem 1rem !important;
            background: #f9fafb !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            outline: none !important;
            margin-left: 0.5rem !important;
        }

        .dark .dataTables_filter input {
            background: #111827 !important;
            border-color: #374151 !important;
            color: #fff !important;
        }

        table.dataTable {
            border-bottom: none !important;
            border-collapse: collapse !important;
            width: 100% !important;
        }

        table.dataTable thead th {
            border-bottom: 1px solid #f3f4f6 !important;
            padding: 1rem 1.5rem !important;
            background: #f9fafb !important;
            color: #4b5563 !important;
            font-size: 10px !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
        }

        .dark table.dataTable thead th {
            background: rgba(17, 24, 39, 0.4) !important;
            border-color: #1f2937 !important;
            color: #9ca3af !important;
        }

        table.dataTable tbody td {
            padding: 1rem 1.5rem !important;
            border-bottom: 1px solid #f3f4f6 !important;
        }

        .dark table.dataTable tbody td {
            border-color: #374151 !important;
            color: #9ca3af !important;
        }

        .dt-buttons {
            display: flex !important;
            gap: 0.5rem !important;
            margin-bottom: 1.5rem !important;
        }

        .dt-button {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            background: #fff !important;
            padding: 0.5rem 1rem !important;
            font-size: 0.75rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            color: #4b5563 !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            transition: all 0.2s !important;
        }

        .dark .dt-button {
            background: #1f2937 !important;
            border-color: #374151 !important;
            color: #d1d5db !important;
        }

        .dt-button:hover {
            background: #f3f4f6 !important;
            border-color: #d1d5db !important;
        }

        .dark .dt-button:hover {
            background: #374151 !important;
            border-color: #4b5563 !important;
        }

        .dataTables_info {
            color: #6b7280 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-top: 1rem !important;
        }

        .dark .dataTables_info {
            color: #9ca3af !important;
        }

        .dataTables_paginate {
            margin-top: 1rem !important;
        }

        .dataTables_paginate .paginate_button {
            border-radius: 0.5rem !important;
            font-weight: 600 !important;
            padding: 0.4rem 0.8rem !important;
        }

        .dark .dataTables_paginate .paginate_button {
            color: #9ca3af !important;
        }

        .dataTables_paginate .paginate_button.current {
            background: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #fff !important;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(107, 114, 128, 0.2);
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.2);
        }
    </style>
@endpush

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Revisión de GPS" />
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shrink-0 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-800">{{ session('success') }}</p>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 shrink-0 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-red-600">error</span>
                    <p class="text-sm font-bold text-red-800">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        <div x-data="{ tab: 'pending' }" class="space-y-6">
            <!-- Tabs Navigation -->
            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button @click="tab = 'pending'"
                        :class="tab === 'pending' ? 'border-brand-500 text-brand-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                        Pendientes de Revisión ({{ $pendingDevices->count() }})
                    </button>
                    <button @click="tab = 'damaged'"
                        :class="tab === 'damaged' ? 'border-red-500 text-red-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">broken_image</span>
                        Dañados ({{ $damagedDevices->count() }})
                    </button>
                    <button @click="tab = 'unknown'"
                        :class="tab === 'unknown' ? 'border-amber-500 text-amber-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">help</span>
                        Desconocidos ({{ $unknownReturns->count() }})
                    </button>
                </nav>
            </div>

            <!-- Tab Content: Pending Devices -->
            <div x-show="tab === 'pending'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Lote / Caja', visible: true },
                    { id: 1, name: 'IMEI', visible: true },
                    { id: 2, name: 'Modelo', visible: true },
                    { id: 3, name: 'Fecha Recepción', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-pending').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">pending_actions</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos
                            Pendientes de Revisión</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-pending').DataTable().search(search).draw()"
                                placeholder="Buscar equipo..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas
                                    Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-pending">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Lote Interno / Caja</th>
                                <th>IMEI</th>
                                <th>Modelo</th>
                                <th>Fecha de Recepción</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($pendingDevices as $device)
                                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                                <span class="material-symbols-outlined">inventory_2</span>
                                            </div>
                                            <div>
                                                <span class="block font-bold text-gray-900 dark:text-white">
                                                    {{ $device->gpsBatch ? $device->gpsBatch->name : 'N/A' }}
                                                </span>
                                                @if ($device->box_code)
                                                    <span
                                                        class="block text-[10px] text-brand-600 dark:text-brand-400 font-black uppercase tracking-tight">Caja:
                                                        {{ $device->box_code }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-gray-100">
                                        {{ $device->imei }}</td>
                                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $device->model }}
                                        ({{ $device->brand }})
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="text-xs font-black text-gray-400 uppercase">{{ $device->updated_at->format('Y/m/d H:i') }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button type="button"
                                            class="btn-review inline-flex items-center gap-2 rounded-xl bg-gray-100 hover:bg-brand-50 hover:text-brand-600 dark:bg-gray-700 dark:hover:bg-brand-500/10 dark:text-gray-300 px-4 py-2 text-xs font-black uppercase tracking-widest transition-all shadow-sm"
                                            data-id="{{ $device->id }}" data-imei="{{ $device->imei }}"
                                            data-batch="{{ $device->gpsBatch ? $device->gpsBatch->name : 'N/A' }}">
                                            <span class="material-symbols-outlined text-[18px]">verified</span>
                                            Revisar
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Damaged Devices -->
            <div x-show="tab === 'damaged'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'IMEI', visible: true },
                    { id: 1, name: 'Razón', visible: true },
                    { id: 2, name: 'Modelo', visible: true },
                    { id: 3, name: 'Lote', visible: true },
                    { id: 4, name: 'Fecha Registro', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-damaged').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-red-500">broken_image</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos
                            Marcados como Dañados</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-damaged').DataTable().search(search).draw()"
                                placeholder="Buscar equipo..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                    Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-damaged">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>IMEI</th>
                                <th>Razón del Daño</th>
                                <th>Modelo</th>
                                <th>Lote Original</th>
                                <th>Revisado Por</th>
                                <th>Fecha de Registro</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($damagedDevices as $device)
                                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                                                <span class="material-symbols-outlined">broken_image</span>
                                            </div>
                                            <span
                                                class="font-mono font-bold text-gray-900 dark:text-gray-100">{{ $device->imei }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center rounded-lg bg-red-50 dark:bg-red-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-red-700 dark:text-red-400 border border-red-100 dark:border-red-900/30">
                                            {{ $device->status_reason ?? 'No especificado' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $device->model }}</td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="text-xs font-black text-gray-900 dark:text-gray-300">{{ $device->gpsBatch ? $device->gpsBatch->name : 'N/A' }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="h-6 w-6 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-[10px] font-bold text-gray-600 dark:text-gray-300">
                                                {{ $device->reviewer ? substr($device->reviewer->name, 0, 1) : 'S' }}
                                            </div>
                                            <span class="text-xs font-medium text-gray-900 dark:text-gray-300">
                                                {{ $device->reviewer ? $device->reviewer->name : 'Sistema' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="text-xs font-black text-gray-400 uppercase">{{ $device->updated_at->format('Y/m/d H:i') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Unknown Devices -->
            <div x-show="tab === 'unknown'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Detalle / IMEI', visible: true },
                    { id: 1, name: 'Punto Origen', visible: true },
                    { id: 2, name: 'Motivo', visible: true },
                    { id: 3, name: 'Fecha Recepción', visible: true },
                    { id: 4, name: 'Aviso', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-unknown').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-500">help</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos no
                            Registrados en el Sistema</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-unknown').DataTable().search(search).draw()"
                                placeholder="Buscar imei..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                    Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-unknown">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Detalle / IMEI / ID</th>
                                <th>Punto de Origen</th>
                                <th>Motivo Reportado</th>
                                <th>Fecha Reconciliación</th>
                                <th class="text-right">Aviso</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($unknownReturns as $ret)
                                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                                <span class="material-symbols-outlined">help</span>
                                            </div>
                                            <span
                                                class="font-mono font-bold text-gray-900 dark:text-gray-100 italic">{{ $ret->notes ?? 'N/A' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300">
                                        <div class="flex flex-col">
                                            <span class="font-bold">{{ $ret->drop->location_name ?? 'N/A' }}</span>
                                            <span class="text-[10px] text-gray-400 uppercase tracking-tight">Vía
                                                Distribución</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center rounded-lg bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-amber-700 dark:text-amber-400 border border-amber-100 dark:border-amber-900/30">
                                            REVISIÓN (S.I.)
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="text-xs font-black text-gray-400 uppercase">{{ $ret->confirmed_at ? $ret->confirmed_at->format('Y/m/d H:i') : '--' }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            @if ($ret->drop && $ret->drop->distribution_id)
                                                <a href="{{ route('inventory.distributions.show', $ret->drop->distribution_id) }}"
                                                    target="_blank"
                                                    class="inline-flex items-center gap-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-300 px-3 py-2 text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                                    Guía
                                                </a>
                                            @endif
                                            <a href="{{ route('gps-devices.review.register-unknown-view', $ret->id) }}"
                                                class="inline-flex items-center gap-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:hover:bg-amber-500/20 dark:text-amber-400 px-3 py-2 text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                                                <span class="material-symbols-outlined text-[16px]">add_task</span>
                                                Registrar Manual
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div id="review-modal" class="fixed inset-0 z-50 hidden bg-gray-900/50 backdrop-blur-sm transition-opacity"
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div
                    class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md dark:bg-gray-800 border border-gray-100 dark:border-gray-700">
                    <form id="review-form" method="POST">
                        @csrf
                        <div class="bg-white dark:bg-gray-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                            <div class="sm:flex sm:items-start">
                                <div
                                    class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-brand-100 sm:mx-0 sm:h-10 sm:w-10">
                                    <span class="material-symbols-outlined text-brand-600">verified</span>
                                </div>
                                <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                    <h3 class="text-base font-bold leading-6 text-gray-900 dark:text-white"
                                        id="modal-title">
                                        Revisar Dispositivo
                                    </h3>
                                    <div class="mt-2">
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                                            IMEI: <span id="modal-imei"
                                                class="font-mono font-bold text-gray-900 dark:text-gray-200"></span><br>
                                            Lote: <span id="modal-batch"
                                                class="font-bold text-gray-900 dark:text-gray-200"></span>
                                        </p>

                                        <div class="space-y-4">
                                            <div class="space-y-2" x-data="{ status: 'stock' }">
                                                <label
                                                    class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                                    Resultado de Revisión
                                                </label>
                                                <select name="status" id="status-select" x-model="status" required
                                                    class="w-full h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-600 dark:bg-gray-700 dark:text-white outline-none transition-all">
                                                    <option value="checked">Operativo / En Buen Estado</option>
                                                    <option value="damaged">Dañado / Defectuoso</option>
                                                </select>

                                                <!-- Conditional Reason Input -->
                                                <div x-show="status === 'damaged'" x-transition class="mt-4 space-y-2">
                                                    <label
                                                        class="text-xs font-black uppercase tracking-widest text-red-500">
                                                        Razón del Daño
                                                    </label>
                                                    <select name="status_reason"
                                                        class="w-full h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-red-500 focus:ring-4 focus:ring-red-500/5 dark:border-gray-600 dark:bg-gray-700 dark:text-white outline-none transition-all">
                                                        <option value="">Seleccione una razón...</option>
                                                        @foreach ($damageReasons as $reason)
                                                            <option value="{{ $reason }}">{{ $reason }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100 dark:border-gray-700">
                            <button type="submit"
                                class="inline-flex w-full justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-brand-500 sm:ml-3 sm:w-auto transition-colors">
                                Guardar Revisión
                            </button>
                            <button type="button" id="btn-cancel"
                                class="mt-3 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto dark:bg-gray-700 dark:text-gray-200 dark:ring-gray-600 dark:hover:bg-gray-600 transition-colors">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>


@endsection

@push('scripts')
    {{-- Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    {{-- Extensions --}}
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            var exportFormatter = {
                body: function(data, row, column, node) {
                    var $node = $(node);
                    var $clone = $node.clone();
                    $clone.find('.material-symbols-outlined, .material-icons').remove();
                    return $clone.text().replace(/\s+/g, ' ').trim();
                }
            };

            const commonConfig = {
                dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        className: 'dt-button',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        className: 'dt-button',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        className: 'dt-button',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        className: 'dt-button',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    }
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json',
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">verified</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos por ahora</p>
                                    <p class="text-[10px] font-medium text-gray-500">Todo el inventario está al día.</p>
                                </div>`
                },
                pageLength: 25
            };

            $('#table-pending').DataTable({
                ...commonConfig,
                order: [
                    [3, "desc"]
                ]
            });

            $('#table-damaged').DataTable({
                ...commonConfig,
                language: {
                    ...commonConfig.language,
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">broken_image</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos dañados</p>
                                    <p class="text-[10px] font-medium text-gray-500">No hay registros en esta sección.</p>
                                </div>`
                },
                order: [
                    [4, "desc"]
                ]
            });

            $('#table-unknown').DataTable({
                ...commonConfig,
                language: {
                    ...commonConfig.language,
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">help</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos desconocidos</p>
                                    <p class="text-[10px] font-medium text-gray-500">Todo el inventario devuelto está identificado.</p>
                                </div>`
                },
                order: [
                    [3, "desc"]
                ]
            });

            // Modal Logic
            const modal = document.getElementById('review-modal');
            const reviewForm = document.getElementById('review-form');
            const modalImei = document.getElementById('modal-imei');
            const modalBatch = document.getElementById('modal-batch');
            const btnCancel = document.getElementById('btn-cancel');

            $(document).on('click', '.btn-review', function() {
                const id = $(this).data('id');
                const imei = $(this).data('imei');
                const batch = $(this).data('batch');

                modalImei.textContent = imei;
                modalBatch.textContent = batch;

                reviewForm.action = `/gps-devices/${id}/review`;
                modal.classList.remove('hidden');
            });

            btnCancel.addEventListener('click', () => {
                modal.classList.add('hidden');
            });

            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.classList.add('hidden');
            });


        });
    </script>
@endpush
