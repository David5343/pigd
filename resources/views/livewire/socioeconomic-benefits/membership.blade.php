<div class="bg-white p-4 lg:p-5">
    <section aria-label="Listado de titulares">
        <div class="mb-4 flex justify-end">
            @can('socioeconomic-benefits.insureds.create')
                <div class="flex items-center gap-2">
                    <a href="{{ route('socioeconomic-benefits.insureds.create-page') }}" target="_blank" rel="noopener"
                        title="Abrir alta de titular en una pestaña nueva"
                        aria-label="Abrir alta de titular en una pestaña nueva"
                        class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-5 py-2 text-xs font-semibold uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                        </svg>
                        Nuevo titular
                    </a>
                </div>
            @endcan
        </div>

        <div class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
            aria-labelledby="insured-search-heading">
            <div class="mb-3">
                <h2 id="insured-search-heading" class="text-sm font-semibold text-[#651F34]">Buscar titulares</h2>
                <p class="mt-0.5 text-xs text-slate-600">Filtra por folio, número de empleado, nombre, RFC o CURP.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="insured-search" class="sr-only">Buscar titulares</label>
                <input wire:model.live.debounce.400ms="search" id="insured-search" type="search"
                    class="block w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-slate-800 outline-none focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                    placeholder="Nombre, folio, empleado, RFC o CURP"
                    aria-label="Buscar titulares por folio, número de empleado, nombre, RFC o CURP">
                <div class="flex shrink-0 items-center gap-2 text-sm text-slate-700 sm:ml-auto">
                    <label for="insured-rows" class="font-medium">Mostrar</label>
                    <select wire:model.live="numberRows" id="insured-rows"
                        class="w-24 shrink-0 rounded-lg border border-[#D9CBC5] bg-white py-2.5 pl-3 pr-8 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                        <option value="10">10</option><option value="25">25</option>
                        <option value="50">50</option><option value="100">100</option>
                    </select>
                    <span>por página</span>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-600" aria-live="polite">{{ $searchHint }}</p>
            <div wire:loading.delay class="mt-3 text-sm text-slate-500" role="status">Actualizando búsqueda…</div>
        </div>

        @php
            $canManage = collect([
                'socioeconomic-benefits.insureds.edit',
                'socioeconomic-benefits.insureds.photo.capture',
                'socioeconomic-benefits.insureds.signature.capture',
                'socioeconomic-benefits.insureds.families.view',
                'socioeconomic-benefits.insureds.credentials.view',
                'socioeconomic-benefits.insureds.show',
                'socioeconomic-benefits.insureds.expedient.pdf',
                'socioeconomic-benefits.insureds.deactivate',
            ])->contains(fn (string $ability) => auth()->user()?->can($ability));
        @endphp
        <div class="overflow-x-auto rounded-lg border border-neutral-200">
            <table class="min-w-full text-left text-sm text-slate-800">
                <thead class="border-b border-neutral-200 bg-neutral-50 font-medium">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Folio</th>
                        <th scope="col" class="px-4 py-3">Nombre</th>
                        @if ($canManage)
                            <th scope="col" class="whitespace-nowrap px-3 py-3 text-center">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($lista as $item)
                        @php
                            $nombre = collect([$item->last_name_1, $item->last_name_2, $item->name])
                                ->filter(fn ($parte) => filled($parte))->implode(' ');
                            $estatus = trim($item->affiliationStatus?->name ?? '');
                            $estatusClase = match (mb_strtolower($estatus)) {
                                'preafiliado' => 'border-amber-200 bg-amber-50 text-amber-800',
                                'activo' => 'border-green-200 bg-green-50 text-green-800',
                                'bloqueado' => 'border-gray-200 bg-gray-100 text-gray-700',
                                'baja' => 'border-red-200 bg-red-50 text-red-800',
                                'baja por aplicar' => 'border-orange-200 bg-orange-50 text-orange-800',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                            $puedeBaja = ! in_array(mb_strtolower($estatus), ['baja', 'baja por aplicar'], true);
                        @endphp
                        <tr wire:key="insured-{{ $item->id }}" class="transition-colors hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->file_number ?: 'No disponible' }}</td>
                            <td class="min-w-40 max-w-xs px-4 py-3">
                                <div class="break-words font-medium">{{ $nombre ?: 'Nombre no disponible' }}</div>
                                <span class="mt-1 inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $estatusClase }}">
                                    {{ $estatus ?: 'Sin estatus' }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="whitespace-nowrap px-2 py-2">
                                    <div class="flex items-center justify-center gap-1">
                                        @can('socioeconomic-benefits.insureds.edit')
                                            <a href="{{ route('socioeconomic-benefits.insureds.edit-page', $item->id) }}" target="_blank" rel="noopener" title="Editar titular" aria-label="Editar titular {{ $nombre ?: 'sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931ZM14.5 6.85l2.65 2.65M4 21h16" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.photo.capture')
                                            <a href="{{ route('socioeconomic-benefits.insureds.photo.capture-page', $item->id) }}" target="_blank" rel="noopener" title="Tomar fotografía" aria-label="Tomar fotografía de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 1.35-1.8a1.5 1.5 0 0 1 1.2-.6h5.4a1.5 1.5 0 0 1 1.2.6l1.35 1.8h1.5A2.25 2.25 0 0 1 21 9.75v8.1a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.85v-8.1A2.25 2.25 0 0 1 5.25 7.5h1.5Z" /><circle cx="12" cy="13.5" r="3.25" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.signature.capture')
                                            <a href="{{ route('socioeconomic-benefits.insureds.signature.capture-page', $item->id) }}" target="_blank" rel="noopener" title="Capturar firma" aria-label="Capturar firma de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17.25V21h3.75L18.81 8.94l-3.75-3.75L3 17.25ZM13.5 6.75l3.75 3.75M3 21h18" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.families.view')
                                            <a href="{{ route('socioeconomic-benefits.insureds.families-page', $item->id) }}" target="_blank" rel="noopener" title="Ver familiares vinculados" aria-label="Ver familiares vinculados de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="7" r="3" /><path stroke-linecap="round" stroke-linejoin="round" d="M3 20v-1a6 6 0 0 1 12 0v1m2-11a3 3 0 1 1 0 6m1 1a4 4 0 0 1 3 4" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.credentials.view')
                                            <a href="{{ route('socioeconomic-benefits.insureds.credentials.history', $item->id) }}" target="_blank" rel="noopener" title="Ver historial de credenciales" aria-label="Ver historial de credenciales de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="4.5" width="18" height="15" rx="2" /><circle cx="8.25" cy="10" r="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 16a2.75 2.75 0 0 1 5.5 0m3-5.5h4m-4 3h4" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.show')
                                            <a href="{{ route('socioeconomic-benefits.insureds.expedient-page', $item->id) }}" target="_blank" rel="noopener" title="Abrir expediente electrónico" aria-label="Abrir expediente electrónico de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.25 8V6.75A1.75 1.75 0 0 1 5 5h5l2 2h7a1.75 1.75 0 0 1 1.75 1.75v10.5A1.75 1.75 0 0 1 19 21H5a1.75 1.75 0 0 1-1.75-1.75V8Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M7 13h10m-10 3h6" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.expedient.pdf')
                                            <a href="{{ route('socioeconomic-benefits.expedients.pdf', ['insured', $item->id]) }}" target="_blank" rel="noopener" title="Imprimir expediente" aria-label="Imprimir expediente de {{ $nombre ?: 'titular sin nombre' }}" class="insured-action">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5" /></svg>
                                            </a>
                                        @endcan
                                        @can('socioeconomic-benefits.insureds.deactivate')
                                            @if ($puedeBaja)
                                                <a href="{{ route('socioeconomic-benefits.insureds.deactivate-page', $item->id) }}" target="_blank" rel="noopener" title="Dar de baja al titular" aria-label="Dar de baja al titular {{ $nombre ?: 'sin nombre' }}" class="insured-action text-red-700 hover:bg-red-50">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v10m-7.5-6a9 9 0 1 0 15 0" /></svg>
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 3 : 2 }}" class="px-6 py-8 text-center text-gray-500">No se encontraron titulares que coincidan con la búsqueda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $lista->links('livewire.socioeconomic-benefits.responsive-pagination') }}</div>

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
                role="dialog" aria-modal="true" aria-labelledby="insured-created-title">
                <section class="my-auto max-h-[calc(100dvh-1rem)] w-full max-w-3xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
                    <div class="h-2 bg-[#651F34]"></div>
                    <div class="p-4 text-center sm:p-8">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                            <span class="text-3xl" aria-hidden="true">✓</span>
                        </div>
                        <h2 id="insured-created-title" class="mt-5 text-2xl font-bold text-[#651F34]">{{ $successTitle }}</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $successMessage }}</p>
                        @if ($successRows !== [])
                            <div class="mt-5 max-h-[50vh] overflow-auto rounded-lg border border-[#E7DFD9]">
                                <table class="min-w-full text-left text-sm text-slate-700">
                                    <thead class="sticky top-0 bg-[#F7F3EC] text-xs uppercase tracking-wide text-[#651F34]">
                                        <tr><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Folio</th><th class="px-4 py-3">Nombre completo</th><th class="px-4 py-3">Estatus</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200">
                                        @foreach ($successRows as $record)
                                            <tr><td class="px-4 py-3">{{ $record['type'] }}</td><td class="px-4 py-3">{{ $record['file_number'] ?: '—' }}</td><td class="px-4 py-3">{{ $record['full_name'] ?: 'Nombre no disponible' }}</td><td class="px-4 py-3">{{ $record['status'] }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <button type="button" wire:click="dismissSuccessModal"
                            class="mt-7 inline-flex min-h-11 items-center justify-center rounded-lg bg-[#651F34] px-5 py-3 text-sm font-semibold text-white hover:bg-[#4F1728]">
                            Continuar
                        </button>
                    </div>
                </section>
            </div>
        @endif

        @if ($showingCreateModal && auth()->user()?->can('socioeconomic-benefits.insureds.create'))
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 sm:items-center sm:p-5"
                wire:click.self="closeCreateModal" x-on:keydown.escape.window="$wire.closeCreateModal()"
                role="dialog" aria-modal="true" aria-labelledby="create-insured-modal-title">
                <div class="my-auto flex max-h-[calc(100dvh-1rem)] w-full max-w-7xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl"
                    x-on:click.stop="$event.stopPropagation()">
                    <div class="flex shrink-0 items-center justify-between border-b border-[#E7DFD9] bg-white px-5 py-4 sm:px-7">
                        <h2 id="create-insured-modal-title" class="text-lg font-semibold text-[#651F34]">Nuevo titular</h2>
                        <button type="button" wire:click="closeCreateModal" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600" aria-label="Cerrar formulario">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" /></svg>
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

        @once
            <style>
                .insured-action { display: inline-flex; height: 2.5rem; width: 2.5rem; align-items: center; justify-content: center; border-radius: .5rem; color: #651F34; transition: background-color .15s ease; }
                .insured-action:hover { background-color: #F7F3EC; }
                .insured-action:focus { outline: 2px solid #651F34; outline-offset: 2px; }
                .insured-action svg { height: 1.25rem; width: 1.25rem; }
            </style>
        @endonce
    </section>
</div>

@script
    <script>
        if ('BroadcastChannel' in window) {
            const channel = new BroadcastChannel('pigd-insureds-list');
            channel.onmessage = (event) => {
                const data = event.data || {};
                if (typeof data.type === 'string' && typeof data.message === 'string') {
                    $wire.dispatch(data.type, { message: data.message });
                }
            };
        }
    </script>
@endscript
