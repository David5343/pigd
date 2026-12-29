<div>
    @if ($isOpen && $expediente)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.insureds.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a titulares</a>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="handleEscape" @endunless
            role="dialog" aria-modal="true" aria-labelledby="socioeconomic-insured-expedient-title"
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[90] flex items-start justify-center overflow-y-auto bg-black/60 p-2 sm:items-center sm:p-6' }}">
            <section
                class="relative mx-auto flex w-full max-w-7xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl {{ $isPage ? '' : 'my-2 max-h-[calc(100dvh-1rem)] sm:my-6 sm:max-h-[calc(100dvh-3rem)]' }}">
                <header
                    class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-white px-4 py-3 sm:px-6">
                    <h2 id="socioeconomic-insured-expedient-title" class="font-semibold text-[#651F34]">
                        Expediente electrónico del titular
                    </h2>
                    @unless ($isPage)
                    <button type="button" wire:click="close" aria-label="Cerrar expediente del titular"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path
                                d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 0 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    @endunless
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @include('socioeconomic_benefits.partials.insured-expedient-content', $expediente)
                </div>
            </section>
        </div>
    @endif
    @include('socioeconomic_benefits.partials.insured-credential-pdf-error-modal')
</div>
