@if ($fotoDisponible)
    <div x-data="{ fotoAmpliada: false }" class="self-center sm:self-auto">
        <button type="button" @click="fotoAmpliada = true"
            :aria-expanded="fotoAmpliada.toString()"
            aria-haspopup="dialog"
            aria-controls="{{ $fotoDialogId }}"
            aria-label="Ampliar fotografía de {{ $nombreFotografiado ?: 'familiar de pensionado' }}"
            title="Ampliar fotografía"
            class="block cursor-zoom-in rounded-md focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2">
            <img src="{{ $fotoUrl }}"
                onerror="this.onerror=null;this.src='{{ asset('images/icono_no_imagen.png') }}';"
                alt="Fotografía de {{ $nombreFotografiado ?: 'familiar de pensionado' }}"
                class="h-32 w-24 rounded-md border border-[#E7DFD9] object-cover transition hover:opacity-90">
        </button>

        <div x-cloak x-show="fotoAmpliada" x-transition.opacity
            @click.self="fotoAmpliada = false"
            @keydown.escape.window="fotoAmpliada = false"
            role="dialog" aria-modal="true" aria-labelledby="{{ $fotoDialogId }}"
            class="fixed inset-0 z-[130] flex items-center justify-center overflow-y-auto bg-black/80 p-2 sm:p-8">
            <section @click.stop class="relative flex max-h-full max-w-full flex-col items-center">
                <h2 id="{{ $fotoDialogId }}" class="sr-only">
                    Fotografía ampliada de {{ $nombreFotografiado ?: 'familiar de pensionado' }}
                </h2>
                <button type="button" @click="fotoAmpliada = false"
                    aria-label="Cerrar fotografía ampliada"
                    class="absolute -right-3 -top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
                <img src="{{ $fotoUrl }}"
                    alt="Fotografía ampliada de {{ $nombreFotografiado ?: 'familiar de pensionado' }}"
                    class="max-h-[calc(100dvh-2rem)] max-w-[96vw] rounded-lg bg-white object-contain shadow-2xl sm:max-h-[calc(100dvh-4rem)] sm:max-w-[92vw]">
            </section>
        </div>
    </div>
@else
    <img src="{{ $fotoUrl }}"
        onerror="this.onerror=null;this.src='{{ asset('images/icono_no_imagen.png') }}';"
        alt="Fotografía de {{ $nombreFotografiado ?: 'familiar de pensionado' }}"
        class="h-32 w-24 self-center rounded-md border border-[#E7DFD9] object-cover sm:self-auto">
@endif
