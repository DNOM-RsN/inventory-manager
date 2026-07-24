@extends('layouts.app')

@section('title', 'Notificaciones')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">

    <!-- Page header -->
    <div class="sm:flex sm:justify-between sm:items-center mb-8">
        <!-- Left: Title -->
        <div class="mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Todas tus Notificaciones</h1>
        </div>

        <!-- Right: Actions -->
        <div class="grid grid-flow-col sm:auto-cols-max justify-start sm:justify-end gap-2">
            <form action="{{ route('notifications.mark-all-as-read') }}" method="POST">
                @csrf
                <button type="submit" class="btn bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600 text-gray-600 dark:text-gray-300">
                    <span class="material-symbols-outlined mr-2">done_all</span> Marcar todas como leídas
                </button>
            </form>
        </div>
    </div>

    <!-- Content -->
    <div class="bg-white dark:bg-gray-800 shadow-lg rounded-sm border border-gray-200 dark:border-gray-700">
        <div class="p-3">
            @if(count($notifications) > 0)
                <ul class="my-1 space-y-2">
                    @foreach($notifications as $notification)
                        <li class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg {{ !$notification->is_read ? 'border-l-4 border-brand-500' : '' }}">
                            <div class="flex items-center space-x-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white dark:bg-gray-800 shadow-sm">
                                    <span class="material-symbols-outlined text-gray-500">{{ $notification->data['icon'] ?? 'notifications' }}</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800 dark:text-gray-100">
                                        {{ $notification->data['title'] ?? 'Notificación' }}
                                    </p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $notification->data['action'] ?? '' }} {{ $notification->data['project'] ?? '' }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        {{ $notification->created_at_human }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                @if(isset($notification->data['url']) && $notification->data['url'] !== '#')
                                    <a href="{{ $notification->data['url'] }}" class="text-sm font-medium text-brand-500 hover:text-brand-600">
                                        Ver detalles &rarr;
                                    </a>
                                @endif
                                @if(!$notification->is_read)
                                    <span class="inline-flex items-center rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-medium text-brand-800 dark:bg-brand-900 dark:text-brand-300">
                                        Nueva
                                    </span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="text-center py-8">
                    <span class="material-symbols-outlined text-gray-300 text-5xl mb-2">notifications_off</span>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">No hay notificaciones</h3>
                    <p class="mt-1 text-sm text-gray-500">Actualmente no tienes ninguna notificación registrada en el sistema.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
