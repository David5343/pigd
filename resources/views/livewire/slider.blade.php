<div
    x-data="{
        currentIndex: 0,
        imageCount: {{ count($images) }},
        next() {
            if (this.imageCount > 0) {
                this.currentIndex = (this.currentIndex + 1) % this.imageCount;
            }
        },
        prev() {
            if (this.imageCount > 0) {
                this.currentIndex = (this.currentIndex - 1 + this.imageCount) % this.imageCount;
            }
        }
    }"
    x-init="if (imageCount > 1) setInterval(() => next(), 5000)"
    class="relative w-full"
>
    <!-- Contenedor del Slider -->
    <div class="relative h-[clamp(16rem,36vw,32rem)] overflow-hidden">
        @foreach ($images as $index => $image)
            <div
                x-show="currentIndex === {{ $index }}"
                x-transition.opacity.duration.700ms
                class="absolute inset-0"
            >
                <img src="{{ $image }}" alt="Slide {{ $index + 1 }}" class="h-full w-full object-cover">
            </div>
        @endforeach
    </div>

    <!-- Botones de Navegación -->
    <button
        type="button"
        x-show="imageCount > 1"
        @click="prev()"
        aria-label="Imagen anterior"
        class="absolute left-3 top-1/2 -translate-y-1/2 rounded-full bg-slate-900/60 p-3 text-white transition hover:bg-slate-900/80"
    >
        ❮
    </button>
    <button
        type="button"
        x-show="imageCount > 1"
        @click="next()"
        aria-label="Imagen siguiente"
        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-slate-900/60 p-3 text-white transition hover:bg-slate-900/80"
    >
        ❯
    </button>

    <!-- Indicadores -->
    <div x-show="imageCount > 1" class="absolute bottom-4 left-1/2 flex -translate-x-1/2 space-x-2">
        @foreach ($images as $index => $image)
            <button
                type="button"
                @click="currentIndex = {{ $index }}"
                :aria-current="currentIndex === {{ $index }} ? 'true' : 'false'"
                aria-label="Mostrar imagen {{ $index + 1 }}"
                class="h-3 w-3 rounded-full transition-colors"
                :class="currentIndex === {{ $index }} ? 'bg-white' : 'bg-gray-400'"
            ></button>
        @endforeach
    </div>
</div>
