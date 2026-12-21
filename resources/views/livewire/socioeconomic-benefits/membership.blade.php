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

            <div class="overflow-x-auto rounded-lg border border-neutral-200 dark:border-white/10">
                <table class="min-w-full text-left text-sm text-surface dark:text-white">
                    <thead class="border-b border-neutral-200 bg-neutral-50 font-medium dark:border-white/10 dark:bg-neutral-800">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">#</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Folio</th>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">RFC</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-center">Estatus</th>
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
                            <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-800/60">
                                <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $item->id }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->file_number }}</td>
                                <td class="max-w-xs break-words px-4 py-3">{{ $nombreTitular ?: 'Nombre no disponible' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->rfc }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold shadow-sm {{ $estiloEstatus['badge'] }}">
                                        <span class="h-2 w-2 rounded-full ring-2 ring-white {{ $estiloEstatus['dot'] }}" aria-hidden="true"></span>
                                        {{ $estatus ?: 'Sin estatus de afiliación' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex min-w-max items-center justify-center gap-2">
                                        @can('socioeconomic-benefits.insureds.edit')
                                            <button type="button" wire:click="openEditModal({{ $item->id }})"
                                            title="Editar titular"
                                            aria-label="Editar titular {{ $nombreTitular ?: 'sin nombre' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                            <span class="sr-only">Editar</span>
                                            </button>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.photo.capture')
                                            <button type="button" wire:click="openPhotoCapture({{ $item->id }})"
                                            title="Tomar fotografía"
                                            aria-label="Abrir captura de fotografía para {{ $nombreTitular ?: 'titular' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6.75 7.5 8.1 5.7a1.5 1.5 0 0 1 1.2-.6h5.4a1.5 1.5 0 0 1 1.2.6l1.35 1.8h1.5A2.25 2.25 0 0 1 21 9.75v8.1a2.25 2.25 0 0 1-2.25 2.25h-13.5A2.25 2.25 0 0 1 3 17.85v-8.1A2.25 2.25 0 0 1 5.25 7.5h1.5Z" />
                                                <circle cx="12" cy="13.5" r="3.25" />
                                        </svg>
                                            <span class="sr-only">Tomar fotografía</span>
                                            </button>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.signature.capture')
                                            <button type="button" wire:click="openSignatureCapture({{ $item->id }})"
                                            title="Capturar firma"
                                            aria-label="Abrir captura de firma para {{ $nombreTitular ?: 'titular' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M3 17.25V21h3.75L18.81 8.94l-3.75-3.75L3 17.25Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m13.5 6.75 3.75 3.75M3 21h18" />
                                            </svg>
                                            <span class="sr-only">Capturar firma</span>
                                            </button>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.families.view')
                                            <button type="button" wire:click="openFamilies({{ $item->id }})"
                                            title="Ver familiares vinculados"
                                            aria-label="Ver familiares vinculados de {{ $nombreTitular ?: 'titular' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15 19.128a9.094 9.094 0 0 0 3.742-.9 3.75 3.75 0 0 0-4.992-5.628M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                            </svg>
                                            <span class="sr-only">Ver familiares vinculados</span>
                                            </button>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.credentials.view')
                                            <button type="button" wire:click="openCredentials({{ $item->id }})"
                                            title="Ver historial de credenciales"
                                            aria-label="Ver historial de credenciales de {{ $nombreTitular ?: 'titular' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <rect x="3" y="4.5" width="18" height="15" rx="2.25" />
                                                <circle cx="8.25" cy="10" r="2" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M5.5 15.5a2.75 2.75 0 0 1 5.5 0m3-5.5h4m-4 3h4m-4 3h2.5" />
                                            </svg>
                                            <span class="sr-only">Ver historial de credenciales</span>
                                            </button>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.show')
                                            <button type="button" wire:click="openExpedient({{ $item->id }})"
                                            title="Abrir expediente electrónico"
                                            aria-label="Abrir expediente electrónico de {{ $nombreTitular ?: 'titular' }}"
                                            aria-haspopup="dialog"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.25 8V6.75A1.75 1.75 0 0 1 5 5h5l2 2h7A1.75 1.75 0 0 1 20.75 8.75V10" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.25 9.75h17.5v8.5A1.75 1.75 0 0 1 19 20H5a1.75 1.75 0 0 1-1.75-1.75z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 13.25h10m-10 3h6" />
                                            </svg>
                                            <span class="sr-only">Abrir expediente electrónico</span>
                                            </button>
                                        @endcan
                                        @include('socioeconomic_benefits.partials.expedient-pdf-button', [
                                            'type' => 'insured',
                                            'id' => $item->id,
                                            'iconOnly' => true,
                                        ])
                                        @can('socioeconomic-benefits.insureds.deactivate')
                                            @if (! in_array(mb_strtolower($estatus), ['baja', 'baja por aplicar'], true))
                                                <button type="button" wire:click="openDeactivation({{ $item->id }})"
                                                    title="Dar de baja titular"
                                                    aria-label="Dar de baja a {{ $nombreTitular ?: 'titular' }}"
                                                    class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M5 7h14M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                                    </svg>
                                                    <span class="sr-only">Dar de baja</span>
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    No se encontraron titulares que coincidan con la búsqueda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $lista->links('livewire.socioeconomic-benefits.pagination') }}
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
                    wire:click.stop>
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
                    wire:click.stop>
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
