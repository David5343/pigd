<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Prestaciones SocioEconómicas/Afiliación/Reportes') }}
        </h2>
    </x-slot>

    <div class="space-y-8 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('socioeconomic_benefits.reports.partials.dashboard-charts')
        </div>

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-xl bg-white shadow-xl">
                <livewire:socioeconomic-benefits.reports-menu />
            </div>
        </div>
    </div>
</x-app-layout>
