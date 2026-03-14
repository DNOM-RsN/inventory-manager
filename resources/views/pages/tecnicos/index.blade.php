@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Técnicos de Campo" />
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2 border-l border-gray-100 pl-3 dark:border-gray-800">
                <span class="flex h-2 w-2 animate-pulse rounded-full bg-brand-500"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Gestión de Personal</span>
            </div>
        </div>
    </div>

    {{-- Search + Stats Row --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        {{-- Search --}}
        <div class="md:col-span-2">
            <form action="{{ route('tecnicos.index') }}" method="GET">
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none">search</span>
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Buscar técnico por nombre o correo..."
                        class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 pl-12 text-sm font-medium text-gray-900 shadow-sm transition-all focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
            </form>
        </div>

        {{-- Counter Cards --}}
        <div class="flex items-center gap-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-5 py-3 shadow-sm">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/10">
                <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">engineering</span>
            </div>
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Total Técnicos</p>
                <p class="text-xl font-black text-gray-900 dark:text-white">{{ $technicians->total() }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-5 py-3 shadow-sm">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-500/10">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400">satellite_alt</span>
            </div>
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">GPS en Campo</p>
                <p class="text-xl font-black text-gray-900 dark:text-white">{{ $technicians->sum('active_gps_count') }}</p>
            </div>
        </div>
    </div>

    {{-- Technicians Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($technicians as $tech)
            <div class="group relative overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm transition-all hover:shadow-md hover:-translate-y-0.5 dark:border-gray-700 dark:bg-gray-800">

                {{-- Card Header --}}
                <div class="relative p-6 pb-4">
                    <div class="flex items-start gap-4">
                        {{-- Avatar --}}
                        <div class="shrink-0">
                            @if($tech->avatar)
                                <img src="{{ asset('storage/'.$tech->avatar) }}"
                                    class="h-14 w-14 rounded-2xl object-cover ring-2 ring-white shadow-md dark:ring-gray-700"
                                    alt="{{ $tech->name }}">
                            @else
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white font-black text-xl shadow-md shadow-brand-200 dark:shadow-none">
                                    {{ strtoupper(substr($tech->name, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 min-w-0">
                            <h3 class="font-black text-gray-900 dark:text-white truncate">{{ $tech->name }}</h3>
                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">{{ $tech->email }}</p>
                            <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-[10px] font-black uppercase text-gray-500 dark:text-gray-300">
                                <span class="material-symbols-outlined text-xs">badge</span>
                                {{ $tech->role->name ?? '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Equipment Counters --}}
                <div class="border-t border-gray-100 dark:border-gray-700 grid grid-cols-3 divide-x divide-gray-100 dark:divide-gray-700">
                    <div class="flex flex-col items-center py-3 px-4 text-center">
                        <span class="text-lg font-black text-blue-600 dark:text-blue-400">{{ $tech->active_gps_count }}</span>
                        <span class="text-[9px] font-black uppercase tracking-widest text-gray-400">GPS</span>
                    </div>
                    <div class="flex flex-col items-center py-3 px-4 text-center">
                        <span class="text-lg font-black text-purple-600 dark:text-purple-400">{{ $tech->active_sim_count }}</span>
                        <span class="text-[9px] font-black uppercase tracking-widest text-gray-400">SIMs</span>
                    </div>
                    <div class="flex flex-col items-center py-3 px-4 text-center">
                        <span class="text-lg font-black text-amber-600 dark:text-amber-400">{{ $tech->active_material_count }}</span>
                        <span class="text-[9px] font-black uppercase tracking-widest text-gray-400">Materiales</span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="border-t border-gray-100 dark:border-gray-700 flex p-4 gap-3">
                    <a href="{{ route('tecnicos.show', $tech) }}"
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-gray-50 dark:bg-gray-900 hover:bg-brand-50 dark:hover:bg-brand-500/10 border border-gray-200 dark:border-gray-700 px-4 py-2.5 text-xs font-black uppercase tracking-tight text-gray-700 dark:text-gray-300 hover:text-brand-600 transition-all">
                        <span class="material-symbols-outlined text-sm">visibility</span>
                        Ver Perfil
                    </a>
                    <a href="{{ route('tecnicos.assign', $tech) }}"
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2.5 text-xs font-black uppercase tracking-tight text-white shadow-lg shadow-brand-200 dark:shadow-none transition-all hover:-translate-y-0.5">
                        <span class="material-symbols-outlined text-sm">add_circle</span>
                        Asignar
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-3 flex flex-col items-center justify-center py-20 text-center">
                <div class="mb-4 flex h-20 w-20 items-center justify-center rounded-3xl bg-gray-50 dark:bg-gray-900">
                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">engineering</span>
                </div>
                <p class="text-sm font-black uppercase tracking-widest text-gray-400">Sin Técnicos Encontrados</p>
                <p class="mt-1 text-xs font-medium text-gray-400">Crea usuarios en el sistema para verlos aquí.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($technicians->hasPages())
        <div class="flex justify-center pt-2">
            {{ $technicians->appends(['search' => $search])->links() }}
        </div>
    @endif
</div>

{{-- Toast --}}
@if(session('success') || session('error'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-95"
        class="fixed bottom-8 right-8 z-[9999] w-full max-w-sm">
        <div class="overflow-hidden rounded-2xl p-4 shadow-2xl backdrop-blur-md ring-1 {{ session('success') ? 'bg-emerald-600/95 ring-emerald-500' : 'bg-rose-600/95 ring-rose-500' }} text-white">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                    <span class="material-symbols-outlined">{{ session('success') ? 'check' : 'warning' }}</span>
                </div>
                <p class="text-sm font-bold flex-1">{{ session('success') ?? session('error') }}</p>
                <button @click="show = false" class="text-white/60 hover:text-white">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>
        </div>
    </div>
@endif
@endsection
