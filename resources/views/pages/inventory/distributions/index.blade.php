@extends('layouts.app')

@section('content')
    <div x-data="{
        search: '',
        distributions: {{ Js::from($distributions->items()) }},
        get filteredDistributions() {
            return this.distributions.filter(d => {
                const term = this.search.toLowerCase();
                return d.recipient.name.toLowerCase().includes(term) ||
                    d.destination.toLowerCase().includes(term) ||
                    d.issuer.name.toLowerCase().includes(term);
            });
        },
        getProgress(d) {
            let total = 0;
            let reconciled = 0;
    
            if (!d.items) return { delivered: 0, total: 0, percent: 0 };
    
            d.items.forEach(item => {
                total += parseInt(item.quantity) || 0;
    
                // Add items delivered (from drops)
                if (item.drop_items) {
                    item.drop_items.forEach(di => {
                        if (di.drop && (di.drop.status === 'delivered' || di.drop.confirmed_at)) {
                            reconciled += parseInt(di.quantity) || 0;
                        }
                    });
                }
    
                // Add items returned to stock
                reconciled += parseInt(item.returned_to_stock) || 0;
            });
    
            return {
                delivered: reconciled,
                total: total,
                percent: total > 0 ? Math.round((reconciled / total) * 100) : 0
            };
        },
        getInitials(name) {
            return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
        }
    }" class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Historial de Distribución" />
            <a href="{{ route('inventory.distributions.create') }}"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:shadow-brand-300 dark:shadow-none">
                <span class="material-symbols-outlined text-sm">add</span>
                Nuevo Despacho
            </a>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white pt-4 dark:border-white/[0.05] dark:bg-white/[0.03]">
            <!-- Table Action Header -->
            <div class="flex flex-col gap-4 px-6 mb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                        Registros de Distribución
                    </h3>
                </div>
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search" placeholder="Buscar técnico o destino..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-theme-sm shadow-theme-xs focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    </div>
                    <button
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200">
                        <span class="material-symbols-outlined text-base">filter_list</span>
                        Filtros
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="max-w-full overflow-x-auto">
                <table class="w-full">
                    <thead
                        class="px-6 py-3.5 border-t border-gray-100 border-y bg-gray-50 dark:border-white/[0.05] dark:bg-gray-900">
                        <tr>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Fecha / Hora</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Receptor (Técnico)</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Punto de Entrega</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Artículos</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Autorizado por</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Estado / Proceso</th>
                            <th
                                class="px-6 py-3 font-medium text-gray-500 text-theme-xs dark:text-gray-400 text-center uppercase tracking-wider">
                                Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/[0.05]">
                        <template x-for="d in filteredDistributions" :key="d.id">
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <!-- Fecha / Hora -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-3">
                                        <div
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
                                            <span class="material-symbols-outlined text-lg">calendar_month</span>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                            x-text="new Date(d.created_at).toLocaleDateString('es-ES') + ' ' + new Date(d.created_at).toLocaleTimeString('es-ES', {hour:'2-digit', minute:'2-digit'})"></span>
                                    </div>
                                </td>

                                <!-- Receptor -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-3">
                                        <div class="text-gray-400 flex items-center justify-center">
                                            <span class="material-symbols-outlined text-lg">person</span>
                                        </div>
                                        <span class="text-sm font-bold text-gray-800 dark:text-gray-200"
                                            x-text="d.recipient.name"></span>
                                    </div>
                                </td>

                                <!-- Punto de Entrega -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-lg text-gray-400">location_on</span>
                                        <p class="text-sm text-gray-600 dark:text-gray-400" x-text="d.destination"></p>
                                    </div>
                                </td>

                                <!-- Artículos -->
                                <td class="px-6 py-4 text-center">
                                    <div
                                        class="inline-flex h-8 items-center px-4 rounded-full border border-gray-200 dark:border-gray-700">
                                        <span class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                            x-text="d.items_count + ' Items'"></span>
                                    </div>
                                </td>

                                <!-- Autorizado por -->
                                <td class="px-6 py-4 text-center">
                                    <span
                                        class="text-sm font-medium text-gray-600 dark:text-gray-400 underline decoration-gray-300 dark:decoration-gray-700 underline-offset-4"
                                        x-text="d.issuer.name"></span>
                                </td>

                                <!-- Estado / Proceso -->
                                <td class="px-6 py-4 text-center">
                                    <div class="flex flex-col items-center gap-1.5" x-data="{ p: getProgress(d) }">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-500 text-white shadow-sm shadow-amber-200 dark:shadow-none"
                                            x-show="p.percent < 100">
                                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                                            En Ruta
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-500 text-white shadow-sm shadow-emerald-200 dark:shadow-none"
                                            x-show="p.percent === 100 || d.status === 'distributed'">
                                            <span class="w-2 h-2 rounded-full bg-white"></span>
                                            Completado
                                        </span>
                                        <div class="flex flex-col items-center" x-show="p.percent < 100">
                                            <span class="text-[11px] font-bold text-blue-600 dark:text-blue-400"
                                                x-text="'Progreso: ' + p.delivered + '/' + p.total"></span>
                                            <div
                                                class="w-16 h-1 mt-1 bg-gray-100 rounded-full dark:bg-gray-700 overflow-hidden">
                                                <div class="bg-blue-500 h-full transition-all duration-500"
                                                    :style="'width: ' + p.percent + '%'"></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Acciones -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2 text-gray-500 dark:text-gray-400">
                                        <a :href="'/inventory/distributions/' + d.id"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-white/[0.03] transition-colors">
                                            <span class="material-symbols-outlined text-xl">visibility</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <!-- Empty State -->
                        <tr x-show="filteredDistributions.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="material-symbols-outlined text-4xl opacity-20">history</span>
                                    <p
                                        x-text="search ? 'No se encontraron resultados para tu búsqueda.' : 'No hay registros de distribución todavía.'">
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer / Pagination -->
            @if ($distributions->hasPages())
                <div class="border-t border-gray-100 px-6 py-4 dark:border-white/[0.05]">
                    {{ $distributions->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
