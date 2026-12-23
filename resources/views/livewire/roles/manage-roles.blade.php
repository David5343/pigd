<div class="p-6">
    <h2 class="text-xl font-semibold mb-4">Gestionar Permisos por Rol</h2>

    <!-- Notificación -->
    <div
        x-data="{ successModalOpen: false, successMessage: '' }"
        x-on:permissions-synced.window="successMessage = $event.detail; successModalOpen = true"
        x-on:keydown.escape.window="successModalOpen = false"
    >
        <div
            x-cloak
            x-show="successModalOpen"
            x-transition.opacity
            x-on:click.self="successModalOpen = false"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 px-4 py-8 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="role-permissions-success-title"
            aria-describedby="role-permissions-success-message"
        >
            <div class="w-full max-w-xl rounded-2xl border border-[#E7DFD9] bg-white p-7 text-center shadow-2xl sm:p-10">
                <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 mx-auto">
                    <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                    </svg>
                </div>
                <h2 id="role-permissions-success-title" class="mt-6 text-xl font-bold text-[#651F34] sm:text-2xl">
                    Permisos sincronizados
                </h2>
                <p id="role-permissions-success-message" class="mt-3 text-sm leading-6 text-slate-600 sm:text-base" x-text="successMessage"></p>
                <button
                    type="button"
                    x-on:click="successModalOpen = false"
                    class="mt-7 inline-flex items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2"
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
            class="w-1/3 p-2 border rounded-md shadow-sm"
        >
            <option value="">-- Selecciona un Rol --</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
        </select>
    </div>

    <!-- Grupo de Checkboxes de Permisos -->
    <fieldset
        class="mt-4"
        wire:loading.attr="disabled"
        wire:target="savePermissions"
    >
        <h3 class="text-lg font-semibold mb-2">Permisos</h3>
        <div class="max-h-90 overflow-y-auto p-4 border rounded-lg">

            @foreach ($permissionsGrouped as $category => $permissions)
                <div class="mb-4">
                    <h4 class="text-md font-semibold text-gray-700">{{ 'Grupo de Permisos de: ' . ucfirst($category) }}
                    </h4>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach ($permissions as $permission)
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox"
                                    wire:model="selectedPermissions"
                                    value="{{ $permission['id'] }}"
                                    class="sr-only peer">
                                <div
                                    class="w-10 h-5 bg-gray-300 rounded-full peer-checked:bg-blue-600 relative transition duration-300">
                                    <div
                                        class="absolute left-1 top-1 w-3.5 h-3.5 bg-white rounded-full transition duration-300 peer-checked:translate-x-5">
                                    </div>
                                </div>
                                <span class="ml-2">{{ $permission['name'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 flex items-center gap-3">
            <button
                type="button"
                wire:click="savePermissions"
                wire:loading.attr="disabled"
                wire:target="savePermissions"
                @disabled(!$selectedRole)
                class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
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
