<div>
    @if ($isOpen && $expediente)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                    <span aria-hidden="true">←</span>
                    Regresar a familiares de pensionados
                </a>
            </div>
        @endif
        <div
            @if (! $isPage)
                wire:click.self="close" wire:keydown.escape.window="handleEscape"
                role="dialog" aria-modal="true"
            @endif
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 pb-6 sm:px-6 lg:px-8' : 'fixed inset-0 z-[90] overflow-y-auto bg-black/60 p-2 sm:p-6' }}">
            <section
                class="{{ $isPage ? 'relative flex w-full flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-sm' : 'relative mx-auto my-2 flex max-h-[calc(100dvh-1rem)] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl sm:my-6 sm:max-h-[calc(100dvh-3rem)]' }}">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="pensioner-beneficiary-credentials-title" class="text-lg font-semibold text-[#651F34]">
                            Historial de credenciales del familiar de pensionado
                        </h2>
                        <p class="mt-1 truncate text-sm text-slate-600">
                            {{ $expediente['nombreFamiliar'] ?: 'Familiar de pensionado' }}
                            <span class="mx-1 text-slate-400">·</span>
                            Folio {{ $expediente['folioAfiliacion'] ?: 'no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            {{ count($expediente['credenciales']) }} registros
                        </p>
                    </div>
                    @unless ($isPage)
                        <button type="button" wire:click="close" aria-label="Cerrar historial de credenciales"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                            </svg>
                        </button>
                    @endunless
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @if ($successMessage)
                        <p class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                            {{ $successMessage }}
                        </p>
                    @endif
                    @if ($canCreateCredential)
                        <div class="mb-4 flex justify-end">
                            @if ($isPage)
                                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.credentials.create-page', $beneficiaryId) }}"
                                    target="_blank" rel="noopener"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                    </svg>
                                    Nueva credencial
                                </a>
                            @else
                                <button type="button" wire:click="openCreateCredential"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                    </svg>
                                    Nueva credencial
                                </button>
                            @endif
                        </div>
                    @endif
                    @if (!empty($expediente['credenciales']))
                        <div class="overflow-x-auto rounded-lg border border-[#E7DFD9]">
                            <table class="min-w-full divide-y divide-[#E7DFD9] text-left text-sm">
                                <thead class="bg-[#F7F3EC] text-xs uppercase tracking-wide text-gray-600">
                                    <tr>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Número de credencial</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Fecha de emisión</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Vigente hasta</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Estatus</th>
                                        @canany(['socioeconomic-benefits.pensioner-beneficiaries.credentials.expire', 'socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf'])
                                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-center font-semibold">Acciones</th>
                                        @endcanany
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7DFD9]">
                                    @foreach ($expediente['credenciales'] as $credencial)
                                        @php
                                            $claseEstatus = match (strtoupper($credencial['estatus'] ?? '')) {
                                                'VIGENTE', 'ACTIVA' => 'bg-green-100 text-green-800',
                                                'VENCIDA', 'INACTIVA' => 'bg-gray-100 text-gray-700',
                                                'ELIMINADA' => 'bg-red-100 text-red-800',
                                                default => 'bg-yellow-100 text-yellow-800',
                                            };
                                        @endphp
                                        <tr wire:key="pensioner-beneficiary-credential-{{ $credencial['numero'] }}"
                                            class="hover:bg-slate-50">
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">
                                                {{ $credencial['numero'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $credencial['emitida'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $credencial['vigente_hasta'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $claseEstatus }}">
                                                    {{ $credencial['estatus'] ?: 'Sin estatus' }}
                                                </span>
                                            </td>
                                            @canany(['socioeconomic-benefits.pensioner-beneficiaries.credentials.expire', 'socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf'])
                                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                                    <div class="inline-flex items-center justify-center gap-2">
                                                        @can('socioeconomic-benefits.pensioner-beneficiaries.credentials.expire')
                                                            @if (mb_strtoupper(trim((string) ($credencial['estatus'] ?? ''))) === 'VIGENTE')
                                                                <button type="button"
                                                                    wire:click="requestCredentialExpiry({{ $credencial['numero'] }})"
                                                                    title="Vencer credencial"
                                                                    aria-label="Vencer credencial {{ $credencial['numero'] }}"
                                                                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[#E7DFD9] bg-white text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                                        stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                                    </svg>
                                                                    <span class="sr-only">Vencer credencial</span>
                                                                </button>
                                                            @endif
                                                        @endcan
                                                        @can('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf')
                                                            <button type="button"
                                                                x-on:click="
                                                                    const pdfWindow = window.open('about:blank', '_blank');
                                                                    if (!pdfWindow) {
                                                                        $wire.notifyCredentialPdfPopupBlocked();
                                                                        return;
                                                                    }
                                                                    pdfWindow.opener = null;
                                                                    $wire.prepareCredentialPdf({{ $expediente['id'] }}, {{ $credencial['numero'] }})
                                                                        .then((url) => url ? pdfWindow.location.assign(url) : pdfWindow.close())
                                                                        .catch(() => pdfWindow.close());
                                                                "
                                                                title="Ver o imprimir credencial familiar de pensionado"
                                                                aria-label="Ver o imprimir la credencial {{ $credencial['numero'] }}"
                                                                class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[#E7DFD9] bg-white text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                                    stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5m-10.5-6h.008v.008H8.25v-.008Z" />
                                                                </svg>
                                                                <span class="sr-only">Ver PDF</span>
                                                            </button>
                                                        @endcan
                                                    </div>
                                                </td>
                                            @endcanany
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="rounded-lg bg-[#F7F3EC] px-4 py-8 text-center text-sm text-slate-600">
                            Este familiar de pensionado no tiene credenciales registradas.
                        </p>
                    @endif
                </div>
            </section>
        </div>
    @endif
    @if ($credentialIdPendingExpiry)
        <div wire:click.self="cancelCredentialExpiry" wire:keydown.escape.window="handleEscape"
            role="alertdialog" aria-modal="true" aria-labelledby="expire-pensioner-beneficiary-credential-title"
            aria-describedby="expire-pensioner-beneficiary-credential-description"
            class="fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-black/60 p-2 sm:items-center sm:p-4">
            <section class="my-auto max-h-[calc(100dvh-1rem)] w-full max-w-md overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
                <header class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-5 py-4">
                    <h2 id="expire-pensioner-beneficiary-credential-title" class="text-lg font-semibold text-[#651F34]">
                        Confirmar vencimiento
                    </h2>
                </header>
                <div class="px-5 py-5">
                    <p id="expire-pensioner-beneficiary-credential-description" class="text-sm leading-6 text-slate-700">
                        ¿Deseas vencer la credencial
                        <strong>{{ $credentialIdPendingExpiry }}</strong>?
                        Su fecha de vencimiento se establecerá al día de hoy. Esta acción no se puede deshacer.
                    </p>
                    <footer class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <button type="button" wire:click="cancelCredentialExpiry"
                            class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                            Cancelar
                        </button>
                        <button type="button" wire:click="confirmCredentialExpiry" wire:loading.attr="disabled"
                            class="min-h-11 w-full rounded-lg bg-[#651F34] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#501729] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                            <span wire:loading.remove wire:target="confirmCredentialExpiry">Sí, vencer credencial</span>
                            <span wire:loading wire:target="confirmCredentialExpiry">Procesando…</span>
                        </button>
                    </footer>
                </div>
            </section>
        </div>
    @endif

    <livewire:socioeconomic-benefits.pensioner-beneficiary-credential-create-form />
    @include('socioeconomic_benefits.partials.pensioner-beneficiary-credential-pdf-error-modal')
</div>

@if ($isPage && $beneficiaryId)
    @script
        <script>
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioner-beneficiary-credentials');

                channel.onmessage = (event) => {
                    const data = event.data || {};
                    if (data.type !== 'credential-created' || Number(data.beneficiaryId) !== Number(@js($beneficiaryId))) {
                        return;
                    }

                    $wire.dispatch('pensioner-beneficiary-credential-created', {
                        beneficiaryId: data.beneficiaryId,
                        message: data.message,
                    });
                };
            }
        </script>
    @endscript
@endif
