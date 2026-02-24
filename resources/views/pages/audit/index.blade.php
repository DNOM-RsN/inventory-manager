@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Auditoría de Actividad" />
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">

            <!-- Filters -->
            <form action="{{ route('audit.index') }}" method="GET" class="mb-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4 items-end">
                    <!-- User Filter -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Usuario</label>
                        <select name="user_id"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            <option value="">Todos los usuarios</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Module Filter -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Módulo</label>
                        <select name="module"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            <option value="">Todos los módulos</option>
                            @foreach ($modules as $module)
                                <option value="{{ $module }}" {{ request('module') == $module ? 'selected' : '' }}>
                                    {{ $module }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Date Range Filter -->
                    <div class="space-y-2" x-data>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Rango de Fechas</label>
                        <div class="flex items-center gap-2">
                            <div class="relative w-full">
                                <input type="text" name="start_date" value="{{ request('start_date') }}"
                                    x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true })" placeholder="Desde"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                                <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            </div>
                            <span class="text-gray-400">-</span>
                            <div class="relative w-full">
                                <input type="text" name="end_date" value="{{ request('end_date') }}"
                                    x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true })" placeholder="Hasta"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                                <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Button -->
                    <div>
                        <button type="submit"
                            class="group relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-brand-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand-500/30 transition-all hover:bg-brand-700 hover:shadow-brand-500/50 focus:outline-none focus:ring-4 focus:ring-brand-500/20 active:scale-[0.98]">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5 transition-transform group-hover:scale-110" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>Aplicar Filtros</span>
                            <div
                                class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/20 to-transparent transition-transform duration-1000 group-hover:translate-x-full">
                            </div>
                        </button>
                    </div>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left border-collapse">
                    <thead class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-white/[0.03]">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">
                                Fecha/Hora</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Usuario
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Acción
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Módulo
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">
                                Descripción</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">IP</th>
                            <th
                                class="px-4 py-3 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 text-center">
                                Detalles</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($logs as $log)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03] transition-colors">
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $log->created_at->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-gray-800 dark:text-white/90">
                                    <div class="flex items-center gap-2">
                                        @if ($log->user && $log->user->avatar)
                                            <img src="{{ asset('storage/' . $log->user->avatar) }}"
                                                class="w-6 h-6 rounded-full object-cover">
                                        @else
                                            <div
                                                class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-[10px] text-gray-500">
                                                {{ $log->user ? substr($log->user->name, 0, 1) : '?' }}
                                            </div>
                                        @endif
                                        {{ $log->user->name ?? 'Sistema / Desconocido' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @php
                                        $badgeClasses = match ($log->action) {
                                            'create' => 'bg-green-50 text-green-700 ring-green-600/20',
                                            'update' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                                            'delete' => 'bg-red-50 text-red-700 ring-red-600/20',
                                            'login' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                                            'logout' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                            default => 'bg-gray-50 text-gray-600 ring-gray-500/10',
                                        };
                                    @endphp
                                    <span
                                        class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $badgeClasses }}">
                                        {{ strtoupper($log->action) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 font-medium">
                                    {{ $log->module }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate"
                                    title="{{ $log->description }}">
                                    {{ $log->description }}
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-400 dark:text-gray-500 font-mono">
                                    {{ $log->ip_address }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($log->properties)
                                        <button type="button"
                                            @click="$dispatch('open-audit-modal', { log: {{ json_encode($log) }} })"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-50 text-gray-500 hover:bg-brand-50 hover:text-brand-600 dark:bg-white/[0.03] dark:hover:bg-brand-500/20 dark:hover:text-brand-400 transition-colors">
                                            <span class="material-symbols-outlined text-lg">visibility</span>
                                        </button>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-700">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No se encontraron registros de auditoría con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $logs->appends(request()->query())->links() }}
            </div>
        </div>

        <!-- Audit Details Modal -->
        <div x-data="{
            isOpen: false,
            log: null,
            formatKey(key) {
                const keys = {
                    'name': 'Nombre',
                    'email': 'Correo',
                    'phone': 'Teléfono',
                    'is_active': 'Estado',
                    'role_id': 'ID Rol',
                    'last_login_at': 'Última sesión',
                    'avatar': 'Avatar',
                    'value': 'Valor',
                    'description': 'Descripción'
                };
                return keys[key] || key.charAt(0).toUpperCase() + key.slice(1).replace('_', ' ');
            }
        }" @open-audit-modal.window="isOpen = true; log = $event.detail.log" x-show="isOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>

            <div x-show="isOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="isOpen = false"></div>

            <div x-show="isOpen" x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-100 dark:border-gray-800">

                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Detalles del
                            Movimiento</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400"
                            x-text="log ? log.module + ' - ' + log.action.toUpperCase() : ''"></p>
                    </div>
                    <button @click="isOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <span class="material-symbols-outlined text-2xl">close</span>
                    </button>
                </div>

                <div class="space-y-6 max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar">
                    <template x-if="log && log.properties">
                        <div class="space-y-4">
                            <template x-if="log.action === 'update'">
                                <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                                    <table class="w-full text-left text-sm">
                                        <thead class="bg-gray-50 dark:bg-white/[0.03] text-gray-500 dark:text-gray-400">
                                            <tr>
                                                <th class="px-4 py-2 font-semibold">Campo</th>
                                                <th class="px-4 py-2 font-semibold">Anterior</th>
                                                <th class="px-4 py-2 font-semibold">Nuevo</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                            <template x-for="(value, key) in log.properties.attributes"
                                                :key="key">
                                                <tr class="dark:text-gray-300">
                                                    <td class="px-4 py-3 font-bold text-gray-700 dark:text-gray-200"
                                                        x-text="formatKey(key)"></td>
                                                    <td class="px-4 py-3">
                                                        <span
                                                            class="inline-block px-2 py-1 rounded bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400 line-through"
                                                            x-text="log.properties.old[key] === null ? '(vacío)' : log.properties.old[key]"></span>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <span
                                                            class="inline-block px-2 py-1 rounded bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400 font-bold"
                                                            x-text="value === null ? '(vacío)' : value"></span>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>

                            <template x-if="log.action === 'create'">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <template x-for="(value, key) in log.properties.attributes" :key="key">
                                        <div
                                            class="p-3 rounded-xl border border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-white/[0.02]">
                                            <span
                                                class="block text-[10px] font-black uppercase tracking-widest text-gray-500 dark:text-gray-500"
                                                x-text="formatKey(key)"></span>
                                            <span class="block mt-1 text-sm font-bold text-gray-800 dark:text-gray-200"
                                                x-text="value === null ? 'N/A' : value"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="mt-8 flex justify-end">
                    <button @click="isOpen = false"
                        class="rounded-xl bg-gray-100 px-6 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/20 transition-all">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
