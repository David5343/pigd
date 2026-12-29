<div>
    @if ($isPage && $successMessage)
        <div class="mx-auto max-w-5xl px-4 pt-6 sm:px-6 lg:px-8">
            <a href="{{ route('socioeconomic-benefits.pensioners.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a pensionados</a>
            <div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                <strong>{{ $successTitle }}.</strong> {{ $successMessage }}
            </div>
        </div>
    @endif
    @if ($isOpen)
        @if ($isPage)
            <div class="mx-auto max-w-5xl px-4 pt-6 sm:px-6 lg:px-8">
                <a href="{{ route('socioeconomic-benefits.pensioners.index') }}" class="font-semibold text-[#651F34] hover:underline">← Regresar a pensionados</a>
                <h1 class="mt-3 text-2xl font-bold text-[#651F34]">Nuevo pensionado</h1>
                <p class="mt-1 text-sm text-slate-600">Selecciona el origen para buscar un registro elegible y precargar sus datos.</p>
            </div>
        @endif
        <div @unless ($isPage) wire:click.self="close" wire:keydown.escape.window="close" @endunless
            role="dialog" aria-modal="true" aria-labelledby="create-pensioner-modal-title"
            class="{{ $isPage ? 'mx-auto max-w-5xl px-4 py-4 sm:px-6 lg:px-8' : 'fixed inset-0 z-[100] overflow-y-auto bg-slate-950/60 p-2 sm:p-5' }}">
            <section
                class="mx-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#E7DFD9] bg-[#F7F3EC] shadow-2xl {{ $isPage ? '' : 'my-2 max-h-[calc(100dvh-1rem)] sm:max-h-[calc(100dvh-2.5rem)]' }}">
                <header
                    class="flex shrink-0 items-center justify-between gap-3 border-b border-[#E7DFD9] bg-white px-4 py-3 sm:px-7 sm:py-4">
                    <div class="min-w-0">
                        <h2 id="create-pensioner-modal-title" class="text-lg font-semibold text-[#651F34]">
                            Nuevo pensionado
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Selecciona el origen para buscar un registro elegible y precargar sus datos.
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
                    <form id="pensioner-create-form" class="space-y-6" wire:submit.prevent="savePensioner">
                        @error('save')
                            <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                                role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                        <section aria-labelledby="pensioner-source-heading"
                            class="rounded-xl border border-[#E7DFD9] bg-white p-4 sm:p-5">
                            <h3 id="pensioner-source-heading"
                                class="mb-3 text-base font-semibold text-[#651F34]">
                                Origen del pensionado
                            </h3>
                            <fieldset>
                                <legend class="mb-2 text-sm font-medium text-gray-700">
                                    Selecciona dónde buscar el origen:
                                </legend>
                                <div class="flex flex-wrap gap-x-6 gap-y-2">
                                    <label for="pensioner-source-titular"
                                        class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-800">
                                        <input id="pensioner-source-titular" type="checkbox"
                                            wire:model.live="isTitular"
                                            class="h-4 w-4 rounded border-[#D9CBC5] text-[#651F34] focus:ring-2 focus:ring-[#651F34]/20">
                                        Titular
                                    </label>
                                    <label for="pensioner-source-family"
                                        class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-800">
                                        <input id="pensioner-source-family" type="checkbox"
                                            wire:model.live="isFamiliar"
                                            class="h-4 w-4 rounded border-[#D9CBC5] text-[#651F34] focus:ring-2 focus:ring-[#651F34]/20">
                                        Familiar
                                    </label>
                                </div>
                            </fieldset>
                            <p class="mt-2 text-sm text-slate-600">
                                @if ($isTitular)
                                    Se buscarán titulares con afiliación en Baja.
                                @elseif ($isFamiliar)
                                    Se buscarán familiares en Baja, vinculados a un titular también en Baja.
                                @else
                                    Selecciona Titular o Familiar para habilitar la búsqueda.
                                @endif
                            </p>

                            @if ($selectedSource)
                                <div
                                    class="mt-4 flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">
                                            Registro seleccionado · {{ $selectedSource['source_type'] }}
                                        </p>
                                        <p class="mt-1 font-semibold text-gray-900">
                                            {{ $selectedSource['name'] ?: 'Nombre no disponible' }}
                                        </p>
                                        @if ($selectedSource['holder_name'])
                                            <p class="mt-1 text-sm text-slate-700">
                                                Titular relacionado: {{ $selectedSource['holder_name'] }}
                                            </p>
                                        @endif
                                        <p class="mt-1 text-xs text-slate-600">
                                            Folio de origen: {{ $selectedSource['folio'] }}
                                            @if ($selectedSource['employee_number'])
                                                · {{ $selectedSource['employee_number'] }}
                                            @endif
                                        </p>
                                    </div>
                                    <button type="button" wire:click="clearSourceSelection"
                                        class="inline-flex shrink-0 items-center justify-center rounded-lg border border-[#E7DFD9] bg-white px-4 py-2 text-sm font-semibold text-[#651F34] shadow-sm transition hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34]">
                                        Cambiar registro
                                    </button>
                                </div>
                            @else
                                <div class="mt-4">
                                    <label for="pensioner-source-search"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        {{ $isTitular ? 'Buscar titular/trabajador' : 'Buscar familiar o titular relacionado' }}
                                    </label>
                                    <input id="pensioner-source-search" type="search"
                                        wire:model.live.debounce.300ms="sourceSearch"
                                        @disabled(! $hasSourceTypeSelected)
                                        placeholder="{{ $isTitular
                                            ? 'Folio, número de empleado, nombre, RFC o CURP'
                                            : ($isFamiliar
                                                ? 'Folio familiar, nombre, RFC, CURP o datos del titular'
                                                : 'Elige Titular o Familiar para buscar') }}"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2.5 text-sm text-gray-900 placeholder:text-slate-500 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                    <p class="mt-1 text-xs text-slate-500">
                                        @if ($isTitular || $isFamiliar)
                                            Solo se muestran registros con estatus Baja. Baja por aplicar no es elegible.
                                        @else
                                            La búsqueda permanecerá bloqueada hasta elegir el origen.
                                        @endif
                                    </p>
                                    <div wire:loading.delay wire:target="sourceSearch"
                                        class="mt-2 text-sm text-slate-500" role="status">
                                        Buscando registros elegibles…
                                    </div>

                                    @if ($hasSourceTypeSelected && mb_strlen(trim($sourceSearch)) >= 2)
                                        <div class="mt-3 space-y-2" role="list"
                                            aria-label="Resultados de búsqueda de origen">
                                            @forelse ($sourceResults as $sourceResult)
                                                <div wire:key="pensioner-source-{{ $isTitular ? 'insured' : 'beneficiary' }}-{{ $sourceResult['id'] }}"
                                                    class="flex flex-col gap-3 rounded-lg border border-[#E7DFD9] bg-[#F7F3EC] p-3 sm:flex-row sm:items-center sm:justify-between">
                                                    <div class="min-w-0 text-sm">
                                                        <p class="font-semibold text-gray-900">
                                                            {{ $sourceResult['name'] ?: 'Nombre no disponible' }}
                                                        </p>
                                                        @if ($isFamiliar && $sourceResult['holder_name'])
                                                            <p class="mt-0.5 text-slate-600">
                                                                Titular: {{ $sourceResult['holder_name'] }}
                                                            </p>
                                                        @endif
                                                        <p class="mt-0.5 text-xs text-slate-600">
                                                            {{ $isTitular ? 'Folio de afiliación' : 'Folio familiar' }}:
                                                            {{ $sourceResult['folio'] }}
                                                            @if ($sourceResult['secondary'])
                                                                · {{ $sourceResult['secondary'] }}
                                                            @endif
                                                        </p>
                                                        <p class="mt-0.5 text-xs text-slate-600">
                                                            RFC: {{ $sourceResult['rfc'] ?: '—' }}
                                                            <span class="mx-1">·</span>
                                                            CURP: {{ $sourceResult['curp'] ?: '—' }}
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="selectSource({{ $sourceResult['id'] }})"
                                                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-[#651F34] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2">
                                                        Seleccionar
                                                    </button>
                                                </div>
                                            @empty
                                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                                    No se encontraron registros en Baja que coincidan con la búsqueda.
                                                </p>
                                            @endforelse
                                        </div>
                                    @endif
                                </div>
                            @endif
                            @error('sourceSearch')
                                <p class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                                    role="alert">
                                    {{ $message }}
                                </p>
                            @enderror
                        </section>

                        <section aria-labelledby="pensioner-pension-data-heading">
                            <h3 id="pensioner-pension-data-heading"
                                class="mb-4 border-b border-[#E7DFD9] pb-2 text-lg font-semibold text-[#651F34]">
                                Datos de pensión
                            </h3>
                            {{-- Campos cortos usan grow-0; selectores y texto largo crecen. Ajusta basis-* para cambiar el ancho base. --}}
                            <div class="flex flex-wrap items-start gap-4">
                                <div class="flex min-w-0 grow-0 basis-[11rem] flex-col">
                                    <label for="new-pensioner-noi" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Número de pensión (NOI)
                                    </label>
                                    <input id="new-pensioner-noi" type="text" maxlength="15"
                                        wire:model.blur="newPensioner.noi_number" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('newPensioner.noi_number')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[7rem] flex-col">
                                    <label for="new-pensioner-file-number" class="mb-1 block text-sm font-medium text-gray-700">
                                        Folio de afiliación
                                    </label>
                                    <input id="new-pensioner-file-number" type="text" maxlength="10"
                                        wire:model="newPensioner.file_number"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @if ($isFamiliar)
                                        <span class="mt-1 text-xs text-slate-500">
                                            Se precarga desde el folio del familiar y puedes editarlo.
                                        </span>
                                    @elseif (! $isTitular)
                                        <span class="mt-1 text-xs text-slate-500">
                                            Puedes capturarlo o selecciona un origen para precargarlo.
                                        </span>
                                    @endif
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[13rem] flex-col">
                                    <label for="new-pensioner-start-date" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Fecha de inicio de pensión
                                    </label>
                                    <input id="new-pensioner-start-date" type="date"
                                        wire:model.blur="newPensioner.start_date" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('newPensioner.start_date')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[20rem] flex-col">
                                    <label for="new-pensioner-type" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Tipo de pensión
                                    </label>
                                    <select id="new-pensioner-type" wire:model.live="newPensioner.pension_types_id"
                                        required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona un tipo...</option>
                                        @foreach ($pensionTypes as $pensionType)
                                            <option value="{{ $pensionType->id }}">{{ $pensionType->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('newPensioner.pension_types_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[12rem] flex-col">
                                    <label for="new-pensioner-work-risk"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        @if ($isWorkRiskPensionType)
                                            * Tipo de riesgo de trabajo
                                        @else
                                            Tipo de riesgo de trabajo
                                        @endif
                                    </label>
                                    <select id="new-pensioner-work-risk" wire:model.live="newPensioner.work_risks_id"
                                        wire:key="new-pensioner-work-risk-{{ $newPensioner['pension_types_id'] ?: 'none' }}"
                                        @disabled(! $isWorkRiskPensionType || $workRisks->isEmpty())
                                        @required($isWorkRiskPensionType)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                        <option value="">
                                            @if (blank($newPensioner['pension_types_id']))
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
                                    @error('newPensioner.work_risks_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[28rem] flex-col">
                                    <label for="new-pensioner-subdependency" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Adscripción
                                    </label>
                                    <select id="new-pensioner-subdependency" wire:model.live="newPensioner.subdependency_id"
                                        @disabled(! $isTitular)
                                        @required($isTitular)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                        <option value="">Selecciona una adscripción...</option>
                                        @foreach ($subdependencies as $subdependency)
                                            <option value="{{ $subdependency->id }}">{{ $subdependency->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('newPensioner.subdependency_id')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                    @if ($isFamiliar)
                                        <span class="mt-1 text-xs text-slate-500">
                                            Se precarga desde la adscripción del titular relacionado.
                                        </span>
                                        @if ($selectedSource && blank($newPensioner['subdependency_id']))
                                            <span class="mt-1 text-sm text-red-600">
                                                El titular relacionado no tiene adscripción; debe corregirse su expediente.
                                            </span>
                                        @endif
                                    @elseif (! $isTitular)
                                        <span class="mt-1 text-xs text-slate-500">
                                            Selecciona un origen para cargar la adscripción.
                                        </span>
                                    @endif
                                </div>
                                <div class="flex min-w-0 basis-full flex-col">
                                    <label for="new-pensioner-observations"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Observaciones
                                    </label>
                                    <textarea id="new-pensioner-observations" rows="3" maxlength="250"
                                        wire:model="newPensioner.observations"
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
                                    <label for="new-pensioner-name" class="mb-1 block text-sm font-medium text-gray-700">
                                        * Nombre(s)
                                    </label>
                                    <input id="new-pensioner-name" type="text" minlength="2" maxlength="30"
                                        wire:model.blur="newPensioner.name" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('newPensioner.name')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow basis-[17rem] flex-col">
                                    <label for="new-pensioner-last-name-1"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        * Primer apellido
                                    </label>
                                    <input id="new-pensioner-last-name-1" type="text" minlength="2" maxlength="20"
                                        wire:model.blur="newPensioner.last_name_1"
                                        @disabled($sin_apellido_paterno) @required(! $sin_apellido_paterno)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                    @error('newPensioner.last_name_1')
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
                                    <label for="new-pensioner-last-name-2"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        * Segundo apellido
                                    </label>
                                    <input id="new-pensioner-last-name-2" type="text" minlength="2" maxlength="20"
                                        wire:model.blur="newPensioner.last_name_2"
                                        @disabled($sin_apellido_materno) @required(! $sin_apellido_materno)
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20 disabled:cursor-not-allowed disabled:bg-[#F7F3EC] disabled:text-slate-500">
                                    @error('newPensioner.last_name_2')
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
                                    <label for="new-pensioner-birthday"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Fecha de nacimiento
                                    </label>
                                    <input id="new-pensioner-birthday" type="date" wire:model="newPensioner.birthday"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[10rem] flex-col">
                                    <label for="new-pensioner-sex" class="mb-1 block text-sm font-medium text-gray-700">
                                        Sexo
                                    </label>
                                    <select id="new-pensioner-sex" wire:model="newPensioner.sex"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona...</option>
                                        <option value="Hombre">Hombre</option>
                                        <option value="Mujer">Mujer</option>
                                    </select>
                                </div>
                                <div class="flex min-w-0 grow basis-[16rem] flex-col">
                                    <label for="new-pensioner-marital-status"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Estado civil
                                    </label>
                                    <select id="new-pensioner-marital-status" wire:model="newPensioner.marital_status"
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
                                    <label for="new-pensioner-rfc" class="mb-1 block text-sm font-medium text-gray-700">
                                        * RFC
                                    </label>
                                    <input id="new-pensioner-rfc" type="text" maxlength="15"
                                        wire:model.blur="newPensioner.rfc" required
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('newPensioner.rfc')
                                        <span class="mt-1 text-sm text-red-600">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex min-w-0 grow-0 basis-[16rem] flex-col">
                                    <label for="new-pensioner-curp" class="mb-1 block text-sm font-medium text-gray-700">
                                        CURP
                                    </label>
                                    <input id="new-pensioner-curp" type="text" maxlength="20"
                                        wire:model="newPensioner.curp"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 uppercase focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                    @error('newPensioner.curp')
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
                                    <label for="new-pensioner-phone" class="mb-1 block text-sm font-medium text-gray-700">
                                        Teléfono
                                    </label>
                                    <input id="new-pensioner-phone" type="tel" maxlength="15"
                                        wire:model="newPensioner.phone"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="new-pensioner-email"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Correo electrónico
                                    </label>
                                    <input id="new-pensioner-email" type="email" maxlength="255"
                                        wire:model="newPensioner.email"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="new-pensioner-state"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Estado
                                    </label>
                                    <select id="new-pensioner-state" wire:model.live="state_id"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20">
                                        <option value="">Selecciona un estado...</option>
                                        @foreach ($states as $state)
                                            <option value="{{ $state->id }}">{{ $state->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex min-w-0 grow basis-[22rem] flex-col">
                                    <label for="new-pensioner-county"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Municipio
                                    </label>
                                    <select id="new-pensioner-county" wire:model="newPensioner.county_id"
                                        wire:key="new-pensioner-county-{{ $state_id ?: 'none' }}"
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
                                    <label for="new-pensioner-address"
                                        class="mb-1 block text-sm font-medium text-gray-700">
                                        Domicilio
                                    </label>
                                    <textarea id="new-pensioner-address" rows="3" cols="3" maxlength="255"
                                        wire:model="newPensioner.address"
                                        class="w-full rounded-lg border border-[#D9CBC5] bg-white px-3 py-2 text-gray-900 focus:border-[#651F34] focus:outline-none focus:ring-2 focus:ring-[#651F34]/20"></textarea>
                                </div>
                            </div>
                        </section>
                    </form>

                    <p class="mt-6 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600"
                        role="note">
                        Verifica los datos y la procedencia antes de registrar al pensionado.
                    </p>
                </div>

                <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-[#E7DFD9] bg-white px-4 py-3 sm:flex-row sm:justify-end sm:px-7 sm:py-4">
                    @if ($isPage)
                    <a href="{{ route('socioeconomic-benefits.pensioners.index') }}"
                        class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-center text-sm font-semibold text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                    @else
                    <button type="button" wire:click="close"
                        class="min-h-11 w-full rounded-lg border border-[#E7DFD9] bg-white px-5 py-2.5 text-sm font-semibold text-[#651F34] shadow-sm transition hover:border-[#651F34] hover:bg-[#F7F3EC] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-1 sm:w-auto">
                    @endif
                        Cerrar
                    @if ($isPage)</a>@else</button>@endif
                    <button type="submit" form="pensioner-create-form"
                        wire:loading.attr="disabled" wire:target="savePensioner"
                        class="min-h-11 w-full rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                        <span wire:loading.remove wire:target="savePensioner">Guardar pensionado</span>
                        <span wire:loading wire:target="savePensioner">Guardando…</span>
                    </button>
                </footer>
            </section>
        </div>
    @endif

    @if ($successMessage && ! $isPage)
        <div class="fixed inset-0 z-[120] flex items-start justify-center overflow-y-auto bg-slate-950/60 p-2 backdrop-blur-sm sm:items-center sm:p-4"
            wire:click.self="dismissSuccessModal"
            x-on:keydown.escape.window="$wire.dismissSuccessModal()"
            role="dialog" aria-modal="true" aria-labelledby="pensioner-created-title"
            aria-describedby="pensioner-created-message">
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
                    <h2 id="pensioner-created-title" class="mt-2 text-2xl font-bold text-[#651F34]">
                        {{ $successTitle }}
                    </h2>
                    <p id="pensioner-created-message" class="mt-3 text-sm leading-6 text-slate-600">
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
        Livewire.on('pensioner-created-cross-tab', (event) => {
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('pigd-pensioners-list');
                channel.postMessage({ type: 'pensioner-created-cross-tab', message: event.message });
                channel.close();
            }
        });
    </script>
@endscript
