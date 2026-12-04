@if ($credentialPdfErrorMessage)
    <div class="fixed inset-0 z-[140] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
        wire:click.self="dismissCredentialPdfError"
        wire:keydown.escape.window="dismissCredentialPdfError"
        role="alertdialog" aria-modal="true" aria-labelledby="insured-credential-pdf-error-title"
        aria-describedby="insured-credential-pdf-error-message">
        <section class="w-full max-w-md overflow-hidden rounded-2xl border border-red-200 bg-white shadow-2xl"
            wire:click.stop>
            <div class="h-2 bg-red-700"></div>
            <div class="p-6 text-center sm:p-8">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-50 text-red-700 ring-1 ring-red-200">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" class="h-9 w-9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v3.75m0 3h.008v.008H12V15.75ZM10.29 3.86 1.82 18.1A1.9 1.9 0 0 0 3.45 21h17.1a1.9 1.9 0 0 0 1.63-2.9L13.71 3.86a1.99 1.99 0 0 0-3.42 0Z" />
                    </svg>
                </div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-[#8A6670]">
                    Prestaciones Socioeconómicas
                </p>
                <h2 id="insured-credential-pdf-error-title" class="mt-2 text-2xl font-bold text-[#651F34]">
                    No se pudo reconstruir la credencial
                </h2>
                <p id="insured-credential-pdf-error-message" class="mt-3 text-sm leading-6 text-slate-600">
                    {{ $credentialPdfErrorMessage }}
                </p>
                <button type="button" wire:click="dismissCredentialPdfError"
                    class="mt-7 inline-flex w-full items-center justify-center rounded-lg bg-[#651F34] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto sm:min-w-36">
                    Entendido
                </button>
            </div>
        </section>
    </div>
@endif
