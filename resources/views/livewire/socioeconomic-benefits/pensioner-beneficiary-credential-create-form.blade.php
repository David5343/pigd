<div>
    @if ($isOpen && $familiar)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.credentials.history', $beneficiaryId) }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                    <span aria-hidden="true">←</span>
                    Regresar al historial de credenciales
                </a>
            </div>
        @endif
        <div
            @if (! $isPage)
                wire:click.self="close" role="dialog" aria-modal="true"
            @endif
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-black/35 p-2 sm:items-center sm:p-6' }}">
            <section class="{{ $isPage ? 'mx-auto flex w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-sm' : 'my-auto flex max-h-[calc(100dvh-1rem)] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl' }}">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="pensioner-beneficiary-credential-create-title" class="font-semibold text-[#651F34]">
                            Nueva credencial de familiar de pensionado
                        </h2>
                        <p class="mt-1 truncate text-sm text-slate-600">
                            {{ $familiar['name'] ?: 'Nombre no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            Folio {{ $familiar['file_number'] ?: 'no disponible' }}
                        </p>
                    </div>
                    @unless ($isPage)
                        <button type="button" wire:click="close" aria-label="Cerrar nueva credencial"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                            </svg>
                        </button>
                    @endunless
                </header>
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4 sm:p-6">
                    @if ($successMessage)
                        <p class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                            {{ $successMessage }}
                        </p>
                    @endif
                    @if ($saveError)
                        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ $saveError }}
                        </p>
                    @endif
                    @if ($eligibilityIssues)
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                            <p class="font-semibold">Aún no se puede generar la credencial:</p>
                            <ul class="mt-2 list-inside list-disc">
                                @foreach ($eligibilityIssues as $issue)
                                    <li>{{ $issue }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                            Los requisitos previos están completos.
                        </p>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            <ul class="list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form wire:submit="createCredential" class="space-y-4">
                        <div>
                            <label for="pensioner-beneficiary-credential-dependency"
                                class="mb-1 block text-sm font-medium text-slate-700">Dependencia</label>
                            <input id="pensioner-beneficiary-credential-dependency" type="text"
                                value="{{ $familiar['credential_dependency'] }}" disabled
                                class="w-full rounded-lg border border-[#D9CBC5] bg-slate-100 px-3 py-2.5 text-sm text-slate-600">
                        </div>
                        <div>
                            <label for="pensioner-beneficiary-credential-issued-date"
                                class="mb-1 block text-sm font-medium text-slate-700">Fecha de emisión</label>
                            <input id="pensioner-beneficiary-credential-issued-date" type="date" value="{{ $issuedDate }}" disabled
                                class="w-full rounded-lg border border-[#D9CBC5] bg-slate-100 px-3 py-2.5 text-sm text-slate-600">
                            <p class="mt-1 text-xs text-slate-500">Se establecerá automáticamente al generar la credencial.</p>
                        </div>
                        <div>
                            <label for="pensioner-beneficiary-credential-expires-at"
                                class="mb-1 block text-sm font-medium text-slate-700">
                                Fecha de vigencia <span class="text-red-600">*</span>
                            </label>
                            <input id="pensioner-beneficiary-credential-expires-at" type="date" wire:model.live="expiresAt"
                                min="{{ now()->addDay()->toDateString() }}" required @disabled($eligibilityIssues)
                                class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2.5 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-slate-100">
                            @error('expiresAt')
                                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <footer class="flex flex-col-reverse justify-end gap-2 border-t border-[#E7DFD9] pt-4 sm:flex-row">
                            @if ($isPage)
                                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.credentials.history', $beneficiaryId) }}"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-center text-sm font-medium text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                                    Volver al historial
                                </a>
                            @else
                                <button type="button" wire:click="close"
                                    class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-center text-sm font-medium text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                                    Cancelar
                                </button>
                            @endif
                            <button type="submit" wire:loading.attr="disabled" wire:target="createCredential"
                                @disabled($eligibilityIssues || blank($expiresAt))
                                class="min-h-11 w-full rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                                <span wire:loading.remove wire:target="createCredential">Generar credencial</span>
                                <span wire:loading wire:target="createCredential">Generando...</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </section>
        </div>
    @endif
</div>

@if ($isPage)
    @script
        <script>
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioner-beneficiary-credentials');

                $wire.on('pensioner-beneficiary-credential-created-cross-tab', (event) => {
                    channel.postMessage({
                        type: 'credential-created',
                        beneficiaryId: event.detail.beneficiaryId,
                        message: event.detail.message,
                    });
                });
            }
        </script>
    @endscript
@endif
