@php
    $estatus = $estatusAfiliacion ?: 'Sin estatus de afiliación';
    $claseEstatus = match (mb_strtolower($estatus)) {
        'activo' => 'bg-green-100 text-green-800 ring-green-600/20',
        'preafiliado' => 'bg-yellow-100 text-yellow-800 ring-yellow-600/20',
        'bloqueado' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
        'baja' => 'bg-red-100 text-red-800 ring-red-600/20',
        'baja por aplicar' => 'bg-orange-100 text-orange-800 ring-orange-600/20',
        default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    };
@endphp

<div class="space-y-6">
    <section class="relative overflow-hidden rounded-xl border border-[#E7DFD9] bg-white shadow-sm">
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6">
            @include('socioeconomic_benefits.partials.beneficiary-expedient-photo-preview', [
                'fotoDisponible' => $fotoDisponible,
                'fotoDialogId' => 'beneficiary-expedient-photo-title',
                'fotoUrl' => $fotoUrl,
                'nombreFotografiado' => $nombreFamiliar,
            ])
            <div class="min-w-0 flex-1 text-center sm:text-left">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#8A6670]">Expediente electrónico</p>
                <h1 class="mt-1 text-2xl font-bold text-[#651F34] sm:text-3xl">
                    {{ $nombreFamiliar ?: 'Nombre no disponible' }}
                </h1>
                <div class="mt-3 flex flex-col gap-2 text-sm text-gray-700 sm:flex-row sm:flex-wrap sm:gap-x-6">
                    <p><span class="font-semibold text-gray-900">Folio:</span> {{ $folioAfiliacion ?: 'No disponible' }}</p>
                    <p><span class="font-semibold text-gray-900">Tipo:</span> {{ $tipoDerechohabiente }}</p>
                </div>
            </div>
            <div class="shrink-0 self-center sm:self-start">
                <span class="inline-flex items-center rounded-full px-3 py-1.5 text-sm font-semibold ring-1 ring-inset {{ $claseEstatus }}">
                    {{ $estatus }}
                </span>
            </div>
        </div>
        <div class="absolute bottom-[2mm] right-5 z-10 sm:right-6">
            @include('socioeconomic_benefits.partials.expedient-pdf-button', [
                'type' => 'beneficiary',
                'id' => $id,
                'iconOnly' => true,
                'filledIcon' => true,
            ])
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ([
            'Afiliación y vínculo' => $datosAfiliacion,
            'Datos personales' => $datosPersonales,
            'Domicilio' => $datosDomicilio,
        ] as $titulo => $datos)
            <section class="rounded-xl border border-[#E7DFD9] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="border-b border-[#E7DFD9] pb-3 text-lg font-semibold text-[#651F34]">{{ $titulo }}</h2>
                <dl class="mt-4 space-y-4">
                    @foreach ($datos as $etiqueta => $valor)
                        <div class="grid grid-cols-1 gap-1 sm:grid-cols-[minmax(9rem,0.8fr)_1.2fr] sm:gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ $etiqueta }}</dt>
                            <dd class="break-words text-sm text-gray-900">{{ filled($valor) ? $valor : 'No disponible' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach

        <section class="rounded-xl border border-[#E7DFD9] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[#E7DFD9] pb-3">
                <h2 class="text-lg font-semibold text-[#651F34]">Titular asociado</h2>
                @if ($idTitular && auth()->user()?->can('socioeconomic-benefits.insureds.show'))
                    <a href="{{ route($titularExpedienteRouteName ?? 'socioeconomic-benefits.insureds.show', $idTitular) }}"
                        class="text-sm font-semibold text-[#651F34] hover:underline">
                        Ver expediente
                    </a>
                @endif
            </div>
            @if ($datosTitular)
                <dl class="mt-4 space-y-4">
                    @foreach ($datosTitular as $etiqueta => $valor)
                        <div class="grid grid-cols-1 gap-1 sm:grid-cols-[minmax(9rem,0.8fr)_1.2fr] sm:gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ $etiqueta }}</dt>
                            <dd class="break-words text-sm text-gray-900">{{ filled($valor) ? $valor : 'No disponible' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="mt-4 rounded-lg bg-[#F7F3EC] px-4 py-5 text-center text-sm text-gray-600">
                    Este familiar no tiene un titular asociado disponible.
                </p>
            @endif
        </section>
    </div>

    @can('socioeconomic-benefits.beneficiaries.credentials.view')
    <section class="rounded-xl border border-[#E7DFD9] bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-[#E7DFD9] pb-3">
            <h2 class="text-lg font-semibold text-[#651F34]">Historial de credenciales</h2>
            <span class="text-sm text-gray-500">{{ count($credenciales) }} registros</span>
        </div>
        @if (!empty($credenciales))
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E7DFD9] text-left text-sm">
                    <thead class="bg-[#F7F3EC] text-xs uppercase tracking-wide text-gray-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Número</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Emisión</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Vigente hasta</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Tipo de vigencia</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Estatus</th>
                            @can('socioeconomic-benefits.beneficiaries.credentials.pdf')
                                <th scope="col" class="px-4 py-3 text-center font-semibold">PDF</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7DFD9]">
                        @foreach ($credenciales as $credencial)
                            <tr wire:key="socioeconomic-beneficiary-expedient-credential-{{ $credencial['numero'] }}">
                                <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $credencial['numero'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $credencial['emitida'] ?: 'No disponible' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $credencial['vigente_hasta'] ?: 'No disponible' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $credencial['tipo_vigencia'] ?: 'No disponible' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $credencial['estatus'] ?: 'Sin estatus' }}</td>
                                @can('socioeconomic-benefits.beneficiaries.credentials.pdf')
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <button type="button"
                                            x-on:click="
                                                const pdfWindow = window.open('about:blank', '_blank');
                                                if (!pdfWindow) {
                                                    $wire.notifyCredentialPdfPopupBlocked();
                                                    return;
                                                }
                                                pdfWindow.opener = null;
                                                $wire.prepareCredentialPdf({{ $id }}, {{ $credencial['numero'] }})
                                                    .then((url) => url ? pdfWindow.location.assign(url) : pdfWindow.close())
                                                    .catch(() => pdfWindow.close());
                                            "
                                            title="Ver o imprimir credencial familiar"
                                            aria-label="Ver o imprimir la credencial familiar {{ $credencial['numero'] }}"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5m-10.5-6h.008v.008H8.25v-.008Z" />
                                            </svg>
                                            <span class="sr-only">Ver PDF</span>
                                        </button>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-4 rounded-lg bg-[#F7F3EC] px-4 py-5 text-center text-sm text-gray-600">
                Este familiar no tiene credenciales registradas.
            </p>
        @endif
    </section>
    @endcan
</div>
