@props(['name', 'label' => null, 'type' => 'text', 'required' => false, 'placeholder' => ''])

<div class="space-y-1">
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-bold uppercase text-gray-500">
            {{ $label }}
            @if($required) <span class="text-brand-500">*</span> @endif
        </label>
    @endif
    <input 
        type="{{ $type }}" 
        id="{{ $name }}" 
        name="{{ $name }}" 
        {{ $required ? 'required' : '' }}
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-sm focus:ring-brand-500 focus:border-brand-500 transition-all dark:text-white']) }}
    >
    @error($name)
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>
