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
                        <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4 px-3">Módulos Core
                        </h3>
                        <a href="#dashboard"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">dashboard</span>
                            Dashboard
                        </a>
                        <a href="#gps"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">satellite_alt</span>
                            Lotes GPS
                        </a>
                        <a href="#sim"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">sim_card</span>
                            SIM Cards
                        </a>
                        <a href="#inventario"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">inventory_2</span>
                            Inventario
                        </a>
                    </div>

                    <div class="pt-6 mt-6 border-t border-gray-100 dark:border-gray-800">
                        <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4 px-3">Avanzado</h3>
                        <a href="#pwa"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">install_mobile</span>
                            PWA & Offline
                        </a>
                        <a href="#despliegue"
                            class="group flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 hover:text-brand-600 dark:hover:text-brand-400 transition-all">
                            <span
                                class="material-symbols-outlined mr-3 text-lg group-hover:scale-110 transition-transform">cloud_upload</span>
                            Despliegue
                        </a>
                    </div>
                </nav>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 max-w-5xl">
            <div
                class="prose prose-slate dark:prose-invert max-w-none bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-8 lg:p-12 shadow-sm">

                <header class="mb-12 pb-12 border-b border-gray-100 dark:border-gray-800">
                    <div
                        class="inline-flex items-center px-3 py-1 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400 text-xs font-bold uppercase tracking-wider mb-6">
                        Documentación Oficial
                    </div>
                    <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 dark:text-white mb-6 tracking-tight">
                        Centro de Ayuda</h1>
                    <p class="text-xl text-gray-500 dark:text-gray-400 leading-relaxed max-w-3xl">
                        Guía completa para la operación y administración de la plataforma <strong>FUELCHECK HN</strong>.
                    </p>
                </header>

                <!-- Introducción -->
                <section id="introduccion" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg shadow-brand-200 dark:shadow-none font-black text-xl">1</span>
                        Introducción
                    </h2>
                    <p class="text-lg text-gray-600 dark:text-gray-400 leading-relaxed mb-10">
                        <strong>FUELCHECK HN</strong> es una solución centralizada para la gestión de activos tecnológicos.
                        Construido con <strong>Laravel 12</strong> y <strong>Tailwind CSS</strong>, ofrece una interfaz
                        reactiva
                        y optimizada para la toma de decisiones.
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div
                            class="p-8 bg-gray-50 dark:bg-gray-800/30 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h4 class="font-bold text-gray-900 dark:text-white text-lg mb-4">Core Tecnológico</h4>
                            <div class="flex flex-wrap gap-2 text-xs font-bold uppercase tracking-widest">
                                <span class="px-2 py-1 bg-brand-50 dark:bg-brand-500/10 text-brand-600 rounded">PHP
                                    8.3</span>
                                <span class="px-2 py-1 bg-blue-50 dark:bg-blue-500/10 text-blue-600 rounded">Vite 6</span>
                                <span
                                    class="px-2 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 rounded">Alpine.js</span>
                                <span class="px-2 py-1 bg-amber-50 dark:bg-amber-500/10 text-amber-600 rounded">PWA</span>
                            </div>
                        </div>
                        <div
                            class="p-8 bg-gray-50 dark:bg-gray-800/30 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <h4 class="font-bold text-gray-900 dark:text-white text-lg mb-4">Funciones Clave</h4>
                            <ul class="text-sm space-y-2 text-gray-600 dark:text-gray-400">
                                <li>• Validación de IMEI en tiempo real</li>
                                <li>• Generación de reportes dinámicos</li>
                                <li>• Sistema de tickets integrado</li>
                                <li>• Distribución con firma digital</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Instalación -->
                <section id="instalacion" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">2</span>
                        Instalación
                    </h2>
                    <div class="space-y-6">
                        <p class="text-gray-600 dark:text-gray-400 leading-relaxed">Pasos para configurar el entorno de
                            desarrollo y producción:</p>
                        <div
                            class="bg-gray-900 rounded-2xl p-6 border border-gray-800 font-mono text-sm text-gray-300 overflow-x-auto shadow-xl">
                            <p class="text-brand-500 mb-2 font-bold">// 1. Requisitos</p>
                            <p class="text-gray-500 text-xs mb-2"># PHP 8.2+, Node.js, Composer, PNPM</p>

                            <p class="text-brand-500 mt-4 mb-2 font-bold">// 2. Dependencias</p>
                            <p>composer install</p>
                            <p>pnpm install</p>

                            <p class="text-brand-500 mt-4 mb-2 font-bold">// 3. Configuración</p>
                            <p>cp .env.example .env</p>
                            <p>php artisan key:generate</p>
                            <p>php artisan storage:link</p>

                            <p class="text-brand-500 mt-4 mb-2 font-bold">// 4. Base de Datos</p>
                            <p>php artisan migrate --seed</p>

                            <p class="text-brand-500 mt-4 mb-2 font-bold">// 5. Ejecución</p>
                            <p>pnpm run dev</p>
                            <p>php artisan serve</p>
                        </div>
                    </div>
                </section>

                <!-- Dashboard -->
                <section id="dashboard" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">3</span>
                        Dashboard
                    </h2>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/dashboard.png') }}" alt="Dashboard" class="w-full">
                        <div
                            class="bg-gray-50 dark:bg-gray-800/50 p-4 border-t border-gray-200 dark:border-gray-800 text-center italic text-xs text-gray-500 dark:text-gray-400">
                            Dashboard principal con métricas de stock y actividad.
                        </div>
                    </div>
                </section>

                <!-- GPS -->
                <section id="gps" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">4</span>
                        Lotes GPS
                    </h2>
                    <p class="mb-8 text-gray-600 dark:text-gray-400">
                        Permite la recepción masiva de equipos. El sistema soporta validación inteligente para evitar
                        duplicaciones de IMEI y errores humanos.
                    </p>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/gps-batches.png') }}" alt="GPS Lotes" class="w-full">
                    </div>
                    <div class="p-6 bg-blue-50 dark:bg-blue-900/10 border-l-4 border-blue-500 rounded-r-xl">
                        <p class="text-sm text-blue-900 dark:text-blue-300 font-medium">Tip: Usa el botón de visibilidad de
                            columnas para personalizar tu vista de reporte maestro.</p>
                    </div>
                </section>

                <!-- SIM -->
                <section id="sim" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">5</span>
                        Gestión de SIM Cards
                    </h2>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/sim-cards.png') }}" alt="SIM Cards" class="w-full">
                    </div>
                </section>

                <!-- Inventario -->
                <section id="inventario" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">6</span>
                        Distribuciones e Inventario
                    </h2>
                    <div class="mb-10 rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-800 shadow-2xl">
                        <img src="{{ asset('images/docs/distributions.png') }}" alt="Distribuciones" class="w-full">
                    </div>
                </section>

                <!-- PWA -->
                <section id="pwa" class="mb-20 scroll-mt-28">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-8 flex items-center">
                        <span
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">7</span>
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
                            class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center mr-4 shadow-lg font-black text-xl">8</span>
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
