@props(['name' => 'documents[]', 'accept' => '.pdf,.jpg,.jpeg,.png,.doc,.docx', 'hint' => 'PDF, image ou Word · 5 Mo maximum par fichier'])
<div x-data="fileList()" class="space-y-2">
    <input x-ref="input" type="file" name="{{ $name }}" multiple accept="{{ $accept }}" class="sr-only" id="{{ $attributes->get('id', 'fichiers') }}"
        @change="add([...$event.target.files]); ">
    <label for="{{ $attributes->get('id', 'fichiers') }}"
        class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-gray-300 bg-gray-50/60 px-4 py-3 text-sm transition-colors hover:border-gray-400 hover:bg-gray-50">
        <i class="fa-solid fa-paperclip text-gray-400"></i>
        <span class="text-gray-700"><span class="font-medium text-brand-700">Joindre des fichiers</span></span>
        <span class="ml-auto hidden text-xs text-gray-500 sm:block">{{ $hint }}</span>
    </label>
    <p x-show="error" x-text="error" x-cloak class="field-error"></p>
    <ul x-show="files.length" x-cloak class="divide-y divide-gray-100 rounded-lg border border-gray-200">
        <template x-for="(file, i) in files" :key="file.name + i">
            <li class="flex items-center gap-3 px-3 py-2 text-sm">
                <i class="fa-solid" :class="icon(file)"></i>
                <span class="min-w-0 flex-1 truncate text-gray-800" x-text="file.name"></span>
                <span class="text-xs tabular text-gray-500" x-text="size(file.size)"></span>
                <button type="button" @click="remove(i)" class="btn-icon h-7 w-7" aria-label="Retirer"><i class="fa-solid fa-xmark text-xs"></i></button>
            </li>
        </template>
    </ul>
</div>
