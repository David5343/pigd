<div>
    @if ($isPage && $isOpen && $expediente)
        <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                    <span aria-hidden="true">←</span>
                    Regresar a familiares de pensionados
                </a>
                <h1 class="text-lg font-semibold text-[#651F34]">Expediente electrónico</h1>
            </div>

            @include('socioeconomic_benefits.partials.pensioner-beneficiary-expedient-content', $expediente)
        </div>
    @elseif ($isOpen && $expediente)
        <div wire:click.self="close" wire:keydown.escape.window="handleEscape"
            role="dialog" aria-modal="true" aria-labelledby="pensioner-beneficiary-expedient-title"
            class="fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-black/70 p-2 sm:items-center sm:p-6">
            <section
                class="relative my-2 flex max-h-[calc(100dvh-1rem)] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl sm:my-6 sm:max-h-[calc(100dvh-3rem)]">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-white px-4 py-3 sm:px-6">
                    <h2 id="pensioner-beneficiary-expedient-title" class="font-semibold text-[#651F34]">
                        Expediente electrónico del familiar de pensionado
                    </h2>
                    <button type="button" wire:click="close" aria-label="Cerrar expediente del familiar de pensionado"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @include('socioeconomic_benefits.partials.pensioner-beneficiary-expedient-content', $expediente)
                </div>
            </section>
        </div>
    @endif
    @include('socioeconomic_benefits.partials.pensioner-beneficiary-credential-pdf-error-modal')
</div>
