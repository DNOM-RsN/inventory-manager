@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-5xl mx-auto">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Protocolo: #{{ substr($ticket->uuid, 0, 8) }}" />
            <a href="{{ route('tecnico-portal.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-600 shadow-sm ring-1 ring-inset ring-gray-300 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Regresar a Mi Panel
            </a>
        </div>

        @if (session('success'))
            <div
                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
                <span class="material-symbols-outlined">check_circle</span>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error') || $errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-500/30 dark:bg-rose-500/10 flex items-center gap-3 text-rose-700 dark:text-rose-400">
                <span class="material-symbols-outlined">error</span>
                <div class="text-sm font-medium">
                    {{ session('error') }}
                    @if ($errors->any())
                        <ul class="list-disc pl-4 mt-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        {{-- Info Card --}}
        <div
            class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden flex flex-col">
            <div class="p-6 flex flex-wrap gap-4 items-center justify-between border-b border-gray-100 dark:border-gray-700">
                <div>
                    <h2 class="text-lg font-black text-gray-900 dark:text-white">{{ $ticket->subject }}</h2>
                    <div class="flex flex-wrap items-center gap-2 mt-2 mb-3">
                        @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                        <span
                            class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded-lg border border-gray-200 dark:border-gray-600">
                            <span class="material-symbols-outlined !text-[12px]">engineering</span>
                            {{ $ticket->assignedTo?->name ?? 'Técnico Sin Asignar' }}
                        </span>
                        @if ($ticket->asset_type)
                            <span
                                class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider text-brand-700 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-2 py-1 rounded-lg border border-brand-200 dark:border-brand-500/30">
                                <span class="material-symbols-outlined !text-[12px]">category</span>
                                {{ $ticket->asset_type }}
                            </span>
                        @endif
                        <span
                            class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider {{ $ticket->priority === 'urgent' ? 'text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-500/30' : 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30' }} px-2 py-1 rounded-lg border">
                            <span class="material-symbols-outlined !text-[12px]">priority_high</span>
                            {{ $ticket->priority === 'urgent' ? 'Urgente' : 'Media' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs font-bold text-gray-500 flex items-center gap-2">
                            Placa: {{ $ticket->vehicle_plate ?? ($ticket->license_plate ?? 'N/A') }}
                            @if (!empty($ticket->vehicle_plate) || !empty($ticket->license_plate))
                                <a href="{{ route('tecnico-portal.index', ['vehicle_plate' => $ticket->vehicle_plate ?? $ticket->license_plate]) }}"
                                    class="inline-flex items-center gap-1 rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors"
                                    title="Ver Historial de esta Placa">
                                    <span class="material-symbols-outlined text-[12px]">history</span> Historial de Placa
                                </a>
                            @endif
                        </span>
                        <span class="text-xs font-bold text-gray-500">IMEI: {{ $ticket->imei ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50/50 dark:bg-gray-800/50 p-6">
                <div class="flex items-center gap-1.5 mb-3">
                    <span class="material-symbols-outlined text-[16px] text-brand-500">campaign</span>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Reporte del
                        Cliente</span>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 shadow-sm ring-1 ring-inset ring-gray-200 dark:ring-gray-700">
                    <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-wrap">{{ $ticket->description }}</p>

                    @php
                        $evidenceMessage = $ticket
                            ->messages()
                            ->where('is_internal', false)
                            ->whereJsonContains('attachment_descriptions', 'Evidencia Inicial')
                            ->first();
                        $evidencePath = $evidenceMessage->attachment_paths[0] ?? null;
                    @endphp
                    @if ($evidencePath)
                        <div class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700">
                            <span class="text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[14px]">photo_library</span> Evidencia Fotográfica
                            </span>
                            <a href="{{ asset($evidencePath) }}" target="_blank"
                                class="group relative inline-block overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                                <img src="{{ asset($evidencePath) }}"
                                    class="h-32 w-auto object-cover transition-transform duration-300 group-hover:scale-105"
                                    alt="Evidencia Inicial">
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors flex items-center justify-center">
                                    <span class="material-symbols-outlined text-white opacity-0 group-hover:opacity-100 transition-opacity drop-shadow-md">zoom_in</span>
                                </div>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($ticket->assigned_to != auth()->id() && auth()->user()->hasPermission('tickets.edit'))
            <div
                class="rounded-3xl border border-amber-200 bg-amber-50 p-6 flex flex-col md:flex-row items-center gap-4 dark:border-amber-500/30 dark:bg-amber-500/10 mb-6">
                <span class="material-symbols-outlined text-4xl text-amber-500">assignment_ind</span>
                <div>
                    <h2 class="text-lg font-black text-amber-800 dark:text-amber-400">Actuando como Técnico</h2>
                    <p class="text-sm text-amber-700 dark:text-amber-500">Estás simulando la vista y acciones del técnico asignado
                        <b>{{ $ticket->assignedTo?->name ?? 'Sin Asignar' }}</b>. Cualquier cambio que realices quedará registrado.
                    </p>
                </div>
            </div>
        @endif

        @if ($ticket->assigned_to != auth()->id() && !auth()->user()->hasPermission('tickets.edit'))
            {{-- Read Only Historical View --}}
            <div
                class="rounded-3xl border border-amber-200 bg-amber-50 p-6 flex flex-col md:flex-row items-center gap-4 dark:border-amber-500/30 dark:bg-amber-500/10 mb-6">
                <span class="material-symbols-outlined text-4xl text-amber-500">history</span>
                <div>
                    <h2 class="text-lg font-black text-amber-800 dark:text-amber-400">Modo Solo Lectura (Historial)</h2>
                    <p class="text-sm text-amber-700 dark:text-amber-500">Estás viendo un ticket que pertenece al historial
                        de esta placa y fue asignado o atendido por
                        <b>{{ $ticket->assignedTo?->name ?? 'otro empleado' }}</b>. Las opciones de edición están ocultas.
                    </p>
                </div>
            </div>

            @if ($ticket->protocol)
                <div class="mt-6">
                    @include('pages.tickets.partials.protocol_details', ['ticket' => $ticket])
                </div>
            @else
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-8 text-center text-gray-500 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <span class="material-symbols-outlined text-4xl mb-2">pending_actions</span>
                    <p>Este ticket no alcanzó a tener un protocolo de revisión iniciado en su momento.</p>
                </div>
            @endif
        @else
            @if (!$ticket->protocol)
                {{-- Protocol Not Started --}}
                <div
                    class="rounded-3xl border border-brand-200 bg-linear-to-br from-white to-brand-50 shadow-sm dark:border-brand-500/30 dark:from-gray-800 dark:to-brand-900/10 p-12 text-center">
                    <span class="material-symbols-outlined text-6xl text-brand-500 mb-4 drop-shadow-sm">checklist_rtl</span>
                    <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-2">Protocolo de Revisión</h2>
                    <p class="text-gray-500 dark:text-gray-400 max-w-lg mx-auto mb-8">Debes seguir el protocolo paso a paso,
                        tomando las evidencias fotográficas requeridas en cada etapa antes de poder manipular la instalación
                        o marcar el servicio como resuelto.</p>

                    <form action="{{ route('tecnico-portal.protocol.start', $ticket) }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-4 text-lg font-black text-white hover:bg-brand-700 hover:-translate-y-1 transition-all shadow-xl shadow-brand-200 dark:shadow-none">
                            <span class="material-symbols-outlined">play_arrow</span> Iniciar Protocolo de Revisión
                        </button>
                    </form>
                </div>
            @else
                @php
                    $protocol = $ticket->protocol;
                    $current = request()->query('step', $protocol->step_current);
                    $steps = [
                        'exterior' => 'Fotos Exteriores',
                        'functionality' => 'Estado Funcional',
                        'reception' => 'Recepción Vehículo',
                        'installation' => 'Inspección Instalación',
                        'diagnostic' => 'Diagnóstico',
                        'solution' => 'Solución',
                        'connections' => 'Nuevas Conexiones',
                        'final' => 'Cierre / Final',
                        'completed' => 'Completado',
                    ];
                    // Si hay solicitud de reemplazo pendiente
                    if ($protocol->diagnostic && !empty($protocol->diagnostic['request_gps'])) {
                        $steps =
                            array_slice($steps, 0, 4, true) + ['replacement' => 'Reemplazo GPS'] +
                            array_slice($steps, 4, null, true);
                    }
                @endphp

                <div class="flex flex-col lg:flex-row gap-6">
                    {{-- Stepper Sidebar --}}
                    <div class="w-full lg:w-72 shrink-0">
                        <div
                            class="rounded-3xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:sticky lg:top-24">
                            <h3 class="font-black uppercase text-xs text-gray-400 mb-4 px-2 tracking-wider">Pasos del
                                Protocolo</h3>
                            <nav class="space-y-1">
                                @php $stepsOrder = array_keys($steps); @endphp
                                @foreach ($steps as $key => $label)
                                    @php
                                        $globalIndex = array_search($protocol->step_current, $stepsOrder);
                                        $thisIndex = array_search($key, $stepsOrder);

                                        $isClickable =
                                            $thisIndex <= $globalIndex || $protocol->step_current === 'completed';

                                        $isActive = $current === $key;
                                        // Un paso está completado si su índice es menor al índice del paso global actual
                                        $isCompleted =
                                            $thisIndex < $globalIndex || $protocol->step_current === 'completed';

                                        $wrapperTag = $isClickable ? 'a' : 'div';
                                        $hrefAttr = $isClickable ? 'href="?step=' . $key . '"' : '';
                                    @endphp
                                    <{{ $wrapperTag }} {!! $hrefAttr !!}
                                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isActive ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400 ring-1 ring-brand-200 dark:ring-brand-500/30' : ($isClickable ? 'text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50' : 'text-gray-300 dark:text-gray-600 opacity-50') }}">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[10px] font-bold {{ $isActive ? 'bg-brand-600 text-white' : ($isCompleted ? 'bg-emerald-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-400') }}">
                                            @if ($isCompleted && !$isActive)
                                                <span class="material-symbols-outlined !text-[14px]">check</span>
                                            @else
                                                {{ $loop->iteration }}
                                            @endif
                                        </span>
                                        <span class="text-sm font-bold">{{ $label }}</span>
                                        </{{ $wrapperTag }}>
                                @endforeach
                            </nav>
                        </div>
                    </div>

                    {{-- Main Form Area --}}
                    <div class="flex-1">
                        <div
                            class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">

                            @if ($current === 'completed' || $ticket->status === 'closed')
                                <div
                                    class="bg-gray-50/50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700 p-8 flex flex-col items-center text-center">
                                    <div
                                        class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400 mb-4 ring-4 ring-emerald-50 dark:ring-emerald-500/10">
                                        <span class="material-symbols-outlined text-3xl">task_alt</span>
                                    </div>
                                    <h2 class="text-xl font-black text-gray-900 dark:text-white mb-2">
                                        {{ $ticket->status === 'closed' ? 'Ticket Cerrado' : 'Protocolo Completado' }}</h2>
                                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-lg">
                                        {{ $ticket->status === 'closed' ? 'Este ticket ya fue revisado y cerrado por el administrador.' : 'Has finalizado todos los pasos de la revisión exitosamente.' }}
                                        A continuación, tienes acceso al resumen visual con las evidencias que recopilaste.
                                    </p>
                                </div>
                                <div class="p-0">
                                    @include('pages.tickets.partials.protocol_details', [
                                        'ticket' => $ticket,
                                    ])
                                </div>
                            @else
                                {{-- Generic Form Wrapper for active step --}}
                                <div
                                    class="border-b border-gray-100 dark:border-gray-700 p-4 sm:p-6 bg-gray-50/50 dark:bg-gray-800/50">
                                    <h3
                                        class="text-lg sm:text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                                        <span class="material-symbols-outlined text-brand-500">add_task</span>
                                        {{ $steps[$current] ?? 'Paso Actual' }}
                                    </h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">Completa la
                                        información requerida para avanzar.</p>
                                </div>

                                @php
                                    // Obtener el último mensaje del ticket que no sea interno y que NO sea del técnico actual
                                    $latestCorrection = $ticket->messages
                                        ->where('is_internal', false)
                                        ->where('user_id', '!=', auth()->id())
                                        ->last();

                                    // Solo mostrar si el mensaje es MÁS RECIENTE que la última actualización del protocolo
                                    $showCorrection =
                                        $latestCorrection &&
                                        (!$protocol->updated_at ||
                                            $latestCorrection->created_at > $protocol->updated_at);
                                @endphp

                                @if ($showCorrection)
                                    <div
                                        class="mx-4 sm:mx-6 mt-6 p-4 rounded-2xl border-2 border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10 flex items-start gap-4 shadow-sm">
                                        <span
                                            class="material-symbols-outlined text-red-500 mt-0.5 text-2xl">notification_important</span>
                                        <div>
                                            <h4 class="text-sm font-black text-red-800 dark:text-red-400">Mensaje del
                                                Administrador / Monitoreo</h4>
                                            <p class="text-sm text-red-700 dark:text-red-300 mt-1 font-medium">
                                                {{ $latestCorrection->message }}</p>
                                            <p class="text-xs text-red-500/80 mt-2 font-bold">
                                                {{ $latestCorrection->created_at->diffForHumans() }}</p>
                                        </div>
                                    </div>
                                @endif
                                {{-- si se ha cerrado el ticket condicionar en no mostrar  --}}
                                @if ($ticket->status !== 'closed')
                                    <form action="{{ route('tecnico-portal.protocol.step', $ticket) }}" method="POST"
                                        enctype="multipart/form-data" class="p-4 sm:p-6">
                                        @csrf
                                        <input type="hidden" name="step" value="{{ $current }}">

                                        {{-- ========================================== --}}
                                        {{-- STEP: EXTERIOR --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'exterior')
                                            @php $hasEx = !empty($protocol->exterior_photos); @endphp
                                            <div class="space-y-6">
                                                <div
                                                    class="rounded-xl bg-blue-50 dark:bg-blue-500/10 p-4 mb-6 text-sm text-blue-800 dark:text-blue-300">
                                                    📸 Sube las 4 fotos obligatorias del exterior del vehículo. @if ($hasEx)
                                                        <br><b class="text-xs">¡Ya subiste fotos previamente! Solo adjunta
                                                            si deseas reemplazarlas.</b>
                                                    @endif
                                                </div>
                                                @if ($hasEx)
                                                    <div class="flex flex-wrap gap-4 mb-4">
                                                        @foreach (['front' => 'Frente', 'rear' => 'Atrás', 'left' => 'Izq', 'right' => 'Der', 'tachometer' => 'Tacómetro'] as $k => $l)
                                                            @if (!empty($protocol->exterior_photos[$k]))
                                                                <div class="relative group">
                                                                    <a href="{{ $protocol->getPhotoUrl($protocol->exterior_photos[$k]) }}"
                                                                        target="_blank">
                                                                        <img src="{{ $protocol->getPhotoUrl($protocol->exterior_photos[$k]) }}"
                                                                            alt="{{ $l }}"
                                                                            class="h-20 w-20 object-cover rounded-xl border border-gray-200 shadow-sm hover:opacity-80 transition-opacity">
                                                                    </a>
                                                                    <span
                                                                        class="absolute -bottom-2.5 left-1/2 -translate-x-1/2 rounded bg-gray-800 px-1.5 py-0.5 text-[9px] font-bold text-white shadow shadow-black/20">{{ $l }}</span>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                    <x-forms.file-upload name="photo_front" label="Foto de EnFrente *"
                                                        required="{{ $hasEx ? 'false' : 'true' }}"
                                                        existing-url="{{ !empty($protocol->exterior_photos['front']) ? $protocol->getPhotoUrl($protocol->exterior_photos['front']) : '' }}" />
                                                    <x-forms.file-upload name="photo_rear" label="Foto Trasera *"
                                                        required="{{ $hasEx ? 'false' : 'true' }}"
                                                        existing-url="{{ !empty($protocol->exterior_photos['rear']) ? $protocol->getPhotoUrl($protocol->exterior_photos['rear']) : '' }}" />
                                                    <x-forms.file-upload name="photo_left" label="Lado Izquierdo *"
                                                        required="{{ $hasEx ? 'false' : 'true' }}"
                                                        existing-url="{{ !empty($protocol->exterior_photos['left']) ? $protocol->getPhotoUrl($protocol->exterior_photos['left']) : '' }}" />
                                                    <x-forms.file-upload name="photo_right" label="Lado Derecho *"
                                                        required="{{ $hasEx ? 'false' : 'true' }}"
                                                        existing-url="{{ !empty($protocol->exterior_photos['right']) ? $protocol->getPhotoUrl($protocol->exterior_photos['right']) : '' }}" />
                                                </div>
                                                <hr class="border-gray-100 dark:border-gray-700 my-6">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">
                                                    <x-forms.file-upload name="photo_tachometer"
                                                        label="Foto Tacómetro (Opcional)" required="false"
                                                        existing-url="{{ !empty($protocol->exterior_photos['tachometer']) ? $protocol->getPhotoUrl($protocol->exterior_photos['tachometer']) : '' }}" />
                                                    <div class="space-y-1">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Comentario
                                                            del Tacómetro</label>
                                                        <input type="text" name="tachometer_comment"
                                                            value="{{ $protocol->exterior_photos['tachometer_comment'] ?? '' }}"
                                                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2 text-sm focus:ring-brand-500"
                                                            placeholder="Ej: Testigo check engine encendido">
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: FUNCTIONALITY --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'functionality')
                                            <div class="space-y-6">
                                                <div
                                                    class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 pb-4 mb-6">
                                                    <div
                                                        class="h-10 w-10 rounded-xl bg-purple-100 text-purple-600 dark:bg-purple-500/20 dark:text-purple-400 flex items-center justify-center">
                                                        <span
                                                            class="material-symbols-outlined">settings_input_component</span>
                                                    </div>
                                                    <div>
                                                        <h3 class="text-lg font-black text-gray-900 dark:text-white">Estado
                                                            Funcional del Vehículo</h3>
                                                        <p class="text-xs text-gray-500 dark:text-gray-400">Verifica el
                                                            funcionamiento antes de la intervención</p>
                                                    </div>
                                                </div>

                                                <div class="space-y-6" x-data="{
                                                    f: {
                                                        ac_works: '{{ $protocol->functionality_check['ac_works'] ?? '' }}',
                                                        lights_works: '{{ $protocol->functionality_check['lights_works'] ?? '' }}',
                                                        windows_works: '{{ $protocol->functionality_check['windows_works'] ?? '' }}',
                                                        camera_works: '{{ $protocol->functionality_check['camera_works'] ?? '' }}',
                                                        screen_works: '{{ $protocol->functionality_check['screen_works'] ?? '' }}',
                                                        radio_works: '{{ $protocol->functionality_check['radio_works'] ?? '' }}'
                                                    }
                                                }">
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                        @php
                                                            $checks = [
                                                                'ac_works' => [
                                                                    'label' => 'Aire Acondicionado',
                                                                    'icon' => 'ac_unit',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                    ],
                                                                ],
                                                                'lights_works' => [
                                                                    'label' => 'Luces Generales',
                                                                    'icon' => 'light_mode',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                    ],
                                                                ],
                                                                'windows_works' => [
                                                                    'label' => 'Vidrios Eléctricos',
                                                                    'icon' => 'window',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                    ],
                                                                ],
                                                                'camera_works' => [
                                                                    'label' => 'Cámara de Reversa',
                                                                    'icon' => 'videocam',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                    ],
                                                                ],
                                                                'radio_works' => [
                                                                    'label' => 'Radio / Sonido',
                                                                    'icon' => 'radio',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                    ],
                                                                ],
                                                                'screen_works' => [
                                                                    'label' => 'Pantalla de Infoentretenimiento',
                                                                    'icon' => 'monitor',
                                                                    'options' => [
                                                                        'si' => 'Funciona',
                                                                        'no' => 'No Funciona',
                                                                        'no_tiene' => 'N/A',
                                                                    ],
                                                                ],
                                                            ];
                                                        @endphp

                                                        @foreach ($checks as $field => $info)
                                                            <div
                                                                class="p-4 rounded-3xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/20">
                                                                <div class="flex items-center gap-3 mb-4">
                                                                    <span
                                                                        class="material-symbols-outlined text-gray-400 !text-lg">{{ $info['icon'] }}</span>
                                                                    <span
                                                                        class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $info['label'] }}</span>
                                                                </div>
                                                                <div class="flex flex-col gap-2">
                                                                    @foreach ($info['options'] as $val => $text)
                                                                        <label
                                                                            :class="f.{{ $field }} === '{{ $val }}' ?
                                                                                'border-brand-500 bg-brand-50 dark:bg-brand-500/10 ring-1 ring-brand-500/50' :
                                                                                'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                                                            class="flex items-center gap-3 px-4 py-3 rounded-2xl border transition-all cursor-pointer shadow-sm group">
                                                                            <input type="radio"
                                                                                name="{{ $field }}"
                                                                                value="{{ $val }}" required
                                                                                x-model="f.{{ $field }}"
                                                                                class="h-5 w-5 text-brand-600 border-gray-300 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600">
                                                                            <span
                                                                                class="text-sm font-bold text-gray-700 dark:text-gray-300 group-hover:text-brand-600 dark:group-hover:text-brand-400 transition-colors"
                                                                                :class="f.{{ $field }} === '{{ $val }}' ?
                                                                                    'text-brand-700 dark:text-brand-400' :
                                                                                    ''">
                                                                                {{ $text }}
                                                                            </span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>

                                                    <div class="space-y-1">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Observaciones
                                                            Extras / Comentarios</label>
                                                        <textarea name="observations" rows="3"
                                                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-brand-500"
                                                            placeholder="Ej: El aire enfría poco, una luz trasera está quemada...">{{ $protocol->functionality_check['observations'] ?? '' }}</textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: RECEPTION --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'reception')
                                            @php $hasRec = !empty($protocol->reception_observations['photo']); @endphp
                                            <div class="space-y-6">
                                                <div
                                                    class="rounded-xl bg-blue-50 dark:bg-blue-500/10 p-4 mb-6 text-sm text-blue-800 dark:text-blue-300">
                                                    <span class="material-symbols-outlined">visibility</span>
                                                    Observaciones de cómo recibe el vehículo <b>antes de tocar la
                                                        instalación</b>. @if ($hasRec)
                                                        <br><b class="text-xs">¡Ya subiste fotos previamente! Solo adjunta
                                                            si deseas reemplazar.</b>
                                                    @endif
                                                </div>
                                                @if ($hasRec)
                                                    <div class="mb-4">
                                                        <div class="relative inline-block group">
                                                            <a href="{{ $protocol->getPhotoUrl($protocol->reception_observations['photo']) }}"
                                                                target="_blank">
                                                                <img src="{{ $protocol->getPhotoUrl($protocol->reception_observations['photo']) }}"
                                                                    class="h-20 w-32 object-cover rounded-xl border border-gray-200 shadow-sm hover:opacity-80 transition-opacity">
                                                            </a>
                                                            <span
                                                                class="absolute -bottom-2.5 left-1/2 -translate-x-1/2 rounded bg-gray-800 px-1.5 py-0.5 text-[9px] font-bold text-white shadow shadow-black/20">Evidencia
                                                                Inicial</span>
                                                        </div>
                                                    </div>
                                                @endif
                                                <div class="grid grid-cols-1 gap-6">
                                                    <x-forms.file-upload name="photo"
                                                        label="Foto General / Evidencia Inicial *"
                                                        required="{{ $hasRec ? 'false' : 'true' }}"
                                                        existing-url="{{ !empty($protocol->reception_observations['photo']) ? $protocol->getPhotoUrl($protocol->reception_observations['photo']) : '' }}" />
                                                    <div class="space-y-1">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Observaciones
                                                            Generales *</label>
                                                        <textarea name="comment" required rows="3"
                                                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-brand-500"
                                                            placeholder="Describe brevemente el estado inicial...">{{ $protocol->reception_observations['comment'] ?? '' }}</textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: INSTALLATION --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'installation')
                                            @php $hasInst = !empty($protocol->installation_photos['photos']); @endphp
                                            <div class="space-y-6">
                                                <div
                                                    class="rounded-xl bg-blue-50 dark:bg-blue-500/10 p-4 mb-6 text-sm text-blue-800 dark:text-blue-300">
                                                    <span class="material-symbols-outlined"></span>
                                                    Documenta el estado actual de la instalación (cables, empalmes, etc).
                                                    @if ($hasInst)
                                                        <br><b class="text-xs">¡Ya subiste fotos previamente! Subir nuevas
                                                            fotos las añadirá a las existentes.</b>
                                                    @endif
                                                </div>
                                                @if ($hasInst)
                                                    <div class="flex flex-wrap gap-4 mb-4">
                                                        @foreach ($protocol->installation_photos['photos'] as $p)
                                                            <a href="{{ $protocol->getPhotoUrl($p) }}" target="_blank">
                                                                <img src="{{ $protocol->getPhotoUrl($p) }}"
                                                                    class="h-20 w-20 object-cover rounded-xl border border-gray-200 shadow-sm hover:opacity-80 transition-opacity">
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                <div class="space-y-4">
                                                    <label class="block text-xs font-bold uppercase text-gray-500">Fotos de
                                                        la Instalación Actual (Sube al menos 1) *</label>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                        <x-forms.file-upload name="photo_inst_1"
                                                            label="Evidencia Instalación 1"
                                                            required="{{ $hasInst ? 'false' : 'true' }}" />
                                                        <x-forms.file-upload name="photo_inst_2"
                                                            label="Evidencia Instalación 2 (Opcional)" required="false" />
                                                        <x-forms.file-upload name="photo_inst_3"
                                                            label="Evidencia Instalación 3 (Opcional)" required="false" />
                                                    </div>
                                                </div>
                                                <div class="space-y-1 mt-6">
                                                    <label
                                                        class="block text-xs font-bold uppercase text-gray-500">Comentarios
                                                        sobre la instalación *</label>
                                                    <textarea name="comment" required rows="3"
                                                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-brand-500"
                                                        placeholder="Ej: Empalmes expuestos, relevador suelto...">{{ $protocol->installation_photos['comment'] ?? '' }}</textarea>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: DIAGNOSTIC --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'diagnostic')
                                            <div class="space-y-6" x-data="{
                                                selectedCauses: {{ json_encode($ticket->protocol->diagnostic['causes'] ?? []) }},
                                                requiresGps: '{{ $ticket->protocol->diagnostic['request_gps'] ?? 0 }}',
                                                get needsGps() { return this.selectedCauses.includes('GPS dañado'); },
                                                get needsSim() { return this.selectedCauses.includes('Cambio de SIMCARD'); },
                                                get showReplacementBlock() { return this.needsGps || this.needsSim; },
                                                get isRequestingReplacement() { return this.showReplacementBlock && this.requiresGps == '1'; }
                                            }">

                                                <div class="space-y-3">
                                                    <label class="block text-xs font-bold uppercase text-gray-500">Causas
                                                        del Diagnóstico (Selecciona al menos 1) *</label>
                                                    <div
                                                        class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-700/50 p-5 rounded-2xl border border-gray-100 dark:border-gray-700">
                                                        @foreach (['GPS dañado', 'Cambio de SIMCARD', 'Falso positivo', 'Falsa tierra', 'Batería en mal estado', 'Problema del vehículo', 'Falso Contacto / Recalentamiento', 'Equipo Desinstalado', 'Otro'] as $causa)
                                                            <label class="flex items-center gap-3 cursor-pointer">
                                                                <input type="checkbox" name="causes[]"
                                                                    value="{{ $causa }}" x-model="selectedCauses"
                                                                    class="h-5 w-5 rounded border-gray-300 text-brand-600 focus:ring-brand-600">
                                                                <span
                                                                    class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $causa }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="space-y-1">
                                                    <label
                                                        class="block text-xs font-bold uppercase text-gray-500">Comentario
                                                        del Diagnóstico *</label>
                                                    <textarea name="comment" required rows="3"
                                                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-brand-500">{{ $ticket->protocol->diagnostic['comment'] ?? '' }}</textarea>
                                                </div>

                                                <hr class="border-gray-100 dark:border-gray-700 my-6">

                                                <div x-show="showReplacementBlock" x-transition
                                                    class="space-y-4 rounded-2xl border-2 border-amber-100 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10 p-5 mt-6">
                                                    <div
                                                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                        <div class="flex items-start sm:items-center gap-3">
                                                            <span
                                                                class="material-symbols-outlined text-amber-500 text-3xl shrink-0">warning</span>
                                                            <div>
                                                                <h4 class="font-black text-amber-800 dark:text-amber-400">
                                                                    ¿Requiere cambio físico (Reemplazo)?</h4>
                                                                <p class="text-xs text-amber-700 dark:text-amber-500 mt-1">
                                                                    Has indicado que hay daño en GPS o SIMCARD. Selecciona
                                                                    si requieres autorización para hacer el cambio.</p>
                                                            </div>
                                                        </div>
                                                        <select name="request_gps" x-model="requiresGps"
                                                            class="shrink-0 rounded-xl border border-amber-200 bg-white px-4 py-2 text-sm font-bold text-amber-800 focus:ring-amber-500 dark:border-amber-600 dark:bg-gray-800 dark:text-amber-400">
                                                            <option value="0">No, continuar sin reemplazo</option>
                                                            <option value="1">Sí, solicitar reemplazo</option>
                                                        </select>
                                                    </div>

                                                    <div x-show="isRequestingReplacement" x-transition
                                                        class="space-y-4 pt-4 border-t border-amber-200 dark:border-amber-500/30 mt-4">
                                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                            <div>
                                                                <label
                                                                    class="block text-xs font-bold uppercase text-amber-700 dark:text-amber-500 mb-1">ID
                                                                    o IMEI Antiguo / Falla <span
                                                                        x-show="isRequestingReplacement">*</span></label>
                                                                <input type="text" name="old_imei"
                                                                    x-bind:required="isRequestingReplacement"
                                                                    value="{{ $ticket->asset_id ?? '' }}"
                                                                    class="w-full rounded-xl border-amber-200 px-4 py-2 text-sm focus:ring-amber-500 dark:bg-gray-800 dark:border-amber-600">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="block text-xs font-bold uppercase text-amber-700 dark:text-amber-500 mb-1">Motivo
                                                                    Específico <span
                                                                        x-show="isRequestingReplacement">*</span></label>
                                                                <input type="text" name="replace_reason"
                                                                    x-bind:required="isRequestingReplacement"
                                                                    class="w-full rounded-xl border-amber-200 px-4 py-2 text-sm focus:ring-amber-500 dark:bg-gray-800 dark:border-amber-600">
                                                            </div>
                                                        </div>
                                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                            <template x-if="needsGps && isRequestingReplacement">
                                                                <x-forms.file-upload name="imei_photo_path"
                                                                    label="Foto IMEI del Original *" required="true" />
                                                            </template>
                                                            <template x-if="needsSim && isRequestingReplacement">
                                                                <x-forms.file-upload name="iccid_photo_path"
                                                                    label="Foto ICCID/SIM Módulo *" required="true" />
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: REPLACEMENT (WAITING/UPLOADING) --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'replacement')
                                            @php $r = $ticket->replacement; @endphp
                                            <div class="space-y-6">
                                                @if (!$r || $r->status === 'pending')
                                                    <div class="py-12 text-center">
                                                        <div
                                                            class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400 mb-4 animate-pulse">
                                                            <span
                                                                class="material-symbols-outlined text-3xl">hourglass_empty</span>
                                                        </div>
                                                        <h3 class="text-xl font-black text-gray-900 dark:text-white">
                                                            Esperando Aprobación</h3>
                                                        <p class="text-gray-500 mt-2 max-w-sm mx-auto">La solicitud de
                                                            reemplazo del GPS está pendiente de ser validada por Monitoreo.
                                                            No puedes avanzar hasta que sea aprobada.</p>
                                                    </div>
                                                @elseif($r->status === 'approved')
                                                    <div
                                                        class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-5 mb-6 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                                        <div class="flex items-center gap-3 mb-2">
                                                            <span
                                                                class="material-symbols-outlined text-emerald-500">check_circle</span>
                                                            <h4 class="font-black text-lg">Reemplazo Aprobado</h4>
                                                        </div>
                                                        <p class="text-sm opacity-90">Por favor, sube las fotos
                                                            comprobantes de la instalación del nuevo hardware para el
                                                            expediente.</p>
                                                    </div>

                                                    @php
                                                        $rDiag = $ticket->protocol->diagnostic ?? [];
                                                        $causes = $rDiag['causes'] ?? [];
                                                        $reqGps = in_array('GPS dañado', $causes);
                                                        $reqSim = in_array('Cambio de SIMCARD', $causes);
                                                    @endphp
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                                        @if ($reqGps)
                                                            <x-forms.file-upload name="old_imei_photo"
                                                                label="Foto: IMEI Antiguo Físico Removido *"
                                                                required="true" />
                                                            <x-forms.file-upload name="new_imei_photo"
                                                                label="Foto: IMEI Nuevo Físico Instalado *"
                                                                required="true" />
                                                        @endif
                                                        @if ($reqSim)
                                                            <x-forms.file-upload name="old_iccid_photo"
                                                                label="Foto: SIM/ICCID Antiguo Removido *"
                                                                required="true" />
                                                            <x-forms.file-upload name="new_iccid_photo"
                                                                label="Foto: SIM/ICCID Nuevo Instalado *"
                                                                required="true" />
                                                        @endif
                                                    </div>
                                                @elseif($r->status === 'rejected')
                                                    <div class="py-12 text-center">
                                                        <div
                                                            class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-500/20 dark:text-red-400 mb-4">
                                                            <span class="material-symbols-outlined text-3xl">cancel</span>
                                                        </div>
                                                        <h3 class="text-xl font-black text-gray-900 dark:text-white">
                                                            Reemplazo Rechazado</h3>
                                                        <p class="text-red-600 font-bold mb-2">{{ $r->rejection_reason }}
                                                        </p>
                                                        <p class="text-gray-500 text-sm max-w-sm mx-auto">Debes comunicarte
                                                            con el administrador si hubo un error. De lo contrario, puedes
                                                            cancelar este paso.</p>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: SOLUTION --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'solution')
                                            <div class="space-y-6">
                                                <div class="space-y-3">
                                                    <label
                                                        class="block text-xs font-bold uppercase text-gray-500">Soluciones
                                                        Aplicadas (Selecciona al menos 1) *</label>
                                                    <div
                                                        class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-700/50 p-5 rounded-2xl border border-gray-100 dark:border-gray-700">
                                                        @foreach (['Se instaló equipo nuevo', 'Revisión de cableado', 'Se resolvió falso contacto', 'Reubicación de equipo', 'Sellado de uniones', 'Cambio porta fusible', 'Otro'] as $sol)
                                                            <label class="flex items-center gap-3 cursor-pointer">
                                                                <input type="checkbox" name="solutions[]"
                                                                    value="{{ $sol }}"
                                                                    class="h-5 w-5 rounded border-gray-300 text-brand-600 focus:ring-brand-600">
                                                                <span
                                                                    class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $sol }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="space-y-1">
                                                    <label
                                                        class="block text-xs font-bold uppercase text-gray-500">Comentario
                                                        Técnico de la Solución *</label>
                                                    <textarea name="comment" required rows="3"
                                                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-brand-500">{{ $protocol->solution['comment'] ?? '' }}</textarea>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: CONNECTIONS --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'connections')
                                            @php $hasConn = !empty($protocol->new_connections['photos']); @endphp
                                            <div class="space-y-6" x-data="{ hasNew: '{{ $protocol->new_connections['has_new'] ?? '0' }}' }">
                                                <div class="space-y-3">
                                                    <label
                                                        class="block text-xs font-bold uppercase text-gray-500">¿Realizaste
                                                        nuevas conexiones o modificaciones eléctricas?</label>
                                                    <div class="flex flex-wrap gap-4">
                                                        <label
                                                            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-3 shadow-sm dark:border-gray-700 dark:bg-gray-800 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700">
                                                            <input type="radio" name="has_new" value="0"
                                                                x-model="hasNew"
                                                                class="h-4 w-4 text-brand-600 focus:ring-brand-600">
                                                            <span
                                                                class="text-sm font-bold text-gray-800 dark:text-gray-200">No,
                                                                todo intacto</span>
                                                        </label>
                                                        <label
                                                            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-3 shadow-sm dark:border-gray-700 dark:bg-gray-800 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700">
                                                            <input type="radio" name="has_new" value="1"
                                                                x-model="hasNew"
                                                                class="h-4 w-4 text-brand-600 focus:ring-brand-600">
                                                            <span
                                                                class="text-sm font-bold text-gray-800 dark:text-gray-200">Sí,
                                                                se modificaron</span>
                                                        </label>
                                                    </div>
                                                </div>

                                                <template x-if="hasNew === '1'">
                                                    <div
                                                        class="space-y-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                                        <div
                                                            class="rounded-xl bg-blue-50 dark:bg-blue-500/10 p-4 mb-4 text-sm text-blue-800 dark:text-blue-300">
                                                            ⚠️ Al realizar modificaciones, debes subir las fotos de cómo
                                                            quedaron los empalmes terminados y aislados.
                                                            @if ($hasConn)
                                                                <br><b class="text-xs">¡Ya subiste fotos previamente! Subir
                                                                    nuevas fotos las añadirá a las existentes.</b>
                                                            @endif
                                                        </div>
                                                        @if ($hasConn)
                                                            <div class="flex flex-wrap gap-4 mb-4">
                                                                @foreach ($protocol->new_connections['photos'] as $p)
                                                                    <a href="{{ $protocol->getPhotoUrl($p) }}"
                                                                        target="_blank">
                                                                        <img src="{{ $protocol->getPhotoUrl($p) }}"
                                                                            class="h-20 w-20 object-cover rounded-xl border border-gray-200 shadow-sm hover:opacity-80 transition-opacity">
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Fotos
                                                            de las Nuevas Conexiones *</label>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                            <x-forms.file-upload name="photo_conn_1" label="Conexión 1"
                                                                required="{{ $hasConn ? 'false' : 'true' }}" />
                                                            <x-forms.file-upload name="photo_conn_2"
                                                                label="Conexión 2 (Opcional)" required="false" />
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        @endif

                                        {{-- ========================================== --}}
                                        {{-- STEP: FINAL --}}
                                        {{-- ========================================== --}}
                                        @if ($current === 'final')
                                            @php $hasFin = !empty($protocol->final_photos); @endphp
                                            <div class="space-y-6">
                                                @if ($hasFin)
                                                    <div class="flex flex-wrap gap-4 mb-4">
                                                        @foreach ([
                                                            'gps_location' => 'Ubicación GPS', 
                                                            'dashboard_assembly' => 'Armado de Plástico', 
                                                            'final_tachometer' => 'Tacómetro',
                                                            'cabin' => 'Cabina',
                                                            'final_front' => 'Frente',
                                                            'final_rear' => 'Atrás',
                                                            'final_left' => 'Izquierdo',
                                                            'final_right' => 'Derecho'
                                                        ] as $k => $l)
                                                            @if (!empty($protocol->final_photos[$k]))
                                                                <div class="relative group">
                                                                    <a href="{{ $protocol->getPhotoUrl($protocol->final_photos[$k]) }}"
                                                                        target="_blank">
                                                                        <img src="{{ $protocol->getPhotoUrl($protocol->final_photos[$k]) }}"
                                                                            class="h-20 w-20 object-cover rounded-xl border border-gray-200 shadow-sm hover:opacity-80 transition-opacity">
                                                                    </a>
                                                                    <span
                                                                        class="absolute -bottom-2.5 left-1/2 -translate-x-1/2 rounded bg-gray-800 px-1.5 py-0.5 text-[9px] font-bold text-white shadow shadow-black/20 whitespace-pre">{{ $l }}</span>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Ubicación Oculta del GPS *</label>
                                                        <x-forms.file-upload name="photo_gps_location"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['gps_location']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['gps_location']) ? $protocol->getPhotoUrl($protocol->final_photos['gps_location']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Armado de Plásticos *</label>
                                                        <x-forms.file-upload name="photo_dashboard_assembly"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['dashboard_assembly']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['dashboard_assembly']) ? $protocol->getPhotoUrl($protocol->final_photos['dashboard_assembly']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Tacómetro Final *</label>
                                                        <x-forms.file-upload name="photo_final_tachometer"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['final_tachometer']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['final_tachometer']) ? $protocol->getPhotoUrl($protocol->final_photos['final_tachometer']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Cabina Terminada *</label>
                                                        <x-forms.file-upload name="photo_cabin"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['cabin']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['cabin']) ? $protocol->getPhotoUrl($protocol->final_photos['cabin']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Frente Final *</label>
                                                        <x-forms.file-upload name="photo_final_front"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['final_front']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['final_front']) ? $protocol->getPhotoUrl($protocol->final_photos['final_front']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Atrás Final *</label>
                                                        <x-forms.file-upload name="photo_final_rear"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['final_rear']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['final_rear']) ? $protocol->getPhotoUrl($protocol->final_photos['final_rear']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Lado Izquierdo Final *</label>
                                                        <x-forms.file-upload name="photo_final_left"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['final_left']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['final_left']) ? $protocol->getPhotoUrl($protocol->final_photos['final_left']) : '' }}" />
                                                    </div>
                                                    <div class="space-y-3">
                                                        <label
                                                            class="block text-xs font-bold uppercase text-gray-500">Foto:
                                                            Lado Derecho Final *</label>
                                                        <x-forms.file-upload name="photo_final_right"
                                                            required="{{ $hasFin && !empty($protocol->final_photos['final_right']) ? 'false' : 'true' }}"
                                                            existing-url="{{ !empty($protocol->final_photos['final_right']) ? $protocol->getPhotoUrl($protocol->final_photos['final_right']) : '' }}" />
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- FOOTER BUTTONS --}}
                                        @php
                                            // Disable button if in replacement step and it's not approved yet
$disableSubmitBtn = false;
if ($current === 'replacement') {
    $rp = $ticket->replacement;
    if (!$rp || $rp->status !== 'approved') {
                                                    $disableSubmitBtn = true;
                                                }
                                            }
                                        @endphp

                                        @if (!$disableSubmitBtn)
                                            <div
                                                class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-700 flex justify-end">
                                                <button type="submit"
                                                    class="w-full sm:w-auto justify-center inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-3.5 text-sm font-black text-white hover:bg-brand-700 hover:-translate-y-0.5 transition-all shadow-lg shadow-brand-200 dark:shadow-none">
                                                    <span>{{ $current === 'final' ? 'Completar y Resuelto' : 'Siguiente Paso' }}</span>
                                                    <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                                </button>
                                            </div>
                                        @endif
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if ($ticket->protocol)
        {{-- Chat de Actividad del Ticket --}}
        <div class="max-w-5xl mx-auto mt-6">
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col"
                style="height: 480px;">

                {{-- Header --}}
                <div
                    class="flex-none border-b border-gray-100 dark:border-gray-700 px-5 py-3 flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-500 !text-[18px]">chat</span>
                        Historial de Actividad
                    </h3>
                    <span
                        class="text-[10px] font-bold text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded-full">
                        @php $messageCount = $ticket->messages->count(); @endphp
                        {{ $messageCount }} {{ Str::plural('mensaje', $messageCount) }}
                    </span>
                </div>

                {{-- Área de mensajes (scroll interno) --}}
                <div id="tecnico-messages-scroll-area"
                    class="flex-1 overflow-y-auto overflow-x-hidden bg-gray-50/40 dark:bg-gray-900/20 scroll-smooth"
                    style="scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent;">
                    <style>
                        #tecnico-messages-scroll-area::-webkit-scrollbar {
                            width: 4px;
                        }

                        #tecnico-messages-scroll-area::-webkit-scrollbar-track {
                            background: transparent;
                        }

                        #tecnico-messages-scroll-area::-webkit-scrollbar-thumb {
                            background-color: #e2e8f0;
                            border-radius: 20px;
                        }

                        #tecnico-messages-scroll-area:hover::-webkit-scrollbar-thumb {
                            background-color: #94a3b8;
                        }

                        .dark #tecnico-messages-scroll-area::-webkit-scrollbar-thumb {
                            background-color: #374151;
                        }
                    </style>

                    <div id="tecnico-messages-container" class="px-4 py-3 space-y-1 w-full">
                        @if ($ticket->messages->isEmpty())
                            <div class="flex flex-col items-center justify-center h-full py-16 text-center gap-2">
                                <span
                                    class="material-symbols-outlined text-5xl text-gray-200 dark:text-gray-700">chat_bubble_outline</span>
                                <p class="text-xs font-black uppercase text-gray-300 dark:text-gray-600">Sin mensajes aún
                                </p>
                            </div>
                        @else
                            @include('pages.tickets.partials.messages', [
                                'messages' => $ticket->messages,
                            ])
                        @endif
                    </div>
                </div>

                {{-- Formulario de envío --}}
                @if ($ticket->status === 'closed')
                    <div
                        class="flex-none border-t border-gray-100 dark:border-gray-700 p-4 bg-emerald-50 dark:bg-emerald-900/20 text-center print:hidden">
                        <p
                            class="text-xs font-bold uppercase text-emerald-600 dark:text-emerald-400 flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined !text-[18px]">lock</span>
                            TICKET VALIDADO Y CERRADO.
                        </p>
                    </div>
                @else
                    <div class="flex-none border-t border-gray-100 dark:border-gray-700 p-3 bg-white dark:bg-gray-800">
                        <form action="{{ route('tickets.message', $ticket) }}" method="POST"
                            enctype="multipart/form-data" class="space-y-2 ajax-message-form tecnico-msg-form"
                            id="tecnico-message-form">
                            @csrf

                            {{-- Preview de imagen adjunta --}}
                            <div id="tecnico-img-preview-container" class="hidden flex-wrap gap-2">
                                <div class="relative inline-block">
                                    <img id="tecnico-img-preview-thumb" src="" alt="Preview"
                                        class="h-16 w-16 rounded-xl object-cover ring-2 ring-brand-400 shadow-sm">
                                    <button type="button" id="tecnico-img-preview-remove"
                                        class="absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white shadow hover:bg-red-600 transition-all">
                                        <span class="material-symbols-outlined !text-[12px]">close</span>
                                    </button>
                                </div>
                            </div>

                            <textarea id="tecnico-msg-textarea" name="message" rows="2"
                                placeholder="Escribe una respuesta... o pega una imagen (Ctrl+V)"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 resize-none transition-all"></textarea>

                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <input type="file" name="attachments[]" accept="image/*" class="hidden"
                                        id="tecnico-file-input">
                                    <label for="tecnico-file-input"
                                        class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:text-brand-500 hover:border-brand-400 transition-all"
                                        title="Adjuntar imagen">
                                        <span class="material-symbols-outlined !text-[16px]">image</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="is_internal"
                                            class="rounded border-gray-300 text-amber-500 w-3.5 h-3.5">
                                        <span class="text-xs font-bold text-gray-400">Interna</span>
                                    </label>
                                </div>
                                <button type="submit"
                                    class="flex-none inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-3 py-1.5 text-xs font-black text-white hover:bg-brand-700 transition-all">
                                    <span class="material-symbols-outlined !text-[14px]">send</span> Enviar
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let lastMessageId = {{ $ticket->messages->last()?->id ?? 0 }};
            let currentStatus = '{{ $ticket->status }}';
            let updatesUrl = '{{ route('tickets.check-updates', $ticket, false) }}';
            let timeoutId = null;
            let isPolling = false;

            // ─── Chat Image Preview & Clipboard Paste ─────────────────────
            const tecnicoFileInput = document.getElementById('tecnico-file-input');
            const tecnicoPreviewCont = document.getElementById('tecnico-img-preview-container');
            const tecnicoPreviewThumb = document.getElementById('tecnico-img-preview-thumb');
            const tecnicoRemoveBtn = document.getElementById('tecnico-img-preview-remove');
            const tecnicoTextarea = document.getElementById('tecnico-msg-textarea');

            function tecnicoShowPreview(file) {
                if (!file || !file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = e => {
                    if (tecnicoPreviewThumb) tecnicoPreviewThumb.src = e.target.result;
                    if (tecnicoPreviewCont) {
                        tecnicoPreviewCont.classList.remove('hidden');
                        tecnicoPreviewCont.classList.add('flex');
                    }
                };
                reader.readAsDataURL(file);
            }

            function tecnicoClearPreview() {
                if (tecnicoPreviewThumb) tecnicoPreviewThumb.src = '';
                if (tecnicoPreviewCont) {
                    tecnicoPreviewCont.classList.add('hidden');
                    tecnicoPreviewCont.classList.remove('flex');
                }
                if (tecnicoFileInput) tecnicoFileInput.value = '';
            }

            if (tecnicoFileInput) {
                tecnicoFileInput.addEventListener('change', function() {
                    if (tecnicoFileInput.files.length > 0) {
                        const file = tecnicoFileInput.files[0];
                        if (!file.type.startsWith('image/')) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Tipo no permitido',
                                    text: 'Solo se permiten imágenes.',
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 3500
                                });
                            }
                            tecnicoFileInput.value = '';
                            return;
                        }
                        tecnicoShowPreview(file);
                    }
                });
            }

            if (tecnicoTextarea && tecnicoFileInput) {
                tecnicoTextarea.addEventListener('paste', function(e) {
                    const items = (e.clipboardData || window.clipboardData).items;
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            e.preventDefault();
                            const file = item.getAsFile();
                            const dt = new DataTransfer();
                            dt.items.add(file);
                            tecnicoFileInput.files = dt.files;
                            tecnicoShowPreview(file);
                            break;
                        }
                    }
                });
            }

            if (tecnicoRemoveBtn) {
                tecnicoRemoveBtn.addEventListener('click', tecnicoClearPreview);
            }

            // ─── AJAX Form Submit ──────────────────────────────────────────
            const tecnicoForm = document.getElementById('tecnico-message-form');
            if (tecnicoForm) {
                tecnicoForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const submitBtn = tecnicoForm.querySelector('[type="submit"]');
                    const originalBtnContent = submitBtn ? submitBtn.innerHTML : '';
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML =
                            '<span class="material-symbols-outlined animate-spin !text-[14px]">progress_activity</span> Enviando...';
                    }

                    try {
                        const formData = new FormData(tecnicoForm);
                        const response = await fetch(tecnicoForm.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')
                                    .content
                            }
                        });

                        const contentType = response.headers.get('content-type');
                        if (contentType && contentType.includes('application/json')) {
                            const data = await response.json();
                            if (data.success) {
                                const wasInternal = tecnicoForm.querySelector('[name="is_internal"]')
                                    ?.checked;
                                tecnicoForm.reset();
                                tecnicoClearPreview();
                                if (wasInternal && tecnicoForm.querySelector('[name="is_internal"]')) {
                                    tecnicoForm.querySelector('[name="is_internal"]').checked = true;
                                }
                                if (window.Swal) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: data.message || 'Enviado',
                                        toast: true,
                                        position: 'top-end',
                                        showConfirmButton: false,
                                        timer: 3000,
                                        timerProgressBar: true
                                    });
                                }
                                if (timeoutId) clearTimeout(timeoutId);
                                poll();
                            } else {
                                throw new Error(data.message || 'Error al enviar');
                            }
                        } else {
                            window.location.reload();
                        }
                    } catch (error) {
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error.message || 'No se pudo enviar el mensaje'
                            });
                        }
                    } finally {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalBtnContent;
                        }
                    }
                });
            }

            // ─── Scroll helper ─────────────────────────────────────────────
            const tecnicoScrollArea = document.getElementById('tecnico-messages-scroll-area');

            function tecnicoScrollToBottom() {
                if (tecnicoScrollArea) {
                    tecnicoScrollArea.scrollTop = tecnicoScrollArea.scrollHeight;
                }
            }
            tecnicoScrollToBottom();

            // ─── Polling ───────────────────────────────────────────────────
            const poll = async () => {
                if (isPolling) return;
                if (document.hidden) {
                    timeoutId = setTimeout(poll, 1000);
                    return;
                }
                isPolling = true;
                try {
                    const url = new URL(updatesUrl, window.location.origin);
                    url.searchParams.append('last_message_id', lastMessageId);
                    url.searchParams.append('current_status', currentStatus);

                    const response = await fetch(url.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    if (response.ok) {
                        const data = await response.json();

                        if (data.correction_requested) {
                            Swal.fire({
                                title: '¡Atenció!n',
                                text: 'El supervisor ha evaluado tu reporte: ' + data
                                    .correction_message,
                                icon: 'warning',
                                confirmButtonText: 'Revisar y corregir',
                                confirmButtonColor: '#4f46e5',
                                allowOutsideClick: false
                            }).then(() => window.location.reload());
                            return;
                        }

                        if (data.has_new_messages && data.html) {
                            const container = document.getElementById('tecnico-messages-container');
                            if (container) {
                                const placeholder = container.querySelector('#empty-messages-placeholder');
                                if (placeholder) placeholder.remove();
                                container.insertAdjacentHTML('beforeend', data.html);
                                lastMessageId = data.latest_id;
                                tecnicoScrollToBottom();
                            }
                        }

                        if (data.status_changed) {
                            currentStatus = data.new_status;
                            if (data.new_status === 'closed') {
                                Swal.fire({
                                    title: '¡Ticket Cerrado!',
                                    text: 'El usuario ha validado y cerrado el ticket.',
                                    icon: 'success',
                                    confirmButtonText: 'Entendido',
                                    confirmButtonColor: '#10b981',
                                    allowOutsideClick: false
                                }).then(() => window.location.reload());
                                return;
                            }
                            if (data.protocol_updated || data.replacement_updated) {
                                window.location.reload();
                                return;
                            }
                        }
                    }
                } catch (err) {
                    console.error('Error polling ticket updates:', err);
                } finally {
                    isPolling = false;
                }

                timeoutId = setTimeout(poll, 1000);
            };

            poll();
        });
    </script>
@endpush
