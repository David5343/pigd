<div class="bg-white p-4 lg:p-5">
    <section aria-label="Listado de titulares">
        <div class="mb-4 flex justify-end">
            @can('socioeconomic-benefits.insureds.create')
                <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-6 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                    </svg>
                    Nuevo titular
                </button>
            @endcan
        </div>
            <div class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
                aria-labelledby="insured-search-heading">
                <div class="mb-3 flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-[#651F34] shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd"
                                d="M9 3.5a5.5 5.5 0 1 0 3.46 9.78l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z"
                                clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="insured-search-heading" class="text-sm font-semibold text-[#651F34]">
                            Buscar titulares
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Filtra por folio, número de empleado, nombre, RFC o CURP.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label for="insured-search" class="sr-only">Buscar titulares</label>
                    <input wire:model.live="search" id="insured-search" type="search"
                        class="block w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-surface outline-none transition placeholder:text-neutral-500 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                        placeholder="Escribe un criterio de búsqueda"
                        aria-label="Buscar titulares por folio, número de empleado, nombre, RFC o CURP" />
                    <div class="flex shrink-0 items-center gap-2 text-sm text-slate-700 sm:ml-auto">
                        <label for="insured-rows" class="font-medium">Mostrar</label>
                        <select wire:model.live="numberRows" id="insured-rows"
                            class="w-24 shrink-0 rounded-lg border border-[#D9CBC5] bg-white py-2.5 pl-3 pr-8 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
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

            <div @class([
                'grid items-start gap-4',
                'lg:grid-cols-[minmax(0,1.15fr)_minmax(22rem,0.85fr)]' => $managedInsured,
            ])>
            <div class="min-w-0 overflow-x-auto rounded-lg border border-neutral-200 dark:border-white/10">
                <table class="min-w-full text-left text-sm text-surface dark:text-white">
                    <thead class="border-b border-neutral-200 bg-neutral-50 font-medium dark:border-white/10 dark:bg-neutral-800">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Folio</th>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-white/10">
                        @forelse ($lista as $item)
                            @php
                                $nombreTitular = collect([$item->last_name_1, $item->last_name_2, $item->name])
                                    ->filter(fn ($parte) => filled($parte))
                                    ->implode(' ');
                                $estatus = trim($item->affiliationStatus?->name ?? '');
                                $estiloEstatus = match (mb_strtolower($estatus)) {
                                    'preafiliado' => ['badge' => 'border-amber-200 bg-amber-50 text-amber-800', 'dot' => 'bg-amber-500'],
                                    'activo' => ['badge' => 'border-green-200 bg-green-50 text-green-800', 'dot' => 'bg-green-500'],
                                    'bloqueado' => ['badge' => 'border-gray-200 bg-gray-100 text-gray-700', 'dot' => 'bg-gray-500'],
                                    'baja' => ['badge' => 'border-red-200 bg-red-50 text-red-800', 'dot' => 'bg-red-500'],
                                    'baja por aplicar' => ['badge' => 'border-orange-200 bg-orange-50 text-orange-800', 'dot' => 'bg-orange-500'],
                                    default => ['badge' => 'border-slate-200 bg-slate-50 text-slate-700', 'dot' => 'bg-slate-400'],
                                };
                            @endphp
                            <tr wire:key="insured-{{ $item->id }}"
                                @class([
                                    'transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-800/60',
                                    'bg-[#FDF4F4] dark:bg-[#651F34]/20' => $managedInsured?->id === $item->id,
                                ])>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->file_number }}</td>
                                <td class="min-w-40 max-w-xs px-4 py-3">
                                    <div class="break-words font-medium">{{ $nombreTitular ?: 'Nombre no disponible' }}</div>
                                    <span class="mt-1 inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $estiloEstatus['badge'] }}">
                                        <span class="h-2 w-2 rounded-full {{ $estiloEstatus['dot'] }}" aria-hidden="true"></span>
                                        {{ $estatus ?: 'Sin estatus' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @canany(['socioeconomic-benefits.insureds.edit', 'socioeconomic-benefits.insureds.photo.capture', 'socioeconomic-benefits.insureds.signature.capture', 'socioeconomic-benefits.insureds.families.view', 'socioeconomic-benefits.insureds.credentials.view', 'socioeconomic-benefits.insureds.show', 'socioeconomic-benefits.insureds.expedient.pdf', 'socioeconomic-benefits.insureds.deactivate'])
                                        <button type="button" wire:click="openManagePanel({{ $item->id }})"
                                            aria-label="Gestionar titular {{ $nombreTitular ?: 'sin nombre' }}"
                                            aria-expanded="{{ $managedInsured?->id === $item->id ? 'true' : 'false' }}"
                                            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#651F34] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            Gestionar
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.24 4.24a.75.75 0 0 1 0 1.06l-4.24 4.24a.75.75 0 0 1-1.08 0Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    @endcanany
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                    No se encontraron titulares que coincidan con la búsqueda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($managedInsured)
                @php
                    $managedName = collect([$managedInsured->last_name_1, $managedInsured->last_name_2, $managedInsured->name])
                        ->filter(fn ($part) => filled($part))->implode(' ');
                @endphp
                <div class="fixed inset-0 z-[80] flex justify-end bg-slate-950/45 p-2 sm:p-4 lg:static lg:col-start-2 lg:row-start-1 lg:bg-transparent lg:p-0">
                    <section role="dialog" aria-modal="true" aria-labelledby="insured-manage-title"
                        x-data="{ panelVisible: false }"
                        x-init="$nextTick(() => panelVisible = true)"
                        x-cloak
                        x-show="panelVisible"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="translate-x-8 opacity-0"
                        x-transition:enter-end="translate-x-0 opacity-100"
                        wire:keydown.escape.window="closeManagePanel"
                        class="flex h-full w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl lg:h-auto lg:min-h-[34rem] lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)]">
                        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-[#E7DFD9] px-5 py-5 sm:px-7">
                            <div class="min-w-0">
                                <h2 id="insured-manage-title" class="break-words text-2xl font-bold text-[#651F34]">
                                    {{ $managedName ?: 'Titular sin nombre' }}
                                </h2>
                                <p class="mt-1 text-base text-slate-600">Folio {{ $managedInsured->file_number ?: 'No disponible' }}</p>
                            </div>
                            <button type="button" wire:click="closeManagePanel" aria-label="Cerrar panel de gestión"
                                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </header>
                        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 sm:px-7">
                            @canany(['socioeconomic-benefits.insureds.edit', 'socioeconomic-benefits.insureds.photo.capture', 'socioeconomic-benefits.insureds.signature.capture'])
                                <h3 class="mb-2 text-lg font-bold text-slate-900">Datos del titular</h3>
                                @can('socioeconomic-benefits.insureds.edit')
                                    <button type="button" wire:click="openEditModal({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931ZM14.5 6.85l2.65 2.65M4 21h16" />
                                            </svg>
                                            <span>Editar titular</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                                @can('socioeconomic-benefits.insureds.photo.capture')
                                    <button type="button" wire:click="openPhotoCapture({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 1.35-1.8a1.5 1.5 0 0 1 1.2-.6h5.4a1.5 1.5 0 0 1 1.2.6l1.35 1.8h1.5A2.25 2.25 0 0 1 21 9.75v8.1a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.85v-8.1A2.25 2.25 0 0 1 5.25 7.5h1.5Z" />
                                                <circle cx="12" cy="13.5" r="3.25" />
                                            </svg>
                                            <span>Tomar fotografía</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                                @can('socioeconomic-benefits.insureds.signature.capture')
                                    <button type="button" wire:click="openSignatureCapture({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 17.25V21h3.75L18.81 8.94l-3.75-3.75L3 17.25Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m13.5 6.75 3.75 3.75M3 21h18" />
                                            </svg>
                                            <span>Capturar firma</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                            @endcanany

                            @canany(['socioeconomic-benefits.insureds.families.view', 'socioeconomic-benefits.insureds.credentials.view'])
                                <h3 class="mb-2 mt-6 border-t border-[#E7DFD9] pt-5 text-lg font-bold text-slate-900">Consultas</h3>
                                @can('socioeconomic-benefits.insureds.families.view')
                                    <button type="button" wire:click="openFamilies({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 18.5a7.5 7.5 0 0 0 3.2-.7 3 3 0 0 0-3.8-4.6M16 18.5v.2a10.5 10.5 0 0 1-13 0v-.1a5.5 5.5 0 0 1 10.5-2.3M13.5 6.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm7 2a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z" />
                                            </svg>
                                            <span>Ver familiares vinculados</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                                @can('socioeconomic-benefits.insureds.credentials.view')
                                    <button type="button" wire:click="openCredentials({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <rect x="3" y="4.5" width="18" height="15" rx="2" />
                                                <circle cx="8.25" cy="10" r="2" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 16a2.75 2.75 0 0 1 5.5 0m3-5.5h4m-4 3h4" />
                                            </svg>
                                            <span>Ver historial de credenciales</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                            @endcanany

                            @canany(['socioeconomic-benefits.insureds.show', 'socioeconomic-benefits.insureds.expedient.pdf'])
                                <h3 class="mb-2 mt-6 border-t border-[#E7DFD9] pt-5 text-lg font-bold text-slate-900">Expediente</h3>
                                @can('socioeconomic-benefits.insureds.show')
                                    <button type="button" wire:click="openExpedient({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.25 8V6.75A1.75 1.75 0 0 1 5 5h5l2 2h7a1.75 1.75 0 0 1 1.75 1.75v10.5A1.75 1.75 0 0 1 19 21H5a1.75 1.75 0 0 1-1.75-1.75V8Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 13h10m-10 3h6" />
                                            </svg>
                                            <span>Abrir expediente electrónico</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </button>
                                @endcan
                                @can('socioeconomic-benefits.insureds.expedient.pdf')
                                    <a href="{{ route('socioeconomic-benefits.expedients.pdf', ['insured', $managedInsured->id]) }}" target="_blank" rel="noopener" class="flex min-h-12 w-full items-center justify-between border-b border-[#E7DFD9] py-3 text-left text-base text-slate-800 hover:text-[#651F34]">
                                        <span class="flex items-center gap-4">
                                            <svg class="h-6 w-6 shrink-0 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5" />
                                            </svg>
                                            <span>Imprimir expediente</span>
                                        </span>
                                        <span class="text-xl text-[#651F34]" aria-hidden="true">›</span>
                                    </a>
                                @endcan
                            @endcanany
                        </div>
                        @can('socioeconomic-benefits.insureds.deactivate')
                            @if (! in_array(mb_strtolower($managedInsured->affiliationStatus?->name ?? ''), ['baja', 'baja por aplicar'], true))
                                <footer class="shrink-0 border-t border-[#E7DFD9] p-5 sm:px-7">
                                    <button type="button" wire:click="openDeactivation({{ $managedInsured->id }})" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-red-600 px-4 py-3 font-semibold text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 18.5a7.5 7.5 0 0 0 3.2-.7 3 3 0 0 0-3.8-4.6M16 18.5v.2a10.5 10.5 0 0 1-13 0v-.1a5.5 5.5 0 0 1 10.5-2.3M13.5 6.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM19 8v5m-2.5-2.5h5" />
                                        </svg>
                                        Dar de baja al titular
                                    </button>
                                </footer>
                            @endif
                        @endcan
                    </section>
                </div>
            @endif
            </div>
            {{ $lista->links('livewire.socioeconomic-benefits.responsive-pagination') }}
        </section>

        @can('socioeconomic-benefits.insureds.show')
            <livewire:socioeconomic-benefits.insured-expedient-modal />
        @endcan
        @can('socioeconomic-benefits.insureds.families.view')
            <livewire:socioeconomic-benefits.insured-families-modal />
        @endcan
        @can('socioeconomic-benefits.insureds.credentials.view')
            <livewire:socioeconomic-benefits.insured-credentials-modal />
        @endcan
        @can('socioeconomic-benefits.insureds.photo.capture')
            <livewire:socioeconomic-benefits.insured-photo-capture />
        @endcan
        @can('socioeconomic-benefits.insureds.signature.capture')
            <livewire:socioeconomic-benefits.insured-signature-capture />
        @endcan
        @can('socioeconomic-benefits.insureds.deactivate')
            <livewire:socioeconomic-benefits.deactivation-form />
        @endcan
        @can('socioeconomic-benefits.insureds.edit')
            <livewire:socioeconomic-benefits.membership-edit
                :in-modal="true"
                @insured-updated="insuredUpdated($event.detail.message)"
                :key="'membership-edit-modal'" />
        @endcan

        @if ($successMessage)
            <div class="fixed inset-0 z-[120] flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 backdrop-blur-sm sm:items-center sm:p-4"
                wire:click.self="dismissSuccessModal"
                x-on:keydown.escape.window="$wire.dismissSuccessModal()"
                role="dialog" aria-modal="true" aria-labelledby="insured-created-title"
                aria-describedby="insured-created-message">
                <section class="my-auto max-h-[calc(100dvh-1rem)] w-full max-w-3xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl"
                    x-on:click.stop="$event.stopPropagation()">
                    <div class="h-2 bg-[#651F34]"></div>
                    <div class="p-4 text-center sm:p-8">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" class="h-9 w-9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                        </div>
                        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-[#8A6670]">
                            Prestaciones Socioeconómicas
                        </p>
                        <h2 id="insured-created-title" class="mt-2 text-2xl font-bold text-[#651F34]">
                            {{ $successTitle }}
                        </h2>
                        <p id="insured-created-message" class="mt-3 text-sm leading-6 text-slate-600">
                            {{ $successMessage }}
                        </p>
                        @if ($successRows !== [])
                            <div class="mt-5 max-h-[50vh] overflow-x-auto overflow-y-auto rounded-lg border border-[#E7DFD9]">
                                <table class="min-w-full text-left text-sm text-slate-700">
                                    <thead class="sticky top-0 bg-[#F7F3EC] text-xs uppercase tracking-wide text-[#651F34]">
                                        <tr>
                                            <th scope="col" class="px-4 py-3">Tipo</th>
                                            <th scope="col" class="px-4 py-3">Folio</th>
                                            <th scope="col" class="px-4 py-3">Nombre completo</th>
                                            <th scope="col" class="px-4 py-3">Estatus</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200">
                                        @foreach ($successRows as $record)
                                            <tr>
                                                <td class="whitespace-nowrap px-4 py-3">{{ $record['type'] }}</td>
                                                <td class="whitespace-nowrap px-4 py-3">{{ $record['file_number'] ?: '—' }}</td>
                                                <td class="min-w-52 px-4 py-3">{{ $record['full_name'] ?: 'Nombre no disponible' }}</td>
                                                <td class="whitespace-nowrap px-4 py-3">{{ $record['status'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <button type="button" wire:click="dismissSuccessModal"
                            class="mt-7 inline-flex w-full items-center justify-center rounded-lg bg-[#651F34] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto sm:min-w-36">
                            Continuar
                        </button>
                    </div>
                </section>
            </div>
        @endif

        @if ($showingCreateModal && auth()->user()?->can('socioeconomic-benefits.insureds.create'))
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 sm:items-center sm:p-5"
                wire:click.self="closeCreateModal"
                x-on:keydown.escape.window="$wire.closeCreateModal()"
                role="dialog" aria-modal="true" aria-labelledby="create-insured-modal-title">
                <div class="my-auto flex max-h-[calc(100dvh-1rem)] w-full max-w-7xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl"
                    x-on:click.stop="$event.stopPropagation()">
                    <div class="flex shrink-0 items-center justify-between border-b border-[#E7DFD9] bg-white px-5 py-4 sm:px-7">
                        <h2 id="create-insured-modal-title" class="text-lg font-semibold text-[#651F34]">
                            Nuevo titular
                        </h2>
                        <button type="button" wire:click="closeCreateModal"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]"
                            aria-label="Cerrar formulario">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <livewire:socioeconomic-benefits.membership-create
                            :in-modal="true"
                            @insured-created="insuredCreated($event.detail.message)"
                            @close-membership-modal="closeCreateModal"
                            :key="'membership-create-modal-'.$createModalInstance" />
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
