<div class="bg-white p-4 sm:p-5 lg:p-6">
    <section aria-label="Listado de roles">
        <div class="mb-4 flex justify-end">
            @can('roles.create')
                <button type="button" wire:click="$dispatch('open-role-create')"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-xs font-semibold uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                    </svg>
                    Nuevo rol
                </button>
            @endcan
        </div>

        <div class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
            aria-labelledby="role-search-heading">
            <div class="mb-3 flex items-center gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-[#651F34] shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd"
                            d="M9 3.5a5.5 5.5 0 1 0 3.46 9.78l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z"
                            clip-rule="evenodd" />
                    </svg>
                </span>
                <div>
                    <h2 id="role-search-heading" class="text-sm font-semibold text-[#651F34]">Buscar roles</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Filtra la lista por nombre del rol.</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="role-search" class="sr-only">Buscar roles por nombre</label>
                <input wire:model.live="search" id="role-search" type="search"
                    class="block min-h-11 w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition placeholder:text-neutral-500 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                    placeholder="Escribe el nombre de un rol"
                    aria-label="Buscar roles por nombre" />
                <div class="flex shrink-0 items-center gap-2 text-sm text-slate-700 sm:ml-auto">
                    <label for="role-rows" class="font-medium">Mostrar</label>
                    <select wire:model.live="numberRows" id="role-rows"
                        class="min-h-11 w-24 shrink-0 rounded-lg border border-[#D9CBC5] bg-white py-2.5 pl-3 pr-8 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span>por página</span>
                </div>
            </div>

            <div wire:loading.delay class="mt-3 text-sm text-slate-500" role="status">
                Actualizando búsqueda…
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E7DFD9]">
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full text-left text-sm text-slate-800">
                    <thead class="border-b border-[#E7DFD9] bg-[#F7F3EC] font-semibold text-[#651F34]">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Permisos asignados</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7DFD9]">
                        @forelse ($lista as $item)
                            <tr wire:key="role-row-{{ $item->id }}" class="transition-colors hover:bg-[#FCFAF8]">
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $item->id }}</td>
                                <td class="min-w-48 break-words px-4 py-3 font-medium">{{ $item->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->permissions_count }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @can('roles.edit')
                                        <button type="button" wire:click="openEditModal({{ $item->id }})"
                                            aria-label="Editar rol {{ $item->name }}"
                                            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#651F34] bg-white px-3 py-2 text-sm font-semibold text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                            Editar
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-slate-500">
                                    No se encontraron roles que coincidan con la búsqueda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-[#E7DFD9] sm:hidden">
                @forelse ($lista as $item)
                    <article wire:key="role-card-{{ $item->id }}" class="flex min-w-0 items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <h3 class="break-words font-semibold text-slate-900">{{ $item->name }}</h3>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $item->permissions_count }} {{ $item->permissions_count === 1 ? 'permiso asignado' : 'permisos asignados' }}
                            </p>
                        </div>
                        @can('roles.edit')
                            <button type="button" wire:click="openEditModal({{ $item->id }})"
                                aria-label="Editar rol {{ $item->name }}"
                                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg border border-[#651F34] text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                        @endcan
                    </article>
                @empty
                    <p class="px-6 py-8 text-center text-slate-500">
                        No se encontraron roles que coincidan con la búsqueda.
                    </p>
                @endforelse
            </div>
        </div>

        <div class="mt-4">{{ $lista->links() }}</div>
    </section>

    <livewire:roles.roles-create />
    <livewire:roles.roles-edit />
</div>
