<div>
    @if ($isOpen && $expediente)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.insureds.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a titulares</a>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="close" @endunless
            role="dialog" aria-modal="true" aria-labelledby="insured-families-modal-title"
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[90] overflow-y-auto bg-black/60 p-2 sm:p-6' }}">
            <section
                class="relative mx-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl {{ $isPage ? '' : 'my-2 max-h-[calc(100dvh-1rem)] sm:my-6 sm:max-h-[calc(100dvh-3rem)]' }}">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="insured-families-modal-title" class="text-lg font-semibold text-[#651F34]">
                            Familiares vinculados
                        </h2>
                        <p class="mt-1 truncate text-sm text-slate-600">
                            {{ $expediente['nombreTitular'] ?: 'Titular' }}
                            <span class="mx-1 text-slate-400">·</span>
                            Folio {{ $expediente['folioAfiliacion'] ?: 'no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            {{ count($expediente['familiares']) }} registrados
                        </p>
                    </div>
                    @unless ($isPage)
                    <button type="button" wire:click="close" aria-label="Cerrar familiares vinculados"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#075e56]">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path
                                d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 0 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    @endunless
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @if (!empty($expediente['familiares']))
                        <div class="overflow-x-auto rounded-lg border border-[#E7DFD9]">
                            <table class="min-w-full divide-y divide-[#E7DFD9] text-left text-sm">
                                <thead class="bg-[#F7F3EC] text-xs uppercase tracking-wide text-gray-600">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold">Nombre completo</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Parentesco</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Folio de afiliación</th>
                                        <th scope="col" class="px-4 py-3 text-center font-semibold">Estatus</th>
                                        @can('socioeconomic-benefits.beneficiaries.show')
                                            <th scope="col" class="px-4 py-3 text-center font-semibold">Expediente</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7DFD9]">
                                    @foreach ($expediente['familiares'] as $familiar)
                                        @php
                                            $estatusFamiliar = trim($familiar['estatus'] ?? '');
                                            $clases = match (mb_strtolower($estatusFamiliar)) {
                                                'preafiliado' => ['badge' => 'border-amber-200 bg-amber-50 text-amber-800', 'dot' => 'bg-amber-500'],
                                                'activo' => ['badge' => 'border-green-200 bg-green-50 text-green-800', 'dot' => 'bg-green-500'],
                                                'bloqueado' => ['badge' => 'border-gray-200 bg-gray-100 text-gray-700', 'dot' => 'bg-gray-500'],
                                                'baja' => ['badge' => 'border-red-200 bg-red-50 text-red-800', 'dot' => 'bg-red-500'],
                                                'baja por aplicar' => ['badge' => 'border-orange-200 bg-orange-50 text-orange-800', 'dot' => 'bg-orange-500'],
                                                default => ['badge' => 'border-slate-200 bg-slate-50 text-slate-700', 'dot' => 'bg-slate-400'],
                                            };
                                        @endphp
                                        <tr wire:key="socioeconomic-insured-family-{{ $familiar['id'] }}"
                                            class="hover:bg-slate-50">
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">
                                                {{ $familiar['nombre'] ?: 'Nombre no disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $familiar['parentesco'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                                {{ $familiar['folio'] ?: 'No disponible' }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $clases['badge'] }}">
                                                    <span class="h-2 w-2 rounded-full ring-2 ring-white {{ $clases['dot'] }}"
                                                        aria-hidden="true"></span>
                                                    {{ $estatusFamiliar ?: 'Sin estatus de afiliación' }}
                                                </span>
                                            </td>
                                            @can('socioeconomic-benefits.beneficiaries.show')
                                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                                    <a href="{{ route('socioeconomic-benefits.beneficiaries.show', $familiar['id']) }}"
                                                        title="Abrir expediente electrónico del familiar"
                                                        aria-label="Abrir expediente electrónico de {{ $familiar['nombre'] ?: 'familiar' }}"
                                                        class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                            stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M13.5 6H19.5m0 0v6m0-6-9 9" />
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M19.5 13.5v4.875A1.875 1.875 0 0 1 17.625 20.25H6.375A1.875 1.875 0 0 1 4.5 18.375V7.125A1.875 1.875 0 0 1 6.375 5.25H11.25" />
                                                        </svg>
                                                        <span class="sr-only">Abrir expediente del familiar</span>
                                                    </a>
                                                </td>
                                            @endcan
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="rounded-lg bg-[#F7F3EC] px-4 py-8 text-center text-sm text-slate-600">
                            Este titular no tiene familiares registrados.
                        </p>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
