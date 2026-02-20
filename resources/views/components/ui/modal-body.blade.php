@props([
    'className' => '',
])

<div {{ $attributes->merge(['class' => 'space-y-6 ' . $className]) }}>
    {{ $slot }}
</div>
