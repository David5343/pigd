<div>
    <div
        x-cloak
        x-show="$wire.showModal"
        x-transition.opacity
        x-on:click.self="$wire.closeModal()"
        x-on:keydown.escape.window="$wire.closeModal()"
        class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 px-3 py-4 backdrop-blur-sm sm:px-4 sm:py-8"
        role="dialog"
        aria-modal="true"
        aria-labelledby="user-status-title"
        aria-describedby="user-status-description"
    >
        <div class="my-auto w-full max-w-lg overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl">
            @if ($statusChanged)
                <div class="p-6 text-center sm:p-9">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                        </svg>
                    </div>
                    <h2 id="user-status-title" class="text-xl font-bold text-[#651F34]">
                        Estado actualizado
                    </h2>
                    <p id="user-status-description" class="mt-3 text-sm leading-6 text-slate-600">
                        {{ $resultMessage }}
                    </p>
                    <button type="button" wire:click="closeModal"
                        class="mt-7 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#651F34] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#501829] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                        Entendido
                    </button>
                </div>
            @else
                <div class="flex items-start justify-between gap-4 border-b border-[#E7DFD9] px-5 py-4 sm:px-7 sm:py-5">
                    <div class="min-w-0">
                        <h2 id="user-status-title" class="text-xl font-bold text-[#651F34]">
                            {{ $isDisabled ? 'Habilitar usuario' : 'Deshabilitar usuario' }}
                        </h2>
                        <p id="user-status-description" class="mt-1 text-sm leading-5 text-slate-600">
                            {{ $isDisabled
                                ? '¿Deseas habilitar nuevamente esta cuenta?'
                                : '¿Deseas deshabilitar esta cuenta? El usuario ya no podrá acceder al sistema.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal"
                        aria-label="Cerrar confirmación de estado de usuario"
                        wire:loading.attr="disabled" wire:target="confirmStatusChange"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:opacity-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div class="p-5 sm:p-7">
                    <div class="rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Usuario</p>
                        <p class="mt-1 break-words font-semibold text-slate-800">{{ $userName }}</p>
                    </div>

                    <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeModal"
                            wire:loading.attr="disabled" wire:target="confirmStatusChange"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#D9CBC5] bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:opacity-50 sm:w-auto">
                            Cancelar
                        </button>
                        <button type="button" wire:click="confirmStatusChange"
                            wire:loading.attr="disabled" wire:target="confirmStatusChange"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:w-auto {{ $isDisabled ? 'bg-emerald-700 hover:bg-emerald-800 focus:ring-emerald-700' : 'bg-red-700 hover:bg-red-800 focus:ring-red-700' }}">
                            <span wire:loading.remove wire:target="confirmStatusChange">
                                {{ $isDisabled ? 'Habilitar usuario' : 'Deshabilitar usuario' }}
                            </span>
                            <span wire:loading wire:target="confirmStatusChange">
                                Actualizando…
                            </span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
