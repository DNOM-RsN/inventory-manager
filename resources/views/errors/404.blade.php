@extends('layouts.app')

@section('title', '404 Not Found')

@section('content')
    <div class="flex h-[calc(100vh-5rem)] items-center justify-center">
        <div class="text-center">
            <h1 class="text-9xl font-bold text-gray-200 dark:text-gray-800">404</h1>
            <h2 class="mt-4 text-2xl font-bold text-gray-800 dark:text-white">Página no encontrada</h2>
            <p class="mt-2 text-gray-500 dark:text-gray-400">La página que buscas no existe o ha sido movida.</p>
            <a href="{{ route('dashboard') }}"
                class="mt-6 inline-flex items-center gap-2 rounded-lg bg-brand-500 px-6 py-3 text-white transition-colors hover:bg-brand-600">
                <span class="material-symbols-outlined">arrow_back</span>
                Volver al inicio
            </a>
        </div>
    </div>
@endsection
