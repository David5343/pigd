<div>
    @if ($isPage && $successMessage)
        <div class="mx-auto max-w-5xl px-4 pt-6 sm:px-6 lg:px-8">
            <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a familiares de pensionados</a>
            <div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                <strong>Familiar de pensionado registrado.</strong> {{ $successMessage }}
            </div>
        </div>
    @endif
    @if ($isOpen)
        @if ($isPage)
            <div class="mx-auto max-w-5xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a familiares de pensionados</a>
                <h1 class="mt-3 text-2xl font-bold text-[#651F34]">Nuevo familiar de pensionado</h1>
                <p class="mt-1 text-sm text-slate-600">Selecciona un pensionado activo y completa los datos del familiar.</p>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="close" @endunless x-cloak
            role="dialog" aria-modal="true" aria-labelledby="pensioner-beneficiary-create-title"
            class="{{ $isPage ? 'mx-auto max-w-5xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[120] flex items-start justify-center overflow-y-auto bg-black/50 p-2 sm:items-center sm:p-6' }}">
            <section class="mx-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl {{ $isPage ? '' : 'my-auto max-h-[calc(100dvh-1rem)]' }}">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-3 sm:px-6">
                    <div class="min-w-0">
                        <h2 id="pensioner-beneficiary-create-title" class="font-semibold text-[#651F34]">Nuevo familiar de pensionado</h2>
                        <p class="mt-1 text-xs text-slate-600">Selecciona un pensionado activo para asociar el registro.</p>
                    </div>
                    @unless ($isPage)
                    <button type="button" wire:click="close" aria-label="Cerrar formulario de familiar de pensionado"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                    @endunless
                </header>
                <div class="min-h-0 flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
                    <section class="overflow-hidden rounded-xl border border-[#E7DFD9] bg-white shadow-sm">
                        <div class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                            <h3 class="font-semibold text-[#651F34]">Pensionado al que se vinculará el familiar</h3>
                            <p class="mt-1 text-sm text-slate-600">Busca por NOI, folio, nombre, apellidos o RFC y selecciona un pensionado activo.</p>
                        </div>
                        <div class="space-y-4 p-4 sm:p-6">
                            @if ($selectedPensioner)
                                <div class="flex flex-col justify-between gap-3 rounded-lg border border-green-200 bg-green-50 p-4 sm:flex-row sm:items-center">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-green-800">Pensionado seleccionado</p>
                                        <p class="mt-1 font-semibold text-slate-900">{{ $selectedPensioner['name'] ?: 'Nombre no disponible' }}</p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            NOI {{ $selectedPensioner['noi_number'] ?: 'no disponible' }}
                                            @if ($selectedPensioner['file_number'])
                                                <span class="mx-1 text-slate-400">·</span> Folio {{ $selectedPensioner['file_number'] }}
                                            @endif
                                            @if ($selectedPensioner['rfc'])
                                                <span class="mx-1 text-slate-400">·</span> RFC {{ $selectedPensioner['rfc'] }}
                                            @endif
                                        </p>
                                    </div>
                                    <button type="button" wire:click="clearPensionerSelection"
                                        class="self-start rounded-lg border border-green-300 bg-white px-3 py-2 text-sm font-medium text-green-900 transition hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-green-700 sm:self-center">
                                        Cambiar pensionado
                                    </button>
                                </div>
                            @else
                                <div>
                                    <label for="pensioner-search-for-beneficiary" class="mb-1 block text-sm font-medium text-slate-700">Buscar pensionado</label>
                                    <input id="pensioner-search-for-beneficiary" type="search"
                                        wire:model.live.debounce.300ms="pensionerSearch" autocomplete="off"
                                        placeholder="Ej. NOI, folio, nombre o RFC"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2.5 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    <p class="mt-1 text-xs text-slate-500">Escribe al menos dos caracteres para ver pensionados activos.</p>
                                    @error('pensionerId')
                                        <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                    @if (mb_strlen(trim($pensionerSearch)) >= 2)
                                        <div class="mt-3 overflow-hidden rounded-lg border border-[#E7DFD9]">
                                            @forelse ($pensionerOptions as $option)
                                                @php
                                                    $nombrePensionado = collect([$option->last_name_1, $option->last_name_2, $option->name])
                                                        ->filter(fn ($part) => filled($part))->implode(' ');
                                                @endphp
                                                <button type="button" wire:key="pensioner-beneficiary-option-{{ $option->id }}"
                                                    wire:click="selectPensioner({{ $option->id }})"
                                                    class="flex w-full flex-col gap-1 border-b border-[#E7DFD9] px-4 py-3 text-left transition last:border-b-0 hover:bg-[#F7F3EC] focus:outline-none">
                                                    <span class="font-medium text-[#651F34]">{{ $nombrePensionado ?: 'Nombre no disponible' }}</span>
                                                    <span class="text-xs text-slate-600">
                                                        NOI {{ $option->noi_number ?: 'no disponible' }}
                                                        @if ($option->file_number)
                                                            <span class="mx-1 text-slate-400">·</span> Folio {{ $option->file_number }}
                                                        @endif
                                                        @if ($option->rfc)
                                                            <span class="mx-1 text-slate-400">·</span> RFC {{ $option->rfc }}
                                                        @endif
                                                    </span>
                                                </button>
                                            @empty
                                                <p class="px-4 py-3 text-sm text-slate-600">No se encontraron pensionados activos con esos datos.</p>
                                            @endforelse
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </section>

                    @if ($createError)
                        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $createError }}</p>
                    @endif

                    <section class="overflow-hidden rounded-xl border border-[#E7DFD9] bg-white shadow-sm">
                        <div class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-4 py-4 sm:px-6">
                            <h3 class="font-semibold text-[#651F34]">Datos del nuevo familiar</h3>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $selectedPensioner ? 'Los campos marcados con * son obligatorios.' : 'Selecciona primero un pensionado activo; los campos se habilitarán al elegirlo.' }}
                            </p>
                        </div>
                        <form wire:submit="saveFamily" class="space-y-5 p-4 sm:p-6">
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

                            <fieldset @disabled(! $selectedPensioner)
                                class="grid grid-cols-1 gap-4 disabled:opacity-60 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <label for="pbf-file-number" class="mb-1 block text-sm font-medium text-slate-700">Folio</label>
                                    <input id="pbf-file-number" type="text" value="Al guardar" disabled
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-slate-100 px-3 py-2 text-sm text-slate-600">
                                </div>
                                <div>
                                    <label for="pbf-start-date" class="mb-1 block text-sm font-medium text-slate-700">Fecha de ingreso <span class="text-red-600">*</span></label>
                                    <input id="pbf-start-date" type="date" wire:model="start_date"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="pbf-last-name-1" class="mb-1 block text-sm font-medium text-slate-700">
                                        Primer apellido @unless ($sin_apellido_paterno) <span class="text-red-600">*</span> @endunless
                                    </label>
                                    <input id="pbf-last-name-1" type="text" wire:model="last_name_1" maxlength="20"
                                        autocomplete="family-name" @disabled($sin_apellido_paterno) @required(! $sin_apellido_paterno)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    <label for="pbf-no-paternal-surname" class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="pbf-no-paternal-surname" type="checkbox" wire:model.live="sin_apellido_paterno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido paterno
                                    </label>
                                </div>
                                <div>
                                    <label for="pbf-last-name-2" class="mb-1 block text-sm font-medium text-slate-700">
                                        Segundo apellido @unless ($sin_apellido_materno) <span class="text-red-600">*</span> @endunless
                                    </label>
                                    <input id="pbf-last-name-2" type="text" wire:model="last_name_2" maxlength="20"
                                        autocomplete="additional-name" @disabled($sin_apellido_materno) @required(! $sin_apellido_materno)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    <label for="pbf-no-maternal-surname" class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="pbf-no-maternal-surname" type="checkbox" wire:model.live="sin_apellido_materno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido materno
                                    </label>
                                </div>
                                <div>
                                    <label for="pbf-name" class="mb-1 block text-sm font-medium text-slate-700">
                                        Nombre(s) @unless ($is_newborn) <span class="text-red-600">*</span> @endunless
                                    </label>
                                    <input id="pbf-name" type="text" wire:model="name" maxlength="30" autocomplete="given-name"
                                        @disabled($is_newborn) @required(! $is_newborn)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-3 sm:col-span-2 xl:col-span-4">
                                    <label for="pbf-is-newborn" class="flex items-start gap-2 text-sm font-medium text-slate-700">
                                        <input id="pbf-is-newborn" type="checkbox" wire:model.live="is_newborn"
                                            class="mt-0.5 rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        <span>Recién nacido sin nombre definitivo ni CURP asignada</span>
                                    </label>
                                    <p class="mt-1 pl-6 text-xs leading-5 text-slate-500">
                                        Solo aplica para parentesco Hijo o Hija. El nombre se registrará como R/N y la CURP podrá quedar pendiente.
                                    </p>
                                </div>
                                <div>
                                    <label for="pbf-birthday" class="mb-1 block text-sm font-medium text-slate-700">Fecha de nacimiento</label>
                                    <input id="pbf-birthday" type="date" wire:model="birthday"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="pbf-sex" class="mb-1 block text-sm font-medium text-slate-700">Sexo <span class="text-red-600">*</span></label>
                                    <select id="pbf-sex" wire:model="sex"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona...</option>
                                        <option value="Hombre">Hombre</option>
                                        <option value="Mujer">Mujer</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="pbf-rfc" class="mb-1 block text-sm font-medium text-slate-700">RFC</label>
                                    <input id="pbf-rfc" type="text" wire:model="rfc" maxlength="13" autocomplete="off"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="pbf-curp" class="mb-1 block text-sm font-medium text-slate-700">
                                        @if ($is_newborn) CURP (si está disponible) @else CURP <span class="text-red-600">*</span> @endif
                                    </label>
                                    <input id="pbf-curp" type="text" wire:model="curp" maxlength="18" autocomplete="off"
                                        @required(! $is_newborn)
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div>
                                    <label for="pbf-relationship" class="mb-1 block text-sm font-medium text-slate-700">Parentesco <span class="text-red-600">*</span></label>
                                    <select id="pbf-relationship" wire:model.live="relationship"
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
                                    <legend class="mb-1 block text-sm font-medium text-slate-700">¿Tiene discapacidad? <span class="text-red-600">*</span></legend>
                                    <div class="flex min-h-10 items-center gap-4">
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="pbf-disabled-person" value="SI" wire:model="disabled_person"
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> Sí
                                        </label>
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="pbf-disabled-person" value="NO" wire:model="disabled_person"
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> No
                                        </label>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend class="mb-1 block text-sm font-medium text-slate-700">¿Es estudiante?</legend>
                                    <div class="flex min-h-10 items-center gap-4">
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="pbf-is-student" value="SI" wire:model="is_student"
                                                @checked($is_student === 'SI')
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> Sí
                                        </label>
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <input type="radio" name="pbf-is-student" value="NO" wire:model="is_student"
                                                @checked($is_student === 'NO')
                                                class="border-slate-300 text-[#651F34] focus:ring-[#651F34]"> No
                                        </label>
                                    </div>
                                </fieldset>
                                <div class="sm:col-span-2 xl:col-span-4">
                                    <label for="pbf-address" class="mb-1 block text-sm font-medium text-slate-700">Domicilio</label>
                                    <textarea id="pbf-address" wire:model="address" rows="3" maxlength="255"
                                        autocomplete="street-address"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                                <div class="sm:col-span-2 xl:col-span-4">
                                    <label for="pbf-observations" class="mb-1 block text-sm font-medium text-slate-700">Observaciones</label>
                                    <textarea id="pbf-observations" wire:model="observations" rows="2" maxlength="255"
                                        class="w-full rounded-lg border border-[#D9CBC5] px-3 py-2 text-sm focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                            </fieldset>
                            <footer class="flex flex-col-reverse justify-end gap-2 border-t border-[#E7DFD9] pt-4 sm:flex-row">
                                @if ($isPage)
                                <a href="{{ route('socioeconomic-benefits.pensioner-beneficiaries.index') }}"
                                    class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-center text-sm font-medium text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] sm:w-auto">
                                @else
                                <button type="button" wire:click="close"
                                    class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-sm font-medium text-[#651F34] transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] sm:w-auto">
                                @endif
                                    Cancelar
                                @if ($isPage)</a>@else</button>@endif
                                <button type="submit" wire:loading.attr="disabled" wire:target="saveFamily"
                                    @disabled(! $selectedPensioner)
                                    class="min-h-11 w-full rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                                    <span wire:loading.remove wire:target="saveFamily">Guardar familiar</span>
                                    <span wire:loading wire:target="saveFamily">Guardando...</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>
            </section>
        </div>
    @endif
</div>

@script
    <script>
        Livewire.on('pensioner-beneficiary-created-cross-tab', (event) => {
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioner-beneficiary-list');
                channel.postMessage({ type: 'pensioner-beneficiary-created-cross-tab', message: event.message });
                channel.close();
            }
        });
    </script>
@endscript
