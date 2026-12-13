<x-guest-layout>
    <div class="space-y-5">
        <div class="text-center space-y-1">
            <h1 class="text-xl font-extrabold text-slate-900" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                ¿Olvidaste tu contraseña?
            </h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Introduce tu correo electrónico y te enviaremos un enlace para crear una contraseña nueva.
            </p>
        </div>

        @if (session('status'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs sm:text-sm font-medium px-4 py-3 rounded-2xl">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Correo electrónico
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="tu@correo.com"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">

                @error('email')
                    <p class="text-xs font-medium text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-md shadow-blue-600/20 transition">
                Enviar enlace de recuperación
            </button>
        </form>

        <div class="pt-2 border-t border-slate-100 text-center">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition">
                ← Volver a iniciar sesión
            </a>
        </div>
    </div>
</x-guest-layout>
