@php
    use App\Helpers\MenuHelper;
    $menuGroups = MenuHelper::getMenuGroups();

    // Get current path
    $currentPath = request()->path();
@endphp

<aside id="sidebar"
    class="fixed flex flex-col mt-0 top-0 px-5 left-0 bg-white dark:bg-gray-900 dark:border-gray-800 text-gray-900 h-screen transition-all duration-300 ease-in-out z-99999 border-r border-gray-200"
    x-data="{
        openSubmenus: {},
        init() {
            // Auto-open Dashboard menu on page load
            this.initializeActiveMenus();
        },
        initializeActiveMenus() {
            const currentPath = '{{ $currentPath }}';

            @foreach ($menuGroups as $groupIndex => $menuGroup)
                @foreach ($menuGroup['items'] as $itemIndex => $item)
                    @if (isset($item['subItems']))
                        // Check if any submenu item matches current path
                        @foreach ($item['subItems'] as $subItem)
                            if (currentPath === '{{ ltrim($subItem['path'], '/') }}' ||
                                window.location.pathname === '{{ url($subItem['path'], [], false) }}' ||
                                window.location.pathname === '{{ url($subItem['path']) }}') {
                                this.openSubmenus['{{ $groupIndex }}-{{ $itemIndex }}'] = true;
                            } @endforeach
            @endif
            @endforeach
            @endforeach
        },
        toggleSubmenu(groupIndex, itemIndex) {
            const key = groupIndex + '-' + itemIndex;
            const newState = !this.openSubmenus[key];

            // Close all other submenus when opening a new one
            if (newState) {
                this.openSubmenus = {};
            }

            this.openSubmenus[key] = newState;
        },
        isSubmenuOpen(groupIndex, itemIndex) {
            const key = groupIndex + '-' + itemIndex;
            return this.openSubmenus[key] || false;
        },
        isActive(path) {
            const fullPath = '{{ url('') }}' + (path.startsWith('/') ? path : '/' + path);
            return window.location.pathname === fullPath || 
                   window.location.pathname === '{{ url('') }}' + path ||
                   '{{ $currentPath }}' === path.replace(/^\//, '');
        }
    }"
    :class="{
        'w-[290px]': $store.sidebar.isExpanded || $store.sidebar.isMobileOpen || $store.sidebar.isHovered,
        'w-[90px]': !$store.sidebar.isExpanded && !$store.sidebar.isHovered,
        'translate-x-0': $store.sidebar.isMobileOpen,
        '-translate-x-full xl:translate-x-0': !$store.sidebar.isMobileOpen
    }"
    @mouseenter="if (!$store.sidebar.isExpanded) $store.sidebar.setHovered(true)"
    @mouseleave="$store.sidebar.setHovered(false)">
    <!-- Logo Section -->
    <!-- Logo Section -->
    <div class="pt-8 pb-7 hidden xl:flex"
        :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ?
        'xl:justify-center' :
        'justify-start'">
        <a href="/" class="flex items-center gap-3 w-full" :class="{ 'justify-center': '{{ $globalSidebarStyle }}' === 'logo_only' && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen) }">
            @php
                // Prioritize logo, then icon
                $sidebarImage = $globalAppLogo ?? null;

                // Robust path check using public_path since SettingsController saves to public/images/logos
                $sidebarImagePath = $sidebarImage ? public_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sidebarImage)) : null;
                $sidebarImageExists = $sidebarImagePath && file_exists($sidebarImagePath);
            @endphp

            @if ($sidebarImage && $sidebarImageExists)
                {{-- Dynamic Branding --}}
                <img x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                    src="{{ asset($sidebarImage) }}" alt="Logo" class="max-h-20 w-auto object-contain" />

                <img x-show="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen"
                    src="{{ asset($globalAppLogo) }}" alt="Icon"
                    class="w-12 h-12 rounded-lg object-contain bg-white shadow-sm" />
            @else
                {{-- Fallback: Show Text Name if logo is missing --}}
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-lg shadow-brand-500/20">
                    <span class="text-xl font-black">{{ substr($globalAppName, 0, 1) }}</span>
                </div>
            @endif

            @if($globalSidebarStyle !== 'logo_only')
                <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                    class="text-xl font-black tracking-tight text-gray-900 dark:text-white whitespace-nowrap">
                    {{ $globalAppName }}
                </span>
            @endif
        </a>
    </div>

    <!-- Navigation Menu -->
    <div class="flex flex-col flex-1 overflow-y-auto duration-300 ease-linear no-scrollbar mt-20 lg:mt-24 xl:mt-0">
        <nav class="mb-6">
            <div class="flex flex-col gap-4">
                @foreach ($menuGroups as $groupIndex => $menuGroup)
                    @php
                        $visibleItemsCount = 0;
                        foreach ($menuGroup['items'] as $item) {
                            $show = true;
                            if (isset($item['permission'])) {
                                $show = auth()->user()->hasPermission($item['permission']);
                            } elseif (isset($item['subItems'])) {
                                $visibleSubs = 0;
                                foreach ($item['subItems'] as $sub) {
                                    if (
                                        !isset($sub['permission']) ||
                                        auth()->user()->hasPermission($sub['permission'])
                                    ) {
                                        $visibleSubs++;
                                    }
                                }
                                $show = $visibleSubs > 0;
                            }
                            if ($show) {
                                $visibleItemsCount++;
                            }
                        }
                    @endphp

                    @if ($visibleItemsCount > 0)
                        <div>
                            <!-- Menu Group Title -->
                            <h2 class="mb-4 text-xs uppercase flex leading-[20px] text-gray-400"
                                :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar
                                    .isMobileOpen) ?
                                'lg:justify-center' : 'justify-start'">
                                <template
                                    x-if="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
                                    <span>{{ $menuGroup['title'] }}</span>
                                </template>
                                <template
                                    x-if="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd" clip-rule="evenodd"
                                            d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z"
                                            fill="currentColor" />
                                    </svg>
                                </template>
                            </h2>

                            <!-- Menu Items -->
                            <ul class="flex flex-col gap-1">
                                @foreach ($menuGroup['items'] as $itemIndex => $item)
                                    @php
                                        $showItem = true;
                                        if (isset($item['permission'])) {
                                            $showItem = auth()->user()->hasPermission($item['permission']);
                                        } elseif (isset($item['subItems'])) {
                                            // If it has subItems, it might be visible if any subItem is visible
                                            $visibleSubItemsCount = 0;
                                            foreach ($item['subItems'] as $sub) {
                                                if (
                                                    !isset($sub['permission']) ||
                                                    auth()->user()->hasPermission($sub['permission'])
                                                ) {
                                                    $visibleSubItemsCount++;
                                                }
                                            }
                                            $showItem = $visibleSubItemsCount > 0;
                                        }
                                    @endphp

                                    @if ($showItem)
                                        <li>
                                            @if (isset($item['subItems']))
                                                <!-- Menu Item with Submenu -->
                                                <button
                                                    @click="toggleSubmenu({{ $groupIndex }}, {{ $itemIndex }})"
                                                    class="menu-item group w-full"
                                                    :class="[
                                                        isSubmenuOpen({{ $groupIndex }}, {{ $itemIndex }}) ?
                                                        'menu-item-active' : 'menu-item-inactive',
                                                        !$store.sidebar.isExpanded && !$store.sidebar.isHovered ?
                                                        'xl:justify-center' : 'xl:justify-start'
                                                    ]">

                                                    <!-- Icon -->
                                                    <span
                                                        :class="isSubmenuOpen({{ $groupIndex }}, {{ $itemIndex }}) ?
                                                            'menu-item-icon-active' : 'menu-item-icon-inactive'">
                                                        {!! MenuHelper::getIconSvg($item['icon']) !!}
                                                    </span>

                                                    <!-- Text -->
                                                    <span
                                                        x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                                                        class="menu-item-text flex items-center gap-2">
                                                        {{ $item['name'] }}
                                                        @if (!empty($item['new']))
                                                            <span class="absolute right-10"
                                                                :class="isActive('{{ $item['path'] ?? '' }}') ?
                                                                    'menu-dropdown-badge menu-dropdown-badge-active' :
                                                                    'menu-dropdown-badge menu-dropdown-badge-inactive'">
                                                                new
                                                            </span>
                                                        @endif
                                                    </span>

                                                    <!-- Chevron Down Icon -->
                                                    <svg x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                                                        class="ml-auto w-5 h-5 transition-transform duration-200"
                                                        :class="{
                                                            'rotate-180 text-brand-500': isSubmenuOpen(
                                                                {{ $groupIndex }},
                                                                {{ $itemIndex }})
                                                        }"
                                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                    </svg>
                                                </button>

                                                <!-- Submenu -->
                                                <div
                                                    x-show="isSubmenuOpen({{ $groupIndex }}, {{ $itemIndex }}) && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
                                                    <ul class="mt-2 space-y-1 ml-9">
                                                        @foreach ($item['subItems'] as $subItem)
                                                            @if (!isset($subItem['permission']) || auth()->user()->hasPermission($subItem['permission']))
                                                                <li>
                                                                    <a href="{{ url($subItem['path']) }}"
                                                                        class="menu-dropdown-item"
                                                                        :class="isActive('{{ $subItem['path'] }}') ?
                                                                            'menu-dropdown-item-active' :
                                                                            'menu-dropdown-item-inactive'">
                                                                        {{ $subItem['name'] }}
                                                                        <span class="flex items-center gap-1 ml-auto">
                                                                            @if (!empty($subItem['new']))
                                                                                <span
                                                                                    :class="isActive(
                                                                                            '{{ $subItem['path'] }}') ?
                                                                                        'menu-dropdown-badge menu-dropdown-badge-active' :
                                                                                        'menu-dropdown-badge menu-dropdown-badge-inactive'">
                                                                                    new
                                                                                </span>
                                                                            @endif
                                                                            @if (!empty($subItem['pro']))
                                                                                <span
                                                                                    :class="isActive(
                                                                                            '{{ $subItem['path'] }}') ?
                                                                                        'menu-dropdown-badge-pro menu-dropdown-badge-pro-active' :
                                                                                        'menu-dropdown-badge-pro menu-dropdown-badge-pro-inactive'">
                                                                                    pro
                                                                                </span>
                                                                            @endif
                                                                        </span>
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @else
                                                <!-- Simple Menu Item -->
                                                <a href="{{ url($item['path']) }}" class="menu-item group"
                                                    :class="[
                                                        isActive('{{ $item['path'] }}') ? 'menu-item-active' :
                                                        'menu-item-inactive',
                                                        (!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !
                                                            $store
                                                            .sidebar.isMobileOpen) ?
                                                        'xl:justify-center' :
                                                        'justify-start'
                                                    ]">

                                                    <!-- Icon -->
                                                    <span
                                                        :class="isActive('{{ $item['path'] }}') ? 'menu-item-icon-active' :
                                                            'menu-item-icon-inactive'">
                                                        {!! MenuHelper::getIconSvg($item['icon']) !!}
                                                    </span>

                                                    <!-- Text -->
                                                    <span
                                                        x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
                                                        class="menu-item-text flex items-center gap-2">
                                                        {{ $item['name'] }}
                                                        @if (!empty($item['new']))
                                                            <span
                                                                class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-brand-500 text-white">
                                                                new
                                                            </span>
                                                        @endif
                                                    </span>
                                                </a>
                                            @endif
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        </nav>
    </div>

    <!-- Sidebar Footer / Version -->
    <div class="mt-auto py-4 px-5 border-t border-gray-100 dark:border-gray-800 flex items-center"
        :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'justify-center' : 'justify-between'">
        
        <div x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"
             class="flex items-center gap-2 text-xs font-semibold text-gray-400 dark:text-gray-500 whitespace-nowrap"
             x-transition:enter="transition-opacity duration-300 delay-100"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">
            <span>{{ $globalAppName ?? config('app.name', 'App') }}</span>
            <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
            <span class="text-brand-500 dark:text-brand-400">{{ env('APP_VERSION', 'v3.5.0') }}</span>
        </div>

        <div x-show="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen"
             class="text-[10px] font-black text-gray-400 dark:text-gray-500 cursor-help"
             title="{{ env('APP_VERSION', 'v3.5.0') }}"
             x-transition:enter="transition-opacity duration-300 delay-100"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">
            {{ str_replace('v', '', env('APP_VERSION', 'v3.5.0')) }}
        </div>
    </div>
</aside>

<!-- Mobile Overlay -->
<div x-show="$store.sidebar.isMobileOpen" @click="$store.sidebar.setMobileOpen(false)"
    class="fixed z-50 h-screen w-full bg-gray-900/50"></div>
