<x-guest-layout>
    <main class="institutional-notice-backdrop flex min-h-screen items-center justify-center bg-slate-900/60 p-4 sm:p-6">
        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="institutional-notice-title"
            aria-describedby="institutional-notice-description"
            class="institutional-notice-dialog flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <header class="border-b border-[#E7DFD9] border-t-4 border-t-[#651F34] bg-[#F7F3EC] px-5 py-4 sm:px-7">
                <h1 id="institutional-notice-title" class="text-lg font-bold text-[#651F34] sm:text-xl">
                    Aviso de uso institucional, responsabilidad y confidencialidad de la información
                </h1>
                <p id="institutional-notice-description" class="mt-2 text-sm text-slate-600">
                    Para continuar al sistema, lee el aviso y confirma tu aceptación.
                </p>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-7">
                <div class="institutional-notice-content prose prose-slate max-w-none">
                    @include('institutional-notice.partials.content')
                </div>
            </div>

            <footer class="border-t border-[#E7DFD9] bg-[#F7F3EC] px-5 py-4 sm:px-7">
                <form method="POST" action="{{ route('institutional-notice.accept') }}">
                    @csrf

                    <label for="accepted" class="flex cursor-pointer items-start gap-3 text-sm text-slate-700">
                        <input
                            id="accepted"
                            name="accepted"
                            type="checkbox"
                            value="1"
                            required
                            @checked(old('accepted'))
                            class="mt-0.5 rounded border-[#D9CBC5] accent-[#651F34] shadow-sm focus:ring-[#651F34]"
                        >
                        <span>
                            He leído y acepto el Aviso de uso institucional, responsabilidad y confidencialidad de la información.
                        </span>
                    </label>

                    @error('accepted')
                        <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                    @enderror

                    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="submit"
                            class="inline-flex justify-center rounded-lg bg-[#651F34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4F1728] focus:outline-none focus:ring-2 focus:ring-[#651F34] focus:ring-offset-2"
                        >
                            Acepto y continuar
                        </button>
                    </div>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-3 flex justify-end">
                    @csrf
                    <button
                        type="submit"
                        class="text-sm font-medium text-[#651F34] underline decoration-[#D9CBC5] underline-offset-4 hover:text-[#4F1728]"
                    >
                        Cerrar sesión
                    </button>
                </form>
            </footer>
        </section>
    </main>
</x-guest-layout>
