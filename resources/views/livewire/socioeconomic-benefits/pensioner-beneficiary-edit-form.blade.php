<div>
    @if ($isOpen)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                    <span aria-hidden="true">←</span>
                    Regresar a familiares de pensionados
                </a>
            </div>
        @endif
        <div
            @if (! $isPage)
                wire:click.self="close" wire:keydown.escape.window="close" x-cloak
                role="dialog" aria-modal="true"
            @endif
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[120] flex items-start justify-center overflow-y-auto bg-black/50 p-2 sm:items-center sm:p-6' }}">
            <section class="{{ $isPage ? 'mx-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-sm' : 'my-auto flex max-h-[calc(100dvh-1rem)] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl' }}">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-3 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="pensioner-beneficiary-edit-title" class="font-semibold text-[#651F34]">
                            Editar familiar de pensionado
                        </h2>
                        <p class="mt-1 truncate text-xs text-slate-600">
                            {{ $selectedPensioner['name'] ?? 'Pensionado no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            @if (filled($selectedPensioner['noi_number'] ?? null))
                                NOI {{ $selectedPensioner['noi_number'] }}
                            @else
                                Pensionado asociado
                            @endif
                        </p>
                    </div>
                    @unless ($isPage)
                        <button type="button" wire:click="close" aria-label="Cerrar edición de familiar de pensionado"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                            </svg>
                        </button>
                    @endunless
                </header>

                @if ($isPage && $successMessage)
                    <div class="p-5 sm:p-8">
                        <p class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                            {{ $successMessage }}
                        </p>
                        <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}"
                            class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2">
                            Regresar al listado
                        </a>
                    </div>
                @else
                    <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @if ($saveError)
                        <p class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ $saveError }}
                        </p>
                    @endif

                    <section class="overflow-hidden rounded-xl border border-[#E7DFD9] bg-white">
                        <div class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="font-semibold text-[#651F34]">Datos del familiar</h3>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Los campos marcados con <span class="font-semibold text-red-600">*</span> son obligatorios.
                                    </p>
                                </div>
                                <div class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm">
                                    <span class="text-slate-600">Estatus de afiliación:</span>
                                    <span class="ml-1 font-semibold text-green-800">{{ $affiliate_status }}</span>
                                </div>
                            </div>
                        </div>

                        <form wire:submit="saveChanges" class="space-y-5 p-4 sm:p-6">
                            @if ($errors->any())
                                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                                    <p class="font-semibold">Revisa los datos del formulario:</p>
                                    <ul class="mt-1 list-inside list-disc">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <label for="edit-pbf-file-number" class="mb-1 block text-sm font-medium text-slate-700">Folio</label>
                                    <input id="edit-pbf-file-number" type="text" wire:model="file_number" disabled
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-slate-100 px-3 py-2 text-sm text-slate-600">
                                </div>
                                <div>
                                    <label for="edit-pbf-start-date" class="mb-1 block text-sm font-medium text-slate-700">
                                        Fecha de ingreso <span class="text-red-600">*</span>
                                    </label>
                                    <input id="edit-pbf-start-date" type="date" wire:model="start_date"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="edit-pbf-last-name-1" class="mb-1 block text-sm font-medium text-slate-700">
                                        Primer apellido @unless ($sin_apellido_paterno)<span class="text-red-600"> *</span>@endunless
                                    </label>
                                    <input id="edit-pbf-last-name-1" type="text" wire:model="last_name_1" maxlength="25"
                                        autocomplete="family-name" @disabled($sin_apellido_paterno) @required(! $sin_apellido_paterno)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    <label for="edit-pbf-no-paternal-surname" class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="edit-pbf-no-paternal-surname" type="checkbox" wire:model.live="sin_apellido_paterno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido paterno
                                    </label>
                                </div>
                                <div>
                                    <label for="edit-pbf-last-name-2" class="mb-1 block text-sm font-medium text-slate-700">
                                        Segundo apellido @unless ($sin_apellido_materno)<span class="text-red-600"> *</span>@endunless
                                    </label>
                                    <input id="edit-pbf-last-name-2" type="text" wire:model="last_name_2" maxlength="25"
                                        autocomplete="additional-name" @disabled($sin_apellido_materno) @required(! $sin_apellido_materno)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    <label for="edit-pbf-no-maternal-surname" class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="edit-pbf-no-maternal-surname" type="checkbox" wire:model.live="sin_apellido_materno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido materno
                                    </label>
                                </div>
                                <div>
                                    <label for="edit-pbf-name" class="mb-1 block text-sm font-medium text-slate-700">
                                        Nombre(s) @unless ($is_newborn)<span class="text-red-600"> *</span>@endunless
                                    </label>
                                    <input id="edit-pbf-name" type="text" wire:model="name" maxlength="45"
                                        autocomplete="given-name" @disabled($is_newborn) @required(! $is_newborn)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-3 sm:col-span-2 xl:col-span-4">
                                    <label for="edit-pbf-is-newborn" class="flex items-start gap-2 text-sm font-medium text-slate-700">
                                        <input id="edit-pbf-is-newborn" type="checkbox" wire:model.live="is_newborn"
                                            class="mt-0.5 rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        <span>Recién nacido sin nombre definitivo ni CURP asignada</span>
                                    </label>
                                    <p class="mt-1 pl-6 text-xs leading-5 text-slate-500">
                                        Solo aplica para parentesco Hijo o Hija. El nombre será R/N y la CURP puede quedar pendiente.
                                    </p>
                                </div>
                                <div>
                                    <label for="edit-pbf-birthday" class="mb-1 block text-sm font-medium text-slate-700">Fecha de nacimiento</label>
                                    <input id="edit-pbf-birthday" type="date" wire:model="birthday"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="edit-pbf-sex" class="mb-1 block text-sm font-medium text-slate-700">
                                        Sexo <span class="text-red-600">*</span>
                                    </label>
                                    <select id="edit-pbf-sex" wire:model="sex"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona...</option>
                                        <option value="Hombre">Hombre</option>
                                        <option value="Mujer">Mujer</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="edit-pbf-rfc" class="mb-1 block text-sm font-medium text-slate-700">RFC</label>
                                    <input id="edit-pbf-rfc" type="text" wire:model="rfc" maxlength="15" autocomplete="off"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="edit-pbf-curp" class="mb-1 block text-sm font-medium text-slate-700">
                                        @if ($is_newborn) CURP (si está disponible) @else CURP <span class="text-red-600">*</span> @endif
                                    </label>
                                    <input id="edit-pbf-curp" type="text" wire:model="curp" maxlength="18"
                                        @required(! $is_newborn) autocomplete="off"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="edit-pbf-relationship" class="mb-1 block text-sm font-medium text-slate-700">
                                        Parentesco <span class="text-red-600">*</span>
                                    </label>
                                    <select id="edit-pbf-relationship" wire:model.live="relationship"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona...</option>
                                        <option value="Padre">Padre</option>
                                        <option value="Madre">Madre</option>
                                        <option value="Esposa">Esposa</option>
                                        <option value="Hijo">Hijo</option>
                                        <option value="Hija">Hija</option>
                                        <option value="Concubina">Concubina</option>
                                    </select>
                                </div>
                                <fieldset>
                                    <legend class="mb-1 block text-sm font-medium text-slate-700">
                                        ¿Tiene discapacidad? <span class="text-red-600">*</span>
                                    </legend>
                                    <div class="flex min-h-10 items-center gap-4">
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="edit-pbf-disabled-person" value="SI" wire:model="disabled_person"
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> Sí
                                        </label>
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="edit-pbf-disabled-person" value="NO" wire:model="disabled_person"
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> No
                                        </label>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend class="mb-1 block text-sm font-medium text-slate-700">¿Es estudiante?</legend>
                                    <div class="flex min-h-10 items-center gap-4">
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="edit-pbf-is-student" value="SI" wire:model="is_student"
                                                @checked($is_student === 'SI')
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> Sí
                                        </label>
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="edit-pbf-is-student" value="NO" wire:model="is_student"
                                                @checked($is_student === 'NO')
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> No
                                        </label>
                                    </div>
                                </fieldset>
                                <div class="sm:col-span-2 xl:col-span-4">
                                    <label for="edit-pbf-address" class="mb-1 block text-sm font-medium text-slate-700">Domicilio</label>
                                    <textarea id="edit-pbf-address" wire:model="address" rows="3" maxlength="255"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                                <div class="sm:col-span-2 xl:col-span-4">
                                    <label for="edit-pbf-observations" class="mb-1 block text-sm font-medium text-slate-700">Observaciones</label>
                                    <textarea id="edit-pbf-observations" wire:model="observations" rows="2" maxlength="255"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                            </div>

                            <footer class="flex flex-col-reverse justify-end gap-2 border-t border-[#E7DFD9] pt-4 sm:flex-row">
                                <button type="button" wire:click="close"
                                    class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-center text-sm font-medium text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto">
                                    Cancelar
                                </button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="saveChanges"
                                    class="min-h-11 w-full rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                                    <span wire:loading.remove wire:target="saveChanges">Guardar cambios</span>
                                    <span wire:loading wire:target="saveChanges">Guardando...</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>

@if ($isPage)
    @script
        <script>
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioner-beneficiary-list');

                $wire.on('pensioner-beneficiary-updated-cross-tab', (event) => {
                    channel.postMessage({
                        type: 'beneficiary-updated',
                        message: event.detail.message,
                    });
                });
            }
        </script>
    @endscript
@endif
