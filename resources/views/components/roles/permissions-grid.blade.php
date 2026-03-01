@props(['permissions', 'rolePermissions' => []])

@php
    // Reestructurar los permisos agrupados por Categoría Principal > Submódulo
    $groupedPermissions = [];
    foreach ($permissions as $moduleName => $modulePermissions) {
        $parts = explode(' > ', $moduleName);
        $category = trim($parts[0]);
        $submodule = isset($parts[1]) ? trim($parts[1]) : 'General';

        if (!isset($groupedPermissions[$category])) {
            $groupedPermissions[$category] = [];
        }
        
        $groupedPermissions[$category][$submodule] = $modulePermissions;
    }
@endphp

<div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-6">
    @foreach ($groupedPermissions as $category => $submodules)
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            {{-- Encabezado de la Categoría Principal --}}
            <div class="mb-4 flex items-center gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                    <span class="material-symbols-outlined text-[18px]">folder_managed</span>
                </div>
                <h4 class="font-bold text-gray-900 dark:text-white uppercase tracking-tight">{{ $category }}</h4>
            </div>

            {{-- Iterar sobre Submódulos --}}
            <div class="space-y-6">
                @foreach ($submodules as $submoduleName => $perms)
                    <div class="rounded-lg bg-gray-50/50 p-4 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700/50">
                        @if($submoduleName !== 'General')
                            <h5 class="mb-3 text-xs font-black uppercase text-gray-400 tracking-wider flex items-center gap-2">
                                <span class="material-symbols-outlined text-[14px]">subdirectory_arrow_right</span>
                                {{ $submoduleName }}
                            </h5>
                        @endif
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($perms as $permission)
                                <div class="flex items-center">
                                    <div x-data="{ checkboxToggle: {{ in_array($permission->id, $rolePermissions) ? 'true' : 'false' }} }">
                                        <label for="perm_{{ $permission->id }}"
                                            class="flex cursor-pointer items-start text-sm font-medium text-gray-600 select-none hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                                            <div class="relative mt-0.5">
                                                <input type="checkbox" name="permissions[]"
                                                    value="{{ $permission->id }}"
                                                    id="perm_{{ $permission->id }}" class="sr-only"
                                                    @change="checkboxToggle = !checkboxToggle"
                                                    {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }} />
                                                <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500 shadow-sm shadow-brand-500/20' :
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
                                            <span class="leading-tight">{{ str_replace($submoduleName !== 'General' ? $submoduleName : '', '', str_replace($category, '', $permission->name)) }}</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
