<div class="bg-white p-4 sm:p-5 lg:p-6">
    <section aria-label="Listado de usuarios">
        <div class="mb-4 flex justify-end">
            <button type="button" wire:click="$dispatch('open-user-create')"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-xs font-semibold uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0A3.375 3.375 0 0 1 13.5 6.375ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                </svg>
                Nuevo usuario
            </button>
        </div>

        <div class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
            aria-labelledby="user-search-heading">
            <div class="mb-3 flex items-center gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-[#651F34] shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd"
                            d="M9 3.5a5.5 5.5 0 1 0 3.46 9.78l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z"
                            clip-rule="evenodd" />
                    </svg>
                </span>
                <div>
                    <h2 id="user-search-heading" class="text-sm font-semibold text-[#651F34]">Buscar usuarios</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Filtra por nombre o correo electrónico.</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="user-search" class="sr-only">Buscar usuarios por nombre o correo</label>
                <input wire:model.live="search" id="user-search" type="search"
                    class="block min-h-11 w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition placeholder:text-neutral-500 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                    placeholder="Escribe un nombre o correo electrónico"
                    aria-label="Buscar usuarios por nombre o correo electrónico" />
                <div class="flex shrink-0 items-center gap-2 text-sm text-slate-700 sm:ml-auto">
                    <label for="user-rows" class="font-medium">Mostrar</label>
                    <select wire:model.live="numberRows" id="user-rows"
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
                            <th scope="col" class="px-4 py-3">Correo</th>
                            <th scope="col" class="px-4 py-3">Rol</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Token API</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Estado</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7DFD9]">
                        @forelse ($users as $item)
                            <tr wire:key="user-row-{{ $item->id }}" class="transition-colors hover:bg-[#FCFAF8]">
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $item->id }}</td>
                                <td class="min-w-40 break-words px-4 py-3 font-medium">{{ $item->name }}</td>
                                <td class="min-w-48 break-all px-4 py-3">{{ $item->email }}</td>
                                <td class="min-w-40 px-4 py-3">
                                    @if ($item->roles->isNotEmpty())
                                        <span class="inline-flex max-w-64 flex-wrap gap-1">
                                            @foreach ($item->roles as $role)
                                                <span class="rounded-full border border-[#D9CBC5] bg-white px-2.5 py-1 text-xs font-medium text-[#651F34]">
                                                    {{ $role->name }}
                                                </span>
                                            @endforeach
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                            Sin rol
                                        </span>
                                    @endif
                                </td>
                                <td class="max-w-64 px-4 py-3">
                                    @if ($item->api_token === null)
                                        <button type="button"
                                            wire:click="$dispatch('create_token', { id: {{ $item->id }} })"
                                            aria-label="Generar token API para {{ $item->name }}"
                                            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#651F34] bg-white px-3 py-2 text-xs font-semibold text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            Generar token
                                        </button>
                                    @else
                                        <details class="group">
                                            <summary class="cursor-pointer list-none text-sm font-semibold text-[#651F34] underline decoration-dotted underline-offset-4">
                                                Ver token
                                            </summary>
                                            <code class="mt-2 block max-w-64 break-all rounded-lg bg-slate-50 p-2 text-xs text-slate-700">{{ $item->api_token }}</code>
                                        </details>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($item->trashed())
                                        <span class="inline-flex items-center gap-2 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-800">
                                            <span class="h-2 w-2 rounded-full bg-red-500" aria-hidden="true"></span>
                                            Deshabilitado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-2 rounded-full border border-green-200 bg-green-50 px-3 py-1 text-xs font-semibold text-green-800">
                                            <span class="h-2 w-2 rounded-full bg-green-500" aria-hidden="true"></span>
                                            Activo
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="openEditModal({{ $item->id }})"
                                            aria-label="Editar usuario {{ $item->name }}"
                                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#651F34] bg-white px-3 py-2 text-sm font-semibold text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            Editar
                                        </button>
                                        <button type="button"
                                            wire:click="openStatusModal({{ $item->id }})"
                                            aria-label="{{ $item->trashed() ? 'Restaurar' : 'Deshabilitar' }} usuario {{ $item->name }}"
                                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            {{ $item->trashed() ? 'Restaurar' : 'Deshabilitar' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-slate-500">
                                    No se encontraron usuarios que coincidan con la búsqueda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-[#E7DFD9] sm:hidden">
                @forelse ($users as $item)
                    <article wire:key="user-card-{{ $item->id }}" class="min-w-0 space-y-3 p-4">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="break-words font-semibold text-slate-900">{{ $item->name }}</h3>
                                <p class="mt-1 break-all text-sm text-slate-600">{{ $item->email }}</p>
                            </div>
                            @if ($item->trashed())
                                <span class="shrink-0 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-800">Deshabilitado</span>
                            @else
                                <span class="shrink-0 rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-800">Activo</span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rol</p>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @forelse ($item->roles as $role)
                                    <span class="rounded-full border border-[#D9CBC5] bg-white px-2.5 py-1 text-xs font-medium text-[#651F34]">{{ $role->name }}</span>
                                @empty
                                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Sin rol</span>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#F0EAE6] pt-3">
                            @if ($item->api_token === null)
                                <button type="button"
                                    wire:click="$dispatch('create_token', { id: {{ $item->id }} })"
                                    class="inline-flex min-h-10 items-center rounded-lg border border-[#651F34] bg-white px-3 py-2 text-xs font-semibold text-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                    Generar token API
                                </button>
                            @else
                                <details class="min-w-0 max-w-full">
                                    <summary class="min-h-10 cursor-pointer py-2 text-xs font-semibold text-[#651F34] underline decoration-dotted underline-offset-4">
                                        Ver token API
                                    </summary>
                                    <code class="mt-1 block max-w-full break-all rounded-lg bg-slate-50 p-2 text-xs text-slate-700">{{ $item->api_token }}</code>
                                </details>
                            @endif

                            <div class="flex shrink-0 gap-2">
                                <button type="button" wire:click="openEditModal({{ $item->id }})"
                                    aria-label="Editar usuario {{ $item->name }}"
                                    class="inline-flex min-h-10 items-center rounded-lg border border-[#651F34] bg-white px-3 py-2 text-xs font-semibold text-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                    Editar
                                </button>
                                <button type="button"
                                    wire:click="openStatusModal({{ $item->id }})"
                                    aria-label="{{ $item->trashed() ? 'Restaurar' : 'Deshabilitar' }} usuario {{ $item->name }}"
                                    class="inline-flex min-h-10 items-center rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                    {{ $item->trashed() ? 'Restaurar' : 'Deshabilitar' }}
                                </button>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="px-6 py-8 text-center text-slate-500">
                        No se encontraron usuarios que coincidan con la búsqueda.
                    </p>
                @endforelse
            </div>
        </div>

        <div class="mt-4">{{ $users->links() }}</div>
    </section>

    <livewire:users.users-create />
    <livewire:users.users-edit />
    <livewire:users.users-status />
</div>
