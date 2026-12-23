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
        aria-labelledby="user-edit-title"
        aria-describedby="user-edit-description"
    >
        <div class="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
            @if ($editComplete)
                <div class="p-6 text-center sm:p-10">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 sm:h-20 sm:w-20">
                        <svg class="h-9 w-9 sm:h-11 sm:w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                        </svg>
                    </div>
                    <h2 id="user-edit-title" class="text-xl font-bold text-[#651F34] sm:text-2xl">
                        Usuario actualizado correctamente
                    </h2>
                    <p id="user-edit-description" class="mt-3 break-words text-sm leading-6 text-slate-600 sm:text-base">
                        Se actualizaron los datos de <strong>{{ $editedUserEmail }}</strong>.
                    </p>
                    <button type="button" wire:click="closeModal"
                        class="mt-7 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                        Entendido
                    </button>
                </div>
            @else
                <div class="flex items-start justify-between gap-4 border-b border-[#E7DFD9] px-5 py-4 sm:px-7 sm:py-5">
                    <div class="min-w-0">
                        <h2 id="user-edit-title" class="text-xl font-bold text-[#651F34] sm:text-2xl">
                            Editar usuario
                        </h2>
                        <p id="user-edit-description" class="mt-1 text-sm leading-5 text-slate-600">
                            Actualiza los datos de acceso y el rol asignado.
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="Cerrar edición de usuario"
                        wire:loading.attr="disabled" wire:target="guardar"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:opacity-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="guardar" class="space-y-5 p-5 sm:p-7">
                    <div>
                        <label for="user-edit-name" class="mb-2 block text-sm font-semibold text-slate-800">
                            Nombre <span class="text-[#651F34]" aria-hidden="true">*</span>
                        </label>
                        <input wire:model="name" type="text" id="user-edit-name" name="name"
                            maxlength="50" autocomplete="name" required
                            @error('name') aria-invalid="true" @enderror
                            class="min-h-12 w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 @error('name') border-red-500 @enderror">
                        @error('name')
                            <p class="mt-2 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-edit-email" class="mb-2 block text-sm font-semibold text-slate-800">
                            Correo electrónico <span class="text-[#651F34]" aria-hidden="true">*</span>
                        </label>
                        <input wire:model="email" type="email" id="user-edit-email" name="email"
                            maxlength="50" autocomplete="email" required
                            @error('email') aria-invalid="true" @enderror
                            class="min-h-12 w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 @error('email') border-red-500 @enderror">
                        @error('email')
                            <p class="mt-2 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-edit-password" class="mb-2 block text-sm font-semibold text-slate-800">
                            Nueva contraseña <span class="text-xs font-normal text-slate-500">(opcional)</span>
                        </label>
                        <input wire:model="password" type="password" id="user-edit-password" name="password"
                            minlength="8" maxlength="9" autocomplete="new-password"
                            aria-describedby="user-edit-password-help"
                            @error('password') aria-invalid="true" @enderror
                            class="min-h-12 w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 @error('password') border-red-500 @enderror">
                        <p id="user-edit-password-help" class="mt-2 text-xs text-slate-500">
                            Déjala en blanco para conservar la contraseña actual. Si la cambias, usa entre 8 y 9 caracteres.
                        </p>
                        @error('password')
                            <p class="mt-2 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-edit-role" class="mb-2 block text-sm font-semibold text-slate-800">
                            Rol <span class="text-[#651F34]" aria-hidden="true">*</span>
                        </label>
                        <select wire:model="role" id="user-edit-role" name="role" required
                            @error('role') aria-invalid="true" @enderror
                            class="min-h-12 w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 @error('role') border-red-500 @enderror">
                            <option value="">Selecciona un rol</option>
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption }}">{{ $roleOption }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-2 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-[#F0EAE6] pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeModal"
                            wire:loading.attr="disabled" wire:target="guardar"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#D9CBC5] bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:opacity-50 sm:w-auto">
                            Cancelar
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardar"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <span wire:loading.remove wire:target="guardar">Guardar cambios</span>
                            <span wire:loading wire:target="guardar">Guardando…</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
