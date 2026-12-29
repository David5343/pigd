<div class="bg-white p-4 lg:p-5">
    <section aria-label="Listado de familiares de pensionados">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Acciones directas para cada familiar.</p>
            @can('socioeconomic-benefits.pensioner-beneficiaries.create')
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="openCreateModal"
                        class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-5 py-2 text-xs font-semibold uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                        </svg>
                        Nuevo familiar
                    </button>
                    <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.create-page') }}"
                        target="_blank" rel="noopener"
                        title="Abrir alta de familiar de pensionado en una pestaña nueva"
                        aria-label="Abrir alta de familiar de pensionado en una pestaña nueva"
                        class="pensioner-beneficiary-action border border-[#E7DFD9] bg-white">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6m-.5-5.5L11 13m7 1v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4" />
                        </svg>
                    </a>
                </div>
            @endcan
        </div>

        <div class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
            aria-labelledby="pensioner-beneficiary-search-heading">
            <div class="mb-3">
                <h2 id="pensioner-beneficiary-search-heading" class="text-sm font-semibold text-[#651F34]">
                    Buscar familiares de pensionados
                </h2>
                <p class="mt-0.5 text-xs text-slate-600">
                    Filtra por folio, nombre, RFC, CURP, parentesco o datos del pensionado.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="pensioner-beneficiary-search" class="sr-only">Buscar familiares de pensionados</label>
                <input wire:model.live="search" id="pensioner-beneficiary-search" type="search"
                    class="block w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none transition placeholder:text-neutral-500 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                    placeholder="Escribe un criterio de búsqueda"
                    aria-label="Buscar por folio, nombre, RFC, CURP, parentesco o datos del pensionado">
                <div class="flex shrink-0 items-center gap-2 text-sm text-slate-700 sm:ml-auto">
                    <label for="pensioner-beneficiary-rows" class="font-medium">Mostrar</label>
                    <select wire:model.live="numberRows" id="pensioner-beneficiary-rows"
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

        @if ($successMessage)
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                <span><strong>{{ $successTitle }}.</strong> {{ $successMessage }}</span>
                <button type="button" wire:click="dismissSuccessModal"
                    class="font-semibold underline decoration-green-700 underline-offset-2">
                    Cerrar aviso
                </button>
            </div>
        @endif
        @once
            <style>
                .pensioner-beneficiary-action { display:inline-flex; height:2.5rem; width:2.5rem; align-items:center; justify-content:center; border-radius:.5rem; color:#651F34; transition:background-color .15s ease; }
                .pensioner-beneficiary-action:hover { background-color:#F7F3EC; }
                .pensioner-beneficiary-action:focus { outline:2px solid #651F34; outline-offset:2px; }
                .pensioner-beneficiary-action svg { height:1.25rem; width:1.25rem; }
            </style>
        @endonce

        <div class="overflow-x-auto rounded-lg border border-neutral-200">
            <table class="min-w-full text-left text-sm text-slate-800">
                <thead class="border-b border-neutral-200 bg-neutral-50 font-medium">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Folio</th>
                        <th scope="col" class="px-4 py-3">Nombre del familiar</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($lista as $item)
                        @php
                            $nombreBeneficiario = collect([$item->last_name_1, $item->last_name_2, $item->name])
                                ->filter(fn ($parte) => filled($parte))
                                ->implode(' ');
                            $estatus = trim($item->affiliate_status ?? '');
                            $estatusClase = match (mb_strtolower($estatus)) {
                                'activo' => 'border-green-200 bg-green-50 text-green-800',
                                'baja' => 'border-red-200 bg-red-50 text-red-800',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                        @endphp
                        <tr wire:key="pensioner-beneficiary-{{ $item->id }}"
                            class="transition-colors hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->file_number ?: 'No disponible' }}</td>
                            <td class="min-w-40 max-w-xs px-4 py-3">
                                <div class="break-words font-medium">{{ $nombreBeneficiario ?: 'Nombre no disponible' }}</div>
                                <span class="mt-1 inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $estatusClase }}">
                                    {{ $estatus ?: 'Sin estatus' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">
                                <div class="flex items-center justify-center gap-1.5">
                                    @can('socioeconomic-benefits.pensioner-beneficiaries.edit')
                                        <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.edit-page', $item->id) }}"
                                            target="_blank" rel="noopener" title="Editar familiar"
                                            aria-label="Editar familiar {{ $nombreBeneficiario ?: 'sin nombre' }}"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931ZM14.5 6.85l2.65 2.65M4 21h16" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('socioeconomic-benefits.pensioner-beneficiaries.photo.capture')
                                        <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.photo.capture-page', $item->id) }}"
                                            target="_blank" rel="noopener" title="Tomar fotografía"
                                            aria-label="Tomar fotografía de {{ $nombreBeneficiario ?: 'familiar sin nombre' }}"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 1.35-1.8a1.5 1.5 0 0 1 1.2-.6h5.4a1.5 1.5 0 0 1 1.2.6l1.35 1.8h1.5A2.25 2.25 0 0 1 21 9.75v8.1a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.85v-8.1A2.25 2.25 0 0 1 5.25 7.5h1.5Z" />
                                                <circle cx="12" cy="13.5" r="3.25" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view')
                                        <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.credentials.history', $item->id) }}"
                                            target="_blank" rel="noopener" title="Ver historial de credenciales"
                                            aria-label="Ver historial de credenciales de {{ $nombreBeneficiario ?: 'familiar sin nombre' }}"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <rect x="3" y="4.5" width="18" height="15" rx="2" />
                                                <circle cx="8.25" cy="10" r="2" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 16a2.75 2.75 0 0 1 5.5 0m3-5.5h4m-4 3h4" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('socioeconomic-benefits.pensioner-beneficiaries.show')
                                        <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.expedient', $item->id) }}"
                                            target="_blank" rel="noopener" title="Abrir expediente electrónico"
                                            aria-label="Abrir expediente electrónico de {{ $nombreBeneficiario ?: 'familiar sin nombre' }}"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.25 8V6.75A1.75 1.75 0 0 1 5 5h5l2 2h7a1.75 1.75 0 0 1 1.75 1.75v10.5A1.75 1.75 0 0 1 19 21H5a1.75 1.75 0 0 1-1.75-1.75V8Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 13h10m-10 3h6" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf')
                                        <a href="{{ route('socioeconomic-benefits.expedients.pdf', ['pensioner-beneficiary', $item->id]) }}"
                                            target="_blank" rel="noopener" title="Imprimir expediente"
                                            aria-label="Imprimir expediente de {{ $nombreBeneficiario ?: 'familiar sin nombre' }}"
                                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5" />
                                            </svg>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                No se encontraron familiares de pensionados que coincidan con la búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $lista->links('livewire.socioeconomic-benefits.responsive-pagination') }}
        </div>

        @can('socioeconomic-benefits.pensioner-beneficiaries.create')
            <livewire:socioeconomic-benefits.pensioner-beneficiary-create-form />
        @endcan
        @can('socioeconomic-benefits.pensioner-beneficiaries.edit')
            <livewire:socioeconomic-benefits.pensioner-beneficiary-edit-form />
        @endcan
        @can('socioeconomic-benefits.pensioner-beneficiaries.photo.capture')
            <livewire:socioeconomic-benefits.pensioner-beneficiary-photo-capture />
        @endcan
        @can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view')
            <livewire:socioeconomic-benefits.pensioner-beneficiary-credentials-modal />
        @endcan
        @can('socioeconomic-benefits.pensioner-beneficiaries.show')
            <livewire:socioeconomic-benefits.pensioner-beneficiary-expedient-modal />
        @endcan

        @if ($successMessage)
            <div class="fixed inset-x-4 bottom-4 z-[120] mx-auto max-w-xl rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 shadow-lg"
                role="status">
                <strong>{{ $successTitle }}.</strong> {{ $successMessage }}
                <button type="button" wire:click="dismissSuccessModal" class="ml-2 font-semibold underline">
                    Cerrar
                </button>
            </div>
        @endif
    </section>
</div>

@script
    <script>
        if ('BroadcastChannel' in window) {
            const channel = new BroadcastChannel('pigd-pensioner-beneficiary-list');

            channel.onmessage = (event) => {
                const data = event.data || {};
                if (!['beneficiary-updated', 'pensioner-beneficiary-created-cross-tab'].includes(data.type)
                    || typeof data.message !== 'string') {
                    return;
                }

                $wire.dispatch(data.type === 'pensioner-beneficiary-created-cross-tab'
                    ? 'pensioner-beneficiary-created-cross-tab'
                    : 'pensioner-beneficiary-updated', {
                    message: data.message,
                });
            };
        }
    </script>
@endscript
