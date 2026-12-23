<div>
    <div
        x-cloak
        x-show="$wire.showModal"
        x-transition.opacity
        x-on:click.self="$wire.closeModal()"
        x-on:keydown.escape.window="$wire.closeModal()"
        class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 px-3 py-4 backdrop-blur-sm sm:px-4 sm:py-8"
        role="dialog"
        aria-modal="true"
        aria-labelledby="role-edit-title"
        aria-describedby="role-edit-description"
    >
        <div class="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
            @if ($editComplete)
                <div class="p-6 text-center sm:p-10">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 sm:h-20 sm:w-20">
                        <svg class="h-9 w-9 sm:h-11 sm:w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                        </svg>
                    </div>
                    <h2 id="role-edit-title" class="text-xl font-bold text-[#651F34] sm:text-2xl">
                        Rol actualizado correctamente
                    </h2>
                    <p id="role-edit-description" class="mt-3 break-words text-sm leading-6 text-slate-600 sm:text-base">
                        El nombre del rol ahora es <strong>{{ $editedRoleName }}</strong>.
                    </p>
                    <button type="button" wire:click="closeModal"
                        class="mt-7 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                        Entendido
                    </button>
                </div>
            @else
                <div class="flex items-start justify-between gap-4 border-b border-[#E7DFD9] px-5 py-4 sm:px-7 sm:py-5">
                    <div class="min-w-0">
                        <h2 id="role-edit-title" class="text-xl font-bold text-[#651F34] sm:text-2xl">
                            Editar rol
                        </h2>
                        <p id="role-edit-description" class="mt-1 break-words text-sm leading-5 text-slate-600">
                            Actualiza el nombre del rol seleccionado.
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="Cerrar edición de rol"
                        wire:loading.attr="disabled" wire:target="guardar"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:opacity-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="guardar" class="p-5 sm:p-7">
                    <div class="mb-5 rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-4">
                        <p class="text-sm font-semibold text-[#651F34]">Convención de nombres</p>
                        <p class="mt-1 break-words text-sm text-slate-600">
                            Usa un nombre descriptivo sin espacios, por ejemplo:
                            <span class="font-semibold text-slate-800">JefaturaTransparencia</span>.
                        </p>
                    </div>

                    <div>
                        <label for="role-edit-name" class="mb-2 block text-sm font-semibold text-slate-800">
                            Nombre del rol
                            @can('roles.update')
                                <span class="text-[#651F34]" aria-hidden="true">*</span>
                            @endcan
                        </label>
                        @can('roles.update')
                            <input wire:model="name" type="text" id="role-edit-name" name="name"
                                maxlength="30" required autocomplete="off"
                                aria-describedby="role-edit-name-help"
                                @error('name') aria-invalid="true" @enderror
                                class="min-h-12 w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 @error('name') border-red-500 focus:border-red-600 focus:ring-red-200 @enderror"
                                placeholder="Ejemplo: JefaturaTransparencia" />
                        @else
                            <input type="text" id="role-edit-name" value="{{ $name }}" readonly
                                aria-describedby="role-edit-name-help"
                                class="min-h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-base text-slate-700" />
                        @endcan
                        <p id="role-edit-name-help" class="mt-2 text-xs text-slate-500">
                            @can('roles.update')
                                Hasta 30 caracteres. El nombre debe ser único.
                            @else
                                No cuentas con permiso para guardar cambios en roles.
                            @endcan
                        </p>
                        @error('name')
                            <p class="mt-2 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeModal"
                            wire:loading.attr="disabled" wire:target="guardar"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#D9CBC5] bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:opacity-50 sm:w-auto">
                            Cancelar
                        </button>
                        @can('roles.update')
                            <button type="submit" wire:loading.attr="disabled" wire:target="guardar"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                                <span wire:loading.remove wire:target="guardar">Guardar cambios</span>
                                <span wire:loading wire:target="guardar">Guardando…</span>
                            </button>
                        @endcan
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
