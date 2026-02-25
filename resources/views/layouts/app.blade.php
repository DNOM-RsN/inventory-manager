<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $appSettings = \App\Models\AppSetting::whereIn('key', ['app_name', 'app_logo', 'app_icon'])->pluck(
            'value',
            'key',
        );
        $appName = $appSettings['app_name'] ?? config('app.name');
        $appLogo = $appSettings['app_logo'] ?? null;
        $appIcon = $appSettings['app_icon'] ?? null;
    @endphp

    <title>{{ $title ?? 'Dashboard' }} | {{ $appName }}</title>

    <!-- SEO & Meta Tags -->
    <meta name="description"
        content="Inventory Manager - Sistema profesional de gestión de inventario para hardware GPS y conectividad SIM. Optimizado para logística y control de activos.">
    <meta name="keywords" content="inventory, manager, gps, sim card, hardware, logistics, tracking, fuelcheck">
    <meta name="author" content="FUELCHECK HN">
    <meta name="robots" content="index, follow">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'Dashboard' }} | {{ $appName }}">
    <meta property="og:description" content="Gestión eficiente de hardware GPS y SIM cards con Inventory Manager.">
    <meta property="og:image" content="{{ asset('pwa-192x192.png') }}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ url()->current() }}">
    <meta property="twitter:title" content="{{ $title ?? 'Dashboard' }} | {{ $appName }}">
    <meta property="twitter:description" content="Gestión eficiente de hardware GPS y SIM cards con Inventory Manager.">
    <meta property="twitter:image" content="{{ asset('pwa-192x192.png') }}">

    @if ($appIcon)
        <link rel="icon" href="{{ asset('storage/' . $appIcon) }}">
    @elseif ($appLogo)
        <link rel="icon" href="{{ asset('storage/' . $appLogo) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <link rel="manifest" href="/manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $appName }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa-192x192.png') }}">
    <meta name="theme-color" content="#ffffff">

    <!-- Scripts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    <!-- Alpine.js -->
    {{-- <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script> --}}

    <!-- Theme Store -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                init() {
                    const savedTheme = localStorage.getItem('theme');
                    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' :
                        'light';
                    this.theme = savedTheme || systemTheme;
                    this.updateTheme();
                },
                theme: 'light',
                toggle() {
                    this.theme = this.theme === 'light' ? 'dark' : 'light';
                    localStorage.setItem('theme', this.theme);
                    this.updateTheme();
                },
                updateTheme() {
                    const html = document.documentElement;
                    const body = document.body;
                    if (this.theme === 'dark') {
                        html.classList.add('dark');
                        body.classList.add('dark', 'bg-gray-900');
                    } else {
                        html.classList.remove('dark');
                        body.classList.remove('dark', 'bg-gray-900');
                    }
                }
            });

            Alpine.store('sidebar', {
                isExpanded: false, // Will be initialized in init()
                isMobileOpen: false,
                isHovered: false,

                init() {
                    const saved = localStorage.getItem('sidebar-expanded');
                    if (saved !== null) {
                        this.isExpanded = saved === 'true';
                    } else {
                        this.isExpanded = window.innerWidth >= 1280;
                    }
                },

                toggleExpanded() {
                    this.isExpanded = !this.isExpanded;
                    this.isMobileOpen = false;
                    localStorage.setItem('sidebar-expanded', this.isExpanded);
                },

                toggleMobileOpen() {
                    this.isMobileOpen = !this.isMobileOpen;
                },

                setMobileOpen(val) {
                    this.isMobileOpen = val;
                },

                setHovered(val) {
                    if (window.innerWidth >= 1280 && !this.isExpanded) {
                        this.isHovered = val;
                    }
                }
            });
        });
    </script>

    <!-- Apply dark mode immediately to prevent flash -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            const theme = savedTheme || systemTheme;
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

</head>

<body x-data="{ 'loaded': true }" x-init="const checkMobile = () => {
    if (window.innerWidth < 1280) {
        $store.sidebar.setMobileOpen(false);
        // On mobile, isExpanded doesn't strictly matter for visibility but we keep it false
        // to ensure if they resize back to desktop it might need re-evaluation
        // However, we want to PRESERVE the user preference when going back to desktop.
    } else {
        $store.sidebar.isMobileOpen = false;
        // Restore preference or default to true
        const saved = localStorage.getItem('sidebar-expanded');
        if (saved !== null) {
            $store.sidebar.isExpanded = saved === 'true';
        } else {
            $store.sidebar.isExpanded = true;
        }
    }
};
window.addEventListener('resize', checkMobile);">

    {{-- preloader --}}
    <x-common.preloader />
    {{-- preloader end --}}

    <div class="min-h-screen xl:flex">
        @include('layouts.backdrop')
        @include('layouts.sidebar')

        <div class="flex-1 transition-all duration-300 ease-in-out"
            :class="{
                'xl:ml-[290px]': $store.sidebar.isExpanded || $store.sidebar.isHovered,
                'xl:ml-[90px]': !$store.sidebar.isExpanded && !$store.sidebar.isHovered,
                'ml-0': $store.sidebar.isMobileOpen
            }">
            <!-- app header start -->
            @include('layouts.app-header')
            <!-- app header end -->
            <div class="p-4 mx-auto max-w-(--breakpoint-2xl) md:p-6">
                @yield('content')
            </div>
        </div>

    </div>

    <!-- SweetAlert2 Dark Mode Support -->
    <style>
        .dark .swal2-popup {
            background-color: #1f2937 !important;
            /* bg-gray-800 */
            color: #f3f4f6 !important;
            /* text-gray-100 */
            border: 1px solid #374151;
            /* border-gray-700 */
        }

        .dark .swal2-title {
            color: #f3f4f6 !important;
        }

        .dark .swal2-content,
        .dark .swal2-html-container {
            color: #d1d5db !important;
            /* text-gray-300 */
        }

        .dark .swal2-input,
        .dark .swal2-select,
        .dark .swal2-textarea {
            background-color: #111827 !important;
            /* bg-gray-900 */
            color: white !important;
            border-color: #4b5563 !important;
            /* border-gray-600 */
        }

        .dark .swal2-select option {
            background-color: #111827;
            color: white;
        }

        /* Buttons adaptation if needed, though usually they inherit or use standard colors */
        .dark .swal2-confirm {
            background-color: #4f46e5 !important;
            /* brand-600/indigo-600 */
        }

        .dark .swal2-cancel {
            background-color: #374151 !important;
            /* gray-700 */
            color: #d1d5db !important;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '¡Operación Exitosa!',
                    text: "{{ session('success') }}",
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end',
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
                });
            @endif

            @if (session('error') || $errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Atención',
                    text: "{{ session('error') ?: $errors->first() }}",
                    confirmButtonColor: '#4f46e5',
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
                });
            @endif
        });
    </script>
</body>
@stack('scripts')

</html>
