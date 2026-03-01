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
            
            <div class="mb-8 flex justify-center">
                <div class="relative flex h-24 w-24 items-center justify-center rounded-3xl bg-white shadow-xl shadow-brand-500/10 dark:bg-gray-800 dark:shadow-none ring-1 ring-gray-100 dark:ring-gray-700">
                    <span class="material-symbols-outlined text-5xl text-brand-500">hourglass_empty</span>
                    <div class="absolute -bottom-2 -right-2 flex h-8 w-8 items-center justify-center rounded-full bg-orange-500 text-white ring-4 ring-gray-50 dark:ring-gray-900 animate-bounce shadow-lg shadow-orange-500/30">
                        <span class="material-symbols-outlined text-sm">lock_clock</span>
                    </div>
                </div>
            </div>

            <h1 class="bg-gradient-to-br from-brand-600 to-brand-400 bg-clip-text text-8xl font-black text-transparent dark:from-brand-500 dark:to-brand-300 drop-shadow-sm">
                419
            </h1>

            <div class="mt-4 space-y-4">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl">
                    Sesión Expirada
                </h2>
                <p class="text-base leading-relaxed text-gray-500 dark:text-gray-400">
                    Por motivos de seguridad, tu sesión ha caducado debido a un periodo prolongado de inactividad. Por favor, recarga la página o vuelve a entrar.
                </p>
            </div>

            <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <button onclick="window.location.reload()" 
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:scale-[1.02] active:scale-[0.98] dark:shadow-none sm:w-auto">
                    <span class="material-symbols-outlined text-lg">refresh</span>
                    Recargar Página
                </button>
                <a href="{{ route('login') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-6 py-3.5 text-sm font-bold text-gray-700 shadow-sm transition-all hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white sm:w-auto">
                    <span class="material-symbols-outlined text-lg">login</span>
                    Ir al Inicio
                </a>
            </div>
            
        </div>
    </div>
@endsection
