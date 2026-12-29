<div>
    @if ($isOpen && $expediente)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.insureds.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a titulares</a>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="handleEscape" @endunless
            role="dialog" aria-modal="true" aria-labelledby="socioeconomic-insured-credentials-title"
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[90] overflow-y-auto bg-black/60 p-2 sm:p-6' }}">
            <section
                class="relative mx-auto flex w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl {{ $isPage ? '' : 'my-2 max-h-[calc(100dvh-1rem)] sm:my-6 sm:max-h-[calc(100dvh-3rem)]' }}">
                <header
                    class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="socioeconomic-insured-credentials-title" class="text-lg font-semibold text-[#651F34]">
                            Historial de credenciales del titular
                        </h2>
                        <p class="mt-1 truncate text-sm text-slate-600">
                            {{ $expediente['nombreTitular'] ?: 'Titular' }}
                            <span class="mx-1 text-slate-400">·</span>
                            Folio {{ $expediente['folioAfiliacion'] ?: 'no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            {{ count($expediente['credenciales']) }} registros
                        </p>
                    </div>
                    @unless ($isPage)
                    <button type="button" wire:click="close" aria-label="Cerrar historial de credenciales"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path
                                d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 0 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    @endunless
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @if ($successMessage)
                        <p class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
                            role="status">
                            {{ $successMessage }}
                        </p>
                    @endif

                    @if ($canCreateCredential)
                        <div class="mb-4 flex justify-end">
                            @if ($isPage)
                                <a href="{{ route('socioeconomic-benefits.insureds.credentials.create-page', $insuredId) }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                            @else
                            @if ($isPage)
                                <a href="{{ route('socioeconomic-benefits.insureds.credentials.create-page', $insuredId) }}"
                                    target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                            @else
                            <button type="button" wire:click="openCreateCredential"
                                class="inline-flex items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2.5 text-xs font-medium uppercase text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                            @endif
                            @endif
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                </svg>
                                Nueva credencial
                            @if ($isPage)</a>@else</button>@endif
                        </div>
                    @endif

                    @if (!empty($expediente['credenciales']))
                        <div class="overflow-x-auto rounded-lg border border-[#E7DFD9]">
                            <table class="min-w-full divide-y divide-[#E7DFD9] text-left text-sm">
                                <thead class="bg-[#F7F3EC] text-xs uppercase tracking-wide text-gray-600">
                                    <tr>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Número</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Fecha de emisión</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Vigente hasta</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Tipo de vigencia</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Estatus</th>
                                        @canany(['socioeconomic-benefits.insureds.credentials.expire', 'socioeconomic-benefits.insureds.credentials.pdf'])
                                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-center font-semibold">Acciones</th>
                                        @endcanany
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7DFD9]">
                                    @foreach ($expediente['credenciales'] as $credencial)
                                        @php
                                            $claseEstatus = match (strtoupper($credencial['estatus'] ?? '')) {
                                                'VIGENTE' => 'bg-green-100 text-green-800',
                                                'VENCIDA' => 'bg-gray-100 text-gray-700',
                                                default => 'bg-yellow-100 text-yellow-800',
                                            };
                                        @endphp
                                        <tr wire:key="socioeconomic-insured-credential-{{ $credencial['numero'] }}">
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">
                                                {{ $credencial['numero'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $credencial['emitida'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $credencial['vigente_hasta'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $credencial['tipo_vigencia'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $claseEstatus }}">
                                                    {{ $credencial['estatus'] ?: 'Sin estatus' }}
                                                </span>
                                            </td>
                                            @canany(['socioeconomic-benefits.insureds.credentials.expire', 'socioeconomic-benefits.insureds.credentials.pdf'])
                                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                                    <div class="inline-flex items-center justify-center gap-2">
                                                        @can('socioeconomic-benefits.insureds.credentials.expire')
                                                            @if (mb_strtoupper(trim((string) ($credencial['estatus'] ?? ''))) === 'VIGENTE')
                                                                <button type="button"
                                                                    wire:click="requestCredentialExpiry({{ $credencial['numero'] }})"
                                                                    title="Vencer credencial"
                                                                    aria-label="Vencer credencial {{ $credencial['numero'] }}"
                                                                    class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                                        stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                                    </svg>
                                                                    <span class="sr-only">Vencer credencial</span>
                            @if ($isPage)</a>@else</button>@endif
                                                            @endif
                                                        @endcan
                                                        @can('socioeconomic-benefits.insureds.credentials.pdf')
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
                                                                title="Ver o imprimir credencial"
                                                                aria-label="Ver o imprimir la credencial {{ $credencial['numero'] }}"
                                                                class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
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
                            Este titular no tiene credenciales registradas.
                        </p>
                    @endif
                </div>
            </section>
        </div>
    @endif

    @if ($credentialIdPendingExpiry)
        <div wire:click.self="cancelCredentialExpiry" wire:keydown.escape.window="handleEscape"
            role="alertdialog" aria-modal="true" aria-labelledby="expire-insured-credential-title"
            aria-describedby="expire-insured-credential-description"
            class="fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-black/60 p-2 sm:items-center sm:p-4">
            <section class="my-auto max-h-[calc(100dvh-1rem)] w-full max-w-md overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
                <header class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-5 py-4">
                    <h2 id="expire-insured-credential-title" class="text-lg font-semibold text-[#651F34]">
                        Confirmar vencimiento
                    </h2>
                </header>
                <div class="px-5 py-5">
                    <p id="expire-insured-credential-description" class="text-sm leading-6 text-slate-700">
                        ¿Deseas vencer la credencial
                        <strong>{{ $credentialIdPendingExpiry }}</strong>?
                        Su fecha de vencimiento se establecerá al día de hoy. Esta acción no se puede deshacer.
                    </p>
                    <footer class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <button type="button" wire:click="cancelCredentialExpiry"
                            class="w-full rounded-lg border border-[#E7DFD9] bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto sm:py-2.5">
                            Cancelar
                        </button>
                        <button type="button" wire:click="confirmCredentialExpiry" wire:loading.attr="disabled"
                            class="w-full rounded-lg bg-[#651F34] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#501729] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto sm:py-2.5">
                            <span wire:loading.remove wire:target="confirmCredentialExpiry">Sí, vencer credencial</span>
                            <span wire:loading wire:target="confirmCredentialExpiry">Procesando…</span>
                        </button>
                    </footer>
                </div>
            </section>
        </div>
    @endif

    @unless ($isPage)
    @unless ($isPage)
        <livewire:socioeconomic-benefits.insured-credential-create-form />
    @endunless
    @endunless
    @include('socioeconomic_benefits.partials.insured-credential-pdf-error-modal')
</div>
