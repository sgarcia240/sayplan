<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SayPlan — Tu agenda compartida por voz</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563eb'/%3E%3Cpath fill='none' stroke='%23ffffff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round' d='M16 23a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M16 19.75a3 3 0 01-3-3V8.5a3 3 0 116 0v8.25a3 3 0 01-3 3z'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- PWA Meta Tags -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#2563EB">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SayPlan">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <!-- Open Graph (Vista previa al compartir por WhatsApp / Telegram) -->
    <meta property="og:title" content="SayPlan — Tu agenda y listas compartidas por voz">
    <meta property="og:description" content="Dilo en voz alta y ya está agendado. Crea eventos, listas de compra y avisos para tu familia o pareja en 3 segundos.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('icons/icon-512.png') }}">

    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased"
      x-data="{ mode: '{{ request('code') || $errors->has('name') || $errors->has('password_confirmation') || $errors->has('access_code') ? 'register' : 'login' }}' }">

    <div class="min-h-screen flex flex-col lg:flex-row">
        
        <!-- PANEL IZQUIERDO: Branding + Demo Visual Voice-First -->
        <div class="lg:w-1/2 bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 text-white p-8 sm:p-12 lg:p-16 flex flex-col justify-between relative overflow-hidden">
            
            <!-- Efectos de luz de fondo -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Logo SayPlan -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-600/30">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                    </svg>
                </div>
                <span class="font-display font-extrabold text-2xl tracking-tight">SayPlan</span>
            </div>

            <!-- Propuesta de valor + Tarjeta interactiva de ejemplo -->
            <div class="relative z-10 my-12 lg:my-0 space-y-8 max-w-lg">
                <div class="space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-medium text-blue-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Acceso privado por invitación
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.12]">
                        Dilo en voz alta. <br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-300">Ya está agendado.</span>
                    </h1>
                    <p class="text-slate-300 text-base sm:text-lg leading-relaxed">
                        Olvídate de rellenar formularios eternos. Graba una nota rápida de 3 segundos y SayPlan crea eventos, listas de compra y avisos para toda tu familia o pareja.
                    </p>
                </div>

                <!-- Simulación visual de Voz -> Evento -->
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-5 space-y-4 shadow-2xl">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-rose-500/20 border border-rose-400/40 flex items-center justify-center shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                        </div>
                        <p class="text-sm italic text-blue-100">
                            "Cena este viernes a las 21:00 en La Tagliatella con Carlos y Marta"
                        </p>
                    </div>

                    <div class="border-t border-white/10 pt-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-500/20 border border-blue-400/30 flex flex-col items-center justify-center text-xs font-bold text-blue-200">
                                <span>VIE</span>
                                <span class="text-sm text-white">21:00</span>
                            </div>
                            <div>
                                <p class="font-display font-bold text-sm text-white">Cena con Carlos y Marta</p>
                                <p class="text-xs text-slate-300">📍 La Tagliatella · Calendario Compartido</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            Listo
                        </span>
                    </div>
                </div>
            </div>

            <!-- Pie del panel izquierdo -->
            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400">
                <span>Sincronizado con Google Calendar & iCal</span>
                <span>&copy; {{ date('Y') }} SayPlan</span>
            </div>
        </div>

        <!-- PANEL DERECHO: Formulario Split-Screen (Login / Registro) -->
        <div class="lg:w-1/2 flex items-center justify-center p-6 sm:p-12 lg:p-16 bg-white">
            <div class="w-full max-w-md space-y-8">
                
                <!-- Cabecera del formulario -->
                <div class="space-y-2">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900" x-text="mode === 'login' ? 'Bienvenido de nuevo' : 'Crea tu espacio en SayPlan'"></h2>
                    <p class="text-sm text-slate-500" x-text="mode === 'login' ? 'Accede a tus calendarios compartidos y notas de voz.' : 'Necesitas un código de acceso para registrar una cuenta nueva.'"></p>
                </div>

                <!-- Selector de pestañas Login / Registro -->
                <div class="grid grid-cols-2 bg-slate-100 p-1 rounded-xl">
                    <button type="button" @click="mode = 'login'"
                        :class="mode === 'login' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                        class="py-2.5 text-sm font-semibold rounded-lg transition">
                        Iniciar sesión
                    </button>
                    <button type="button" @click="mode = 'register'"
                        :class="mode === 'register' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                        class="py-2.5 text-sm font-semibold rounded-lg transition">
                        Crear cuenta
                    </button>
                </div>

                <!-- Errores de validación de Laravel -->
                @if ($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <!-- FORMULARIO DE INICIO DE SESIÓN -->
                <form x-show="mode === 'login'" method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="login_email" class="block text-sm font-medium text-slate-700 mb-1.5">Correo electrónico</label>
                        <input id="login_email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            placeholder="tu@email.com"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="login_password" class="block text-sm font-medium text-slate-700">Contraseña</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                                    ¿La olvidaste?
                                </a>
                            @endif
                        </div>
                        <input id="login_password" type="password" name="password" required
                            placeholder="••••••••"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span>Mantener sesión iniciada</span>
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-semibold rounded-xl shadow-lg shadow-blue-600/25 transition">
                        Entrar a SayPlan
                    </button>
                </form>

                <!-- FORMULARIO DE REGISTRO CON CÓDIGO DE ACCESO -->
                <form x-show="mode === 'register'" x-cloak method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="reg_access_code" class="block text-sm font-medium text-slate-700 mb-1.5">Código de invitación a SayPlan</label>
                        <input id="reg_access_code" type="text" name="access_code" value="{{ old('access_code', request('code')) }}" required
                            placeholder="Introduce el código privado"
                            class="w-full px-4 py-3 rounded-xl border border-amber-300 bg-amber-50/40 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div>
                        <label for="reg_name" class="block text-sm font-medium text-slate-700 mb-1.5">Tu nombre</label>
                        <input id="reg_name" type="text" name="name" value="{{ old('name') }}" required
                            placeholder="Ej. Sergio"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div>
                        <label for="reg_email" class="block text-sm font-medium text-slate-700 mb-1.5">Correo electrónico</label>
                        <input id="reg_email" type="email" name="email" value="{{ old('email') }}" required
                            placeholder="tu@email.com"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div>
                        <label for="reg_password" class="block text-sm font-medium text-slate-700 mb-1.5">Contraseña</label>
                        <input id="reg_password" type="password" name="password" required
                            placeholder="Mínimo 8 caracteres"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <div>
                        <label for="reg_password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">Confirmar contraseña</label>
                        <input id="reg_password_confirmation" type="password" name="password_confirmation" required
                            placeholder="Repite tu contraseña"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-semibold rounded-xl shadow-lg shadow-blue-600/25 transition">
                        Crear mi cuenta
                    </button>
                </form>

            </div>
        </div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js');
            });
        }
    </script>
</body>
</html>