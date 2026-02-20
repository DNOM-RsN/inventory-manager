@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-270">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-title-md2 font-bold text-black dark:text-white">
                Editar Ubicación
            </h2>
            <nav>
                <ol class="flex items-center gap-2">
                    <li><a class="font-medium" href="{{ route('dashboard') }}">Dashboard /</a></li>
                    <li><a class="font-medium" href="{{ route('distribution-points.index') }}">Ubicaciones /</a></li>
                    <li class="font-medium text-primary">Editar</li>
                </ol>
            </nav>
        </div>

        <div class="rounded-sm border border-stroke bg-white shadow-default dark:border-strokedark dark:bg-boxdark">
            <div class="border-b border-stroke px-6.5 py-4 dark:border-strokedark">
                <h3 class="font-medium text-black dark:text-white">
                    Editar Ubicación: {{ $distributionPoint->name }}
                </h3>
            </div>
            <form action="{{ route('distribution-points.update', $distributionPoint) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="p-6.5">
                    <div class="mb-4.5 flex flex-col gap-6 xl:flex-row">
                        <div class="w-full xl:w-1/2">
                            <label class="mb-2.5 block text-black dark:text-white">
                                Nombre de la Ubicación <span class="text-meta-1">*</span>
                            </label>
                            <input type="text" name="name" value="{{ $distributionPoint->name }}" required
                                class="w-full rounded border-[1.5px] border-stroke bg-transparent px-5 py-3 font-medium outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter dark:border-form-strokedark dark:bg-form-input dark:focus:border-primary" />
                        </div>

                        <div class="w-full xl:w-1/2">
                            <label class="mb-2.5 block text-black dark:text-white">
                                Tipo
                            </label>
                            <select name="type"
                                class="w-full rounded border-[1.5px] border-stroke bg-transparent px-5 py-3 font-medium outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter dark:border-form-strokedark dark:bg-form-input dark:focus:border-primary">
                                <option value="">Seleccionar Tipo...</option>
                                <option value="Financiera" {{ $distributionPoint->type == 'Financiera' ? 'selected' : '' }}>
                                    Financiera</option>
                                <option value="Dealer" {{ $distributionPoint->type == 'Dealer' ? 'selected' : '' }}>Dealer
                                </option>
                                <option value="Sucursal" {{ $distributionPoint->type == 'Sucursal' ? 'selected' : '' }}>
                                    Sucursal</option>
                                <option value="Otro" {{ $distributionPoint->type == 'Otro' ? 'selected' : '' }}>Otro
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="mb-2.5 block text-black dark:text-white">
                            Dirección
                        </label>
                        <textarea rows="3" name="address"
                            class="w-full rounded border-[1.5px] border-stroke bg-transparent px-5 py-3 font-medium outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter dark:border-form-strokedark dark:bg-form-input dark:focus:border-primary">{{ $distributionPoint->address }}</textarea>
                    </div>

                    <div class="mb-4.5 flex flex-col gap-6 xl:flex-row">
                        <div class="w-full xl:w-1/2">
                            <label class="mb-2.5 block text-black dark:text-white">
                                Nombre de Contacto
                            </label>
                            <input type="text" name="contact_name" value="{{ $distributionPoint->contact_name }}"
                                class="w-full rounded border-[1.5px] border-stroke bg-transparent px-5 py-3 font-medium outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter dark:border-form-strokedark dark:bg-form-input dark:focus:border-primary" />
                        </div>
                        <div class="w-full xl:w-1/2">
                            <label class="mb-2.5 block text-black dark:text-white">
                                Teléfono / Celular
                            </label>
                            <input type="text" name="contact_phone" value="{{ $distributionPoint->contact_phone }}"
                                class="w-full rounded border-[1.5px] border-stroke bg-transparent px-5 py-3 font-medium outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter dark:border-form-strokedark dark:bg-form-input dark:focus:border-primary" />
                        </div>
                    </div>

                    <button
                        class="flex w-full justify-center rounded bg-primary p-3 font-medium text-gray hover:bg-opacity-90">
                        Actualizar Ubicación
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
