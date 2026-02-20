@props([
    'align' => 'right', // left, center, right
])

@php
    $alignMap = [
        'left' => 'justify-start',
        'center' => 'justify-center',
        'right' => 'justify-end',
    ];
    $alignClass = $alignMap[$align] ?? 'justify-end';
@endphp

<div
    {{ $attributes->merge(['class' => 'mt-8 flex items-center gap-3 border-t border-gray-100 pt-6 dark:border-gray-800 ' . $alignClass]) }}>
    {{ $slot }}
</div>
