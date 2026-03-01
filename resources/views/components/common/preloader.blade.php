@php
    $imageToShow = $globalAppLogo ?? $globalAppIcon;
    $imagePath = $imageToShow ? public_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imageToShow)) : null;
    $imageExists = $imagePath && file_exists($imagePath);
@endphp

<div
  x-show="loaded"
  x-init="window.addEventListener('DOMContentLoaded', () => {setTimeout(() => loaded = false, 350)})"
  class="fixed left-0 top-0 z-999999 flex h-screen w-screen flex-col items-center justify-center bg-white dark:bg-black gap-6"
>
  <div class="relative flex items-center justify-center">
    <!-- Spinner -->
    <div class="h-24 w-24 animate-spin rounded-full border-4 border-solid border-brand-500 border-t-transparent"></div>
    
    <!-- Logo inside spinner -->
    <div class="absolute inset-0 flex items-center justify-center">
      @if($imageToShow && $imageExists)
        <img src="{{ asset($imageToShow) }}" alt="Logo" class="h-12 w-12 object-contain rounded-lg">
      @else
        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-brand-500 text-white shadow-lg shadow-brand-500/20">
            <span class="text-2xl font-black">{{ substr($globalAppName, 0, 1) }}</span>
        </div>
      @endif
    </div>
  </div>

  <!-- Company Name -->
  <div class="text-center">
    <h2 class="text-xl font-black uppercase tracking-[0.2em] text-gray-900 dark:text-white">{{ $globalAppName }}</h2>
    <div class="mt-1 h-0.5 w-full bg-gradient-to-r from-transparent via-brand-500 to-transparent"></div>
  </div>
</div>
