<div>
    @if ($isOpen)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.beneficiaries.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a familiares</a>
            </div>
        @endif
        <div class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 sm:items-center sm:p-4' }}"
            @unless ($isPage) wire:click.self="close" x-on:keydown.escape.window="$wire.close()" @endunless
            role="dialog" aria-modal="true" aria-labelledby="beneficiary-deactivation-title">
            <section class="mx-auto w-full max-w-xl overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl {{ $isPage ? '' : 'my-auto max-h-[calc(100dvh-1rem)]' }}"
                x-on:click.stop="$event.stopPropagation()">
                <header class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-3 sm:px-5 sm:py-4">
                    <h2 id="beneficiary-deactivation-title" class="text-lg font-semibold text-[#651F34]">
                        Baja directa de familiar
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $beneficiaryName }} · Folio {{ $fileNumber }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Parentesco: {{ $relationship ?: 'No especificado' }} · Estatus: {{ $affiliateStatus }}
                    </p>
                </header>

                <form wire:submit="save" class="space-y-4 p-4 sm:p-5">
                    <p class="rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                        Esta baja es directa: el familiar y sus credenciales pasarán a baja inmediatamente.
                    </p>

                    @if ($saveError)
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ $saveError }}
                        </div>
                    @endif

                    <div>
                        <label for="beneficiary-inactive-date" class="mb-1 block text-sm font-medium text-slate-700">
                            Fecha de baja
                        </label>
                        <input wire:model="inactiveDate" id="beneficiary-inactive-date" type="date" required
                            class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                        <x-input-error for="inactiveDate" class="mt-1" />
                    </div>

                    <div>
                        <label for="beneficiary-inactive-motive" class="mb-1 block text-sm font-medium text-slate-700">
                            Motivo de baja
                        </label>
                        <select wire:model="inactiveMotive" id="beneficiary-inactive-motive" required
                            class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                            <option value="">Selecciona un motivo...</option>
                            @foreach ($motives as $motive)
                                <option value="{{ $motive }}">{{ $motive }}</option>
                            @endforeach
                        </select>
                        <x-input-error for="inactiveMotive" class="mt-1" />
                        @if (in_array($inactiveMotive, ['Mayor de 18 años', 'Mayor de 25 años'], true))
                            <p class="mt-1 text-xs text-slate-500">
                                Motivo sujeto a parentesco Hijo/Hija y a la edad cumplida en la fecha efectiva de baja.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="beneficiary-inactive-reference" class="mb-1 block text-sm font-medium text-slate-700">
                            Referencia o evidencia (opcional)
                        </label>
                        <textarea wire:model="inactiveReference" id="beneficiary-inactive-reference" rows="2" maxlength="250"
                            class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                        <x-input-error for="inactiveReference" class="mt-1" />
                    </div>

                    @if ($showAgeConfirmation)
                        <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-left" role="alert">
                            <h3 class="font-semibold text-amber-950">Revisa las condiciones del familiar</h3>
                            <p class="mt-1 text-sm text-amber-900">
                                El registro indica
                                @if ($isStudent === 'SI' && $disabledPerson === 'SI')
                                    que es estudiante y tiene discapacidad.
                                @elseif ($isStudent === 'SI')
                                    que es estudiante.
                                @else
                                    que tiene discapacidad.
                                @endif
                                La excepción por incapacidad aplica únicamente a hijos que no puedan trabajar para su
                                subsistencia y dependan económicamente del titular o pensionista. Verifica el caso antes
                                de continuar.
                            </p>
                            <div class="mt-4 flex flex-col-reverse justify-end gap-2 sm:flex-row">
                                <button type="button" wire:click="cancelAgeConfirmation"
                                    class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-medium text-[#651F34] hover:bg-[#F7F3EC] sm:w-auto">
                                    Regresar
                                </button>
                                <button type="button" wire:click="confirmAgeBasedDeactivation" wire:loading.attr="disabled"
                                    class="min-h-11 w-full rounded-lg bg-[#651F34] px-4 py-2 text-sm font-semibold text-white hover:bg-[#4F1728] disabled:opacity-60 sm:w-auto">
                                    Sí, continuar con la baja
                                </button>
                            </div>
                        </div>
                    @else
                        <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                            @if ($isPage)
                            <a href="{{ route('socioeconomic-benefits.beneficiaries.index') }}"
                                class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-center text-sm font-medium text-[#651F34] hover:bg-[#F7F3EC] sm:w-auto">
                            @else
                            <button type="button" wire:click="close"
                                class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-medium text-[#651F34] hover:bg-[#F7F3EC] sm:w-auto">
                            @endif
                                Cancelar
                            @if ($isPage)</a>@else</button>@endif
                            <button type="submit" wire:loading.attr="disabled"
                                class="min-h-11 w-full rounded-lg bg-[#651F34] px-4 py-2 text-sm font-semibold text-white hover:bg-[#4F1728] disabled:opacity-60 sm:w-auto">
                                <span wire:loading.remove>Confirmar baja</span>
                                <span wire:loading>Procesando…</span>
                            </button>
                        </footer>
                    @endif
                </form>
            </section>
        </div>
    @endif
    @if ($isPage && $successMessage)
        <div class="mx-auto mt-6 max-w-3xl rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            <strong>Familiar dado de baja.</strong> {{ $successMessage }}
        </div>
    @endif
</div>

@script
    <script>
        Livewire.on('beneficiary-deactivated-cross-tab', (event) => {
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-beneficiaries-list');
                channel.postMessage({ type: 'beneficiary-deactivated-cross-tab', message: event.message });
                channel.close();
            }
        });
    </script>
@endscript
