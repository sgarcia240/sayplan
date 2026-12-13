<x-guest-layout>
    <div class="space-y-5">
        <div class="text-center space-y-1">
            <h1 class="text-xl font-extrabold text-slate-900" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                Restablecer contraseña
            </h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Elige una nueva contraseña segura para tu cuenta de SayPlan.
            </p>
        </div>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Correo electrónico
                </label>
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                @error('email')
                    <p class="text-xs font-medium text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Nueva contraseña
                </label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    placeholder="Mínimo 8 caracteres"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                @error('password')
                    <p class="text-xs font-medium text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Confirmar nueva contraseña
                </label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    placeholder="Repite la contraseña"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                @error('password_confirmation')
                    <p class="text-xs font-medium text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-md shadow-blue-600/20 transition">
                Guardar nueva contraseña
            </button>
        </form>
    </div>
</x-guest-layout>
