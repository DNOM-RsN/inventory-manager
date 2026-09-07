<div class="relative hidden h-full w-full items-center lg:grid lg:w-1/2 overflow-hidden">
    @if ($bgPath)
        <div class="absolute inset-0 z-0">
            <img src="{{ asset($bgPath) }}" class="h-full w-full object-cover"
                alt="Login Background">
            <div class="absolute inset-0 bg-brand-950/40 dark:bg-black/60"></div>
        </div>
    @else
        <div class="absolute inset-0 z-0 bg-brand-950 dark:bg-white/5"></div>
    @endif

    <div class="z-1 flex items-center justify-center relative">
        <!-- ===== Common Grid Shape Start ===== -->
        <x-common.common-grid-shape />
        <div class="flex max-w-md flex-col items-center">
            <a href="/" class="mb-6 block">
                @if ($logoPath)
                    <img src="{{ asset($logoPath) }}" alt="Logo"
                        class="max-h-40 w-auto object-contain drop-shadow-xl" />
                @else
                    <img src="{{ asset('images/logo/auth-logo.svg') }}" alt="Logo" class="max-h-40 w-auto" />
                @endif
            </a>
            <h2 class="text-white text-3xl font-black uppercase tracking-widest text-center drop-shadow-md">
                {{ $brandName }}
            </h2>
            <p class="text-center text-gray-200 mt-2 dark:text-white/60 drop-shadow-sm font-medium">
                Gestión Inteligente de Inventarios y Dispositivos
            </p>
        </div>
    </div>
</div>
