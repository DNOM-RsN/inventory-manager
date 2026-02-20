@props(['title', 'count', 'color' => 'blue', 'icon' => 'inventory'])

@php
    $colors = [
        'blue' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
        'green' => 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400',
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
        'yellow' => 'bg-yellow-50 text-yellow-600 dark:bg-yellow-500/10 dark:text-yellow-400',
        'red' => 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400',
        'purple' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
        'gray' => 'bg-gray-50 text-gray-600 dark:bg-gray-500/10 dark:text-gray-400',
    ];

    $iconColors = [
        'blue' => 'text-blue-600',
        'green' => 'text-green-600',
        'indigo' => 'text-indigo-600',
        'yellow' => 'text-yellow-600',
        'red' => 'text-red-600',
        'purple' => 'text-purple-600',
        'emerald' => 'text-emerald-600',
        'gray' => 'text-gray-600',
    ];
@endphp

<div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
    <div class="flex items-center gap-4">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl {{ $colors[$color] }}">
            <span class="material-symbols-outlined">{{ $icon }}</span>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $title }}</p>
            <h4 class="text-xl font-bold text-gray-800 dark:text-gray-100">{{ $count }}</h4>
        </div>
    </div>
</div>
