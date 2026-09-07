@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Actions --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Auditoría: {{ $audit->name }}" />
        <div class="flex items-center gap-2">
            @if($audit->isEditable())
                <a href="{{ route('inventory-audits.scan', $audit) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-linear-to-r from-emerald-600 to-teal-600 px-4 py-2.5 text-sm font-black text-white shadow-lg hover:from-emerald-500 hover:to-teal-500 transition-all">
                    <span class="material-symbols-outlined text-sm">qr_code_scanner</span>
                    Escanear con Móvil
                </a>
            @endif
            <a href="{{ route('inventory-audits.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Volver
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
            <span class="material-symbols-outlined">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error') || $errors->has('error'))
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10 flex items-center gap-3 text-red-700 dark:text-red-400">
            <span class="material-symbols-outlined">report</span>
            <span class="text-sm font-medium">{{ session('error') ?? $errors->first('error') }}</span>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @php
            $cards = [
                ['label'=>'Total Esperados','value'=>$stats['total'],'icon'=>'inventory_2','color'=>'blue'],
                ['label'=>'Coincidencias','value'=>$stats['matched'],'icon'=>'check_circle','color'=>'emerald'],
                ['label'=>'Faltantes','value'=>$stats['missing'],'icon'=>'error','color'=>'red'],
                ['label'=>'Sobrantes','value'=>$stats['surplus'],'icon'=>'add_box','color'=>'amber'],
            ];
        @endphp
        @foreach($cards as $card)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <div class="h-10 w-10 rounded-xl bg-{{ $card['color'] }}-50 dark:bg-{{ $card['color'] }}-500/10 flex items-center justify-center text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400">
                    <span class="material-symbols-outlined">{{ $card['icon'] }}</span>
                </div>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $card['value'] }}</p>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mt-1">{{ $card['label'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Progress Bar + Info --}}
    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-200">Progreso de Conteo</h3>
            <span class="text-lg font-black text-brand-600">{{ $stats['progress'] }}%</span>
        </div>
        <div class="h-3 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
            @php $color = $stats['progress'] == 100 ? 'bg-emerald-500' : 'bg-brand-500'; @endphp
            <div class="h-full rounded-full {{ $color }} transition-all duration-700" style="width: {{ $stats['progress'] }}%"></div>
        </div>
        <div class="grid grid-cols-3 gap-4 mt-4 text-center">
            <div><span class="block text-xs text-gray-400 uppercase font-bold">Almacén</span><span class="font-bold text-sm text-gray-800 dark:text-gray-200">{{ $audit->warehouse->name }}</span></div>
            <div><span class="block text-xs text-gray-400 uppercase font-bold">Estado</span>@php echo \App\Helpers\StatusBadge::render($audit->status); @endphp</div>
            <div><span class="block text-xs text-gray-400 uppercase font-bold">Iniciada</span><span class="font-bold text-sm text-gray-800 dark:text-gray-200">{{ $audit->started_at?->format('d/m/Y H:i') ?? '—' }}</span></div>
        </div>
    </div>

    {{-- Breakdown by Model --}}
    @if(count($breakdown) > 0)
    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <h3 class="flex items-center gap-2 text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 mb-4">
            <span class="material-symbols-outlined text-brand-500">category</span>
            Desglose por Modelo
        </h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3 rounded-l-xl">Modelo / Tipo</th>
                        <th class="px-4 py-3 text-center">Esperados</th>
                        <th class="px-4 py-3 text-center text-emerald-600 dark:text-emerald-400">Coincidencias</th>
                        <th class="px-4 py-3 text-center text-red-600 dark:text-red-400">Faltantes</th>
                        <th class="px-4 py-3 text-center text-amber-600 dark:text-amber-400 rounded-r-xl">Sobrantes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($breakdown as $modelName => $data)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                        <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">{{ $modelName }}</td>
                        <td class="px-4 py-3 text-center font-medium">{{ $data['expected'] }}</td>
                        <td class="px-4 py-3 text-center font-black {{ $data['matched'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : '' }}">{{ $data['matched'] }}</td>
                        <td class="px-4 py-3 text-center font-black {{ $data['missing'] > 0 ? 'text-red-600 dark:text-red-400 bg-red-50/50 dark:bg-red-500/10 rounded-lg' : '' }}">{{ $data['missing'] }}</td>
                        <td class="px-4 py-3 text-center font-black {{ $data['surplus'] > 0 ? 'text-amber-600 dark:text-amber-400' : '' }}">{{ $data['surplus'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Excel Import --}}
        @if($audit->isEditable())
        <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h3 class="flex items-center gap-2 text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 mb-4">
                <span class="material-symbols-outlined text-emerald-500">table_view</span>
                Importar Conteo vía Excel
            </h3>
            <form action="{{ route('inventory-audits.excel', $audit) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="bg-emerald-50/30 dark:bg-emerald-500/5 border-2 border-dashed border-emerald-200 dark:border-emerald-500/20 rounded-2xl p-6 text-center">
                    <span class="material-symbols-outlined text-3xl text-emerald-400 mb-2 block">upload_file</span>
                    <p class="text-xs text-gray-500 mb-3">Sube un Excel con IMEIs o Códigos de Caja (columnas: caja, IMEI o una sola columna)</p>
                    <input type="file" name="file" accept=".xls,.xlsx,.csv" required
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                </div>
                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 py-3 text-sm font-black text-white hover:bg-emerald-700 transition-all">
                    <span class="material-symbols-outlined text-sm">cloud_upload</span>
                    Procesar Excel
                </button>
            </form>
        </div>
        @endif

        {{-- Reconcile & Recent Activity --}}
        <div class="space-y-4">
            @if($audit->isEditable() && $stats['total'] > 0)
            {{-- Trigger button for the reconcile modal --}}
            <div class="rounded-2xl border-2 border-amber-100 dark:border-amber-500/20 bg-amber-50/30 dark:bg-amber-500/5 p-5">
                <h4 class="flex items-center gap-2 text-sm font-black uppercase text-amber-700 dark:text-amber-400 mb-2">
                    <span class="material-symbols-outlined">gavel</span>
                    Conciliar Inventario
                </h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                    Revisa el impacto antes de finalizar. Los equipos en estado
                    <strong>Distribuido, Instalado o Programado</strong> no serán modificados.
                </p>
                <button type="button" onclick="document.getElementById('reconcile-modal').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-6 py-2.5 text-sm font-black text-white hover:bg-amber-600 transition-all">
                    <span class="material-symbols-outlined text-sm">gavel</span>
                    Ver Resumen y Conciliar
                </button>
            </div>

            {{-- Reconcile Confirmation Modal --}}
            <div id="reconcile-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                <div class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-800 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                        <h3 class="flex items-center gap-2 text-base font-black text-gray-900 dark:text-white">
                            <span class="material-symbols-outlined text-amber-500">gavel</span>
                            Resumen de Conciliación
                        </h3>
                        <button type="button" onclick="document.getElementById('reconcile-modal').classList.add('hidden')"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>

                    {{-- Impact Summary --}}
                    <div class="px-6 py-4 space-y-3">
                        {{-- Matched --}}
                        <div class="flex items-center justify-between rounded-xl bg-emerald-50 dark:bg-emerald-500/10 px-4 py-3">
                            <div class="flex items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                Coincidencias (sin cambios)
                            </div>
                            <span class="text-lg font-black text-emerald-600 dark:text-emerald-400">{{ $stats['matched'] }}</span>
                        </div>

                        {{-- Surplus --}}
                        @if($stats['surplus'] > 0)
                        <div class="flex items-center justify-between rounded-xl bg-blue-50 dark:bg-blue-500/10 px-4 py-3">
                            <div class="flex items-center gap-2 text-sm font-bold text-blue-700 dark:text-blue-400">
                                <span class="material-symbols-outlined text-sm">add_box</span>
                                Sobrantes &rarr; regresarán a Stock
                            </div>
                            <span class="text-lg font-black text-blue-600 dark:text-blue-400">{{ $stats['surplus'] }}</span>
                        </div>
                        @endif

                        {{-- Missing --}}
                        @if($stats['missing'] > 0)
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-500/10 px-4 py-3">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2 text-sm font-bold text-rose-700 dark:text-rose-400">
                                    <span class="material-symbols-outlined text-sm">error</span>
                                    Faltantes (no encontrados)
                                </div>
                                <span class="text-lg font-black text-rose-600 dark:text-rose-400">{{ $stats['missing'] }}</span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2 font-medium">Elige qué hacer con estos equipos:</p>
                            <div class="space-y-2">
                                <label class="flex items-start gap-3 rounded-xl border-2 border-amber-300 dark:border-amber-500/50 bg-amber-50 dark:bg-amber-500/10 p-3 cursor-pointer transition-colors">
                                    <input type="radio" name="missing_action_ui" value="pending_installation" checked class="mt-0.5 accent-amber-500">
                                    <div>
                                        <span class="text-xs font-black text-amber-700 dark:text-amber-400 uppercase tracking-wide">Pend. Instalación (Recomendado)</span>
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">Los equipos quedan pendientes. Puedes investigar después.</p>
                                    </div>
                                </label>
                                <label class="flex items-start gap-3 rounded-xl border-2 border-rose-200 dark:border-rose-500/30 bg-white dark:bg-gray-700/30 p-3 cursor-pointer transition-colors">
                                    <input type="radio" name="missing_action_ui" value="lost" class="mt-0.5 accent-rose-500">
                                    <div>
                                        <span class="text-xs font-black text-rose-700 dark:text-rose-400 uppercase tracking-wide">Marcar como Extraviados</span>
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">Confirmar pérdida definitiva en el sistema.</p>
                                    </div>
                                </label>
                            </div>
                        </div>
                        @endif

                        <p class="text-[10px] text-gray-400 dark:text-gray-500 italic px-1">
                            &#9888;&#65039; Los equipos en estado <strong>Distribuido, Instalado o Programado</strong> no serán modificados, independientemente de la acción elegida.
                        </p>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end gap-3">
                        <button type="button" onclick="document.getElementById('reconcile-modal').classList.add('hidden')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-gray-100 dark:bg-gray-700 px-5 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                            Cancelar
                        </button>
                        <form id="reconcile-form" action="{{ route('inventory-audits.reconcile', $audit) }}" method="POST">
                            @csrf
                            <input type="hidden" name="missing_action" id="missing-action-input" value="pending_installation">
                            <button type="submit" id="reconcile-submit-btn"
                                class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-6 py-2.5 text-sm font-black text-white hover:bg-amber-600 transition-all">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                Confirmar Conciliación
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                document.querySelectorAll('input[name="missing_action_ui"]').forEach(function(radio) {
                    radio.addEventListener('change', function() {
                        document.getElementById('missing-action-input').value = this.value;
                        var btn = document.getElementById('reconcile-submit-btn');
                        if (this.value === 'lost') {
                            btn.classList.remove('bg-amber-500', 'hover:bg-amber-600');
                            btn.classList.add('bg-rose-600', 'hover:bg-rose-700');
                        } else {
                            btn.classList.remove('bg-rose-600', 'hover:bg-rose-700');
                            btn.classList.add('bg-amber-500', 'hover:bg-amber-600');
                        }
                    });
                });
                document.getElementById('reconcile-modal').addEventListener('click', function(e) {
                    if (e.target === this) this.classList.add('hidden');
                });
            </script>
            @endif


            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h4 class="text-xs font-black uppercase tracking-wider text-gray-400 mb-3">Últimos Registrados</h4>
                @forelse($recentItems as $item)
                    <div class="flex items-center justify-between py-1.5 border-b border-gray-50 dark:border-gray-700/50 last:border-0">
                        <div class="flex flex-col">
                            <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ $item->scanned_identifier ?? $item->expected_identifier }} {{ $item->box_code ? "— Caja {$item->box_code}" : '' }}</span>
                            @if($item->scannedBy)
                                <span class="text-[10px] text-gray-400 mt-0.5">Por: {{ $item->scannedBy->name }}</span>
                            @endif
                        </div>
                        @php echo \App\Helpers\StatusBadge::render($item->status); @endphp
                    </div>
                @empty
                    <p class="text-xs text-gray-400">Aún no se han registrado equipos.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
