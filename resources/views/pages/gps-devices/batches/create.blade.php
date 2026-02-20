@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Recibir Nuevo Lote de GPS" />
            <a href="{{ route('gps-batches.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 transition-all hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Ver Listado
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex items-center gap-2 text-red-600 dark:text-red-400 mb-2">
                    <span class="material-symbols-outlined">report</span>
                    <h4 class="font-bold">Se encontraron errores:</h4>
                </div>
                <ul class="list-inside list-disc text-sm text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
            <form action="{{ route('gps-batches.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8"
                x-data="{ uploadMode: '{{ request('mode') === 'file' ? 'file' : 'manual' }}' }">
                @csrf

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Referencia del
                            Lote</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">label</span>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                placeholder="Ej: Lote Import #45"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Marca</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">branding_watermark</span>
                            <input type="text" name="brand" value="{{ old('brand') }}" required
                                placeholder="Ej: Queclink"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Modelo</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">precision_manufacturing</span>
                            <input type="text" name="model" value="{{ old('model') }}" required
                                placeholder="Ej: GV300W"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Tipo de
                            Validación</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">rule</span>
                            <select name="type" required
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                                <option value="individual">Individual (Jimi / Escaneo IMEI)</option>
                                <option value="box">Por Caja (Teltonika / Excel)</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Método de
                            Entrada</label>
                        <div
                            class="flex items-center gap-2 p-1.5 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-700">
                            <button type="button" @click="uploadMode = 'manual'"
                                :class="uploadMode === 'manual' ? 'bg-white dark:bg-gray-800 shadow-sm text-blue-600' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-sm">edit_note</span>
                                Manual
                            </button>
                            <button type="button" @click="uploadMode = 'file'"
                                :class="uploadMode === 'file' ? 'bg-white dark:bg-gray-800 shadow-sm text-emerald-600' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-sm">upload_file</span>
                                Archivo
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Input Contextual -->
                <div class="space-y-3 pt-4">
                    <div x-show="uploadMode === 'manual'" x-transition>
                        <div class="flex items-center justify-between px-1 mb-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300">Pegar IMEIs / Series</label>
                            <span
                                class="rounded-full bg-blue-50 px-3 py-1 text-[10px] font-bold uppercase text-blue-600 dark:bg-blue-500/10">Soporta
                                Saltos de línea o comas</span>
                        </div>
                        <textarea name="imeis" rows="8" placeholder="Pega aquí el listado de series..."
                            class="w-full rounded-3xl border border-gray-200 bg-gray-50/50 p-6 font-mono text-sm tracking-widest transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">{{ old('imeis') }}</textarea>
                    </div>

                    <div x-show="uploadMode === 'file'" x-transition
                        class="bg-emerald-50/30 dark:bg-emerald-500/5 border-2 border-dashed border-emerald-200 dark:border-emerald-500/20 rounded-3xl p-8 text-center group transition-all hover:border-emerald-400">
                        <div class="flex flex-col items-center gap-4">
                            <div
                                class="h-16 w-16 rounded-full bg-emerald-100 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined text-3xl">table_view</span>
                            </div>
                            <div>
                                <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Subir
                                    archivo de Excel</h4>
                                <p class="text-xs text-gray-500 mt-1">Soporta .xls, .xlsx y .csv de Teltonika o Jimi</p>
                            </div>
                            <input type="file" name="file"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4">
                    <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-blue-600 px-12 py-4 text-sm font-black text-white shadow-xl shadow-blue-200 transition-all hover:bg-blue-700 hover:-translate-y-0.5 dark:shadow-none">
                        <span class="material-symbols-outlined">cloud_upload</span>
                        REGISTRAR LOTE EN SISTEMA
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
