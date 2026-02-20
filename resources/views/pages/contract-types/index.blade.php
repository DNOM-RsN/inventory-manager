@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between mb-5">
                <div>
                    <h1 class="text-xl font-bold text-gray-800 dark:text-white">Tipos de Contrato (Planes)</h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Configura planes y precios recurrentes</p>
                </div>
                <a href="{{ route('contract-types.create') }}"
                    class="btn btn-primary inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-600 dark:hover:bg-brand-700">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nuevo Plan
                </a>
            </div>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-900 dark:bg-gray-800 dark:text-gray-200">
                        <tr>
                            <th class="px-6 py-4 font-semibold tracking-wider">Nombre</th>
                            <th class="px-6 py-4 font-semibold tracking-wider">Precio Base</th>
                            <th class="px-6 py-4 font-semibold tracking-wider">Ciclo</th>
                            <th class="px-6 py-4 font-semibold tracking-wider">Estado</th>
                            <th class="px-6 py-4 text-right font-semibold tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($contractTypes as $type)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">{{ $type->name }}</td>
                                <td class="px-6 py-4">${{ number_format($type->price, 2) }}</td>
                                <td class="px-6 py-4">{{ $type->billing_period_months }} Mes(es)</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $type->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                                        {{ $type->is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-3 actions">
                                        <a href="{{ route('contract-types.edit', $type) }}"
                                            class="text-gray-500 hover:text-blue-600 dark:hover:text-blue-400">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $contractTypes->links() }}
            </div>
        </div>
    </div>
@endsection
