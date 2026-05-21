@props(['permissions', 'rolePermissions' => []])

<div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden"
    x-data="permissionTable({{ json_encode($rolePermissions) }})">

    @if (count($permissions) > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                <thead
                    class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:bg-gray-800/50 dark:text-gray-300 border-b border-gray-200 dark:border-gray-800">
                    <tr>
                        <th scope="col"
                            class="w-24 px-6 py-4 text-center border-r border-gray-200 dark:border-gray-800">
                            <div class="flex flex-col items-center gap-2">
                                <span
                                    class="text-[10px] font-black uppercase text-gray-400 dark:text-gray-500 tracking-widest">Todos</span>
                                <div class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center"
                                    @click="toggleAll()">
                                    <input type="checkbox" id="selectAllGlobal" class="sr-only" x-model="allSelected" />
                                    <div class="block h-6 w-11 rounded-full transition-colors duration-100 ease-linear"
                                        :class="allSelected ? 'bg-brand-500' : 'bg-gray-200 dark:bg-white/10'">
                                    </div>
                                    <div :class="allSelected ? 'translate-x-full' : 'translate-x-0'"
                                        class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-100 ease-linear transition-transform">
                                    </div>
                                </div>
                            </div>
                        </th>
                        <th scope="col" class="w-48 px-6 py-4 border-r border-gray-200 dark:border-gray-800">Módulo
                        </th>
                        <th scope="col" class="px-6 py-4">Permisos</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @php
                        $moduleNames = [
                            'users' => 'Usuarios',
                            'roles' => 'Roles',
                            'gps_devices' => 'Control General',
                            'gps_batches' => 'Lotes GPS',
                            'sim_cards' => 'Tarjetas SIM',
                            'materials' => 'Materiales',
                            'inventory' => 'Existencias',
                            'distributions' => 'Distribuciones',
                            'distribution_points' => 'Puntos de Distribución',
                            'clients' => 'Clientes / Prospectos',
                            'sales' => 'Ventas / Contratos',
                            'contract_types' => 'Tipos de Contrato',
                            'tickets' => 'Gestión de Tickets',
                            'tecnicos' => 'Gestión de Técnicos',
                            'settings' => 'Configuración',
                            'whatsapp' => 'WhatsApp Bot',
                            'audit' => 'Logs de Auditoría',
                            'docs' => 'Documentación',
                        ];
                    @endphp
                    @foreach ($permissions as $module => $modulePermissions)
                        @php $moduleSlug = Str::slug($module); @endphp
                        <tr
                            class="group/row relative hover:bg-white dark:hover:bg-gray-800/50 transition-all duration-300">

                            <td
                                class="w-24 px-6 py-4 text-center align-middle border-r border-gray-200 dark:border-gray-800">
                                <div class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center"
                                    @click="toggleModule('{{ $moduleSlug }}')">
                                    <input type="checkbox" class="sr-only"
                                        :checked="isModuleSelected('{{ $moduleSlug }}')" />
                                    <div class="block h-6 w-11 rounded-full transition-colors duration-100 ease-linear"
                                        :class="isModuleSelected('{{ $moduleSlug }}') ? 'bg-brand-500' :
                                            'bg-gray-200 dark:bg-white/10'">
                                    </div>
                                    <div :class="isModuleSelected('{{ $moduleSlug }}') ? 'translate-x-full' : 'translate-x-0'"
                                        class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-100 ease-linear transition-transform">
                                    </div>
                                </div>
                            </td>

                            <td class="px-6 py-4 align-top border-r border-gray-200 dark:border-gray-800">
                                <span
                                    class="font-black text-gray-900 dark:text-white uppercase text-[10px] tracking-widest">
                                    {{ $moduleNames[$module] ?? Str::headline($module) }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div
                                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-y-3 gap-x-4">
                                    @foreach ($modulePermissions as $permission)
                                        <div
                                            class="flex items-center justify-between group p-2.5 rounded-xl hover:bg-white dark:hover:bg-gray-800 transition-all border border-transparent hover:border-brand-200 dark:hover:border-brand-900 shadow-sm hover:shadow-md">

                                            <label for="perm_{{ $permission->id }}"
                                                @click.prevent="togglePermission('{{ $permission->id }}')"
                                                class="flex-1 cursor-pointer text-xs font-bold text-gray-600 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-white select-none mr-4">
                                                {{ $permission->name }}
                                            </label>

                                            <div class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center"
                                                @click="togglePermission('{{ $permission->id }}')">
                                                <input type="checkbox" name="permissions[]"
                                                    value="{{ $permission->id }}" id="perm_{{ $permission->id }}"
                                                    class="module-checkbox-{{ $moduleSlug }} sr-only"
                                                    x-model="selectedPermissions" />

                                                <div class="block h-6 w-11 rounded-full transition-colors duration-100 ease-linear"
                                                    :class="selectedPermissions.includes('{{ $permission->id }}') ?
                                                        'bg-brand-500' : 'bg-gray-200 dark:bg-white/10'">
                                                </div>
                                                <div :class="selectedPermissions.includes('{{ $permission->id }}') ?
                                                    'translate-x-full' : 'translate-x-0'"
                                                    class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-100 ease-linear transition-transform">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @push('scripts')
            <script src="{{ asset('js/roles/permissions-grid.js') }}?v={{ time() }}"></script>
        @endpush
    @else
        <div class="flex flex-col items-center justify-center p-12">
            <div
                class="h-16 w-16 mb-4 flex items-center justify-center rounded-full bg-gray-50 dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
                <span class="material-symbols-outlined text-3xl text-gray-300">lock_reset</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Sin permisos disponibles</h3>
            <p class="text-sm text-gray-500 text-center max-w-xs mt-2">
                La lista de permisos está vacía. Por favor, ejecute los seeders o migraciones necesarias para
                restaurarlos.
            </p>
        </div>
    @endif
</div>
