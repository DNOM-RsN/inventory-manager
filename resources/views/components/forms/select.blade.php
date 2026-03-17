@props(['name', 'label' => null, 'required' => false, 'options' => []])

<div class="space-y-1">
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-bold uppercase text-gray-500">
            {{ $label }}
            @if($required) <span class="text-brand-500">*</span> @endif
        </label>
    @endif
    <select 
        id="{{ $name }}" 
        name="{{ $name }}" 
        {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-sm focus:ring-brand-500 focus:border-brand-500 transition-all dark:text-white appearance-none bg-none']) }}
    >
        @if($attributes->has('placeholder'))
            <option value="">{{ $attributes->get('placeholder') }}</option>
        @endif
        {{ $slot }}
        @foreach($options as $val => $text)
            <option value="{{ $val }}" {{ old($name) == $val ? 'selected' : '' }}>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>
