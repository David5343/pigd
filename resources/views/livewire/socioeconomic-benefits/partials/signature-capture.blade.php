<div wire:key="{{ $prefix }}-signature-{{ $record['id'] }}" x-data="signatureCapture"
    x-on:pagehide.window="stopCapture(true)">
    @if ($isPage)
        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
            <a href="{{ $listing }}" x-on:click="stopCapture()" class="font-semibold text-[#651F34] hover:underline">← {{ $backLabel }}</a>
        </div>
    @endif
    <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="close" @endunless
        role="dialog" aria-modal="true" aria-labelledby="{{ $prefix }}-signature-modal-title"
        class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[110] flex items-start justify-center overflow-y-auto bg-black/60 p-2 backdrop-blur-sm sm:items-center sm:p-4' }}">
        <section class="mx-auto flex w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl {{ $isPage ? '' : 'my-auto max-h-[calc(100dvh-1rem)]' }}">
            <header class="flex items-start justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#8A6670]">Prestaciones Socioeconómicas</p>
                    <h2 id="{{ $prefix }}-signature-modal-title" class="mt-1 text-lg font-semibold text-[#651F34]">Captura de firma</h2>
                    <p class="mt-1 truncate text-sm text-slate-600">
                        {{ $record['name'] ?: 'Nombre no disponible' }}
                        <span class="mx-1 text-slate-400">·</span>
                        {{ $identifier }}
                    </p>
                </div>
                @unless ($isPage)
                    <button type="button" wire:click="close" x-on:click="stopCapture()"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]"
                        aria-label="Cerrar captura de firma">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                @endunless
            </header>

            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-3 sm:p-6">
                @if ($hasLegacySignature)
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-900">
                        Existe una firma anterior en formato heredado. Al guardar una nueva firma se reemplazará la referencia actual.
                    </p>
                @endif

                <div class="flex rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-1" role="tablist" aria-label="Método de captura de firma">
                    @foreach (['tablet' => 'Pad Topaz', 'touch' => 'Pantalla táctil', 'upload' => 'Subir imagen'] as $mode => $label)
                        <button type="button" role="tab" aria-controls="{{ $prefix }}-signature-{{ $mode }}-panel"
                            x-bind:aria-selected="(captureMode === '{{ $mode }}').toString()" x-bind:disabled="locked"
                            x-on:click="selectMode('{{ $mode }}')"
                            x-bind:class="captureMode === '{{ $mode }}' ? 'bg-white text-[#651F34] shadow-sm' : 'text-slate-600 hover:text-[#651F34]'"
                            class="flex-1 rounded-md px-3 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:cursor-not-allowed disabled:opacity-50">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div wire:ignore x-show="captureMode !== 'upload'" class="overflow-hidden rounded-xl border border-[#D9CBC5] bg-white">
                    <canvas x-ref="signatureCanvas" width="640" height="220"
                        x-on:pointerdown.prevent="startTouchDrawing($event)"
                        x-on:pointermove.prevent="drawTouch($event)"
                        x-on:pointerup.prevent="endTouchDrawing($event)"
                        x-on:pointercancel="endTouchDrawing($event)"
                        aria-label="Vista previa de la firma capturada"
                        class="block h-auto max-h-56 w-full touch-none"></canvas>
                </div>

                <div x-show="captureMode === 'tablet'" id="{{ $prefix }}-signature-tablet-panel" role="tabpanel" class="space-y-4">
                    <div class="flex justify-end">
                        <div class="inline-flex items-center gap-2.5 rounded-full border border-[#E7DFD9] bg-[#F7F3EC] px-3 py-2">
                            <button type="button" role="switch" x-on:click="toggleTabletCommunication()"
                                x-bind:disabled="locked" x-bind:aria-checked="capturing.toString()" aria-label="Conectar Topaz"
                                x-bind:title="capturing ? 'Desconectar Topaz' : 'Conectar Topaz'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-400 transition-colors focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                                <span aria-hidden="true" x-bind:class="capturing ? 'translate-x-6' : 'translate-x-1'"
                                    class="inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform"></span>
                            </button>
                            <span class="text-xs font-medium text-slate-700" role="status"
                                x-text="connecting ? 'Conectando…' : preparing ? 'Preparando firma…' : capturing ? 'Topaz conectada' : 'Conectar Topaz'">Conectar Topaz</span>
                            <span aria-hidden="true" x-bind:class="capturing && !preparing ? 'bg-green-500' : 'bg-red-500'"
                                class="h-2.5 w-2.5 rounded-full ring-1 ring-black/10"></span>
                        </div>
                    </div>
                    <p class="text-xs leading-5 text-slate-500">
                        Conecta la Topaz y firma en el digitalizador. SigWeb debe estar instalado y el navegador debe permitir la comunicación local.
                    </p>
                </div>
                <p x-cloak x-show="captureMode === 'touch'" id="{{ $prefix }}-signature-touch-panel"
                    class="text-xs leading-5 text-slate-500" role="tabpanel">
                    Firma dentro del recuadro con el dedo o un lápiz táctil. Puedes borrar y repetir antes de guardar.
                </p>
                <div x-cloak x-show="captureMode === 'upload'" id="{{ $prefix }}-signature-upload-panel"
                    class="grid gap-4 text-xs leading-5 text-slate-500 lg:grid-cols-2" role="tabpanel">
                    <div class="space-y-2">
                        <label for="{{ $prefix }}-signature-file" class="block font-medium text-slate-700">
                            Selecciona una imagen de firma (PNG, JPG o WebP; máximo 4 MB).
                        </label>
                        <input id="{{ $prefix }}-signature-file" type="file" accept="image/png,image/jpeg,image/webp"
                            x-bind:disabled="locked" x-on:change="selectSignatureFile($wire, $event)"
                            class="block w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#F7F3EC] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#651F34] disabled:cursor-not-allowed disabled:opacity-50">
                    </div>
                    <div class="rounded-xl border border-[#E7DFD9] bg-[#F7F3EC] p-3">
                        <p class="mb-2 font-medium text-[#651F34]">Vista previa de la firma</p>
                        <template x-if="uploadedPreviewUrl">
                            <img x-bind:src="uploadedPreviewUrl" alt="Previsualización de la firma seleccionada"
                                class="mx-auto block max-h-48 w-full rounded-lg border border-[#E7DFD9] bg-white object-contain p-2">
                        </template>
                        <p x-show="!uploadedPreviewUrl" class="flex min-h-32 items-center justify-center text-center text-slate-500">
                            La previsualización aparecerá aquí al seleccionar una imagen.
                        </p>
                    </div>
                </div>

                <div x-show="captureError" x-cloak x-text="captureError"
                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900" role="alert"></div>
                <div x-show="uploadError" x-cloak x-text="uploadError"
                    class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert"></div>
                @error('signatureImage')
                    <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
                @if ($uploadError)
                    <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $uploadError }}</p>
                @endif
                @if ($successMessage)
                    <p class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800" role="status">{{ $successMessage }}</p>
                @endif
                <div x-show="uploadProgress !== null && uploadProgress < 100" x-cloak class="text-sm text-slate-600" role="status">
                    Cargando firma: <span x-text="uploadProgress"></span>%
                </div>

                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:justify-end">
                    @if ($isPage)
                        <a href="{{ $listing }}" x-on:click="stopCapture()"
                            class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-3 py-2 text-center text-sm font-medium text-[#651F34] sm:w-auto">
                            Regresar al listado
                        </a>
                    @else
                        <button type="button" wire:click="close" x-on:click="stopCapture()"
                            class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-3 py-2 text-sm font-medium text-[#651F34] transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                            Cerrar
                        </button>
                    @endif
                    <button type="button" x-on:click="clearSignature($wire)" x-bind:disabled="capturing || connecting || preparing || removingUpload"
                        class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-3 py-2 text-sm font-medium text-[#651F34] transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                        Limpiar
                    </button>
                    <button type="button" x-show="captureMode === 'tablet'" x-on:click="captureTabletSignature($wire)"
                        x-bind:disabled="!capturing || locked"
                        class="min-h-11 w-full rounded-lg bg-[#651F34] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:cursor-not-allowed disabled:bg-slate-300 sm:w-auto">
                        Capturar firma
                    </button>
                    <button type="button" x-cloak x-show="captureMode === 'touch'" x-on:click="captureTouchSignature($wire)"
                        x-bind:disabled="!hasTouchSignature || locked"
                        class="min-h-11 w-full rounded-lg bg-[#651F34] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:cursor-not-allowed disabled:bg-slate-300 sm:w-auto">
                        Usar esta firma
                    </button>
                    <button type="button" wire:click="saveSignature" wire:loading.attr="disabled"
                        wire:target="saveSignature,signatureImage" @disabled(! $signatureImage)
                        class="min-h-11 w-full rounded-lg bg-[#651F34] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300 sm:w-auto">
                        Guardar firma
                    </button>
                </div>
            </div>
        </section>
    </div>
</div>
