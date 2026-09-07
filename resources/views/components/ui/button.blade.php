@props([
    'size' => 'md',
    'variant' => 'primary',
    'startIcon' => null,
    'endIcon' => null,
    'faIcon' => null,
    'className' => '',
    'disabled' => false,
    'loading' => false,
    'href' => null,
    'fullWidth' => false,
])

@php
    // Base classes
    $base =
        'inline-flex items-center justify-center font-bold gap-2 rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2';

    // Size map
    $sizeMap = [
        'xs' => 'px-3 py-2 text-xs font-semibold',
        'sm' => 'px-4 py-2.5 text-sm font-bold',
        'md' => 'px-5 py-3 text-sm font-bold',
        'lg' => 'px-6 py-3.5 text-base font-bold',
        'xl' => 'px-7 py-4 text-lg font-bold',
    ];
    $sizeClass = $sizeMap[$size] ?? $sizeMap['md'];

    // Variant map
    $variantMap = [
        'primary' => 'bg-brand-600 text-white shadow-lg shadow-brand-100 hover:bg-brand-700 focus:ring-brand-500 dark:shadow-none',
        'secondary' =>
            'bg-gray-800 text-white shadow-lg shadow-gray-200 hover:bg-gray-900 focus:ring-gray-700 dark:bg-white/10 dark:hover:bg-white/20 dark:shadow-none',
        'outline' =>
            'bg-white text-gray-700 border border-gray-300 shadow-sm hover:bg-gray-50 focus:ring-gray-200 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10',
        'success' =>
            'bg-success-600 text-white shadow-lg shadow-success-100 hover:bg-success-700 focus:ring-success-500 dark:shadow-none',
        'danger' => 'bg-error-600 text-white shadow-lg shadow-error-100 hover:bg-error-700 focus:ring-error-500 dark:shadow-none',
        'warning' =>
            'bg-warning-500 text-white shadow-lg shadow-warning-100 hover:bg-warning-600 focus:ring-warning-400 dark:shadow-none',
        'info' => 'bg-sky-500 text-white shadow-lg shadow-sky-100 hover:bg-sky-600 focus:ring-sky-400 dark:shadow-none',
        'ghost' =>
            'bg-transparent text-gray-600 hover:bg-gray-100 focus:ring-gray-200 dark:text-white/60 dark:hover:bg-white/5',
        'link' =>
            'bg-transparent text-brand-600 hover:underline px-0 py-0 shadow-none focus:ring-transparent dark:text-brand-400',

        // Gradients
        'grad-primary' =>
            'bg-gradient-to-r from-brand-600 to-brand-800 text-white shadow-lg shadow-brand-100 hover:from-brand-700 hover:to-brand-900',
        'grad-success' =>
            'bg-gradient-to-r from-success-500 to-success-700 text-white shadow-lg shadow-success-100 hover:from-success-600 hover:to-success-800',
        'grad-danger' =>
            'bg-gradient-to-r from-error-500 to-error-700 text-white shadow-lg shadow-error-100 hover:from-error-600 hover:to-error-800',
    ];
    $variantClass = $variantMap[$variant] ?? $variantMap['primary'];

    // State classes
    $disabledClass = $disabled || $loading ? 'cursor-not-allowed opacity-60 grayscale-[0.2]' : 'active:scale-[0.98]';
    $widthClass = $fullWidth ? 'w-full' : '';

    // Final classes
    $classes = trim("{$base} {$sizeClass} {$variantClass} {$widthClass} {$disabledClass} {$className}");

    // Icon logic
    $loadingIcon = '<i class="fa-solid fa-circle-notch fa-spin"></i>';
@endphp

@if ($href)
    <a {{ $attributes->merge(['class' => $classes, 'href' => $href]) }}>
        @if ($loading)
            {!! $loadingIcon !!}
        @elseif($faIcon)
            <i class="fa-solid {{ $faIcon }}"></i>
        @elseif($startIcon)
            {!! $startIcon !!}
        @endif

        {{ $slot }}

        @if ($endIcon && !$loading)
            {!! $endIcon !!}
        @endif
    </a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => $attributes->get('type', 'button')]) }}
        @if ($disabled || $loading) disabled @endif>
        @if ($loading)
            {!! $loadingIcon !!}
        @elseif($faIcon)
            <i class="fa-solid {{ $faIcon }}"></i>
        @elseif($startIcon)
            {!! $startIcon !!}
        @endif

        {{ $slot }}

        @if ($endIcon && !$loading)
            {!! $endIcon !!}
        @endif
    </button>
@endif
