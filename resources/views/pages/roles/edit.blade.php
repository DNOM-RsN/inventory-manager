@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <div class="mb-5 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-xl font-bold text-gray-800 dark:text-white">Editar Rol: {{ $role->name }}</h1>
                <a href="{{ route('roles.index') }}"
                    class="btn btn-outline inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    Cancelar
                </a>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form action="{{ route('roles.update', $role) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @if ($errors->any())
                        <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-gray-800 dark:text-red-400"
                            role="alert">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-6">
                        <!-- Name -->
                        <div>
                            <label for="name"
                                class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Nombre del Rol</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $role->name) }}"
                                required
                                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                                {{ $role->name === 'Admin' ? 'readonly' : '' }}>
                            @if ($role->name === 'Admin')
                                <p class="text-xs text-gray-500 mt-1">El nombre del rol Super Admin no se puede cambiar.</p>
                            @endif
                        </div>

                        <!-- Permissions -->
                        <div>
                            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">Permisos</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                @foreach ($permissions as $module => $modulePermissions)
                                    <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                                        <h4
                                            class="mb-3 font-medium text-gray-900 dark:text-white border-b pb-2 dark:border-gray-700">
                                            {{ $module }}</h4>
                                        <div class="space-y-2">
                                            @foreach ($modulePermissions as $permission)
                                                <div class="flex items-center">
                                                    <div x-data="{ checkboxToggle: {{ in_array($permission->id, $rolePermissions) ? 'true' : 'false' }} }">
                                                        <label for="perm_{{ $permission->id }}"
                                                            class="flex cursor-pointer items-center text-sm font-normal text-gray-700 select-none dark:text-gray-400">
                                                            <div class="relative">
                                                                <input type="checkbox" name="permissions[]"
                                                                    value="{{ $permission->id }}"
                                                                    id="perm_{{ $permission->id }}" class="sr-only"
                                                                    @change="checkboxToggle = !checkboxToggle"
                                                                    {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }} />
                                                                <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500' :
                                                                    'bg-transparent border-gray-300 dark:border-gray-700'"
                                                                    class="mr-3 flex h-5 w-5 items-center justify-center rounded-md border-[1.25px]">
                                                                    <span :class="checkboxToggle ? '' : 'opacity-0'">
                                                                        <svg width="14" height="14"
                                                                            viewBox="0 0 14 14" fill="none"
                                                                            xmlns="http://www.w3.org/2000/svg">
                                                                            <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7"
                                                                                stroke="white" stroke-width="1.94437"
                                                                                stroke-linecap="round"
                                                                                stroke-linejoin="round" />
                                                                        </svg>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            {{ $permission->name }}
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                            Actualizar Rol
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
