@props(['name', 'label' => null, 'required' => false, 'rows' => 3, 'placeholder' => ''])

<div class="space-y-1">
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-bold uppercase text-gray-500">
            {{ $label }}
            @if($required) <span class="text-brand-500">*</span> @endif
        </label>
    @endif
    <textarea 
        id="{{ $name }}" 
        name="{{ $name }}" 
        rows="{{ $rows }}"
        {{ $required ? 'required' : '' }}
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-3 text-sm focus:ring-brand-500 focus:border-brand-500 transition-all dark:text-white']) }}
    >{{ old($name) ?? $slot }}</textarea>
    @error($name)
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>
