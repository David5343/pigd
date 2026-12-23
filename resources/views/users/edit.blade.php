<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Usuarios / Editar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="overflow-hidden rounded-xl bg-white shadow-xl">
            <livewire:users.users-edit :initial-user-id="$user->id" />
        </div>
    </div>
</x-app-layout>
