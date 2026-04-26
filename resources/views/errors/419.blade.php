@extends('layouts.fullscreen-layout')

@section('title', 'Sesión Expirada')

@section('content')
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gray-50 dark:bg-gray-900">
        
        <!-- Background decorative elements -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-[20%] -left-[10%] w-[50%] h-[50%] rounded-full bg-brand-500/10 blur-[100px] dark:bg-brand-500/5"></div>
            <div class="absolute top-[60%] -right-[10%] w-[40%] h-[60%] rounded-full bg-orange-500/10 blur-[100px] dark:bg-orange-500/5"></div>
        </div>

        <div class="relative z-10 w-full max-w-lg px-6 text-center">
            
            <div class="mb-4 flex justify-center">
                <img src="{{ asset($globalAppLogo ?? 'images/logo/logo.svg') }}" alt="Logo" class="w-48 h-48 object-contain">
            </div>

            <div class="mb-8 flex justify-center">
                <div class="relative flex h-20 w-20 items-center justify-center rounded-2xl bg-white shadow-xl shadow-brand-500/10 dark:bg-gray-800 dark:shadow-none ring-1 ring-gray-100 dark:ring-gray-700">
                    <span class="material-symbols-outlined text-4xl text-brand-600">history</span>
                    <div class="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 text-white ring-4 ring-gray-50 dark:ring-gray-900 shadow-md">
                        <span class="material-symbols-outlined text-[14px]">lock</span>
                    </div>
                </div>
            </div>

            <h1 class="text-4xl font-black tracking-tighter text-gray-900 dark:text-white uppercase mb-2">
                Sesión Expirada
            </h1>

            <div class="space-y-4">
                <p class="text-sm font-medium leading-relaxed text-gray-500 dark:text-gray-400 max-w-sm mx-auto">
                    Por seguridad, tu sesión se cerró por inactividad. No te preocupes, tus datos están protegidos. Por favor, reingresa al sistema.
                </p>
            </div>

            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <button onclick="window.location.href = '{{ route('login') }}'" 
                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-black uppercase tracking-tighter text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:scale-[1.02] active:scale-[0.98] dark:shadow-none sm:w-auto">
                    <span class="material-symbols-outlined text-sm">refresh</span>
                    Recargar
                </button>
                <a href="{{ route('login') }}"
                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-6 text-sm font-black uppercase tracking-tighter text-gray-700 shadow-sm transition-all hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 sm:w-auto">
                    <span class="material-symbols-outlined text-sm">login</span>
                    Iniciar Sesión
                </a>
            </div>
            
        </div>
    </div>
@endsection

