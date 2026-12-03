@props(['name' => 'photos[]', 'max' => 5])
<div x-data="photoDropzone({ max: {{ $max }} })" class="space-y-3">
    <input x-ref="input" type="file" name="{{ $name }}" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" id="dropzone-{{ $attributes->get('id', 'photos') }}"
        @change="add($event.target.files)">

    <label for="dropzone-{{ $attributes->get('id', 'photos') }}" x-show="files.length < {{ $max }}"
        @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="drop($event)"
        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed px-6 py-8 text-center transition-colors duration-200"
        :class="over ? 'border-brand-500 bg-brand-50/60' : 'border-gray-300 bg-gray-50/60 hover:border-gray-400 hover:bg-gray-50'">
        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-gray-500 shadow-sm ring-1 ring-gray-200">
            <i class="fa-regular fa-image"></i>
        </span>
        <span class="text-sm text-gray-700"><span class="font-medium text-brand-700">Choisissez des photos</span> ou déposez-les ici</span>
        <span class="text-xs text-gray-500">JPG, PNG ou WebP · 2 Mo maximum · <span x-text="{{ $max }} - files.length"></span> restante(s)</span>
    </label>

    <p x-show="error" x-text="error" x-cloak class="field-error"></p>

    <ul x-show="previews.length" x-cloak class="grid grid-cols-3 gap-3 sm:grid-cols-5">
        <template x-for="(src, i) in previews" :key="src">
            <li class="group relative aspect-[4/3] overflow-hidden rounded-lg bg-gray-100 ring-1 ring-gray-200"
                x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                <img :src="src" alt="" class="h-full w-full object-cover">
                <span x-show="i === 0" class="absolute left-1.5 top-1.5 rounded bg-ink/80 px-1.5 py-0.5 text-[10px] font-medium text-white">Couverture</span>
                <div class="absolute inset-x-0 bottom-0 flex justify-end gap-1 bg-gradient-to-t from-black/50 to-transparent p-1.5 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                    <button type="button" x-show="i > 0" @click="makeCover(i)" class="rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-medium text-gray-800 hover:bg-white">Couverture</button>
                    <button type="button" @click="remove(i)" class="flex h-5 w-5 items-center justify-center rounded bg-white/90 text-gray-700 hover:bg-white hover:text-red-600" aria-label="Retirer la photo">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                    </button>
                </div>
            </li>
        </template>
    </ul>
</div>
