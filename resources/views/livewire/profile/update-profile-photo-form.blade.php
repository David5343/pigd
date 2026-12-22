<div class="flex flex-col gap-4 border-b border-[#E7DFD9] px-5 py-5 sm:flex-row sm:items-center sm:px-7">
    <div class="flex items-center gap-4">
        <img
            src="{{ $photo ? $photo->temporaryUrl() : auth()->user()->profile_photo_url }}"
            alt="Foto de perfil de {{ auth()->user()->name }}"
            class="h-16 w-16 shrink-0 rounded-full object-cover ring-2 ring-[#E7DFD9]"
        >
        <div>
            <p class="font-semibold text-slate-900">Foto de perfil</p>
            <p class="text-sm text-slate-600">JPG o PNG, máximo 1 MB.</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 sm:ml-auto">
        <label for="profile-photo" class="inline-flex min-h-10 cursor-pointer items-center rounded-lg border border-[#651F34] px-4 py-2 text-sm font-semibold text-[#651F34] hover:bg-[#F7F3EC] focus-within:ring-2 focus-within:ring-[#651F34]">
            Elegir imagen
        </label>
        <input
            id="profile-photo"
            type="file"
            accept="image/jpeg,image/png"
            wire:model="photo"
            class="sr-only"
        >
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="photo,save"
            @disabled(!$photo)
            class="inline-flex min-h-10 items-center rounded-lg bg-[#651F34] px-4 py-2 text-sm font-semibold text-white hover:bg-[#51182a] disabled:cursor-not-allowed disabled:opacity-50"
        >
            Guardar foto
        </button>
        <span wire:loading wire:target="photo,save" class="text-sm text-slate-600" role="status">
            Procesando…
        </span>
        @if ($successMessage)
            <p class="w-full text-sm font-medium text-green-700" role="status" aria-live="polite">
                {{ $successMessage }}
            </p>
        @endif
        @error('photo')
            <p class="w-full text-sm text-red-700" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>
