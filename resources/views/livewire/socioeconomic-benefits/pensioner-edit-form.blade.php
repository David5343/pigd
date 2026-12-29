<div>
    @if ($isOpen)
        @if ($isPage)
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioners.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a pensionados</a>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="close" @endunless
            role="dialog" aria-modal="true" aria-labelledby="edit-pensioner-modal-title"
            class="{{ $isPage ? 'mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[100] overflow-y-auto bg-slate-950/60 p-2 sm:p-5' }}">
            <section
                class="mx-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl {{ $isPage ? '' : 'my-2 max-h-[calc(100dvh-1rem)] sm:max-h-[calc(100dvh-2.5rem)]' }}">
                <header
                    class="flex shrink-0 items-center justify-between gap-3 border-b border-[#E7DFD9] bg-white px-4 py-3 sm:px-7 sm:py-4">
                    <div class="min-w-0">
                        <h2 id="edit-pensioner-modal-title" class="text-lg font-semibold text-[#651F34]">
                            Editar pensionado
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            NOI {{ $pensionerData['noi_number'] ?: 'no disponible' }}
                            <span class="mx-1 text-slate-400">·</span>
                            Estatus actual: {{ $pensionerData['status'] ?: 'No disponible' }} (se conserva).
                        </p>
                    </div>
                    @unless ($isPage)
                    <button type="button" wire:click="close" aria-label="Cerrar formulario"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                    @endunless
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    <form id="pensioner-edit-form" class="space-y-6" wire:submit.prevent="savePensioner">
                        @error('save')
                            <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                                role="alert">
                                {{ $message }}
                            </p>
                        @enderror

                        <section aria-labelledby="pensioner-pension-data-heading">
                            <h3 id="pensioner-pension-data-heading"
                                class="mb-4 border-b border-[#E7DFD9] pb-2 text-lg font-semibold text-[#651F34]">
                                Datos de pensión
                            </h3>
                            {{-- Campos cortos usan grow-0; selectores y texto largo crecen. Ajusta basis-* para cambiar el ancho base. --}}
                            <div class="flex flex-wrap items-start gap-4">
                                <div class="flex min-w-0 grow-0 basis-[11rem] flex-col">
                                    <label for="edit-pensioner-noi" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Número de pensión (NOI)
                                    </label>
                                    <input id="edit-pensioner-noi" type="text" maxlength="15"
                                        wire:model.blur="pensionerForm.noi_number" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('pensionerForm.noi_number')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[7rem] flex-col">
                                    <label for="edit-pensioner-file-number" class="mb-1 block text-sm font-medium text-gray-700">
                                        Folio de afiliación
                                    </label>
                                    <input id="edit-pensioner-file-number" type="text" maxlength="10"
                                        wire:model="pensionerForm.file_number"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[13rem] flex-col">
                                    <label for="edit-pensioner-start-date" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Fecha de inicio de pensión
                                    </label>
                                    <input id="edit-pensioner-start-date" type="date"
                                        wire:model.blur="pensionerForm.start_date" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('pensionerForm.start_date')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[20rem] flex-col">
                                    <label for="edit-pensioner-type" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Tipo de pensión
                                    </label>
                                    <select id="edit-pensioner-type" wire:model.live="pensionerForm.pension_types_id"
                                        required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona un tipo...</option>
                                        @foreach ($pensionTypes as $pensionType)
                                            <option value="{{ $pensionType->id }}">{{ $pensionType->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('pensionerForm.pension_types_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[12rem] flex-col">
                                    <label for="edit-pensioner-work-risk"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        @if ($isWorkRiskPensionType)
                                            * Tipo de riesgo de trabajo
                                        @else
                                            Tipo de riesgo de trabajo
                                        @endif
                                    </label>
                                    <select id="edit-pensioner-work-risk" wire:model.live="pensionerForm.work_risks_id"
                                        wire:key="edit-pensioner-work-risk-{{ $pensionerForm['pension_types_id'] ?: 'none' }}"
                                        @disabled(! $isWorkRiskPensionType || $workRisks->isEmpty())
                                        @required($isWorkRiskPensionType)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                        <option value="">
                                            @if (blank($pensionerForm['pension_types_id']))
                                                Primero selecciona un tipo de pensión...
                                            @elseif (! $isWorkRiskPensionType)
                                                No aplica para este tipo de pensión...
                                            @elseif ($workRisks->isEmpty())
                                                No hay tipos de riesgo activos...
                                            @else
                                                Selecciona un tipo de riesgo...
                                            @endif
                                        </option>
                                        @foreach ($workRisks as $workRisk)
                                            <option value="{{ $workRisk->id }}">{{ $workRisk->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('pensionerForm.work_risks_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[28rem] flex-col">
                                    <label for="edit-pensioner-subdependency" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Adscripción
                                    </label>
                                    <select id="edit-pensioner-subdependency" wire:model.live="pensionerForm.subdependency_id"
                                        required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona una adscripción...</option>
                                        @foreach ($subdependencies as $subdependency)
                                            <option value="{{ $subdependency->id }}">{{ $subdependency->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('pensionerForm.subdependency_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 basis-full flex-col">
                                    <label for="edit-pensioner-observations"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Observaciones
                                    </label>
                                    <textarea id="edit-pensioner-observations" rows="3" maxlength="250"
                                        wire:model="pensionerForm.observations"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                            </div>
                        </section>

                        <section aria-labelledby="pensioner-personal-data-heading">
                            <h3 id="pensioner-personal-data-heading"
                                class="mb-4 border-b border-[#E7DFD9] pb-2 text-lg font-semibold text-[#651F34]">
                                Datos personales
                            </h3>
                            <div class="flex flex-wrap items-start gap-4">
                                <div class="flex min-w-0 grow basis-[20rem] flex-col">
                                    <label for="edit-pensioner-name" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Nombre(s)
                                    </label>
                                    <input id="edit-pensioner-name" type="text" minlength="2" maxlength="30"
                                        wire:model.blur="pensionerForm.name" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('pensionerForm.name')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[17rem] flex-col">
                                    <label for="edit-pensioner-last-name-1"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        * Primer apellido
                                    </label>
                                    <input id="edit-pensioner-last-name-1" type="text" minlength="2" maxlength="20"
                                        wire:model.blur="pensionerForm.last_name_1"
                                        @disabled($sin_apellido_paterno) @required(! $sin_apellido_paterno)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                    @error('pensionerForm.last_name_1')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                    <label for="sin_apellido_paterno"
                                        class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="sin_apellido_paterno" type="checkbox"
                                            wire:model.live="sin_apellido_paterno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido paterno
                                    </label>
                                </div>
                                <div class="flex min-w-0 grow basis-[17rem] flex-col">
                                    <label for="edit-pensioner-last-name-2"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        * Segundo apellido
                                    </label>
                                    <input id="edit-pensioner-last-name-2" type="text" minlength="2" maxlength="20"
                                        wire:model.blur="pensionerForm.last_name_2"
                                        @disabled($sin_apellido_materno) @required(! $sin_apellido_materno)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                    @error('pensionerForm.last_name_2')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                    <label for="sin_apellido_materno"
                                        class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                        <input id="sin_apellido_materno" type="checkbox"
                                            wire:model.live="sin_apellido_materno"
                                            class="rounded border-[#D9CBC5] text-[#651F34] focus:ring-[#651F34]/20">
                                        Sin apellido materno
                                    </label>
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[13rem] flex-col">
                                    <label for="edit-pensioner-birthday"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Fecha de nacimiento
                                    </label>
                                    <input id="edit-pensioner-birthday" type="date" wire:model="pensionerForm.birthday"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[10rem] flex-col">
                                    <label for="edit-pensioner-sex" class="mb-1 block text-sm font-medium text-gray-700">
                                        Sexo
                                    </label>
                                    <select id="edit-pensioner-sex" wire:model="pensionerForm.sex"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona...</option>
                                        <option value="Hombre">Hombre</option>
                                        <option value="Mujer">Mujer</option>
                                    </select>
                                </div>
                                <div class="flex min-w-0 grow basis-[16rem] flex-col">
                                    <label for="edit-pensioner-marital-status"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Estado civil
                                    </label>
                                    <select id="edit-pensioner-marital-status" wire:model="pensionerForm.marital_status"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Elije...</option>
                                        <option>Soltero/a</option>
                                        <option>Casado/a</option>
                                        <option>Divorciado/a</option>
                                        <option>Separado/a en proceso Judicial</option>
                                        <option>Viudo/a</option>
                                        <option>Union Libre</option>
                                        <option>Concubinato</option>
                                    </select>
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[13rem] flex-col">
                                    <label for="edit-pensioner-rfc" class="mb-1 block text-sm font-medium text-gray-700">
                                        * RFC
                                    </label>
                                    <input id="edit-pensioner-rfc" type="text" maxlength="15"
                                        wire:model.blur="pensionerForm.rfc" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('pensionerForm.rfc')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[16rem] flex-col">
                                    <label for="edit-pensioner-curp" class="mb-1 block text-sm font-medium text-gray-700">
                                        CURP
                                    </label>
                                    <input id="edit-pensioner-curp" type="text" maxlength="20"
                                        wire:model="pensionerForm.curp"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('pensionerForm.curp')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </section>

                        <section aria-labelledby="pensioner-contact-heading">
                            <h3 id="pensioner-contact-heading"
                                class="mb-4 border-b border-[#E7DFD9] pb-2 text-lg font-semibold text-[#651F34]">
                                Contacto
                            </h3>
                            <div class="flex flex-wrap items-start gap-4">
                                <div class="flex min-w-0 grow-0 basis-[11rem] flex-col">
                                    <label for="edit-pensioner-phone" class="mb-1 block text-sm font-medium text-gray-700">
                                        Teléfono
                                    </label>
                                    <input id="edit-pensioner-phone" type="tel" maxlength="15"
                                        wire:model="pensionerForm.phone"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="edit-pensioner-email"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Correo electrónico
                                    </label>
                                    <input id="edit-pensioner-email" type="email" maxlength="255"
                                        wire:model="pensionerForm.email"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="edit-pensioner-state"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Estado
                                    </label>
                                    <select id="edit-pensioner-state" wire:model.live="state_id"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona un estado...</option>
                                        @foreach ($states as $state)
                                            <option value="{{ $state->id }}">{{ $state->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="edit-pensioner-county"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Municipio
                                    </label>
                                    <select id="edit-pensioner-county" wire:model="pensionerForm.county_id"
                                        wire:key="edit-pensioner-county-{{ $state_id ?: 'none' }}"
                                        @disabled(blank($state_id))
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                        <option value="">
                                            @if (blank($state_id))
                                                Primero selecciona un estado...
                                            @elseif ($counties->isEmpty())
                                                No hay municipios activos...
                                            @else
                                                Selecciona un municipio...
                                            @endif
                                        </option>
                                        @foreach ($counties as $county)
                                            <option value="{{ $county->id }}">{{ $county->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex min-w-0 basis-full flex-col">
                                    <label for="edit-pensioner-address"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Domicilio
                                    </label>
                                    <textarea id="edit-pensioner-address" rows="3" cols="3" maxlength="255"
                                        wire:model="pensionerForm.address"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                            </div>
                        </section>
                    </form>

                    <p class="mt-6 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600"
                        role="note">
                        El estatus, la fotografía y la firma se administran por separado y no cambiarán en esta edición.
                    </p>
                </div>

                <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-[#E7DFD9] bg-white px-4 py-3 sm:flex-row sm:justify-end sm:px-7 sm:py-4">
                    <button type="button" wire:click="close"
                        class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-sm font-semibold text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                        Cerrar
                    </button>
                    @can('socioeconomic-benefits.pensioners.update')
                        <button type="submit" form="pensioner-edit-form"
                            wire:loading.attr="disabled" wire:target="savePensioner"
                            class="min-h-11 w-full rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                            <span wire:loading.remove wire:target="savePensioner">Guardar cambios</span>
                            <span wire:loading wire:target="savePensioner">Guardando…</span>
                        </button>
                    @else
                        <p class="self-center text-sm text-slate-500">
                            No tienes permiso para actualizar este expediente.
                        </p>
                    @endcan
                </footer>
            </section>
        </div>
    @endif

    @if ($successMessage)
        <div class="fixed inset-0 z-[120] flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 backdrop-blur-sm sm:items-center sm:p-4"
            wire:click.self="dismissSuccessModal"
            x-on:keydown.escape.window="$wire.dismissSuccessModal()"
            role="dialog" aria-modal="true" aria-labelledby="pensioner-updated-title"
            aria-describedby="pensioner-updated-message">
            <section class="my-auto max-h-[calc(100dvh-1rem)] w-full max-w-md overflow-y-auto rounded-2xl border border-[#E7DFD9] bg-white shadow-2xl"
                x-on:click.stop="$event.stopPropagation()">
                <div class="h-2 bg-[#651F34]"></div>
                <div class="p-4 text-center sm:p-8">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" class="h-9 w-9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5" />
                        </svg>
                    </div>
                    <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-[#8A6670]">
                        Prestaciones Socioeconómicas
                    </p>
                    <h2 id="pensioner-updated-title" class="mt-2 text-2xl font-bold text-[#651F34]">
                        {{ $successTitle }}
                    </h2>
                    <p id="pensioner-updated-message" class="mt-3 text-sm leading-6 text-slate-600">
                        {{ $successMessage }}
                    </p>
                    <button type="button" wire:click="dismissSuccessModal"
                        class="mt-7 inline-flex w-full items-center justify-center rounded-lg bg-[#651F34] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 sm:w-auto sm:min-w-36">
                        Continuar
                    </button>
                </div>
            </section>
        </div>
    @endif
</div>

@script
    <script>
        Livewire.on('pensioner-updated-cross-tab', (event) => {
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioners-list');
                channel.postMessage({ type: 'pensioner-updated-cross-tab', message: event.message });
                channel.close();
            }
        });
    </script>
@endscript
