<x-guest-layout>
    <main class="flex min-h-screen items-center justify-center bg-slate-900/60 p-4 sm:p-6">
        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="institutional-notice-title"
            aria-describedby="institutional-notice-description"
            class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <header class="border-b border-slate-200 px-5 py-4 sm:px-7">
                <h1 id="institutional-notice-title" class="text-lg font-bold text-slate-900 sm:text-xl">
                    Aviso de uso institucional, responsabilidad y confidencialidad de la información
                </h1>
                <p id="institutional-notice-description" class="mt-2 text-sm text-slate-600">
                    Para continuar al sistema, lee el aviso y confirma tu aceptación.
                </p>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-7">
                <div class="prose prose-slate max-w-none">
                    @include('institutional-notice.partials.content')
                </div>
            </div>

            <footer class="border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-7">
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
                            class="mt-0.5 rounded border-slate-300 text-teal-700 shadow-sm focus:ring-teal-600"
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
                            class="inline-flex justify-center rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-600 focus:ring-offset-2"
                        >
                            Acepto y continuar
                        </button>
                    </div>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-3 flex justify-end">
                    @csrf
                    <button
                        type="submit"
                        class="text-sm font-medium text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900"
                    >
                        Cerrar sesión
                    </button>
                </form>
            </footer>
        </section>
    </main>
</x-guest-layout>
