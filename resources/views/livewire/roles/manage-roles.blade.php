<div class="p-6">
    <h2 class="text-xl font-semibold mb-4">Gestionar Permisos por Rol</h2>

    <!-- Notificación -->
    <div
        x-data="{ successModalOpen: false, successMessage: '' }"
        x-on:permissions-synced.window="successMessage = $event.detail.message; successModalOpen = true"
        x-on:keydown.escape.window="successModalOpen = false"
    >
        <div
            x-cloak
            x-show="successModalOpen"
            x-transition.opacity
            x-on:click.self="successModalOpen = false"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 px-3 py-4 backdrop-blur-sm sm:px-4 sm:py-8"
            role="dialog"
            aria-modal="true"
            aria-labelledby="role-permissions-success-title"
            aria-describedby="role-permissions-success-message"
        >
            <div class="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white p-5 text-center shadow-2xl sm:p-10">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 sm:mb-5 sm:h-20 sm:w-20">
                    <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                    </svg>
                </div>
                <h2 id="role-permissions-success-title" class="mt-4 text-xl font-bold text-[#651F34] sm:mt-6 sm:text-2xl">
                    Permisos sincronizados
                </h2>
                <p id="role-permissions-success-message" class="mt-3 text-sm leading-6 text-slate-600 sm:text-base" x-text="successMessage"></p>
                <button
                    type="button"
                    x-on:click="successModalOpen = false"
                    class="mt-6 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:mt-7 sm:w-auto"
                >
                    Entendido
                </button>
            </div>
        </div>
    </div>

    <!-- Select de Roles -->
    <div class="mb-4">
        <label class="block text-gray-700 font-bold mb-2">Selecciona un Rol:</label>
        <select
            wire:model.live="selectedRole"
            wire:loading.attr="disabled"
            wire:target="savePermissions"
            class="min-h-11 w-full rounded-md border p-2 shadow-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 sm:w-1/3"
        >
            <option value="">-- Selecciona un Rol --</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
        </select>
    </div>

    <!-- Grupo de Checkboxes de Permisos -->
    <fieldset
        class="mt-4 min-w-0"
        wire:loading.attr="disabled"
        wire:target="savePermissions"
    >
        <h3 class="text-lg font-semibold mb-2">Permisos</h3>
        <div class="max-h-[55vh] overflow-y-auto rounded-lg border p-3 sm:max-h-[60vh] sm:p-4">

            @foreach ($permissionsGrouped as $category => $permissions)
                <div class="mb-4">
                    <h4 class="text-md font-semibold text-gray-700">{{ 'Grupo de Permisos de: ' . ucfirst($category) }}
                    </h4>
                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
                        @foreach ($permissions as $permission)
                            <label class="flex min-w-0 items-start gap-2 cursor-pointer sm:items-center">
                                <span class="relative mt-0.5 inline-flex h-5 w-10 shrink-0 sm:mt-0">
                                    <input type="checkbox"
                                        wire:model="selectedPermissions"
                                        value="{{ $permission['id'] }}"
                                        class="peer absolute inset-0 z-10 m-0 h-full w-full cursor-pointer opacity-0">
                                    <span aria-hidden="true"
                                        class="absolute inset-0 rounded-full bg-gray-300 transition duration-300 peer-checked:bg-[#651F34] peer-focus-visible:ring-2 peer-focus-visible:ring-[#651F34] peer-focus-visible:ring-offset-2"></span>
                                    <span aria-hidden="true"
                                        class="absolute left-1 top-1 h-3.5 w-3.5 rounded-full bg-white transition duration-300 peer-checked:translate-x-5"></span>
                                </span>
                                <span class="min-w-0 break-words text-sm leading-5">{{ $permission['name'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-center">
            <button
                type="button"
                wire:click="savePermissions"
                wire:loading.attr="disabled"
                wire:target="savePermissions"
                @disabled(!$selectedRole)
                class="min-h-11 w-full rounded-md bg-[#651F34] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#501829] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
            >
                <span wire:loading.remove wire:target="savePermissions">Guardar cambios</span>
                <span wire:loading wire:target="savePermissions">Guardando…</span>
            </button>
            <span wire:loading wire:target="savePermissions" class="text-sm text-gray-600" role="status">
                Sincronizando permisos del rol…
            </span>
        </div>
    </fieldset>
</div>
