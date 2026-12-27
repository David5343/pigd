<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Prestaciones Socioeconómicas / Consulta / Reporte Servicio Médico
        </h2>
    </x-slot>

    <div
        class="py-8"
        x-data="{
            reportModalOpen: {{ session()->has('status') || $errors->has('report') ? 'true' : 'false' }},
            reportModalState: '{{ $errors->has('report') ? 'error' : (session()->has('status') ? 'success' : 'idle') }}',
            reportSuccessMessage: @js(session('status', '')),
            reportErrorMessage: @js($errors->first('report')),
            reportElapsedSeconds: 0,
            reportElapsedTimer: null,
            startReportTimer() {
                this.reportModalState = 'loading';
                this.reportModalOpen = true;
                this.reportElapsedSeconds = 0;
                if (this.reportElapsedTimer !== null) {
                    window.clearInterval(this.reportElapsedTimer);
                }
                this.reportElapsedTimer = window.setInterval(() => this.reportElapsedSeconds++, 1000);
            },
            formatElapsedTime() {
                const minutes = Math.floor(this.reportElapsedSeconds / 60);
                const seconds = this.reportElapsedSeconds % 60;
                return String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            }
        }"
    >
        <div class="w-full">
            <div class="overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="p-6">
                    <h3 class="mb-4 text-lg font-bold text-gray-800">Reportes generados</h3>

                    @if (session('status'))
                        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    @error('report')
                        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <div>
                            <p class="font-semibold text-gray-800">Reporte de hoy</p>
                            <p class="text-sm text-gray-600">{{ $todayFilename }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($todayReport)
                                <a
                                    href="{{ route('socioeconomic-benefits.medical-provider-reports.download', ['filename' => $todayFilename]) }}"
                                    class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                >
                                    Descargar
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('socioeconomic-benefits.medical-provider-reports.generate') }}"
                                    x-on:submit="startReportTimer()"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-lg border border-blue-700 px-3 py-2 text-sm font-semibold text-blue-800 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                    >
                                        Regenerar
                                    </button>
                                </form>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('socioeconomic-benefits.medical-provider-reports.generate') }}"
                                    x-on:submit="startReportTimer()"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                    >
                                        Generar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <form
                        method="GET"
                        action="{{ route('socioeconomic-benefits.medical-provider-reports.index') }}"
                        class="mb-5 rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-4 sm:p-5"
                        aria-labelledby="medical-report-search-heading"
                    >
                        <div class="mb-3 flex items-center gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-[#651F34] shadow-sm">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.46 9.78l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div>
                                <h2 id="medical-report-search-heading" class="text-sm font-semibold text-[#651F34]">
                                    Buscar reportes
                                </h2>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    Filtra por la fecha de generación o el nombre del archivo.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <label for="search" class="sr-only">Buscar por fecha o nombre del archivo</label>
                            <input
                                id="search"
                                name="search"
                                type="search"
                                value="{{ $search }}"
                                placeholder="Ej. 20261222 o 22/12/2026"
                                class="block w-full min-w-0 flex-1 rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-base text-surface outline-none transition placeholder:text-neutral-500 focus:border-[#651F34] focus:ring-2 focus:ring-[#651F34]/20 sm:max-w-2xl"
                            >
                            <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
                                <label for="medical-report-per-page" class="text-sm font-medium text-slate-700">
                                    Mostrar
                                </label>
                                <select
                                    id="medical-report-per-page"
                                    name="per_page"
                                    class="w-24 rounded-lg border border-[#D9CBC5] bg-white py-2.5 pl-3 pr-8 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"
                                >
                                    @foreach ([10, 15, 25, 50, 100] as $option)
                                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                                <span class="text-sm text-slate-700">por página</span>
                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-lg bg-[#651F34] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2"
                                >
                                    Buscar
                                </button>
                                @if ($search !== '')
                                    <a
                                        href="{{ route('socioeconomic-benefits.medical-provider-reports.index') }}"
                                        class="inline-flex items-center rounded-lg border border-[#D9CBC5] bg-white px-4 py-2.5 text-sm font-semibold text-[#651F34] transition hover:bg-[#FDF9F6]"
                                    >
                                        Limpiar
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    @if ($reports->isEmpty())
                        <p class="text-sm text-gray-600">
                            {{ $search !== '' ? 'No se encontraron reportes con ese criterio.' : 'Aún no se han generado reportes del servicio médico.' }}
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                            Fecha y hora
                                        </th>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                            Nombre del archivo
                                        </th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
                                            Acción
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($reports as $report)
                                        <tr>
                                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                                {{ $report['display_date'] }}
                                                <span class="text-gray-500">{{ $report['display_time'] }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                {{ $report['filename'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                <a
                                                    href="{{ route('socioeconomic-benefits.medical-provider-reports.download', ['filename' => $report['filename']]) }}"
                                                    class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                                >
                                                    Descargar
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 flex flex-col gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-gray-600">
                                Mostrando {{ $reports->firstItem() }}–{{ $reports->lastItem() }} de {{ $reports->total() }} reportes
                            </p>
                            {{ $reports->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div
            x-cloak
            x-show="reportModalOpen"
            x-transition.opacity
            x-on:click.self="if (reportModalState !== 'loading') reportModalOpen = false"
            x-on:keydown.escape.window="if (reportModalState !== 'loading') reportModalOpen = false"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 px-4 py-8 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="medical-report-generation-title"
            aria-describedby="medical-report-generation-message"
        >
            <div class="w-full max-w-xl rounded-2xl border border-[#E7DFD9] bg-white p-7 text-center shadow-2xl sm:p-10">
                <div
                    x-show="reportModalState === 'loading'"
                    class="flex flex-col items-center"
                    role="status"
                    aria-live="polite"
                >
                    <div class="relative mb-6 flex h-24 w-24 items-center justify-center rounded-full bg-[#F7F3EC]">
                        <div class="h-16 w-16 animate-spin rounded-full border-[6px] border-[#E7DFD9] border-t-[#651F34]"></div>
                        <svg class="absolute h-7 w-7 text-[#651F34]" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8M8 12h8M8 17h5" />
                        </svg>
                    </div>
                    <div class="mt-7 h-2 w-full max-w-sm overflow-hidden rounded-full bg-[#F7F3EC]">
                        <div class="medical-report-progress-segment h-full rounded-full" aria-hidden="true"></div>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-700">
                        Indicador de actividad (sin porcentaje de avance).
                        Tiempo transcurrido: <span class="tabular-nums" x-text="formatElapsedTime()"></span>
                    </p>
                </div>

                <div x-show="reportModalState === 'success'" class="flex flex-col items-center">
                    <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                        </svg>
                    </div>
                </div>

                <div x-show="reportModalState === 'error'" class="flex flex-col items-center">
                    <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-red-50 text-red-700">
                        <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M4.93 19h14.14c1.54 0 2.5-1.67 1.73-3L13.73 3.8c-.77-1.33-2.69-1.33-3.46 0L3.2 16c-.77 1.33.19 3 1.73 3Z" />
                        </svg>
                    </div>
                </div>

                <h2
                    id="medical-report-generation-title"
                    class="mt-6 text-xl font-bold text-[#651F34] sm:text-2xl"
                    x-text="reportModalState === 'loading' ? 'Construyendo el reporte' : (reportModalState === 'success' ? 'Reporte generado correctamente' : 'No se pudo generar el reporte')"
                ></h2>
                <p
                    id="medical-report-generation-message"
                    class="mt-3 text-sm leading-6 text-slate-600 sm:text-base"
                    x-text="reportModalState === 'loading' ? 'Estamos preparando el libro de Excel con la información disponible. Este proceso puede tardar unos momentos. No cierres esta ventana mientras termina.' : (reportModalState === 'success' ? reportSuccessMessage : reportErrorMessage)"
                ></p>
                <button
                    x-show="reportModalState !== 'loading'"
                    type="button"
                    x-on:click="reportModalOpen = false"
                    class="mt-7 inline-flex items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2"
                    x-text="reportModalState === 'success' ? 'Entendido' : 'Cerrar'"
                ></button>
            </div>
        </div>
    </div>
</x-app-layout>
