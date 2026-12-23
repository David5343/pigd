<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('/Administración de  Roles y Permisos del Sistema.') }}
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <livewire:roles.manage-roles />
        </div>
    </div>
</x-app-layout>
