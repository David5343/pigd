<div class="p-6">
    <h2 class="text-xl font-semibold mb-4">Gestionar Permisos por Rol</h2>

    <!-- Notificación -->
    <div
        x-data="{ message: '', timeout: null }"
        @notify.window="message = $event.detail; clearTimeout(timeout); timeout = setTimeout(() => message = '', 3000)"
        class="pointer-events-none fixed bottom-4 left-1/2 z-50 w-max max-w-[calc(100vw-2rem)] -translate-x-1/2"
        role="status"
        aria-live="polite"
    >
        <template x-if="message">
            <div class="rounded-md border border-green-400 bg-green-100 px-4 py-3 text-center text-green-700 shadow-lg">
                <span x-text="message"></span>
            </div>
        </template>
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
