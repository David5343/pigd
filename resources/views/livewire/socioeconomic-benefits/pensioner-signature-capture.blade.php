<div>
    @if ($isOpen && $pensioner)
        @include('livewire.socioeconomic-benefits.partials.signature-capture', [
            'record' => $pensioner,
            'prefix' => 'pensioner',
            'identifier' => 'NOI '.($pensioner['noi_number'] ?: 'no disponible'),
            'listing' => route('socioeconomic-benefits.pensioners.index'),
            'backLabel' => 'Regresar a pensionados',
        ])
    @endif
</div>
