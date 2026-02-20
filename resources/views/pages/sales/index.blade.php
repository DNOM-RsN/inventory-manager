@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white mb-6">Historial de Ventas</h1>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-900 dark:bg-gray-800 dark:text-gray-200">
                        <tr>
                            <th class="px-6 py-4">ID Venta</th>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">Vendedor</th>
                            <th class="px-6 py-4">Monto</th>
                            <th class="px-6 py-4">Estado</th>
                            <th class="px-6 py-4">Fecha</th>
                            <th class="px-6 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($sales as $sale)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-6 py-4">#{{ $sale->id }}</td>
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">{{ $sale->client->name }}
                                </td>
                                <td class="px-6 py-4">{{ $sale->user->name }}</td>
                                <td class="px-6 py-4">${{ number_format($sale->total_amount, 2) }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                        {{ ucfirst($sale->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('sales.show', $sale) }}"
                                        class="text-brand-600 hover:text-brand-700">Ver Detalle</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $sales->links() }}
            </div>
        </div>
    </div>
@endsection
