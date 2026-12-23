<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Roles / Editar') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <livewire:roles.roles-edit :initial-role-id="$roleId" />
    </div>
</x-app-layout>
