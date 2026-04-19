@props(['permissions', 'rolePermissions' => []])

<div class="space-y-6">
    @if(count($permissions) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach ($permissions as $module => $modulePermissions)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 transition-colors hover:border-brand-200 dark:hover:border-brand-900/50">
                    {{-- Encabezado del Módulo --}}
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                <span class="material-symbols-outlined text-[18px]">folder_managed</span>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white uppercase tracking-tight">
                                {{ Str::headline($module) }}
                            </h4>
                        </div>
                    </div>

                    {{-- Lista de Permisos --}}
                    <div class="space-y-3">
                        @foreach ($modulePermissions as $permission)
                            <div class="flex items-center">
                                <div x-data="{ checkboxToggle: {{ in_array($permission->id, $rolePermissions) ? 'true' : 'false' }} }">
                                    <label for="perm_{{ $permission->id }}"
                                        class="flex cursor-pointer items-start text-sm font-medium text-gray-700 dark:text-gray-300 transition-colors hover:text-brand-600 dark:hover:text-brand-400">
                                        <div class="relative mt-0.5">
                                            <input type="checkbox" name="permissions[]"
                                                value="{{ $permission->id }}"
                                                id="perm_{{ $permission->id }}" class="sr-only"
                                                x-model="checkboxToggle" />
                                            <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500' :
                                                'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600'"
                                                class="mr-3 flex h-4 w-4 shrink-0 items-center justify-center rounded-[4px] border transition-all">
                                                <span :class="checkboxToggle ? 'opacity-100 scale-100' : 'opacity-0 scale-50'" class="transition-all duration-200">
                                                    <svg width="10" height="10"
                                                        viewBox="0 0 14 14" fill="none"
                                                        xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7"
                                                            stroke="white" stroke-width="2"
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </span>
                                            </div>
                                        </div>
                                        <span class="leading-tight">{{ $permission->name }}</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="flex flex-col items-center justify-center p-12 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-800">
            <div class="h-16 w-16 mb-4 flex items-center justify-center rounded-full bg-gray-50 dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
                <span class="material-symbols-outlined text-3xl text-gray-300">lock_reset</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Sin permisos disponibles</h3>
            <p class="text-sm text-gray-500 text-center max-w-xs mt-2">
                La lista de permisos está vacía. Por favor, ejecute los seeders o migraciones necesarias para restaurarlos.
            </p>
        </div>
    @endif
</div>
