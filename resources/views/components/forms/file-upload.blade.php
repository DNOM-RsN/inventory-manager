@props(['name', 'label' => null, 'required' => false, 'accept' => 'image/*', 'existingUrl' => null])

<div class="space-y-1">
    @if($label)
        <label for="{{ $name }}" class="block text-xs font-bold uppercase text-gray-500">
            {{ $label }}
            @if($required) <span class="text-brand-500">*</span> @endif
        </label>
    @endif
    <div
        x-data="{
            photoName: null,
            photoPreview: '{{ $existingUrl ?? $attributes->get('existing-url') ?? '' }}' || null,
            isDragging: false,
            handleFileSelect(event) {
                const file = event.target.files[0];
                if (!file) return;

                this.photoName = file.name;

                // Only create preview for images
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.photoPreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                } else {
                    this.photoPreview = null;
                }
            },
            handleDrop(event) {
                this.isDragging = false;
                const file = event.dataTransfer.files[0];
                if (!file) return;

                // Manually set the file to the input
                this.$refs.fileInput.files = event.dataTransfer.files;

                // Trigger change event to reuse logic
                const changeEvent = new Event('change');
                this.$refs.fileInput.dispatchEvent(changeEvent);
            },
            removeFile() {
                this.photoName = null;
                this.photoPreview = null;
                this.$refs.fileInput.value = '';
            },
            handlePaste(event) {
                const items = event.clipboardData.items;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image') !== -1) {
                        const file = items[i].getAsFile();
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(file);
                        this.$refs.fileInput.files = dataTransfer.files;
                        const changeEvent = new Event('change');
                        this.$refs.fileInput.dispatchEvent(changeEvent);
                        event.preventDefault();
                        break;
                    }
                }
            },
            async pasteFromClipboard() {
                try {
                    const clipboardItems = await navigator.clipboard.read();
                    for (const clipboardItem of clipboardItems) {
                        const imageType = clipboardItem.types.find(type => type.startsWith('image/'));
                        if (imageType) {
                            const blob = await clipboardItem.getType(imageType);
                            const file = new File([blob], 'imagen-pegada.png', { type: blob.type });
                            
                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(file);
                            
                            this.$refs.fileInput.files = dataTransfer.files;
                            const changeEvent = new Event('change');
                            this.$refs.fileInput.dispatchEvent(changeEvent);
                            return;
                        }
                    }
                    alert('No se encontró ninguna imagen en el portapapeles.');
                } catch (error) {
                    console.error('Error al leer el portapapeles:', error);
                    alert('Debes conceder permisos de lectura del portapapeles al navegador para usar este botón, o simplemente presiona Ctrl+V sobre el recuadro de subida.');
                }
            }


        }"
        class="w-full"
    >
        <!-- The invisible file input -->
        <input
            type="file"
            id="{{ $name }}"
            name="{{ $name }}"
            accept="{{ $accept }}"
            {{ $required ? 'required' : '' }}
            {{ $attributes->whereStartsWith('x-') }}
            class="hidden"
            x-ref="fileInput"
            @change="handleFileSelect"
        >

        <!-- Dropzone / Clickable Area -->
        <div
            tabindex="0"
            @click="$refs.fileInput.click()"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleDrop"
            @paste="handlePaste"
            @keydown.enter.prevent="$refs.fileInput.click()"
            :class="isDragging ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-gray-300 dark:border-gray-600 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700'"
            class="relative flex flex-col items-center justify-center w-full min-h-[140px] rounded-2xl border-2 border-dashed cursor-pointer transition-all duration-200 overflow-hidden group"
            x-show="!photoPreview"
        >
            <div class="flex flex-col items-center justify-center pt-5 pb-6 text-center px-4">
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white dark:bg-gray-700 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-gray-500 dark:text-gray-400">cloud_upload</span>
                </div>
                <p class="mb-1 text-sm font-bold text-gray-700 dark:text-gray-300">
                    <span class="text-brand-600 dark:text-brand-400">Click para subir</span>, arrastra o presiona Ctrl+V para pegar
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG, JPEG (Max. 10MB)</p>
            </div>
        </div>

        <!-- Image Preview Area -->
        <div x-show="photoPreview" style="display: none;" class="relative w-full rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-50 dark:bg-gray-800">
            <div class="aspect-video w-full relative">
                <img :src="photoPreview" class="absolute inset-0 w-full h-full object-contain bg-black/5 dark:bg-black/20" alt="Preview">

                <!-- Overlay with actions -->
                <div class="absolute inset-0 bg-black/40 opacity-0 hover:opacity-100 transition-opacity flex items-center justify-center gap-4">
                    <button type="button" @click.stop="$refs.fileInput.click()" class="flex items-center gap-2 rounded-xl bg-white/90 px-4 py-2 text-sm font-bold text-gray-800 hover:bg-white transition-colors">
                        <span class="material-symbols-outlined text-[18px]">edit</span> Cambiar
                    </button>
                    <button type="button" @click.stop="removeFile" class="flex items-center gap-2 rounded-xl bg-red-500/90 px-4 py-2 text-sm font-bold text-white hover:bg-red-500 transition-colors">
                        <span class="material-symbols-outlined text-[18px]">delete</span> Eliminar
                    </button>
                </div>
            </div>
            <!-- File info bar -->
            <div class="flex items-center justify-between px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                <div class="flex items-center gap-2 overflow-hidden">
                    <span class="material-symbols-outlined text-brand-500 shrink-0">image</span>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate" x-text="photoName"></span>
                </div>
                <button type="button" @click.prevent="removeFile" class="shrink-0 p-1 text-gray-400 hover:text-red-500 transition-colors rounded-full hover:bg-red-50 dark:hover:bg-red-500/10">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>

        <!-- Non-image File Preview (fallback) -->
        <div x-show="photoName && !photoPreview" style="display: none;" class="flex items-center justify-between p-4 rounded-xl border border-brand-200 bg-brand-50 dark:border-brand-500/30 dark:bg-brand-500/10">
            <div class="flex items-center gap-3 overflow-hidden">
                <div class="flex shrink-0 h-10 w-10 items-center justify-center rounded-full bg-white dark:bg-gray-800 shadow-sm">
                    <span class="material-symbols-outlined text-brand-600 dark:text-brand-400">draft</span>
                </div>
                <span class="text-sm font-bold text-brand-800 dark:text-brand-300 truncate" x-text="photoName"></span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="$refs.fileInput.click()" class="p-2 text-gray-500 hover:text-brand-600 bg-white dark:bg-gray-800 rounded-lg shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                </button>
                <button type="button" @click="removeFile" class="p-2 text-gray-500 hover:text-red-600 bg-white dark:bg-gray-800 rounded-lg shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                </button>
            </div>
        </div>

        <div class="flex justify-center mt-3">
            <button type="button" @click="pasteFromClipboard()" class="flex items-center gap-2 rounded-xl bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-4 py-2 text-sm font-bold text-brand-700 dark:text-brand-400 hover:bg-brand-100 dark:hover:bg-brand-500/20 transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[18px]">content_paste</span> Pegar imagen
            </button>
        </div>
        @error($name)
            <p class="mt-2 text-xs font-bold text-red-500 flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">error</span>
                {{ $message }}
            </p>
        @enderror
    </div>
</div>
