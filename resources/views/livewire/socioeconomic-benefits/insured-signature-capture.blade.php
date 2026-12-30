<div>
    @if ($isOpen && $titular)
        @include('livewire.socioeconomic-benefits.partials.signature-capture', [
            'record' => $titular,
            'prefix' => 'insured',
            'identifier' => 'Folio '.($titular['file_number'] ?: 'no disponible'),
            'listing' => route('socioeconomic-benefits.insureds.index'),
            'backLabel' => 'Regresar a titulares',
        ])
    @endif
</div>
