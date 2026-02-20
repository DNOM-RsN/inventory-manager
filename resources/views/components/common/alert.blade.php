@props(['type' => 'success', 'message' => ''])

@php
    $classes =
        [
            'success' =>
                'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400',
            'danger' =>
                'bg-red-50 border-red-200 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400',
            'warning' =>
                'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/20 dark:text-amber-400',
            'info' =>
                'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-500/10 dark:border-blue-500/20 dark:text-blue-400',
        ][$type] ??
        'bg-gray-50 border-gray-200 text-gray-800 dark:bg-gray-500/10 dark:border-gray-500/20 dark:text-gray-400';

    $icons =
        [
            'success' => 'check_circle',
            'danger' => 'error',
            'warning' => 'warning',
            'info' => 'info',
        ][$type] ?? 'help';
@endphp

<div {{ $attributes->merge(['class' => "flex items-center gap-3 p-4 border rounded-xl {$classes}"]) }} role="alert">
    <span class="material-symbols-outlined shrink-0 text-xl">{{ $icons }}</span>
    <span class="text-sm font-medium">{{ $message ?: $slot }}</span>
</div>
