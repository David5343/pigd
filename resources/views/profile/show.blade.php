<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Perfil
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            @php($profileUser = auth()->user())
            <section aria-labelledby="profile-details-title"
                class="overflow-hidden rounded-2xl border border-[#E7DFD9] bg-white shadow-sm">
                <header class="border-b border-[#E7DFD9] bg-[#F7F3EC] px-5 py-4 sm:px-7">
                    <h3 id="profile-details-title" class="text-lg font-semibold text-[#651F34]">
                        Información del perfil
                    </h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Datos asociados a tu cuenta.
                    </p>
                </header>
                @livewire('profile.update-profile-photo-form')
                <dl class="grid grid-cols-1 gap-5 px-5 py-6 sm:grid-cols-2 sm:px-7">
                    <div>
                        <dt class="text-sm font-medium text-slate-500">Nombre</dt>
                        <dd class="mt-1 break-words text-base font-semibold text-slate-900">
                            {{ $profileUser->name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-slate-500">Correo electrónico</dt>
                        <dd class="mt-1 break-words text-base font-semibold text-slate-900">
                            {{ $profileUser->email }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{--
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')
            @endif

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                @livewire('profile.update-password-form')
            @endif

            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                @livewire('profile.two-factor-authentication-form')
            @endif

            @livewire('profile.logout-other-browser-sessions-form')

            @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                @livewire('profile.delete-user-form')
            @endif
            --}}
        </div>
    </div>
</x-app-layout>
