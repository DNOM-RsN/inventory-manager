@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-75 group-data-[sidebar-size=lg]:ltr:ml-75 group-data-[sidebar-size=lg]:rtl:mr-75 group-data-[sidebar-size=sm]:xl:ml-20 group-data-[sidebar-size=sm]:ltr:ml-20 group-data-[sidebar-size=sm]:rtl:mr-20 group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white mb-6">Detalle de Cliente: {{ $client->name }}</h1>

            <div
                class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p><strong>Nombre:</strong> {{ $client->name }}</p>
                <p><strong>Documento:</strong> {{ $client->document_number }}</p>
                <p><strong>Teléfono:</strong> {{ $client->phone }}</p>
                <p><strong>Email:</strong> {{ $client->email }}</p>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('clients.index') }}"
                        class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-200">Volver</a>
                    <a href="{{ route('clients.edit', $client) }}"
                        class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-brand-600">Editar</a>
                </div>
            </div>
        </div>
    </div>
@endsection
