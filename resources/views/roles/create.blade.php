<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('/Roles/Nuevo') }}
        </h2>
    </x-slot>
    <div class="py-12">
        <livewire:roles.roles-create :initially-open="true" />
    </div>
</x-app-layout>
