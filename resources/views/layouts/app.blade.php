<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="vapid-public-key" content="{{ config('app.vapid_public_key', env('VAPID_PUBLIC_KEY', '')) }}">
    @endauth

    @php
        $faviconImage = $globalAppLogo ?? null;
    @endphp

    @if ($faviconImage)
        <link rel="icon" href="{{ asset($faviconImage) }}" />
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" />
    @endif
    <title>{{ $globalAppName }} | Inventory Management System</title>
    <!-- SEO & Meta Tags -->
    <meta name="description"
        content="Inventory Manager - Sistema profesional de gestión de inventario para hardware GPS y conectividad SIM. Optimizado para logística y control de activos.">
    <meta name="keywords" content="inventory, manager, gps, sim card, hardware, logistics, tracking, fuelcheck">
    <meta name="author" content="FUELCHECK HN">
    <meta name="robots" content="index, follow">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'Dashboard' }} | {{ $globalAppName }}">
    <meta property="og:description" content="Gestión eficiente de hardware GPS y SIM cards con Inventory Manager.">
    <meta property="og:image" content="{{ asset('pwa-192x192.png') }}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ url()->current() }}">
    <meta property="twitter:title" content="{{ $title ?? 'Dashboard' }} | {{ $globalAppName }}">
    <meta property="twitter:description" content="Gestión eficiente de hardware GPS y SIM cards con Inventory Manager.">
    <meta property="twitter:image" content="{{ asset('pwa-192x192.png') }}">


    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $globalAppName }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa-192x192.png') }}">
    <meta name="theme-color" content="#ffffff">

    <!-- Scripts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- DataTables Core & Buttons Extension --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
        /* DataTable Global Tailwind Styles */
        .dataTables_wrapper { padding: 1.5rem !important; padding-top: 0.5rem !important; }
        .dataTables_filter { color: #4b5563 !important; font-size: 0.875rem !important; font-weight: 500 !important; margin-bottom: 1rem !important; }
        .dark .dataTables_filter { color: #9ca3af !important; }
        .dataTables_filter input { border-radius: 0.75rem !important; border: 1px solid #e5e7eb !important; padding: 0.5rem 1rem !important; background: #f9fafb !important; font-weight: 600 !important; font-size: 0.875rem !important; outline: none !important; margin-left: 0.5rem !important; }
        .dark .dataTables_filter input { background: #111827 !important; border-color: #374151 !important; color: #fff !important; }
        table.dataTable { border-bottom: none !important; border-collapse: collapse !important; width: 100% !important; }
        table.dataTable thead th { border-bottom: 1px solid #f3f4f6 !important; padding: 1rem 1.5rem !important; background: #f9fafb !important; color: #4b5563 !important; text-align: left; font-size: 0.75rem; text-transform: uppercase; font-weight: 600; white-space: nowrap !important; }
        .dark table.dataTable thead th { background: rgba(17, 24, 39, 0.4) !important; border-color: #1f2937 !important; color: #9ca3af !important; }
        table.dataTable tbody td { padding: 0.75rem 1rem !important; border-bottom: 1px solid #f3f4f6 !important; white-space: normal !important; overflow-wrap: break-word !important; word-break: normal !important; font-size: 0.8125rem !important; }
        .dark table.dataTable tbody td { border-color: #374151 !important; color: #9ca3af !important; padding: 0.75rem 1rem !important;}
        .dataTables_info { color: #6b7280 !important; font-size: 0.875rem !important; font-weight: 500 !important; margin-top: 1rem !important; }
        .dark .dataTables_info { color: #9ca3af !important; }
        .dataTables_length { color: #6b7280 !important; font-size: 0.875rem !important; font-weight: 500 !important; margin-top: 1rem !important; display: flex !important; align-items: center !important; }
        .dark .dataTables_length { color: #9ca3af !important; }
        .dataTables_length::before { content: ""; display: block; height: 1rem; width: 1px; background: #e5e7eb; margin: 0 1rem; }
        .dark .dataTables_length::before { background: #374151; }
        .dataTables_length select { border-radius: 0.5rem !important; border: 1px solid #e5e7eb !important; padding: 0.25rem 0.5rem !important; background: #f9fafb !important; font-weight: 600 !important; font-size: 0.75rem !important; outline: none !important; margin: 0 0.5rem !important; cursor: pointer !important; border-color: #d1d5db !important; }
        .dark .dataTables_length select { background: #111827 !important; border-color: #31394a !important; color: #fff !important; }
        .dataTables_paginate { margin-top: 1rem !important; }
        .dataTables_paginate .paginate_button { border-radius: 0.5rem !important; font-weight: 600 !important; padding: 0.4rem 0.8rem !important; }
        .dark .dataTables_paginate .paginate_button { color: #9ca3af !important; }
        .dataTables_paginate .paginate_button.current { background: #3b82f6 !important; border-color: #3b82f6 !important; color: #fff !important; }
        /* DataTable Export Buttons Styles */
        .dt-buttons { display: flex !important; gap: 0.5rem !important; margin-bottom: 1.5rem !important; }
        .dt-button { border-radius: 0.75rem !important; border: 1px solid #e5e7eb !important; background: #fff !important; padding: 0.5rem 1rem !important; font-size: 0.75rem !important; font-weight: 800 !important; text-transform: uppercase !important; color: #4b5563 !important; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important; cursor: pointer !important; transition: all 0.2s !important; }
        .dark .dt-button { background: #1f2937 !important; border-color: #374151 !important; color: #d1d5db !important; }
        .dt-button:hover { background: #f3f4f6 !important; border-color: #d1d5db !important; }
        .dark .dt-button:hover { background: #374151 !important; border-color: #4b5563 !important; }

        /* Header Separator (used in table cards across the app) */
        .header-separator { height: 1px; width: 100%; background-color: #f3f4f6; }
        .dark .header-separator { background-color: #374151; }

        /* Custom Scrollbar for Dropdowns / Global */
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        
        /* SweetAlert2 Global Typography Override */
        .swal2-container { font-family: Outfit, sans-serif !important; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(107, 114, 128, 0.2); border-radius: 20px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(156, 163, 175, 0.2); }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(107, 114, 128, 0.4); }

        /* Global Fix for Select / Multi-select Options turning white on white in Windows Chrome/Edge */
        select option {
            background-color: #f9fafb;
            color: #111827;
            padding: 0.5rem 0.75rem;
        }
        select option:checked,
        select option:hover,
        select:focus option:checked {
            background-color: #3b82f6 !important;
            color: #ffffff !important;
        }
        .dark select option {
            background-color: #1f2937;
            color: #f3f4f6;
        }
        .dark select option:checked,
        .dark select option:hover,
        .dark select:focus option:checked {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }
    </style>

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
    @if(app_setting('preloader_enabled', '1') == '1')
        <x-common.preloader />
    @endif
    {{-- preloader end --}}

    <div class="min-h-screen xl:flex">
        @include('layouts.backdrop')
        @include('layouts.sidebar')

        <div class="flex-1 transition-all duration-300 ease-in-out"
            :class="{
                'xl:ml-72.5': $store.sidebar.isExpanded || $store.sidebar.isHovered,
                'xl:ml-22.5': !$store.sidebar.isExpanded && !$store.sidebar.isHovered,
                'ml-0': $store.sidebar.isMobileOpen
            }">
            <!-- app header start -->
            @include('layouts.app-header')
            <!-- app header end -->
            <div class="p-4 w-full md:p-6">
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

        /* Fix SweetAlert z-index and positioning to be below sticky header globally */
        .swal2-container.swal2-top-end {
            z-index: 100002 !important;
            padding-top: 80px !important;
            /* Estar debajo del header */
        }

        .swal2-container.swal2-center {
            z-index: 100002 !important;
        }
    </style>

    <script>
        // Generador de sonido de notificación sintético
        window.playNotificationSound = function() {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const now = audioContext.currentTime;

                // Primer tono
                const osc1 = audioContext.createOscillator();
                const gain1 = audioContext.createGain();

                osc1.type = "sine";
                osc1.frequency.setValueAtTime(880, now);

                gain1.gain.setValueAtTime(0, now);
                gain1.gain.linearRampToValueAtTime(0.25, now + 0.01);
                gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.18);

                osc1.connect(gain1);
                gain1.connect(audioContext.destination);

                osc1.start(now);
                osc1.stop(now + 0.18);

                // Segundo tono
                const osc2 = audioContext.createOscillator();
                const gain2 = audioContext.createGain();

                osc2.type = "sine";
                osc2.frequency.setValueAtTime(1320, now + 0.18);

                gain2.gain.setValueAtTime(0, now + 0.18);
                gain2.gain.linearRampToValueAtTime(0.2, now + 0.19);
                gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.36);

                osc2.connect(gain2);
                gain2.connect(audioContext.destination);

                osc2.start(now + 0.18);
                osc2.stop(now + 0.36);
            } catch (e) {
                console.log('Error al reproducir sonido de notificación:', e);
            }
        };

        // Global Toast Notification Function
        window.showToast = function(icon, title, text = null) {
            if (typeof window.playNotificationSound === 'function') {
                window.playNotificationSound();
            }

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });

            Toast.fire({
                icon: icon,
                title: title,
                text: text
            });
        };

        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                window.showToast('success', "{{ session('success') }}");
            @endif

            @if (session('error') || $errors->any())
                // Error alerts usually need confirmation, keep them as normal Swal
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

    <!-- Fix 419 Page Expired (Cache Workaround) -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Check if page has a CSRF meta tag
            let metaCsrf = document.querySelector('meta[name="csrf-token"]');
            if (metaCsrf) {
                fetch('{{ route('csrf.refresh') }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.text())
                    .then(token => {
                        // Update meta tag
                        metaCsrf.setAttribute('content', token);

                        // Update all form inputs
                        document.querySelectorAll('input[name="_token"]').forEach(function(input) {
                            input.value = token;
                        });
                    })
                    .catch(err => console.error('Failed to refresh CSRF token:', err));
            }
        });
    </script>

    {{-- Global DataTables Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    

    {{-- PWA Installation Manager (Foreground) --}}
    <script>
        const isIos = () => /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
        const isInStandaloneMode = () => ('standalone' in window.navigator) && (window.navigator.standalone);

        function showIOSInstallPrompt() {
            Swal.fire({
                title: 'Instalar en iOS',
                html: 'Para instalar la app, toca el ícono Compartir <i class="fa-solid fa-arrow-up-from-bracket mx-1 text-blue-500"></i> en la barra inferior de Safari y selecciona <br><br><b>"Agregar a Inicio"</b> <i class="fa-solid fa-square-plus mx-1 text-gray-400"></i>.',
                icon: 'info',
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#3b82f6',
                background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#000',
            });
        }

        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevenir que el navegador muestre el prompt automáticamente (segundo plano)
            e.preventDefault();
            // Guardar el evento para dispararlo cuando queramos (primer plano)
            deferredPrompt = e;

            console.log('PWA: Ready for foreground installation');

            dispatchEvent(new CustomEvent('pwa-can-install'));
        });

        window.addEventListener('appinstalled', (e) => {
            // Limpiar el prompt una vez instalada
            deferredPrompt = null;
            console.log('PWA: Installed successfully');
        });

        // Función global para disparar la instalación
        window.installPWA = async () => {
            if (!deferredPrompt) {
                if (isIos() && !isInStandaloneMode()) {
                    showIOSInstallPrompt();
                    return;
                }
                console.log('PWA: Install prompt not available or already installed');
                return;
            }
            // Mostrar el prompt de instalación
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            console.log(`PWA: User response to install: ${outcome}`);
            deferredPrompt = null;
        };

        // Mostrar un pequeño tooltip automáticamente al entrar si están en iOS
        document.addEventListener('DOMContentLoaded', () => {
            if (isIos() && !isInStandaloneMode() && !localStorage.getItem('ios_pwa_suggested')) {
                setTimeout(() => {
                    window.showToast('info', 'Toca Compartir y "Agregar a Inicio" para instalar esta App.');
                    localStorage.setItem('ios_pwa_suggested', 'true');
                }, 4000);
            }
        });
    </script>

    {{-- Global Search Component (Alpine) --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('globalSearch', () => ({
                query: '',
                results: {},
                loading: false,
                open: false,
                typingTimer: null,

                init() {
                    this.$watch('query', (value) => {
                        clearTimeout(this.typingTimer);

                        if (value.length < 2) {
                            this.results = {};
                            this.loading = false;
                            return;
                        }

                        this.loading = true;
                        this.open = true;
                        this.typingTimer = setTimeout(() => {
                            this.fetchResults(value);
                        }, 300);
                    });
                },

                fetchResults(value) {
                    fetch(`/api/global-search?q=${encodeURIComponent(value)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.results = data;
                    })
                    .catch(error => {
                        console.error('Error fetching search results:', error);
                        this.results = {};
                    })
                    .finally(() => {
                        this.loading = false;
                    });
                },

                focusSearch() {
                    this.open = true;
                    // Need small timeout to let Alpine render element if hidden
                    setTimeout(() => {
                        this.$refs.searchInput.focus();
                    }, 50);
                },

                closeSearch() {
                    this.open = false;
                    this.query = '';
                    this.results = {};
                }
            }));

            Alpine.data('ajaxToggle', (initialState, url) => ({
                switcherToggle: initialState,
                loading: false,

                async toggleStatus() {
                    if (this.loading) return;
                    this.loading = true;

                    try {
                        const response = await fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            window.showToast('success', data.message);
                            this.switcherToggle = data.is_active !== undefined ? data.is_active : this.switcherToggle;
                        } else {
                            this.switcherToggle = !this.switcherToggle; // Revert error
                            window.showToast('error', data.message || 'Error al actualizar el estado.');
                        }
                    } catch (error) {
                        this.switcherToggle = !this.switcherToggle; // Revert connection error
                        window.showToast('error', 'Error de conexión con el servidor.');
                    } finally {
                        this.loading = false;
                    }
                }
            }));
        });
    </script>
    <!-- Global Image Compression for Lightweight Uploads -->
    <script>
        window.compressImageFile = async function(file) {
            if (!file || !file.type.startsWith('image/')) return file;
            // No comprimir si ya es muy ligera (menor a 400KB) o si es GIF
            if (file.size < 400000 || file.type === 'image/gif') return file; 
            
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = (event) => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        const canvas = document.createElement('canvas');
                        const MAX_WIDTH = 1200;
                        const MAX_HEIGHT = 1200;
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > MAX_WIDTH) {
                                height *= MAX_WIDTH / width;
                                width = MAX_WIDTH;
                            }
                        } else {
                            if (height > MAX_HEIGHT) {
                                width *= MAX_HEIGHT / height;
                                height = MAX_HEIGHT;
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob((blob) => {
                            const newName = file.name.replace(/\.[^/.]+$/, "") + ".jpg";
                            resolve(new File([blob], newName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            }));
                        }, 'image/jpeg', 0.6); // 60% quality shrinks sizes vastly
                    };
                    img.onerror = () => resolve(file);
                };
                reader.onerror = () => resolve(file);
            });
        };

        // Listener global para capturar todas las subidas de foto antes del formulario
        document.addEventListener('change', async function(e) {
            if (e.target.tagName === 'INPUT' && e.target.type === 'file' && !e.target.dataset.compressed) {
                const input = e.target;
                if (!input.files || input.files.length === 0) return;
                
                let needsCompression = false;
                for (let i = 0; i < input.files.length; i++) {
                    if (input.files[i].type.startsWith('image/') && input.files[i].size > 400000) {
                        needsCompression = true;
                        break;
                    }
                }
                
                if (!needsCompression) return;
                
                // Mostrar alerta de carga opcional si toma demasiado, usualmente es en ms
                const btn = input.closest('form')?.querySelector('button[type="submit"]');
                if(btn) btn.disabled = true;
                
                const dt = new DataTransfer();
                for (let i = 0; i < input.files.length; i++) {
                    const compressed = await window.compressImageFile(input.files[i]);
                    dt.items.add(compressed);
                }
                
                input.dataset.compressed = "true"; 
                input.files = dt.files;
                
                // Disparar nuevamente para desencadenar el preview alpino modificado
                input.dispatchEvent(new Event('change', { bubbles: true }));
                if(btn) btn.disabled = false;
                
                setTimeout(() => { delete input.dataset.compressed; }, 500);
            }
        });
    </script>
</body>

{{-- ─── Web Push Subscription (Solo para usuarios autenticados) ─────────────── --}}
@auth
<script>
(function () {
    'use strict';

    const vapidPublicKey = document.querySelector('meta[name="vapid-public-key"]')?.getAttribute('content');
    if (!vapidPublicKey) return; // No configurado todavía

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        console.info('[Push] Web Push no soportado en este navegador.');
        return;
    }

    /** Convierte la VAPID Key de Base64 URL a Uint8Array */
    function urlBase64ToUint8Array(base64String) {
        const padding    = '='.repeat((4 - base64String.length % 4) % 4);
        const base64     = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData    = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    async function registerPush() {
        try {
            const registration = await navigator.serviceWorker.ready;

            // Si ya tiene suscripción activa, salir
            const existing = await registration.pushManager.getSubscription();
            if (existing) return;

            // Solicitar permiso al usuario (solo pregunta una vez)
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                console.info('[Push] Permiso denegado por el usuario.');
                return;
            }

            // Suscribir
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly      : true,
                applicationServerKey : urlBase64ToUint8Array(vapidPublicKey),
            });

            // Enviar suscripción al backend
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const response  = await fetch('/subscriptions', {
                method : 'POST',
                headers: {
                    'Content-Type' : 'application/json',
                    'Accept'       : 'application/json',
                    'X-CSRF-TOKEN' : csrfToken,
                },
                body: JSON.stringify(subscription),
            });

            if (response.ok) {
                console.info('[Push] Suscripción registrada correctamente.');
            } else {
                console.warn('[Push] Error al guardar la suscripción:', response.status);
            }
        } catch (err) {
            console.error('[Push] Error al registrar suscripción:', err);
        }
    }

    // Ejecutar tras la carga del SW
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', registerPush);
    } else {
        registerPush();
    }
})();
</script>
@endauth

{{-- DataTables Core & Extensions JS --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

@stack('scripts')

</html>
