@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'iconVariant' => 'primary', // primary, success, danger, warning
])

@php
    $iconClasses = [
        'primary' => 'bg-brand-600 text-white shadow-brand-100 dark:shadow-none',
        'success' => 'bg-success-600 text-white shadow-success-100 dark:shadow-none',
        'danger' => 'bg-error-600 text-white shadow-error-100 dark:shadow-none',
        'warning' => 'bg-warning-500 text-white shadow-warning-100 dark:shadow-none',
    ];
    $iconClass = $iconClasses[$iconVariant] ?? $iconClasses['primary'];
@endphp

<div class="mb-6 flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
    <div class="flex items-center gap-3">
        @if ($icon)
            <div class="flex h-12 w-12 items-center justify-center rounded-xl shadow-lg {{ $iconClass }}">
                <span class="material-symbols-outlined">{{ $icon }}</span>
            </div>
        @endif
        <div>
            <h2 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                {{ $title ?? $slot }}
            </h2>
            @if ($description)
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $description }}</p>
            @endif
        </div>
    </div>
</div>
