<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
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
@php
    $inviteCode = request('code') ?? request('invite') ?? request('access_code');
@endphp

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased"
      x-data="{
          mode: '{{ $inviteCode || $errors->has('name') || $errors->has('password_confirmation') || $errors->has('access_code') ? 'register' : 'login' }}',
          demo: 'event',
          showLoginPassword: false,
          showRegPassword: false,
          showRegConfirm: false,
          init() {
              const params = new URLSearchParams(window.location.search);
              const code = params.get('code') || params.get('invite') || params.get('access_code');
              if (code) {
                  this.mode = 'register';
                  this.$nextTick(() => {
                      const input = document.getElementById('reg_access_code');
                      if (input && !input.value) input.value = code;
                  });
              }
          }
      }">

    <div class="min-h-screen flex flex-col lg:flex-row">
        
        <!-- PANEL IZQUIERDO: Branding + Demo Interactiva + Funcionalidades -->
        <div class="lg:w-1/2 bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 text-white p-7 sm:p-12 lg:p-14 flex flex-col justify-between relative overflow-hidden">
            
            <!-- Efectos de luz de fondo -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Cabecera: Logo + Badge -->
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-600/30">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                        </svg>
                    </div>
                    <span class="font-display font-extrabold text-2xl tracking-tight">SayPlan</span>
                </div>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-medium text-blue-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Acceso privado
                </span>
            </div>

            <!-- Propuesta de valor + Demo Interactiva + Features -->
            <div class="relative z-10 my-10 lg:my-8 space-y-6 max-w-lg">
                <div class="space-y-3">
                    <h1 class="text-3xl sm:text-4xl lg:text-[2.65rem] font-extrabold tracking-tight leading-[1.12]">
                        Dilo en voz alta. <br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-300">Ya está agendado.</span>
                    </h1>
                    <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                        Olvídate de rellenar formularios eternos. Graba una nota rápida de 3 segundos o añádelo a mano y SayPlan organiza planes, listas de compra y adjuntos para toda tu familia o pareja.
                    </p>
                </div>

                <!-- Demo interactiva con 3 pestañas -->
                <div class="space-y-2.5">
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-white/10 border border-white/10 text-[11px] font-semibold">
                        <button type="button" @click="demo = 'event'"
                                :class="demo === 'event' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white'"
                                class="px-3 py-1 rounded-lg transition">
                            📅 Evento
                        </button>
                        <button type="button" @click="demo = 'list'"
                                :class="demo === 'list' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white'"
                                class="px-3 py-1 rounded-lg transition">
                            ☑️ Lista
                        </button>
                        <button type="button" @click="demo = 'note'"
                                :class="demo === 'note' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white'"
                                class="px-3 py-1 rounded-lg transition">
                            📎 Adjuntos
                        </button>
                    </div>

                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-4 sm:p-5 space-y-3.5 shadow-2xl min-h-[126px]">
                        <!-- Demo 1: Evento -->
                        <div x-show="demo === 'event'" x-transition.opacity class="space-y-3.5">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-rose-500/20 border border-rose-400/40 flex items-center justify-center shrink-0">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                                </div>
                                <p class="text-sm italic text-blue-100">
                                    "Cena este viernes a las 21:00 en La Tagliatella con Carlos y Marta"
                                </p>
                            </div>
                            <div class="border-t border-white/10 pt-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-500/20 border border-blue-400/30 flex flex-col items-center justify-center text-[10px] font-bold text-blue-200 shrink-0">
                                        <span>VIE</span>
                                        <span class="text-xs text-white leading-none mt-0.5">21:00</span>
                                    </div>
                                    <div>
                                        <p class="font-display font-bold text-sm text-white">Cena con Carlos y Marta</p>
                                        <p class="text-xs text-slate-300">📍 La Tagliatella · Google Maps ↗</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 shrink-0">
                                    Listo
                                </span>
                            </div>
                        </div>

                        <!-- Demo 2: Lista de compra -->
                        <div x-show="demo === 'list'" x-cloak x-transition.opacity class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-rose-500/20 border border-rose-400/40 flex items-center justify-center shrink-0">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                                </div>
                                <p class="text-sm italic text-blue-100">
                                    "Comprar leche, huevos, pan integral y café"
                                </p>
                            </div>
                            <div class="border-t border-white/10 pt-3 flex flex-wrap gap-2">
                                <span class="text-xs px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-emerald-300">✓ Leche</span>
                                <span class="text-xs px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-white">○ Huevos</span>
                                <span class="text-xs px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-white">○ Pan integral</span>
                                <span class="text-xs px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-white">○ Café</span>
                            </div>
                        </div>

                        <!-- Demo 3: Adjuntos y comentarios -->
                        <div x-show="demo === 'note'" x-cloak x-transition.opacity class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-display font-bold text-sm text-white">Revisión del coche</p>
                                    <p class="text-xs text-slate-300">Taller Gómez · Calendario Familia</p>
                                </div>
                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-blue-500/20 text-blue-200 border border-blue-400/30">
                                    Compartido
                                </span>
                            </div>
                            <div class="border-t border-white/10 pt-3 flex flex-wrap items-center gap-2 text-xs text-slate-200">
                                <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/10">📎 presupuesto.pdf</span>
                                <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/10">💬 2 comentarios</span>
                                <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/10">📍 Mapa</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE DESTACADO: Ventajas clave para promover el uso -->
                <div class="space-y-3 pt-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-blue-300/90">
                        ¿Por qué usar SayPlan?
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Google y Apple Calendar -->
                        <div class="bg-white/10 hover:bg-white/15 border border-white/15 rounded-2xl p-3.5 transition">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="w-7 h-7 rounded-lg bg-blue-500/25 border border-blue-400/30 flex items-center justify-center text-sm shrink-0">
                                    📅
                                </span>
                                <h3 class="font-display font-bold text-xs text-white">Google y Apple Calendar</h3>
                            </div>
                            <p class="text-[11px] text-slate-300 leading-relaxed">
                                Sincroniza tus calendarios con Google o suscríbete desde iPhone, iPad y Mac con Apple Calendar.
                            </p>
                        </div>

                        <!-- Calendarios compartidos -->
                        <div class="bg-white/10 hover:bg-white/15 border border-white/15 rounded-2xl p-3.5 transition">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="w-7 h-7 rounded-lg bg-emerald-500/25 border border-emerald-400/30 flex items-center justify-center text-sm shrink-0">
                                    👥
                                </span>
                                <h3 class="font-display font-bold text-xs text-white">Comparte calendarios en 1 clic</h3>
                            </div>
                            <p class="text-[11px] text-slate-300 leading-relaxed">
                                Invita a tu pareja, familia o equipo con un código y llevad la agenda y las listas al día juntos.
                            </p>
                        </div>

                        <!-- Voz a eventos y listas -->
                        <div class="bg-white/10 hover:bg-white/15 border border-white/15 rounded-2xl p-3.5 transition">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="w-7 h-7 rounded-lg bg-rose-500/25 border border-rose-400/30 flex items-center justify-center text-sm shrink-0">
                                    🎙️
                                </span>
                                <h3 class="font-display font-bold text-xs text-white">Dicta en voz alta (o manual)</h3>
                            </div>
                            <p class="text-[11px] text-slate-300 leading-relaxed">
                                Di una fecha, un lugar o una compra y SayPlan lo convierte en evento o lista compartida al instante.
                            </p>
                        </div>

                        <!-- Adjuntos, mapas y comentarios -->
                        <div class="bg-white/10 hover:bg-white/15 border border-white/15 rounded-2xl p-3.5 transition">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="w-7 h-7 rounded-lg bg-amber-500/25 border border-amber-400/30 flex items-center justify-center text-sm shrink-0">
                                    📎
                                </span>
                                <h3 class="font-display font-bold text-xs text-white">Fotos, PDFs y Google Maps</h3>
                            </div>
                            <p class="text-[11px] text-slate-300 leading-relaxed">
                                Guarda entradas, presupuestos, comentarios y enlaces directos al mapa dentro de cada plan.
                            </p>
                        </div>
                    </div>

                    <!-- Pastillas de resumen rápido -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-[11px] font-medium px-2.5 py-1 rounded-full bg-white/10 border border-white/10 text-blue-100">
                            🔄 Sincronización bidireccional
                        </span>
                        <span class="text-[11px] font-medium px-2.5 py-1 rounded-full bg-white/10 border border-white/10 text-blue-100">
                            🎨 Múltiples calendarios por color
                        </span>
                        <span class="text-[11px] font-medium px-2.5 py-1 rounded-full bg-white/10 border border-white/10 text-blue-100">
                            📱 App instalable (iOS y Android)
                        </span>
                    </div>
                </div>
            </div>

            <!-- Pie del panel izquierdo -->
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 pt-2">
                <span>Google Calendar, Apple Calendar & iCal</span>
                <span>&copy; {{ date('Y') }} SayPlan</span>
                <a href="{{ route('privacy') }}" class="hover:text-white underline">Privacidad</a>
            </div>
            
        </div>

        <!-- PANEL DERECHO: Formulario Split-Screen (Login / Registro) -->
        <div class="lg:w-1/2 flex items-center justify-center p-6 sm:p-12 lg:p-16 bg-white">
            <div class="w-full max-w-md space-y-7">
                
                <!-- Cabecera del formulario -->
                <div class="space-y-2">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900" x-text="mode === 'login' ? 'Bienvenido de nuevo' : 'Crea tu espacio en SayPlan'"></h2>
                    <p class="text-sm text-slate-500" x-text="mode === 'login' ? 'Accede a tus calendarios compartidos y notas de voz.' : 'Necesitas un código de acceso para registrar una cuenta nueva.'"></p>
                    <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] font-semibold text-slate-600">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100">
                            📅 Google Calendar
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-900 text-white border border-slate-800">
                            🍎 Apple Calendar
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                            👥 Calendarios compartidos
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200/80">
                            🎙️ Dictado por voz
                        </span>
                    </div>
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
                            placeholder="tu@email.com" autocomplete="email"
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
                        <div class="relative">
                            <input id="login_password" :type="showLoginPassword ? 'text' : 'password'" name="password" required
                                placeholder="••••••••••" autocomplete="current-password"
                                class="w-full pl-4 pr-11 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                            <button type="button" @click="showLoginPassword = !showLoginPassword"
                                :aria-label="showLoginPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition">
                                <svg x-show="!showLoginPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showLoginPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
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
                        <div class="relative">
                            <input id="reg_password" :type="showRegPassword ? 'text' : 'password'" name="password" required
                                placeholder="Mínimo 10 caracteres" autocomplete="new-password"
                                class="w-full pl-4 pr-11 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                            <button type="button" @click="showRegPassword = !showRegPassword"
                                :aria-label="showRegPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition">
                                <svg x-show="!showRegPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showRegPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Usa al menos 10 caracteres con mayúsculas, minúsculas, números y un símbolo.
                        </p>
                    </div>

                    <div>
                        <label for="reg_password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">Confirmar contraseña</label>
                        <div class="relative">
                            <input id="reg_password_confirmation" :type="showRegConfirm ? 'text' : 'password'" name="password_confirmation" required
                                placeholder="Repite tu contraseña" autocomplete="new-password"
                                class="w-full pl-4 pr-11 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-slate-900 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none transition">
                            <button type="button" @click="showRegConfirm = !showRegConfirm"
                                :aria-label="showRegConfirm ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition">
                                <svg x-show="!showRegConfirm" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showRegConfirm" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-semibold rounded-xl shadow-lg shadow-blue-600/25 transition">
                        Crear mi cuenta
                    </button>
                </form>

                <!-- Sello inferior de confianza -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-center gap-4 text-[11px] text-slate-400 font-medium">
                    <span>🔒 Cifrado HTTPS</span>
                    <span>•</span>
                    <span>📱 Instalable en iOS y Android</span>
                </div>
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