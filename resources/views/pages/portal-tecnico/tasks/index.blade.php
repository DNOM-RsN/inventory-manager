@extends('layouts.app')

@section('header')
        <h2 class="text-xl font-black uppercase tracking-tighter text-gray-800 dark:text-gray-200">
            {{ $title ?? 'Mis Tareas' }}
        </h2>
@endsection

@section('content')

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
            <x-common.component-card title="Lista de Tareas Asignadas">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-800/50 dark:text-gray-400">
                            <tr>
                                <th scope="col" class="px-6 py-4"># Tarea</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">Tipo</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tasks as $task)
                                <tr class="border-b dark:border-gray-700">
                                    <td class="px-6 py-4">{{ $task->id }}</td>
                                    <td class="px-6 py-4 font-bold">{{ $task->title }}</td>
                                    <td class="px-6 py-4 uppercase text-xs">{{ str_replace('_', ' ', $task->type) }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                            $badges = [
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'in_progress' => 'bg-blue-100 text-blue-800',
                                                'completed' => 'bg-green-100 text-green-800',
                                                'cancelled' => 'bg-red-100 text-red-800'
                                            ];
                                            $labels = [
                                                'pending' => 'Pendiente',
                                                'in_progress' => 'En Progreso',
                                                'completed' => 'Completada',
                                                'cancelled' => 'Cancelada'
                                            ];
                                        @endphp
                                        <span class="badge {{ $badges[$task->status] ?? 'bg-gray-100 text-gray-800' }} px-2 py-1 rounded text-xs font-bold">
                                            {{ $labels[$task->status] ?? $task->status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('tecnico-portal.tasks.show', $task) }}" class="btn btn-sm btn-primary">
                                            Ver Detalles / Reportar Uso
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center">No tienes tareas asignadas actualmente.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-common.component-card>
        </div>
    </div>
@endsection
