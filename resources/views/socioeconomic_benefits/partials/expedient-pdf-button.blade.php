@php
    $iconOnly = $iconOnly ?? false;
    $filledIcon = $filledIcon ?? false;
    $pdfPermission = match ($type) {
        'insured' => 'socioeconomic-benefits.insureds.expedient.pdf',
        'beneficiary' => 'socioeconomic-benefits.beneficiaries.expedient.pdf',
        'pensioner' => 'socioeconomic-benefits.pensioners.expedient.pdf',
        'pensioner-beneficiary' => 'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf',
        default => null,
    };
@endphp

@if ($pdfPermission)
    @can($pdfPermission)
        <a href="{{ route('socioeconomic-benefits.expedients.pdf', [$type, $id]) }}"
            target="_blank" rel="noopener"
        title="Imprimir expediente"
        aria-label="Imprimir expediente electrónico"
        class="inline-flex items-center {{ $iconOnly
            ? ($filledIcon
                ? 'justify-center rounded-lg border border-[#651F34] bg-[#651F34] p-2 text-white shadow-sm hover:bg-[#501729]'
                : 'justify-center rounded-lg border border-[#E7DFD9] bg-white p-2 text-[#651F34] shadow-sm hover:border-[#651F34] hover:bg-[#F7F3EC]')
            : 'gap-2 rounded-md border border-[#651F34] bg-[#651F34] px-3 py-2 text-sm font-semibold text-white hover:bg-[#501729]' }} transition focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6.75 8.25V3.75h10.5v4.5m-10.5 9H5.25A2.25 2.25 0 0 1 3 15v-4.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 10.5V15a2.25 2.25 0 0 1-2.25 2.25h-1.5m-10.5 0v4.5h10.5v-4.5m-10.5 0h10.5m-10.5-6h.008v.008H8.25v-.008Z" />
            </svg>
            <span class="{{ $iconOnly ? 'sr-only' : '' }}">Imprimir expediente</span>
        </a>
    @endcan
@endif
