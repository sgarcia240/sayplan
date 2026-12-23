<!DOCTYPE html>
<html lang="es">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SayPlan — {{ $calendar->name }}</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563eb'/%3E%3Cpath fill='none' stroke='%23ffffff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round' d='M16 23a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M16 19.75a3 3 0 01-3-3V8.5a3 3 0 116 0v8.25a3 3 0 01-3 3z'/%3E%3C/svg%3E">
    <meta name="theme-color" content="{{ $calendar->color ?: '#2563eb' }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#2563EB">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SayPlan">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 pb-28 select-none" x-data="sayPlanApp()">

<header class="sticky top-0 z-[60] bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-3 sm:px-6 pt-[max(0.625rem,env(safe-area-inset-top))] pb-2.5">
    @php
    $googleConnected = \App\Models\CalendarConnection::where('user_id', auth()->id())
        ->where('calendar_id', $calendar->id)
        ->where('provider', 'google')
        ->exists();
    $icsToken = $calendar->ensureIcsToken();
    $webcalUrl = preg_replace('/^https?:/', 'webcal:', route('calendars.ics.feed', ['token' => $icsToken]));
    @endphp

    <div class="max-w-7xl mx-auto flex flex-col lg:flex-row md:items-center md:justify-between gap-2">
        <!-- IZQUIERDA: Logo + Selector + Acciones de calendario + Opciones en PC -->
        <div class="flex items-center justify-between lg:justify-start gap-2 min-w-0">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shadow-sm shrink-0"
                     style="background-color: {{ $calendar->color ?: '#2563EB' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                    </svg>
                </div>

                <div class="flex flex-col min-w-0" x-data="calendarReorder()">
                    <div data-tour="calendar-switcher" class="flex items-center gap-1 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $calendar->color ?: '#2563EB' }}"></span>
                        <select onchange="window.location.href='?calendar_id='+this.value"
                                class="font-display font-bold text-base text-slate-900 bg-transparent focus:outline-none truncate max-w-[140px] sm:max-w-[180px] leading-tight">
                            @foreach($calendars as $cal)
                                <option value="{{ $cal->id }}" @selected($cal->id === $calendar->id)>
                                    ● {{ $cal->name }}
                                </option>
                            @endforeach
                        </select>

                        @if($calendars->count() > 1)
                            <button type="button" @click="open = true" title="Ordenar calendarios"
                                    class="w-7 h-7 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition active:scale-95 shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    @if((int) $calendar->owner_id !== (int) auth()->id())
                        <span title="Calendario compartido por {{ $calendar->owner->name ?? 'otro usuario' }}"
                            class="text-[11px] font-medium text-slate-500 pl-4 truncate leading-tight">
                            👤 Compartido por <strong class="font-semibold text-slate-700">{{ $calendar->owner->name ?? 'Usuario' }}</strong>
                        </span>
                    @endif

                    <!-- Modal ordenar calendarios -->
                    <template x-teleport="body">
                        <div x-show="open" x-cloak
                            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4"
                            @click.self="open = false">
                            <div class="w-full max-w-sm bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden">
                                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                                    <h3 class="font-display font-bold text-slate-900 text-base">Ordenar calendarios</h3>
                                    <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-700 text-sm font-bold">✕</button>
                                </div>
                                <div class="p-4 space-y-2 max-h-[60vh] overflow-y-auto">
                                    <template x-for="(cal, index) in items" :key="cal.id">
                                        <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background-color: ${cal.color || '#2563EB'}`"></span>
                                                <span class="text-sm font-semibold text-slate-800 truncate" x-text="cal.name"></span>
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button" @click="move(index, -1)" :disabled="index === 0"
                                                        class="w-7 h-7 rounded-full flex items-center justify-center text-slate-600 hover:bg-white border border-slate-200 disabled:opacity-30 transition">↑</button>
                                                <button type="button" @click="move(index, 1)" :disabled="index === items.length - 1"
                                                        class="w-7 h-7 rounded-full flex items-center justify-center text-slate-600 hover:bg-white border border-slate-200 disabled:opacity-30 transition">↓</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-end gap-2">
                                    <button type="button" @click="open = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900">Cancelar</button>
                                    <button type="button" @click="save()" :disabled="saving"
                                            class="px-4 py-2 text-xs font-bold text-white bg-slate-900 rounded-full hover:bg-slate-800 disabled:opacity-50 transition">
                                        <span x-text="saving ? 'Guardando...' : 'Guardar orden'"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Botones de calendario en una sola línea (ESCRITORIO) -->
                <div class="hidden md:flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="showCreateCalendar = true" title="Crear nuevo calendario"
                        class="text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 px-2.5 py-1.5 rounded-full transition flex items-center gap-1 whitespace-nowrap">
                        <span>➕</span><span class="hidden lg:inline">Nuevo</span>
                    </button>

                    <button type="button" @click="showClearModal = true" title="Vaciar eventos de este calendario"
                        class="text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/80 px-2.5 py-1.5 rounded-full transition flex items-center gap-1 whitespace-nowrap">
                        <span>🧹</span><span class="hidden xl:inline">Vaciar</span>
                    </button>

                    @if($calendars->count() > 1 && (int) $calendar->owner_id === (int) auth()->id())
                        <button type="button" @click="showDeleteCalendar = true" title="Eliminar este calendario"
                            class="text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-600 border border-red-200/80 px-2.5 py-1.5 rounded-full transition flex items-center gap-1 whitespace-nowrap">
                            <span>🗑️</span><span class="hidden xl:inline">Eliminar</span>
                        </button>
                    @elseif((int) $calendar->owner_id !== (int) auth()->id())
                        <button type="button" @click="showLeaveCalendar = true" title="Dejar de ver este calendario compartido"
                            class="text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/80 px-2.5 py-1.5 rounded-full transition flex items-center gap-1 whitespace-nowrap">
                            <span>🚪</span><span class="hidden xl:inline">Abandonar</span>
                        </button>
                    @endif
                </div>

                <!-- Menú desplegable Opciones en ESCRITORIO (solo Usuarios, Cómo funciona e Instalar) -->
                <div class="hidden md:block relative shrink-0" x-data="{ openMenu: false }" @click.away="openMenu = false">
                    <button type="button" data-tour="help" @click="openMenu = !openMenu"
                        title="Más opciones"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200/80 border border-slate-200/80 px-2.5 py-1.5 rounded-full transition whitespace-nowrap">
                        <span>⚙️</span>
                        <span class="hidden xl:inline">Opciones</span>
                        <svg class="w-3 h-3 text-slate-500 transition-transform" :class="openMenu ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>

                    <div x-show="openMenu" x-cloak x-transition.opacity.duration.150ms
                         class="absolute left-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-200/80 py-1.5 z-50">
                        @if(Route::has('admin.users.index') && config('app.admin_email') && strtolower(auth()->user()->email) === strtolower(config('app.admin_email')))
                            <a href="{{ route('admin.users.index') }}"
                               class="w-full text-left px-3.5 py-2 text-xs font-semibold text-purple-700 hover:bg-purple-50 flex items-center gap-2 transition">
                                <span>🛡️</span><span>Gestionar usuarios</span>
                            </a>
                        @endif

                        <button type="button" @click="openMenu = false; showHelp = true"
                            class="w-full text-left px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-800 flex items-center gap-2 transition">
                            <span>💡</span><span>Cómo funciona</span>
                        </button>

                        <button type="button" x-show="canInstallPwa" x-cloak @click="openMenu = false; triggerInstallPwa()"
                            class="w-full text-left px-3.5 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50 flex items-center gap-2 transition">
                            <span>📲</span><span>Instalar app</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Usuario (solo visible arriba en móvil) -->
            <div class="flex md:hidden items-center gap-1.5 bg-slate-100 border border-slate-200/80 pl-2 pr-1.5 py-1 rounded-full shrink-0">
                <span class="w-5 h-5 rounded-full bg-slate-800 text-white text-[11px] font-bold flex items-center justify-center uppercase">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </span>
                <button type="button" @click="showLogoutModal = true"
                        class="text-[11px] font-semibold text-slate-600 bg-white px-2 py-0.5 rounded-full border border-slate-200">
                    Salir
                </button>
            </div>
        </div>

        <!-- DERECHA EN PC (FILA 1 ÚNICA) / FILAS 2 Y 3 EN MÓVIL -->
        <div class="flex items-center justify-center md:justify-end gap-1.5 flex-wrap md:flex-nowrap shrink-0">
            <!-- Acciones directas SOLO EN MÓVIL -->
            <div class="flex md:hidden items-center justify-center gap-1.5 flex-wrap w-full">
                <button type="button" @click="showCreateCalendar = true"
                    class="text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-2.5 py-1.5 rounded-full flex items-center gap-1 whitespace-nowrap">
                    <span>➕</span><span>Nuevo</span>
                </button>
                <button type="button" @click="showClearModal = true"
                    class="text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/80 px-2.5 py-1.5 rounded-full flex items-center gap-1 whitespace-nowrap">
                    <span>🧹</span>
                </button>
                @if($calendars->count() > 1 && (int) $calendar->owner_id === (int) auth()->id())
                    <button type="button" @click="showDeleteCalendar = true"
                        class="text-xs font-semibold bg-red-50 text-red-600 border border-red-200/80 px-2.5 py-1.5 rounded-full flex items-center gap-1 whitespace-nowrap">
                        <span>🗑️</span><span>Eliminar</span>
                    </button>
                @elseif((int) $calendar->owner_id !== (int) auth()->id())
                    <button type="button" @click="showLeaveCalendar = true"
                        class="text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/80 px-2.5 py-1.5 rounded-full flex items-center gap-1 whitespace-nowrap">
                        <span>🚪</span>
                    </button>
                @endif
                @if(Route::has('admin.users.index') && config('app.admin_email') && strtolower(auth()->user()->email) === strtolower(config('app.admin_email')))
                    <a href="{{ route('admin.users.index') }}"
                       class="text-xs font-semibold bg-purple-50 text-purple-800 border border-purple-200/80 px-2.5 py-1.5 rounded-full flex items-center whitespace-nowrap">🛡️</a>
                @endif
                <button type="button" @click="showHelp = true"
                    class="text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 px-2.5 py-1.5 rounded-full flex items-center whitespace-nowrap">💡</button>
            </div>

            <!-- Compartir (visible siempre) -->
            <button type="button" data-tour="share" @click="showInvite = true" title="Compartir calendario ({{ $calendar->invite_code }})"
                class="shrink-0 text-xs font-semibold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/80 px-2.5 py-1.5 rounded-full transition flex items-center gap-1 whitespace-nowrap">
                <span>👥</span>
                <span class="hidden sm:inline">Compartir</span>
                <span class="hidden 2xl:inline font-mono text-[11px] bg-white px-1.5 py-0.5 rounded text-blue-800">{{ $calendar->invite_code }}</span>
            </button>

            <!-- Google Calendar -->
            @if($googleConnected)
                <div data-tour="google" class="flex items-center gap-1.5 bg-emerald-50 border border-emerald-200 pl-2.5 pr-1 py-1 rounded-full shrink-0"
                    title="Sincronizado con Google Calendar">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[11px] font-bold text-emerald-800 whitespace-nowrap">Google conectado</span>
                    <button type="button" @click="showDisconnectGoogle = true"
                            class="text-[11px] font-bold text-red-600 hover:text-white bg-white hover:bg-red-600 border border-red-200 px-2 py-0.5 rounded-full transition whitespace-nowrap">
                        Desconectar
                    </button>
                </div>
            @else
                @if($isSharedCalendar ?? false)
                    <button type="button" data-tour="google" @click="showGoogleSharedWarn1 = true"
                            class="shrink-0 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-full shadow-xs transition flex items-center gap-1.5 whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                        <span>Conectar Google</span>
                    </button>
                @else
                    <a href="{{ route('calendars.google.connect', $calendar) }}" data-tour="google"
                       class="shrink-0 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-full shadow-xs transition flex items-center gap-1.5 whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                        <span>Conectar Google</span>
                    </a>
                @endif
            @endif

            <!-- Apple Calendar -->
            <a href="{{ $webcalUrl }}"
            data-tour="apple"
            title="Suscribirse en Apple Calendar (iPhone / Mac)"
            class="shrink-0 text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white px-3 py-1.5 rounded-full shadow-xs transition flex items-center gap-1.5 whitespace-nowrap">
                <span>🍎</span>
                <span class="hidden lg:inline">Apple Calendar</span>
            </a>

            <!-- Instalar (solo móvil) -->
            <button type="button" x-show="canInstallPwa" x-cloak @click="triggerInstallPwa()"
                class="inline-flex md:hidden items-center gap-1 text-xs font-medium text-slate-600 bg-slate-100 px-2.5 py-1.5 rounded-full border border-slate-200/80 whitespace-nowrap">
                <span>📲</span><span>Instalar</span>
            </button>

            <!-- Usuario (escritorio) -->
            <div class="hidden md:flex items-center gap-1.5 bg-slate-100 border border-slate-200/80 pl-2 pr-1.5 py-1 rounded-full shrink-0">
                <span class="w-6 h-6 rounded-full bg-slate-800 text-white text-xs font-bold flex items-center justify-center uppercase shrink-0">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </span>
                <span class="text-xs font-semibold text-slate-800 max-w-[90px] truncate">
                    {{ auth()->user()->name }}
                </span>
                <button type="button" @click="showLogoutModal = true" title="Cerrar sesión"
                        class="text-[11px] font-semibold text-slate-500 hover:text-red-600 bg-white hover:bg-red-50 px-2 py-0.5 rounded-full border border-slate-200 transition whitespace-nowrap">
                    Salir
                </button>
            </div>
        </div>
    </div>
</header>
   <!-- MODAL CONFIRMAR CERRAR SESIÓN -->
    <div x-show="showLogoutModal" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showLogoutModal = false">
        <div class="bg-white w-full sm:max-w-sm rounded-t-3xl sm:rounded-3xl p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-lg shrink-0">
                        👋
                    </div>
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">
                            ¿Cerrar sesión?
                        </h3>
                        <p class="text-xs text-slate-500">
                            Tendrás que volver a iniciar sesión para ver tus calendarios.
                        </p>
                    </div>
                </div>
                <button type="button" @click="showLogoutModal = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        @click="showLogoutModal = false"
                        class="flex-1 sm:flex-initial px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancelar
                </button>

                <form method="POST" action="{{ route('logout') }}" class="flex-1 sm:flex-initial">
                    @csrf
                    <button type="submit"
                            class="w-full px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition">
                        Sí, salir
                    </button>
                </form>
            </div>

            <!-- Eliminar cuenta (obligatorio para App Store y Google Play) -->
            <div class="pt-3 border-t border-slate-100">
                <form method="POST" action="{{ route('profile.destroy') }}"
                      x-data="{ confirmDelete: {{ $errors->userDeletion->has('password') ? 'true' : 'false' }} }"
                      @submit="if (!confirmDelete) { $event.preventDefault(); confirmDelete = true; }"
                      class="space-y-2.5">
                    @csrf
                    @method('DELETE')

                    <button type="button"
                            x-show="!confirmDelete"
                            @click="confirmDelete = true"
                            class="w-full text-center text-xs font-medium text-slate-400 hover:text-red-600 transition py-1">
                        Eliminar mi cuenta y todos mis datos
                    </button>

                    <div x-show="confirmDelete" x-cloak class="bg-red-50 border border-red-200 rounded-2xl p-3 space-y-2.5">
                        <p class="text-[11px] font-semibold text-red-700 leading-snug">
                            Esta acción es irreversible. Introduce tu contraseña actual para confirmar:
                        </p>
                        <input type="password"
                               name="password"
                               required
                               placeholder="Tu contraseña actual"
                               class="w-full rounded-xl border border-red-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-red-500 focus:outline-none">
                        @error('password', 'userDeletion')
                            <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="flex items-center justify-end gap-2">
                            <button type="button"
                                    @click="confirmDelete = false"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:bg-white transition">
                                Cancelar
                            </button>
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
                                Eliminar cuenta
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

       <div x-show="showIosInstallHelp" x-cloak @click.away="showIosInstallHelp = false"
            class="max-w-5xl mx-auto px-4 pt-3">
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 flex items-start justify-between gap-3 text-sm text-slate-800 shadow-sm">
                <div class="space-y-1">
                    <p class="font-bold text-blue-900">Instalar SayPlan en tu dispositivo</p>
                    <template x-if="isIosDevice">
                        <p class="text-xs text-slate-600 leading-relaxed">
                            En Safari, pulsa el botón <strong>Compartir</strong> (cuadrado con flecha hacia arriba) en la barra inferior y toca <strong>«Añadir a pantalla de inicio»</strong>.
                        </p>
                    </template>
                    <template x-if="!isIosDevice">
                        <p class="text-xs text-slate-600 leading-relaxed">
                            En <strong>Chrome o Edge</strong>, haz clic en el icono de instalación (monitor con flecha) a la derecha de la barra de direcciones, o abre el menú del navegador y elige <strong>«Instalar SayPlan»</strong>.
                        </p>
                    </template>
                </div>
                <button type="button" @click="showIosInstallHelp = false" class="text-slate-400 hover:text-slate-600 font-bold px-1.5">✕</button>
            </div>
        </div>

    <!-- BANNER DE INSTRUCCIÓN RÁPIDA (CERRABLE) -->
    <div x-show="showTipBanner" x-cloak class="max-w-3xl mx-auto px-4 pt-3">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl p-3.5 shadow-sm flex items-start justify-between gap-3">
            <div class="text-xs sm:text-sm space-y-1">
                <p class="font-bold">🎙️ Dicta con tu voz y SayPlan lo organiza solo:</p>
                <p class="text-blue-100 text-xs">
                    Di <strong>"Dentista el martes a las 10"</strong> para agendarlo con hora, <strong>"Cumpleaños de Ana el viernes"</strong> para todo el día, o <strong>"Comprar pan, leche y café"</strong> para crear una lista compartida.
                </p>
            </div>
            <button type="button" @click="dismissTip()" class="text-white/80 hover:text-white text-lg leading-none px-1">&times;</button>
        </div>
    </div>

    <!-- SELECTOR DE PESTAÑAS -->
    <div class="max-w-3xl mx-auto px-4 pt-3 pb-2">
        <div class="grid grid-cols-2 bg-slate-200/70 p-1 rounded-xl text-sm font-medium">
            <button type="button" @click="tab = 'events'"
                :class="tab === 'events' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-600'"
                class="py-2 rounded-lg transition">
                Agenda (<span x-text="events.length"></span>)
            </button>
            <button type="button" @click="tab = 'notes'"
                :class="tab === 'notes' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-600'"
                class="py-2 rounded-lg transition">
                Notas y Listas (<span x-text="notes.length"></span>)
            </button>
        </div>
    </div>

   <!-- PESTAÑA 1: AGENDA CON CALENDARIO MENSUAL MODERNO -->
    <main class="max-w-3xl mx-auto px-4 space-y-5 mt-2 pb-28" x-show="tab === 'events'">
        <!-- Tarjeta del calendario -->
        <div class="relative z-0 overflow-hidden bg-white/95 backdrop-blur-md rounded-[2rem] shadow-[0_12px_40px_rgba(15,23,42,0.06)] border border-slate-200/80">
            <!-- Cabecera con degradado sutil del color del calendario -->
            <div class="px-5 pt-5 pb-4 flex items-center justify-between border-b border-slate-100"
                 :style="`background: linear-gradient(135deg, ${calendarColor}14 0%, #ffffff 70%);`">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Agenda</p>
                    <h2 class="font-display font-extrabold text-lg sm:text-xl first-letter:uppercase text-slate-900 leading-tight mt-0.5"
                        x-text="monthLabel"></h2>
                </div>

                <div class="flex items-center gap-1.5">
                    <button type="button" @click="goToday()"
                        :style="`color: ${calendarColor}; background-color: ${calendarColor}14; border-color: ${calendarColor}30;`"
                        class="text-xs font-bold px-3 py-1.5 rounded-full border transition active:scale-95 hover:opacity-85">
                        Hoy
                    </button>
                    <div class="flex items-center bg-slate-100/90 rounded-full p-0.5 border border-slate-200/70">
                        <button type="button" @click="prevMonth()"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-xs transition active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                            </svg>
                        </button>
                        <button type="button" @click="nextMonth()"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-xs transition active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Días de la semana -->
            <div class="px-3 pt-4 pb-2 grid grid-cols-7 text-center text-[11px] font-bold uppercase tracking-wider">
                <span class="text-slate-400">Lun</span>
                <span class="text-slate-400">Mar</span>
                <span class="text-slate-400">Mié</span>
                <span class="text-slate-400">Jue</span>
                <span class="text-slate-400">Vie</span>
                <span class="text-slate-300">Sáb</span>
                <span class="text-slate-300">Dom</span>
            </div>

            <!-- Cuadrícula de días -->
            <div class="px-3 pb-4 grid grid-cols-7 gap-1 sm:gap-1.5">
                <template x-for="(cell, idx) in calendarDays" :key="idx">
                    <button type="button"
                        @click="selectDate(cell.dateStr)"
                        :style="selectedDate === cell.dateStr
                            ? `background: linear-gradient(145deg, ${calendarColor}, ${calendarColor}dd); color: #ffffff; box-shadow: 0 8px 18px -4px ${calendarColor}66;`
                            : (cell.isToday ? `background-color: ${calendarColor}12; color: ${calendarColor}; box-shadow: inset 0 0 0 1.5px ${calendarColor};` : '')"
                        :class="{
                            'opacity-30': !cell.inMonth,
                            'scale-[1.03] z-10': selectedDate === cell.dateStr,
                            'font-extrabold': cell.isToday && selectedDate !== cell.dateStr,
                            'hover:bg-slate-50 text-slate-800': selectedDate !== cell.dateStr && !cell.isToday
                        }"
                        class="min-h-[54px] sm:min-h-[72px] p-1 sm:p-1.5 rounded-2xl flex flex-col items-center justify-start transition-all duration-150 active:scale-95 relative">

                        <span class="text-xs sm:text-sm font-bold leading-none mt-1" x-text="cell.day"></span>

                        <!-- Eventos -->
                        <div class="w-full mt-1.5 space-y-0.5 overflow-hidden">
                            <!-- Escritorio: chips con título -->
                            <template x-for="ev in cell.events.slice(0, 2)" :key="ev.id">
                                <div :style="selectedDate === cell.dateStr
                                        ? 'background-color: rgba(255,255,255,0.22); color: #ffffff;'
                                        : `background-color: ${calendarColor}18; color: ${calendarColor};`"
                                    class="hidden sm:block text-[10px] font-semibold truncate px-1.5 py-0.5 rounded-md text-left"
                                    x-text="ev.title">
                                </div>
                            </template>

                            <!-- Móvil: hasta 3 puntitos indicadores -->
                            <div class="flex sm:hidden items-center justify-center gap-0.5 mt-0.5" x-show="cell.events.length > 0">
                                <template x-for="ev in cell.events.slice(0, 3)" :key="ev.id">
                                    <span :style="selectedDate === cell.dateStr ? 'background-color: #ffffff;' : `background-color: ${calendarColor};`"
                                        class="w-1.5 h-1.5 rounded-full"></span>
                                </template>
                            </div>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Cabecera de la lista de planes -->
        <div class="flex items-center justify-between px-1">
            <h3 class="font-display font-bold text-sm text-slate-800 first-letter:uppercase" x-text="selectedDateLabel"></h3>
            <button type="button" x-show="selectedDate" @click="selectedDate = null"
                class="text-xs font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100 transition">
                Ver todo el mes
            </button>
        </div>

        <!-- Lista de eventos -->
        <div class="space-y-3">
            <template x-if="filteredEvents.length === 0">
                <div class="bg-white/70 border border-dashed border-slate-200 rounded-3xl text-center py-10 px-4 text-slate-400">
                    <p class="text-sm font-semibold text-slate-600">Sin planes para esta fecha</p>
                    <p class="text-xs mt-1">Pulsa el micrófono o <strong>Manual</strong> abajo para añadir uno</p>
                </div>
            </template>

            <template x-for="entry in filteredEvents" :key="entry.id">
                <div @click="openEntry(entry)"
                     :style="`border-left-color: ${calendarColor};`"
                     class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 border-l-4 hover:shadow-md hover:border-slate-200 active:scale-[0.99] transition cursor-pointer">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                                      :style="`background-color: ${calendarColor}14; color: ${calendarColor};`"
                                      x-text="formatDate(entry)"></span>
                                <span x-show="entry.is_all_day"
                                      class="text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">
                                    Todo el día
                                </span>
                            </div>
                            <h3 class="font-bold text-base text-slate-900 mt-1.5 leading-snug" x-text="entry.title"></h3>
                            <a x-show="entry.location"
                               :href="googleMapsUrl(entry.location)"
                               target="_blank"
                               rel="noopener noreferrer"
                               @click.stop
                               class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-800 hover:underline mt-1">
                                <span>📍</span>
                                <span x-text="entry.location"></span>
                                <span class="text-[10px] opacity-75">↗</span>
                            </a>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <div class="flex items-center gap-1.5 text-xs text-slate-400 mr-1">
                                <span x-show="entry.media && entry.media.length" x-text="'📎 ' + entry.media.length"></span>
                                <span x-show="entry.comments && entry.comments.length" x-text="'💬 ' + entry.comments.length"></span>
                            </div>
                            <button type="button" @click.stop="openEdit(entry)" title="Editar evento"
                                class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition">
                                ✏️
                            </button>
                            <button type="button" @click.stop="askDelete(entry)" title="Eliminar evento"
                                class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition">
                                🗑️
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </main>

   <!-- PESTAÑA 2: NOTAS Y LISTAS COMPARTIDAS -->
    <main class="max-w-3xl mx-auto px-4 space-y-4 mt-2 pb-28" x-show="tab === 'notes'" x-cloak>
        <!-- Banner de ayuda sutil -->
        <div class="rounded-2xl px-4 py-2.5 text-xs text-slate-600 flex items-center gap-2.5 border border-slate-200/70 shadow-2xs"
             :style="`background: linear-gradient(135deg, ${calendarColor}10 0%, #ffffff 70%);`">
            <span class="text-base shrink-0">💡</span>
            <span>Aquí se guardan tus listas y recordatorios sin fecha. Toca una tarjeta para añadir fotos, PDFs o comentarios.</span>
        </div>

        <!-- Estado vacío -->
        <template x-if="notes.length === 0">
            <div class="bg-white/70 border border-dashed border-slate-200 rounded-3xl text-center py-12 px-4 text-slate-400">
                <div class="text-3xl mb-2">📝</div>
                <p class="text-sm font-semibold text-slate-600">Sin notas ni listas todavía</p>
                <p class="text-xs mt-1">Pulsa el micrófono y di: «Comprar leche, huevos y pan»</p>
            </div>
        </template>

        <!-- Tarjetas de notas y listas -->
        <template x-for="entry in notes" :key="entry.id">
            <div :style="`border-left-color: ${calendarColor};`"
                 class="bg-white/95 backdrop-blur-sm p-4 rounded-3xl shadow-sm border border-slate-200/70 border-l-4 hover:shadow-md transition">
                
                <!-- Cabecera de la tarjeta -->
                <div class="flex items-start justify-between gap-3">
                    <div @click="openEntry(entry)" class="flex-1 min-w-0 cursor-pointer">
                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                                  :style="`background-color: ${calendarColor}14; color: ${calendarColor};`"
                                  x-text="(entry.items && entry.items.length) ? '☑️ Lista' : '📝 Nota'"></span>
                            <span x-show="entry.items && entry.items.length"
                                  class="text-[10px] font-semibold bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full"
                                  x-text="entry.items.filter(i => i.is_done).length + '/' + entry.items.length + ' hechos'"></span>
                        </div>

                        <h3 class="font-bold text-base text-slate-900 leading-snug" x-text="entry.title"></h3>
                        <span x-show="entry.author?.name"
                              class="text-[11px] text-slate-400 block mt-0.5"
                              x-text="'Por ' + entry.author.name"></span>

                        <a x-show="entry.location"
                           :href="googleMapsUrl(entry.location)"
                           target="_blank"
                           rel="noopener noreferrer"
                           @click.stop
                           class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-800 hover:underline mt-1">
                            <span>📍</span>
                            <span x-text="entry.location"></span>
                            <span class="text-[10px] opacity-75">↗</span>
                        </a>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click.stop="openEdit(entry)" title="Editar nota o lista"
                            class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition">
                            ✏️
                        </button>
                        <button type="button" @click.stop="askDelete(entry)" title="Eliminar nota o lista"
                            class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition">
                            🗑️
                        </button>
                    </div>
                </div>

                <!-- Contenido de texto (notas) -->
                <p x-show="entry.content" @click="openEntry(entry)"
                   class="text-sm text-slate-600 mt-2 leading-relaxed cursor-pointer"
                   x-text="entry.content"></p>

                <!-- Lista de tareas/compra -->
                <ul x-show="entry.items && entry.items.length"
                    class="mt-3 space-y-1.5 border-t border-slate-100 pt-3">
                    <template x-for="item in entry.items" :key="item.id">
                        <li @click="toggleItem(item)"
                            class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl hover:bg-slate-50 transition text-sm cursor-pointer">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center border-2 transition shrink-0"
                                  :style="item.is_done ? `background-color: ${calendarColor}; border-color: ${calendarColor};` : 'border-slate-300'">
                                <svg x-show="item.is_done" class="w-3 h-3 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <span :class="item.is_done ? 'line-through text-slate-400' : 'text-slate-800 font-medium'"
                                  x-text="item.text"></span>
                        </li>
                    </template>
                </ul>

                <!-- Comentarios visibles directamente en la tarjeta -->
                <div x-show="entry.comments && entry.comments.length"
                     class="mt-3 pt-2.5 border-t border-slate-100 space-y-1.5" @click.stop>
                    <template x-for="comment in (entry.comments || [])" :key="comment.id">
                        <div class="bg-slate-50/90 border border-slate-100 rounded-xl p-2.5 text-xs flex items-start justify-between gap-2">
                            <div class="leading-relaxed">
                                <span class="font-bold text-slate-900" x-text="(comment.author?.name || 'Usuario') + ':'"></span>
                                <span class="text-slate-700" x-text="comment.body"></span>
                            </div>
                            <button type="button"
                                @click="deleteComment(entry, comment.id)"
                                title="Eliminar comentario"
                                class="text-slate-400 hover:text-red-600 font-bold leading-none px-1 shrink-0 transition">
                                &times;
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Pie de tarjeta -->
                <div @click="openEntry(entry)"
                     class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs cursor-pointer">
                    <span class="font-bold" :style="`color: ${calendarColor}`">+ Añadir foto / PDF / comentar</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold text-[11px]"
                          x-text="((entry.media?.length || 0) + (entry.comments?.length || 0)) + ' adjuntos'"></span>
                </div>
            </div>
        </template>
    </main>

    <!-- INDICADOR FLOTANTE DE ESTADO (VOZ / PROCESANDO) -->
    <div x-show="recording || processing" x-cloak
         class="fixed bottom-24 inset-x-0 flex justify-center z-50 pointer-events-none px-4">
        <div class="px-4 py-2 rounded-2xl bg-slate-900/95 text-white text-xs font-medium shadow-xl flex flex-col items-center gap-1.5 backdrop-blur-xs">
            <span x-show="recording"
                  x-text="isPressing ? '🎙️ Suelta para enviar...' : (hasSpoken ? '🎙️ Escuchando... Toca para enviar ya' : '🎙️ Habla ahora...')"></span>
            <span x-show="processing">✨ Analizando audio con IA...</span>

            <!-- Barra de progreso antes del envío automático por silencio -->
            <div x-show="recording && hasSpoken && !isPressing && silenceProgress > 15"
                 class="w-40 h-1 bg-slate-700 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-400 transition-all duration-100"
                     :style="`width: ${silenceProgress}%`"></div>
            </div>
        </div>
    </div> <!-- ✅ AHORA SÍ SE CIERRA -->

    <!-- DOCK INFERIOR MODERNO (Móvil y Escritorio) -->
    <div class="fixed bottom-0 inset-x-0 z-40 pointer-events-none">
        <!-- Degradado suave para que el scroll no corte bruscamente -->
        <div class="h-6 bg-gradient-to-t from-slate-50/90 to-transparent"></div>

        <div class="bg-white/90 backdrop-blur-lg border-t border-slate-200/80 shadow-[0_-8px_30px_rgba(15,23,42,0.08)] px-4 pt-2.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] pointer-events-auto">
            <div class="max-w-md mx-auto flex items-center justify-between gap-3">
                
                <!-- Botón de Voz (Izquierda) -->
                <button type="button"
                    @click.stop="toggleVoiceFeedback()"
                    :title="voiceEnabled ? 'Silenciar respuestas de voz' : 'Activar respuestas de voz'"
                    :class="voiceEnabled
                        ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100'
                        : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200/70'"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-2 px-2 rounded-2xl border transition active:scale-95">
                    <span class="text-base leading-none" x-text="voiceEnabled ? '🔊' : '🔇'"></span>
                    <span class="text-[10px] font-bold leading-none" x-text="voiceEnabled ? 'Voz ON' : 'Voz OFF'"></span>
                </button>

                <!-- Micrófono Principal (Centro, ligeramente elevado) -->
                <button type="button"
                    data-tour="mic"
                    @pointerdown.prevent="isPressing = true; onMicPressStart($event)"
                    @pointerup.prevent="isPressing = false; onMicPressEnd()"
                    @pointercancel="isPressing = false"
                    @contextmenu.prevent
                    :disabled="processing"
                    :style="!recording ? `background-color: ${calendarColor};` : ''"
                    :class="recording ? 'bg-red-500 scale-105 ring-4 ring-red-500/25' : 'hover:opacity-95 shadow-lg shadow-blue-600/25'"
                    class="select-none touch-none -mt-5 w-16 h-16 shrink-0 rounded-full text-white flex items-center justify-center border-4 border-white transition-all duration-200">
                    <svg x-show="!recording" class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                    </svg>
                    <div x-show="recording" x-cloak class="w-5 h-5 bg-white rounded-xs"></div>
                </button>

                <!-- Botón Manual (Derecha) -->
                <button type="button"
                    @click="openManual(tab === 'events' ? 'event' : 'list')"
                    title="Crear evento, nota o lista manualmente"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-2 px-2 rounded-2xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition active:scale-95">
                    <span class="text-base leading-none">✍️</span>
                    <span class="text-[10px] font-bold leading-none">Manual</span>
                </button>

            </div>
        </div>
    </div>
    

    <!-- CAJÓN INFERIOR DE DETALLE, CÁMARA/FOTOS/PDF, CHAT Y BORRADO -->
    <div x-show="activeEntry" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="activeEntry = null">
        <template x-if="activeEntry">
            <div class="bg-white w-full max-w-2xl rounded-t-3xl sm:rounded-3xl max-h-[90dvh] flex flex-col p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl">
                <div class="flex justify-between items-start gap-3 pb-3 border-b border-slate-100 shrink-0">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                            :class="activeEntry.type === 'event' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700'"
                            x-text="activeEntry.type === 'event' ? 'Evento de agenda' : 'Nota / Lista'"></span>
                        <h2 class="font-bold text-lg text-slate-900 mt-1" x-text="activeEntry.title"></h2>
                        <p class="text-xs text-slate-400 italic mt-0.5" x-show="activeEntry.raw_transcription" x-text="'“' + activeEntry.raw_transcription + '”'"></p>
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <a x-show="activeEntry.type === 'event' && activeEntry.starts_at"
                            :href="googleCalendarUrl(activeEntry)"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition">
                                📅 Ver en Google Calendar
                            </a>

                            <button type="button"
                            x-show="activeEntry.type === 'event' && activeEntry.starts_at"
                            @click="downloadIcs(activeEntry)"
                            title="Añadir a mi calendario (.ics)"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition">
                                <span>📲</span>
                                <span>Descargar .ics</span>
                            </button>

                            <button type="button"
                            @click="shareEntry(activeEntry)"
                            title="Compartir"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 px-3 py-1.5 rounded-lg transition">
                                <span>🔗</span>
                                <span>Compartir</span>
                            </button>

                            <a x-show="activeEntry.location"
                            :href="googleMapsUrl(activeEntry.location)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition">
                                <span>📍</span>
                                <span x-text="activeEntry.location"></span>
                                <span class="text-[10px] opacity-75">↗</span>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="openEdit(activeEntry)"
                            class="text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                            ✏️ Editar
                        </button>
                        <button type="button" @click="askDelete(activeEntry)"
                            class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                            🗑️ Eliminar
                        </button>
                        <button type="button" @click="activeEntry = null"
                            class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xl leading-none">&times;</button>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 py-4 space-y-4">
                    <!-- FOTOS Y DOCUMENTOS PDF -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <span class="text-xs font-bold uppercase text-slate-400">Fotos y documentos PDF</span>
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg cursor-pointer transition flex items-center gap-1">
                                    <span>📷 Hacer foto</span>
                                    <input type="file" class="hidden" accept="image/*" capture="environment" @change="uploadAttachment($event)">
                                </label>
                                <label class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg cursor-pointer transition flex items-center gap-1">
                                    <span>📎 Foto / PDF</span>
                                    <input type="file" class="hidden" accept="image/*,application/pdf,.pdf" @change="uploadAttachment($event)">
                                </label>
                            </div>
                        </div>

                        <p x-show="uploadingFile" x-cloak class="text-xs text-blue-600 font-medium mb-2">⏳ Subiendo archivo...</p>

                        <div class="grid grid-cols-3 gap-2" x-show="activeEntry.media && activeEntry.media.length">
                            <template x-for="media in (activeEntry.media || [])" :key="media.id">
                                <a :href="media.original_url || media.url" target="_blank"
                                class="block aspect-square rounded-xl overflow-hidden bg-slate-100 border border-slate-200 relative group">
                                    <template x-if="(media.mime_type || '').includes('pdf') || (media.original_url || media.url || '').toLowerCase().endsWith('.pdf')">
                                        <div class="w-full h-full flex flex-col items-center justify-center p-2 bg-red-50 text-red-700 text-center">
                                            <span class="text-2xl">📄</span>
                                            <span class="text-[10px] font-bold uppercase mt-1">PDF</span>
                                            <span class="text-[10px] text-slate-600 truncate w-full px-1" x-text="media.file_name || media.name || 'Documento'"></span>
                                        </div>
                                    </template>
                                    <template x-if="!((media.mime_type || '').includes('pdf') || (media.original_url || media.url || '').toLowerCase().endsWith('.pdf'))">
                                        <img :src="media.original_url || media.url" class="w-full h-full object-cover" alt="Adjunto">
                                    </template>
                                </a>
                            </template>
                        </div>
                    </div>

                    <!-- Comentarios -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Comentarios del grupo</h4>
                        <div class="space-y-2 max-h-48 overflow-y-auto">
                            <template x-for="comment in (activeEntry?.comments || [])" :key="comment.id">
                                <div class="bg-slate-50 rounded-xl p-2.5 text-xs flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-900 block" x-text="comment.author?.name || 'Usuario'"></span>
                                        <p class="text-slate-700 mt-0.5" x-text="comment.body"></p>
                                    </div>
                                    <button type="button"
                                        @click="deleteComment(activeEntry, comment.id)"
                                        title="Eliminar comentario"
                                        class="text-slate-400 hover:text-red-600 font-bold text-sm leading-none px-1.5 py-0.5 shrink-0 transition">
                                        &times;
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="sendComment()" class="pt-3 border-t border-slate-100 flex gap-2 shrink-0">
                    <input type="text" x-model="newComment" placeholder="Escribe un comentario..." class="flex-1 bg-slate-100 rounded-full px-4 py-2 text-sm focus:outline-none">
                    <button type="submit" class="bg-blue-600 text-white rounded-full px-4 py-2 text-sm font-semibold">Enviar</button>
                </form>
            </div>
        </template>
    </div>

    <!-- MODAL PERSONALIZADO PARA ELIMINAR REGISTROS (EVENTOS, NOTAS Y LISTAS) -->
    <div x-show="entryToDelete" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[110] flex items-center justify-center p-4"
         @click.self="entryToDelete = null">
        <template x-if="entryToDelete">
            <div class="bg-white w-full max-w-sm rounded-3xl p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center text-2xl mx-auto">
                    🗑️
                </div>
                <div class="text-center space-y-1.5">
                    <h3 class="font-display font-bold text-lg text-slate-900"
                        x-text="entryToDelete.type === 'event' ? '¿Eliminar este evento?' : '¿Eliminar esta nota o lista?'"></h3>
                    <p class="text-sm text-slate-600">
                        Vas a borrar <strong class="text-slate-900" x-text="'“' + entryToDelete.title + '”'"></strong>.
                        <span x-show="entryToDelete.type === 'event'">También se eliminará de Google Calendar si estaba sincronizado.</span>
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-2">
                    <button type="button" @click="entryToDelete = null" :disabled="deleting"
                        class="py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                        Cancelar
                    </button>
                    <button type="button" @click="confirmDelete()" :disabled="deleting"
                        class="py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-sm transition">
                        <span x-show="!deleting">Sí, eliminar</span>
                        <span x-show="deleting">Eliminando...</span>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- MODAL PERSONALIZADO PARA EDITAR EVENTO, NOTA O LISTA -->
    <div x-show="editingEntry" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[100] flex items-center justify-center p-4"
         @click.self="editingEntry = null">
        <template x-if="editingEntry">
            <div class="bg-white w-full max-w-md rounded-3xl p-6 shadow-2xl space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-lg text-slate-900"
                        x-text="editingEntry.type === 'event' ? 'Editar evento' : 'Editar nota / lista'"></h3>
                    <button type="button" @click="editingEntry = null" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form @submit.prevent="saveEdit()" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Título</label>
                        <input type="text" x-model="editForm.title" required
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <template x-if="editingEntry.type === 'event'">
                        <div class="space-y-3.5">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="editForm.is_all_day" class="rounded border-slate-300 text-indigo-600">
                                <span class="text-xs font-semibold text-slate-600">Todo el día</span>
                            </label>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Inicio</label>
                                    <input type="datetime-local" x-model="editForm.starts_at"
                                        class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Fin</label>
                                    <input type="datetime-local" x-model="editForm.ends_at"
                                        class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>
                    </template>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-600">Ubicación (opcional)</label>
                            <a x-show="editForm.location && editForm.location.trim()"
                               :href="googleMapsUrl(editForm.location)"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="text-[11px] font-semibold text-blue-600 hover:underline">
                                📍 Probar en Google Maps ↗
                            </a>
                        </div>
                        <input type="text" x-model="editForm.location" placeholder="Ej. Calle Mayor 10, Leroy Merlin..."
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Notas / Detalles</label>
                        <textarea x-model="editForm.content" rows="2" placeholder="Opcional"
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-2">
                        <button type="button" @click="editingEntry = null" :disabled="savingEdit"
                            class="py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="savingEdit"
                            class="py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm transition">
                            <span x-show="!savingEdit">Guardar cambios</span>
                            <span x-show="savingEdit">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </template>
    </div>

   <!-- MODAL DE INSTRUCCIONES Y GUÍA DE USO -->
   <div x-show="showHelp" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4" @click.self="showHelp = false">
        <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-lg text-slate-900">💡 Guía rápida de SayPlan</h3>
                <button type="button" @click="showHelp = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <div class="space-y-3 text-sm text-slate-700">
                <div class="bg-blue-50/70 rounded-2xl p-3.5 space-y-1.5 border border-blue-100">
                    <h4 class="font-bold text-blue-900">1. Cómo usar el micrófono (2 modos automáticos)</h4>
                    <ul class="text-xs text-slate-700 space-y-1 pt-0.5 list-disc pl-4">
                        <li><strong>1 toque rápido (manos libres):</strong> Toca el micrófono una vez y habla. Cuando lleves casi 3 segundos en silencio, SayPlan envía tu instrucción solo (o vuelve a tocar para enviarla al instante).</li>
                        <li><strong>Mantén pulsado (frases largas o con pausas):</strong> Si necesitas pensar a mitad de frase, mantén el botón pulsado mientras hablas; no se cortará hasta que sueltes el dedo o el ratón.</li>
                        <li><strong>Respuestas y avisos hablados:</strong> SayPlan te confirma en voz alta lo que ha guardado y te advierte si dos citas se solapan. Puedes activarlo o silenciarlo en el botón <strong>🔊 Voz activa / 🔇 Voz silenciada</strong>.</li>
                    </ul>
                </div>

                <div class="bg-indigo-50/80 rounded-2xl p-3.5 space-y-1 border border-indigo-100">
                    <h4 class="font-bold text-indigo-950">2. Crea eventos, listas y notas con tu voz</h4>
                    <ul class="text-xs text-slate-700 space-y-1 pt-1 list-disc pl-4">
                        <li><strong>Con fecha y hora:</strong> <em>"Reunión mañana a las 17:30"</em> → Crea el evento con esa hora exacta.</li>
                        <li><strong>Solo fecha (sin hora):</strong> <em>"ITV del coche el jueves"</em> → Se guarda como evento de todo el día sin inventar hora.</li>
                        <li><strong>Listas y notas:</strong> <em>"Comprar leche, huevos y manzanas"</em> → Crea una lista con casillas marcables en <strong>Notas y Listas</strong>.</li>
                    </ul>
                </div>

                <div class="bg-violet-50/70 rounded-2xl p-3.5 space-y-1 border border-violet-100">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-violet-950">3. Edita, gestiona listas, comenta o cancela por voz</h4>
                        <span class="rounded-full bg-violet-600/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-violet-700">Voz</span>
                    </div>
                    <p class="text-xs text-slate-600">Modifica planes existentes o actualiza tus listas sin tocar la pantalla:</p>
                    <ul class="text-xs text-slate-700 space-y-1 pt-1 list-disc pl-4">
                        <li><strong>Mover o editar eventos:</strong> <em>"Cambia la comida familiar al sábado a las 15:00"</em></li>
                        <li><strong>Añadir o quitar de una lista:</strong> <em>"Añade pan a la lista de la compra"</em> o <em>"Quita los huevos de comprar"</em></li>
                        <li><strong>Comentar por voz:</strong> <em>"Comenta en la lista de la compra que paso a las 6"</em></li>
                        <li><strong>Cancelar o borrar:</strong> <em>"Cancela la reunión de mañana"</em> o <em>"Elimina la lista de la compra"</em></li>
                    </ul>
                </div>

                <div class="bg-purple-50/70 rounded-2xl p-3.5 space-y-1">
                    <h4 class="font-bold text-purple-900">4. Edición manual rápida (✏️) y ficha completa</h4>
                    <p class="text-xs text-slate-600">Pulsa el icono <strong>✏️</strong> en cualquier evento para editar al instante el título, fecha, hora de inicio/fin, modo <strong>Todo el día</strong>, ubicación o notas. Toca la tarjeta para añadir fotos con la cámara, PDFs o comentarios.</p>
                </div>

                <div class="bg-sky-50/70 rounded-2xl p-3.5 space-y-1">
                    <h4 class="font-bold text-sky-900">5. Sincronización en tiempo real con Google Calendar</h4>
                    <p class="text-xs text-slate-600">Pulsa <strong>Conectar Google</strong> en la barra superior. Todos los eventos que crees, edites (por voz o con <strong>✏️</strong>) o elimines en SayPlan se reflejan automáticamente en tu Google Calendar.</p>
                </div>

                <div class="bg-emerald-50/70 rounded-2xl p-3.5 space-y-1">
                    <h4 class="font-bold text-emerald-900">6. Calendarios compartidos y avisos de solapamiento</h4>
                    <p class="text-xs text-slate-600">Pulsa <strong>👥 Compartir</strong> arriba y envía tu código de 8 letras a tu familia o equipo para gestionar planes juntos. Además, SayPlan te avisa al instante (visualmente y por voz) si dos eventos coinciden a la misma hora.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" @click="showHelp = false; window.startSayPlanTour && window.startSayPlanTour()"
                    class="flex-1 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/80 font-semibold text-sm rounded-xl transition flex items-center justify-center gap-1.5">
                    <span>🎯</span><span>Repetir tour</span>
                </button>
                <button type="button" @click="showHelp = false"
                    class="flex-1 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm rounded-xl transition">
                    ¡Entendido!
                </button>
            </div>
        </div>
    </div>
   <!-- MODAL CREAR EVENTO / NOTA / LISTA MANUALMENTE -->
    <div x-show="showManualModal" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showManualModal = false">
        <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl shadow-2xl border border-slate-200 max-h-[90dvh] flex flex-col overflow-hidden">
            
            <!-- CABECERA FIJA -->
            <div class="flex items-center justify-between px-6 pt-5 pb-3 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-lg shrink-0">
                        ✍️
                    </div>
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">Nueva entrada</h3>
                        <p class="text-xs text-slate-500">En <strong>{{ $calendar->name }}</strong></p>
                    </div>
                </div>
                <button type="button" @click="showManualModal = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none p-1">&times;</button>
            </div>

            <!-- FORMULARIO (cuerpo con scroll + pie fijo) -->
            <form @submit.prevent="saveManual()" class="flex flex-col flex-1 min-h-0">
                <div class="overflow-y-auto flex-1 px-6 py-4 space-y-4">
                    <!-- Selector de tipo -->
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="manualForm.type = 'event'"
                                :class="manualForm.type === 'event' ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <span>📅</span><span>Evento</span>
                        </button>
                        <button type="button" @click="manualForm.type = 'list'"
                                :class="manualForm.type === 'list' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <span>☑️</span><span>Lista</span>
                        </button>
                        <button type="button" @click="manualForm.type = 'note'"
                                :class="manualForm.type === 'note' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <span>📝</span><span>Nota</span>
                        </button>
                    </div>

                    <!-- Título -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Título *</label>
                        <input type="text" x-model="manualForm.title" required
                               :placeholder="manualForm.type === 'event' ? 'Ej: Dentista, Cena con amigos...' : (manualForm.type === 'list' ? 'Ej: Lista de la compra...' : 'Ej: Idea para el viaje...')"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
                    </div>

                    <!-- Campos solo para EVENTO -->
                    <div x-show="manualForm.type === 'event'" class="space-y-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" x-model="manualForm.is_all_day" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span>Todo el día</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Inicio</label>
                                <input type="datetime-local" x-model="manualForm.starts_at"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Fin (opcional)</label>
                                <input type="datetime-local" x-model="manualForm.ends_at"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Lugar (opcional)</label>
                            <input type="text" x-model="manualForm.location" placeholder="Dirección o sitio"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>

                    <!-- Campos solo para LISTA -->
                    <div x-show="manualForm.type === 'list'" class="space-y-2 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80">
                        <label class="block text-xs font-semibold text-slate-700">Elementos de la lista</label>
                        <template x-for="(item, idx) in manualForm.items" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="text"
                                       x-model="manualForm.items[idx]"
                                       @keydown.enter.prevent="addManualItem()"
                                       placeholder="Escribe un elemento y pulsa Enter..."
                                       class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-emerald-500 focus:outline-none">
                                <button type="button" @click="removeManualItem(idx)"
                                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 flex items-center justify-center transition"
                                        title="Quitar elemento">
                                    &times;
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addManualItem()"
                                class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 inline-flex items-center gap-1 pt-1">
                            <span>➕</span><span>Añadir otro elemento</span>
                        </button>
                    </div>

                    <!-- Campo de texto para EVENTO o NOTA -->
                    <div x-show="manualForm.type !== 'list'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1"
                               x-text="manualForm.type === 'note' ? 'Contenido de la nota' : 'Detalles (opcional)'"></label>
                        <textarea x-model="manualForm.content" rows="3" placeholder="Escribe aquí..."
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"></textarea>
                    </div>
                </div>

                <!-- PIE FIJO CON BOTONES -->
                <div class="flex items-center justify-end gap-2 px-6 py-4 border-t border-slate-100 bg-white shrink-0 pb-[max(1rem,env(safe-area-inset-bottom))]">
                    <button type="button" @click="showManualModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="savingManual"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition">
                        <span x-show="!savingManual">Guardar</span>
                        <span x-show="savingManual">Guardando...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- MODAL 1 DE 2: ADVERTENCIA DE PRIVACIDAD AL SINCRONIZAR CALENDARIO COMPARTIDO -->
    <div x-show="showGoogleSharedWarn1" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showGoogleSharedWarn1 = false">
        <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6 space-y-4 shadow-2xl border border-amber-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-xl shrink-0">
                        ⚠️
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                            Paso 1 de 2 · Aviso de privacidad
                        </span>
                        <h3 class="font-display font-bold text-base text-slate-900 mt-0.5">
                            Vas a conectar un calendario compartido
                        </h3>
                    </div>
                </div>
                <button type="button" @click="showGoogleSharedWarn1 = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <div class="bg-amber-50/80 border border-amber-200/80 rounded-2xl p-3.5 space-y-2 text-xs text-slate-700 leading-relaxed">
                <p>
                    El calendario <strong>«{{ $calendar->name }}»</strong> es compartido. Al activar la sincronización bidireccional con Google Calendar:
                </p>
                <ul class="list-disc pl-4 space-y-1 text-slate-800">
                    <li><strong>Tus eventos de Google se importarán aquí</strong> y podrán ser vistos por el resto de miembros del grupo.</li>
                    <li><strong>Los eventos de este grupo</strong> aparecerán también en tu Google Calendar personal.</li>
                </ul>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button"
                        @click="showGoogleSharedWarn1 = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancelar
                </button>
                <button type="button"
                        @click="showGoogleSharedWarn1 = false; showGoogleSharedWarn2 = true"
                        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition">
                    Entiendo el riesgo, continuar →
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 2 DE 2: CONFIRMACIÓN DEFINITIVA DE SINCRONIZACIÓN BIDIRECCIONAL -->
    <div x-show="showGoogleSharedWarn2" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showGoogleSharedWarn2 = false">
        <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6 space-y-4 shadow-2xl border-2 border-red-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-xl shrink-0">
                        🔒
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">
                            Paso 2 de 2 · Confirmación final
                        </span>
                        <h3 class="font-display font-bold text-base text-slate-900 mt-0.5">
                            ¿Confirmas que quieres vincularlo?
                        </h3>
                    </div>
                </div>
                <button type="button" @click="showGoogleSharedWarn2 = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <p class="text-sm text-slate-600 leading-relaxed">
                Confirma que deseas sincronizar bidireccionalmente <strong>«{{ $calendar->name }}»</strong> con tu cuenta de Google. Si prefieres mantener tu agenda privada separada, te recomendamos crear un calendario personal nuevo en SayPlan.
            </p>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        @click="showGoogleSharedWarn2 = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    No, cancelar
                </button>
                <a href="{{ route('calendars.google.connect', $calendar) }}"
                   class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition inline-flex items-center gap-1.5">
                    <span>Sí, conectar con Google</span>
                </a>
            </div>
        </div>
    </div>
    

    <!-- MODAL INDEPENDIENTE: CREAR NUEVO CALENDARIO -->
    <div x-show="showCreateCalendar" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" @click.self="showCreateCalendar = false">
        <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-display font-bold text-lg text-slate-900">➕ Crear nuevo calendario</h3>
                    <p class="text-xs text-slate-500">Organiza tus planes por grupos (Familia, Trabajo, Viajes...)</p>
                </div>
                <button type="button" @click="showCreateCalendar = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('calendars.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Nombre del calendario</label>
                    <input type="text" name="name" required autofocus placeholder="Ej. Familia, Trabajo, Viaje a Roma..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                </div>

                <div class="flex items-center justify-between bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5">
                    <div>
                        <span class="block text-xs font-bold text-slate-700">Color identificativo</span>
                        <span class="text-[11px] text-slate-500">Elige un color para distinguirlo</span>
                    </div>
                    <input type="color" name="color" value="#10B981" class="w-10 h-10 p-1 rounded-xl border border-slate-200 bg-white cursor-pointer">
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" @click="showCreateCalendar = false"
                        class="py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-md shadow-blue-600/20 transition">
                        Crear calendario
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PERSONALIZADA: ELIMINAR CALENDARIO -->
    <div x-show="showDeleteCalendar" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-4" @click.self="showDeleteCalendar = false">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 shadow-2xl space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center text-2xl mx-auto">
                🗑️
            </div>
            <div class="text-center space-y-1.5">
                <h3 class="font-display font-bold text-lg text-slate-900">¿Eliminar este calendario?</h3>
                <p class="text-sm text-slate-600">
                    Vas a borrar definitivamente <strong class="text-slate-900">“{{ $calendar->name }}”</strong> junto con todos sus eventos, notas, listas y archivos adjuntos.
                </p>
            </div>
            <form method="POST" action="{{ route('calendars.destroy', $calendar) }}" @submit="deletingCalendar = true" class="grid grid-cols-2 gap-2.5 pt-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteCalendar = false" :disabled="deletingCalendar"
                    class="py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                    Cancelar
                </button>
                <button type="submit" :disabled="deletingCalendar"
                    class="py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-sm transition">
                    <span x-show="!deletingCalendar">Sí, eliminar</span>
                    <span x-show="deletingCalendar">Eliminando...</span>
                </button>
            </form>
        </div>
    </div>
    <!-- MODAL ABANDONAR CALENDARIO COMPARTIDO -->
    <div x-show="showLeaveCalendar" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="if (!leavingCalendar) showLeaveCalendar = false">
        <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6 space-y-4 shadow-2xl">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-lg shrink-0">
                    🚪
                </div>
                <div>
                    <h3 class="font-display font-bold text-base text-slate-900">Dejar de ver este calendario</h3>
                    <p class="text-xs text-slate-500">{{ $calendar->name }}</p>
                </div>
            </div>

            <p class="text-sm text-slate-600">
                Este calendario compartido desaparecerá de tu lista, pero <strong>seguirá intacto para su creador y el resto de miembros</strong>. Podrás volver a unirte en cualquier momento con su código de invitación.
            </p>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        @click="showLeaveCalendar = false"
                        :disabled="leavingCalendar"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">
                    Cancelar
                </button>

                <form method="POST"
                      action="{{ route('calendars.leave', $calendar) }}"
                      @submit="leavingCalendar = true">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            :disabled="leavingCalendar"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold disabled:opacity-50 transition">
                        <span x-show="!leavingCalendar">Dejar de ver</span>
                        <span x-show="leavingCalendar">Saliendo...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <!-- MODAL VACIAR CALENDARIO -->
<div x-show="showClearModal" x-cloak x-transition.opacity
     class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[110] flex items-center justify-center p-4"
     @click.self="showClearModal = false">
    <div class="bg-white w-full max-w-sm rounded-3xl p-6 shadow-2xl space-y-4">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center text-2xl mx-auto">
            🧹
        </div>
        <div class="text-center space-y-1">
            <h3 class="font-display font-bold text-lg text-slate-900">Vaciar calendario</h3>
            <p class="text-sm text-slate-600">Elige qué quieres eliminar. Esta acción no se puede deshacer.</p>
        </div>

        <div class="space-y-2.5">
            <button type="button" @click="clearCalendar('month')" :disabled="clearing"
                class="w-full py-2.5 px-4 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-semibold text-sm transition">
                <span x-show="!clearing">Vaciar eventos de este mes</span>
                <span x-show="clearing">Vaciando...</span>
            </button>

            <button type="button" @click="clearCalendar('all')" :disabled="clearing"
                class="w-full py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-sm transition">
                <span x-show="!clearing">Vaciar todo el calendario</span>
                <span x-show="clearing">Vaciando...</span>
            </button>

            <label class="flex items-center justify-center gap-2 pt-1 cursor-pointer">
                <input type="checkbox" x-model="clearIncludeNotes" class="rounded border-slate-300 text-red-600">
                <span class="text-xs text-slate-600">Al vaciar todo, incluir notas y listas</span>
            </label>
        </div>

        <button type="button" @click="showClearModal = false" :disabled="clearing"
            class="w-full py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
            Cancelar
        </button>
    </div>
</div>

    <!-- MODAL DE INVITACIÓN, UNIRSE Y SINCRONIZAR -->
    <div x-show="showInvite" x-cloak x-transition.opacity
         class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showInvite = false">
        <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-5 shadow-2xl max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-slate-900">👥 Compartir e invitar</h3>
                <button type="button" @click="showInvite = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
            </div>

            <!-- 1. Invitar personas -->
            <div class="bg-blue-50/90 border border-blue-100 rounded-2xl p-4 space-y-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Invitar personas a "{{ $calendar->name }}"</p>
                    <p class="text-xs text-slate-600 mt-1">Cualquier persona con este código podrá ver y dictar eventos o listas en este espacio compartido:</p>
                </div>

                <ol class="text-xs text-slate-700 space-y-1.5 bg-white/70 rounded-xl p-3 border border-blue-100">
                    <li><strong>1.</strong> Pulsa <em>"Copiar invitación"</em> y envíala por WhatsApp o email.</li>
                    <li><strong>2.</strong> Tu invitado abre el enlace directo: si es nuevo se registrará con el código ya rellenado.</li>
                    <li><strong>3.</strong> Si ya tenía cuenta, entra, pulsa <em>"👥 Compartir"</em> y pega el código en <em>"Unirse con un código"</em>.</li>
                </ol>

                <div class="flex items-center justify-between bg-white border border-blue-200 rounded-xl px-4 py-2.5">
                    <div>
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Código del calendario</span>
                        <span class="font-mono font-bold text-lg tracking-widest text-slate-900">{{ $calendar->invite_code }}</span>
                    </div>
                    <button type="button"
                        @click="copyInviteMessage()"
                        class="text-xs font-semibold bg-blue-600 text-white px-3.5 py-2 rounded-lg hover:bg-blue-700 transition">
                        <span x-text="copiedInvite ? '✅ Copiado' : 'Copiar invitación'"></span>
                    </button>
                </div>
            </div>

            <!-- 2. Unirse a otro calendario -->
            <form method="POST" action="{{ route('calendars.join') }}" class="space-y-2 border-t border-slate-100 pt-4">
                @csrf
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Unirse al calendario de otra persona</label>
                <div class="flex gap-2">
                    <input type="text" name="invite_code" maxlength="8" required placeholder="Pega aquí el código (ej. A8K9P2LM)"
                        class="flex-1 uppercase font-mono px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-600 outline-none">
                    <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition">
                        Unirme
                    </button>
                </div>
            </form>

            <!-- 3. Sincronización externa (Google Calendar) -->
            <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-800">Google Calendar</p>
                    <p class="text-[11px] text-slate-500">Sincroniza tus eventos automáticamente</p>
                </div>
                <a href="{{ route('calendars.google.connect', $calendar) }}"
                    class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 px-3.5 py-2 rounded-xl transition">
                    Conectar Google
                </a>
            </div>
        </div>
    </div>
    <!-- Modal Desconectar Google Calendar -->
    <div x-show="showDisconnectGoogle"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div @click.outside="if (!disconnectingGoogle) showDisconnectGoogle = false"
             class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 text-amber-600 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Desconectar Google Calendar</h3>
                    <p class="text-xs text-slate-500">Calendario: {{ $calendar->name }}</p>
                </div>
            </div>

            <p class="mt-4 text-sm text-slate-600">
                Los eventos que ya tienes creados en <strong>SayPlan</strong> se conservarán, pero dejarán de sincronizarse automáticamente con tu cuenta de Google.
            </p>

            <div class="mt-6 flex items-center justify-end gap-2">
                <button type="button"
                        @click="showDisconnectGoogle = false"
                        :disabled="disconnectingGoogle"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50">
                    Cancelar
                </button>

                <form method="POST"
                      action="{{ route('calendars.google.disconnect', $calendar) }}"
                      @submit="disconnectingGoogle = true">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            :disabled="disconnectingGoogle"
                            class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50 transition">
                        <span x-show="!disconnectingGoogle">Desconectar</span>
                        <span x-show="disconnectingGoogle">Desconectando...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

   <script>
        function sayPlanApp() {
            const now = new Date();
            return {
                tab: 'events',
                events: @json($events),
                notes: @json($notes),
                calendarId: {{ $calendar->id }},
                calendarColor: @json($calendar->color ?: '#2563EB'),
                currentYear: now.getFullYear(),
                currentMonth: now.getMonth(),
                selectedDate: null,
                recording: false,
                processing: false,
                mediaRecorder: null,
                audioChunks: [],
                audioContext: null,
                silenceTimer: null,
                hasSpoken: false,
                pressStartedAt: 0,
                isPressing: false,
                silenceProgress: 0,
                activeEntry: null,
                entryToDelete: null,
                deleting: false,
                uploadingFile: false,
                newComment: '',
                showCreateCalendar: false,
                showDeleteCalendar: false,
                showLeaveCalendar: false,
                leavingCalendar: false,
                showDisconnectGoogle: false,
                disconnectingGoogle: false,
                deletingCalendar: false,
                showInvite: false,
                showHelp: false,
                copiedInvite: false,
                showTipBanner: !localStorage.getItem('sayplan_tip_dismissed'),
                editingEntry: null,
                editForm: { title: '', starts_at: '', ends_at: '', location: '', content: '', is_all_day: false },
                savingEdit: false,
                isSyncingGoogle: false,
                deferredInstallPrompt: null,
                canInstallPwa: false,
                isIosDevice: false,
                showIosInstallHelp: false,
                voiceEnabled: localStorage.getItem('sayplan_voice_enabled') !== 'false',
                showGoogleSharedWarn1: false,
                showGoogleSharedWarn2: false,
                showLogoutModal: false,
                showManualModal: false,
                savingManual: false,
                showClearModal: false,
                clearing: false,
                clearIncludeNotes: false,
                manualForm: {
                    type: 'event',
                    title: '',
                    starts_at: '',
                    ends_at: '',
                    location: '',
                    content: '',
                    is_all_day: false,
                    items: [''],
                },

                init() {
                    // Detectar si ya está instalada como app (standalone)
                    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

                    if (!isStandalone) {
                        const ua = window.navigator.userAgent;
                        this.isIosDevice = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

                        // Mostrar siempre el botón mientras se navegue desde la web (PC y móvil)
                        this.canInstallPwa = true;

                        if (window.__deferredInstallPrompt) {
                            this.deferredInstallPrompt = window.__deferredInstallPrompt;
                        }

                        window.addEventListener('beforeinstallprompt', (e) => {
                            e.preventDefault();
                            this.deferredInstallPrompt = e;
                        });

                        window.addEventListener('pwa-install-available', () => {
                            this.deferredInstallPrompt = window.__deferredInstallPrompt;
                        });

                        window.addEventListener('appinstalled', () => {
                            this.canInstallPwa = false;
                            this.deferredInstallPrompt = null;
                            window.__deferredInstallPrompt = null;
                            this.showIosInstallHelp = false;
                        });
                    }

                    // Precargar voces del navegador (y actualizar cuando terminen de cargar en móvil)
                    if ('speechSynthesis' in window) {
                        window.speechSynthesis.getVoices();
                        window.speechSynthesis.addEventListener('voiceschanged', () => {
                            window.speechSynthesis.getVoices();
                        });
                    }

                 // Sincronizar cambios desde Google Calendar al abrir, al volver a la app y cada 60 segundos
                    this.pullGoogleChanges();

                    if (this._syncTimer) {
                        clearInterval(this._syncTimer);
                    }
                    this._syncTimer = setInterval(() => {
                        if (document.visibilityState === 'visible') {
                            this.pullGoogleChanges();
                        }
                    }, 60000);

                    const triggerSync = () => {
                        if (document.visibilityState === 'visible') {
                            this.pullGoogleChanges();
                        }
                    };
                    document.addEventListener('visibilitychange', triggerSync);
                    window.addEventListener('focus', triggerSync);
                    window.addEventListener('pageshow', triggerSync);
                },

                async pullGoogleChanges() {
                    if (!this.calendarId || this.isSyncingGoogle) return;
                    this.isSyncingGoogle = true;

                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 15000);

                    try {
                        const res = await fetch(`/calendars/${this.calendarId}/google/pull`, {
                            method: 'POST',
                            signal: controller.signal,
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (Array.isArray(data.events)) {
                                this.events = data.events;
                                if (this.activeEntry) {
                                    const updatedActive = data.events.find(e => e.id === this.activeEntry.id);
                                    this.activeEntry = updatedActive || null;
                                }
                            }
                        }
                    } catch (e) {
                        console.error('Error sincronizando desde Google Calendar:', e);
                    } finally {
                        clearTimeout(timeoutId);
                        this.isSyncingGoogle = false;
                    }
                },

                async triggerInstallPwa() {
                    if (this.deferredInstallPrompt) {
                        this.deferredInstallPrompt.prompt();
                        const { outcome } = await this.deferredInstallPrompt.userChoice;
                        if (outcome === 'accepted') {
                            this.canInstallPwa = false;
                        }
                        this.deferredInstallPrompt = null;
                    } else {
                        this.showIosInstallHelp = !this.showIosInstallHelp;
                    }
                },

                dismissTip() {
                    this.showTipBanner = false;
                    localStorage.setItem('sayplan_tip_dismissed', '1');
                },

                get monthLabel() {
                    return new Date(this.currentYear, this.currentMonth, 1)
                        .toLocaleDateString('es-ES', { month: 'long', year: 'numeric' });
                },

                get selectedDateLabel() {
                    if (!this.selectedDate) {
                        return 'Planes de ' + this.monthLabel;
                    }
                    const [y, m, d] = this.selectedDate.split('-').map(Number);
                    return new Date(y, m - 1, d).toLocaleDateString('es-ES', {
                        weekday: 'long', day: 'numeric', month: 'long'
                    });
                },

                entryDateStr(entry) {
                    if (!entry.starts_at) return null;
                    return this.toDateStr(new Date(entry.starts_at));
                },

                get calendarDays() {
                    const firstDay = new Date(this.currentYear, this.currentMonth, 1);
                    const startOffset = (firstDay.getDay() + 6) % 7;
                    const startDate = new Date(this.currentYear, this.currentMonth, 1 - startOffset);
                    const todayStr = this.toDateStr(new Date());
                    const days = [];

                    for (let i = 0; i < 42; i++) {
                        const d = new Date(startDate);
                        d.setDate(startDate.getDate() + i);
                        const dateStr = this.toDateStr(d);
                        days.push({
                            day: d.getDate(),
                            dateStr,
                            inMonth: d.getMonth() === this.currentMonth,
                            isToday: dateStr === todayStr,
                            events: this.events.filter(e => this.entryDateStr(e) === dateStr)
                        });
                    }
                    return days;
                },

                get filteredEvents() {
                    if (this.selectedDate) {
                        return this.events.filter(e => this.entryDateStr(e) === this.selectedDate);
                    }
                    const prefix = `${this.currentYear}-${String(this.currentMonth + 1).padStart(2, '0')}`;
                    return this.events.filter(e => {
                        const dStr = this.entryDateStr(e);
                        return dStr && dStr.startsWith(prefix);
                    });
                },

                toDateStr(d) {
                    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                },

                selectDate(dateStr) {
                    this.selectedDate = this.selectedDate === dateStr ? null : dateStr;
                },

                prevMonth() {
                    if (this.currentMonth === 0) {
                        this.currentMonth = 11;
                        this.currentYear--;
                    } else {
                        this.currentMonth--;
                    }
                    this.selectedDate = null;
                },

                nextMonth() {
                    if (this.currentMonth === 11) {
                        this.currentMonth = 0;
                        this.currentYear++;
                    } else {
                        this.currentMonth++;
                    }
                    this.selectedDate = null;
                },

                goToday() {
                    const t = new Date();
                    this.currentYear = t.getFullYear();
                    this.currentMonth = t.getMonth();
                    this.selectedDate = this.toDateStr(t);
                },

                formatDate(entry) {
                    if (!entry.starts_at) return '';
                    const d = new Date(entry.starts_at);
                    if (entry.is_all_day) {
                        return d.toLocaleDateString('es-ES', { weekday: 'short', day: 'numeric', month: 'short' });
                    }
                    return d.toLocaleDateString('es-ES', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
                },

                googleCalendarUrl(entry) {
                    const start = new Date(entry.starts_at);
                    const end = entry.ends_at ? new Date(entry.ends_at) : new Date(start.getTime() + 3600000);
                    const fmt = d => d.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
                    const params = new URLSearchParams({
                        action: 'TEMPLATE',
                        text: entry.title,
                        dates: `${fmt(start)}/${fmt(end)}`,
                        details: entry.raw_transcription || '',
                        location: entry.location || ''
                    });
                    return `https://calendar.google.com/calendar/render?${params.toString()}`;
                },

                googleMapsUrl(location) {
                    if (!location || !location.trim()) return '#';
                    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(location.trim())}`;
                },

                openEntry(entry) {
                    this.activeEntry = entry;
                },

                askDelete(entry) {
                    this.entryToDelete = entry;
                },

                onMicPressStart(event) {
                    if (this.processing) return;

                    // Desbloquear audio en iOS/Android dentro del gesto directo del usuario
                    this.unlockSpeech();

                    // Si ya estaba grabando en modo toque rápido, este segundo toque envía al instante
                    if (this.recording) {
                        this.stopRecordingClean();
                        return;
                    }

                    this.pressStartedAt = Date.now();
                    this.startRecording();
                },

                onMicPressEnd() {
                    if (!this.recording) return;

                    const heldMs = Date.now() - this.pressStartedAt;
                    // Si mantuvo pulsado más de 450 ms, envía inmediatamente al soltar
                    if (heldMs > 450) {
                        this.stopRecordingClean();
                    }
                    // Si fue un toque rápido (< 450 ms), sigue abierto hasta detectar silencio
                },

                stopRecordingClean() {
                    if (this.silenceTimer) {
                        clearInterval(this.silenceTimer);
                        this.silenceTimer = null;
                    }
                    if (this.audioContext) {
                        this.audioContext.close().catch(() => {});
                        this.audioContext = null;
                    }
                    this.silenceProgress = 0;

                    if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                        this.mediaRecorder.stop();
                    }
                    this.recording = false;
                },

                async startRecording() {
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({
                            audio: {
                                echoCancellation: true,
                                noiseSuppression: true,
                                autoGainControl: true,
                            }
                        });

                        this.audioChunks = [];
                        this.hasSpoken = false;
                        this.silenceProgress = 0;

                        const preferredTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'];
                        const supportedType = preferredTypes.find(t => MediaRecorder.isTypeSupported(t)) || '';

                        try {
                            this.mediaRecorder = supportedType
                                ? new MediaRecorder(stream, { mimeType: supportedType, audioBitsPerSecond: 32000 })
                                : new MediaRecorder(stream, { audioBitsPerSecond: 32000 });
                        } catch (e) {
                            this.mediaRecorder = supportedType
                                ? new MediaRecorder(stream, { mimeType: supportedType })
                                : new MediaRecorder(stream);
                        }

                        this.mediaRecorder.ondataavailable = e => {
                            if (e.data && e.data.size > 0) {
                                this.audioChunks.push(e.data);
                            }
                        };

                        this.mediaRecorder.onstop = async () => {
                            stream.getTracks().forEach(t => t.stop());
                            const rawMime = this.mediaRecorder.mimeType || supportedType || 'audio/webm';
                            const cleanMime = rawMime.includes('mp4') ? 'audio/mp4' : 'audio/webm';
                            const blob = new Blob(this.audioChunks, { type: cleanMime });

                            if (!this.hasSpoken || blob.size < 500) {
                                const msg = 'No te he escuchado. Mantén pulsado mientras hablas o acércate al micrófono.';
                                this.speak(msg, true);
                                return;
                            }

                            await this.sendAudio(blob);
                        };

                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (AudioCtx) {
                            this.audioContext = new AudioCtx();
                            const source = this.audioContext.createMediaStreamSource(stream);
                            const analyser = this.audioContext.createAnalyser();
                            analyser.fftSize = 512;
                            source.connect(analyser);

                            const dataArray = new Uint8Array(analyser.frequencyBinCount);
                            let lastSpeechTime = Date.now();
                            const startedAt = Date.now();
                            const SILENCE_LIMIT_MS = 2800;

                            this.silenceTimer = setInterval(() => {
                                if (!this.recording) return;

                                analyser.getByteTimeDomainData(dataArray);
                                let sum = 0;
                                for (let i = 0; i < dataArray.length; i++) {
                                    const v = (dataArray[i] - 128) / 128;
                                    sum += v * v;
                                }
                                const volume = Math.sqrt(sum / dataArray.length);

                                if (volume > 0.025) {
                                    this.hasSpoken = true;
                                    lastSpeechTime = Date.now();
                                    this.silenceProgress = 0;
                                }

                                const elapsed = Date.now() - startedAt;
                                const silenceDuration = Date.now() - lastSpeechTime;
                                const isHoldingNow = (Date.now() - this.pressStartedAt > 450) && this.isPressing;

                                if (this.hasSpoken && !isHoldingNow) {
                                    this.silenceProgress = Math.min(100, Math.round((silenceDuration / SILENCE_LIMIT_MS) * 100));
                                    if (silenceDuration >= SILENCE_LIMIT_MS) {
                                        this.stopRecordingClean();
                                    }
                                } else if (!this.hasSpoken && !isHoldingNow && elapsed > 7000) {
                                    this.stopRecordingClean();
                                }
                            }, 120);
                        }

                        this.mediaRecorder.start(250);
                        this.recording = true;
                    } catch (err) {
                        const permMsg = 'No se pudo acceder al micrófono. Revisa los permisos del navegador.';
                        this.speak(permMsg, true);
                        alert(permMsg);
                    }
                },
                async clearCalendar(scope) {
                    this.clearing = true;
                    try {
                        const res = await fetch(`/calendars/${this.calendarId}/entries/clear`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                scope,
                                year: this.currentYear,
                                month: this.currentMonth + 1, // +1 porque JS cuenta de 0 a 11
                                include_notes: this.clearIncludeNotes,
                            }),
                        });
                        if (!res.ok) throw new Error('Error al vaciar');
                        window.location.reload();
                    } catch (e) {
                        alert('No se pudo vaciar el calendario.');
                    } finally {
                        this.clearing = false;
                    }
                },

                async confirmDelete() {
                    if (!this.entryToDelete || this.deleting) return;
                    this.deleting = true;
                    const id = this.entryToDelete.id;
                    const type = this.entryToDelete.type;
                    try {
                        const res = await fetch(`/entries/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            }
                        });
                        if (res.ok) {
                            if (type === 'event') {
                                this.events = this.events.filter(e => e.id !== id);
                            } else {
                                this.notes = this.notes.filter(e => e.id !== id);
                            }
                            if (this.activeEntry && this.activeEntry.id === id) {
                                this.activeEntry = null;
                            }
                            this.entryToDelete = null;
                        }
                    } finally {
                        this.deleting = false;
                    }
                },

                async toggleRecording() {
                    this.unlockSpeech();

                    if (this.recording) {
                        if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                            this.mediaRecorder.stop();
                        }
                        this.recording = false;
                        return;
                    }

                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        this.audioChunks = [];

                        const preferredTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'];
                        const supportedType = preferredTypes.find(t => MediaRecorder.isTypeSupported(t)) || '';

                        try {
                            this.mediaRecorder = supportedType
                                ? new MediaRecorder(stream, { mimeType: supportedType, audioBitsPerSecond: 32000 })
                                : new MediaRecorder(stream, { audioBitsPerSecond: 32000 });
                        } catch (e) {
                            this.mediaRecorder = supportedType
                                ? new MediaRecorder(stream, { mimeType: supportedType })
                                : new MediaRecorder(stream);
                        }

                        this.mediaRecorder.ondataavailable = e => {
                            if (e.data && e.data.size > 0) {
                                this.audioChunks.push(e.data);
                            }
                        };

                        this.mediaRecorder.onstop = async () => {
                            stream.getTracks().forEach(t => t.stop());
                            const rawMime = this.mediaRecorder.mimeType || supportedType || 'audio/webm';
                            const cleanMime = rawMime.includes('mp4') ? 'audio/mp4' : 'audio/webm';
                            const blob = new Blob(this.audioChunks, { type: cleanMime });

                            if (blob.size < 500) {
                                const msg = 'No se capturó voz. Habla un poco más cerca o mantén pulsado un segundo más.';
                                this.speak(msg, true);
                                alert(msg);
                                return;
                            }

                            await this.sendAudio(blob);
                        };

                        this.mediaRecorder.start(250);
                        this.recording = true;
                    } catch (err) {
                        const permMsg = 'No se pudo acceder al micrófono. Revisa los permisos del navegador.';
                        this.speak(permMsg, true);
                        alert(permMsg);
                    }
                },

                async sendAudio(blob) {
                    this.processing = true;
                    const form = new FormData();
                    form.append('audio', blob, 'voice.webm');
                    form.append('timezone', Intl.DateTimeFormat().resolvedOptions().timeZone || 'Europe/Madrid');

                    try {
                        const res = await fetch(`/calendars/${this.calendarId}/voice-entries`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: form
                        });

                        if (res.ok) {
                            const data = await res.json();

                            if (data.action === 'deleted') {
                                const deletedIds = Array.isArray(data.deleted_entry_ids)
                                    ? data.deleted_entry_ids.map(Number)
                                    : (data.deleted_entry_id ? [Number(data.deleted_entry_id)] : []);

                                if (deletedIds.length > 0) {
                                    this.events = this.events.filter(e => !deletedIds.includes(Number(e.id)));
                                    this.notes = this.notes.filter(n => !deletedIds.includes(Number(n.id)));
                                    if (this.activeEntry && deletedIds.includes(Number(this.activeEntry.id))) {
                                        this.activeEntry = null;
                                    }
                                }

                                this.speak(data.spoken_message || 'Entrada eliminada.');
                                return;
                            }

                            if (data.action === 'not_found') {
                                this.speak(data.spoken_message || data.message || 'No he encontrado ninguna coincidencia.', true);
                                return;
                            }

                            const entry = data.entry || data;

                            if (entry && entry.id) {
                                if (data.action === 'updated') {
                                    const eventIdx = this.events.findIndex(e => e.id === entry.id);
                                    if (eventIdx !== -1) {
                                        this.events.splice(eventIdx, 1, entry);
                                    } else if (entry.type === 'event') {
                                        this.events.unshift(entry);
                                    }

                                    const noteIdx = this.notes.findIndex(n => n.id === entry.id);
                                    if (noteIdx !== -1) {
                                        this.notes.splice(noteIdx, 1, entry);
                                    } else if (entry.type !== 'event') {
                                        this.notes.unshift(entry);
                                    }
                                    if (this.activeEntry && this.activeEntry.id === entry.id) {
                                        this.activeEntry = entry;
                                    }

                                    this.tab = entry.type === 'event' ? 'events' : 'notes';
                                } else {
                                    if (entry.type === 'event') {
                                        if (!this.events.some(e => e.id === entry.id)) {
                                            this.events.unshift(entry);
                                        }
                                        this.tab = 'events';
                                    } else {
                                        if (!this.notes.some(n => n.id === entry.id)) {
                                            this.notes.unshift(entry);
                                        }
                                        this.tab = 'notes';
                                    }
                                }

                                const fallbackSpeech = data.action === 'updated'
                                    ? `He actualizado ${entry.title}.`
                                    : `He guardado ${entry.title}.`;

                                this.speak(data.spoken_message || fallbackSpeech, Boolean(data.conflict));
                            }
                        } else {
                            const errData = await res.json().catch(() => ({}));
                            const errorMsg = errData.message || 'No se pudo procesar la nota de voz.';
                            this.speak(`Atención. ${errorMsg}`, true);
                            alert(errorMsg);
                        }
                    } catch (err) {
                        const netMsg = 'Error de conexión al procesar el audio.';
                        this.speak(`Atención. ${netMsg}`, true);
                        alert(netMsg);
                    } finally {
                        this.processing = false;
                    }
                },

                toggleVoiceFeedback() {
                    this.voiceEnabled = !this.voiceEnabled;
                    localStorage.setItem('sayplan_voice_enabled', this.voiceEnabled ? 'true' : 'false');
                    if (!this.voiceEnabled && 'speechSynthesis' in window) {
                        window.speechSynthesis.cancel();
                    } else if (this.voiceEnabled) {
                        this.speak('Respuestas de voz activadas.');
                    }
                },

                unlockSpeech() {
                    if (!this.voiceEnabled || !('speechSynthesis' in window)) return;
                    try {
                        window.speechSynthesis.cancel();
                        const silent = new SpeechSynthesisUtterance(' ');
                        silent.volume = 0;
                        silent.rate = 10;
                        silent.lang = 'es-ES';
                        window.speechSynthesis.speak(silent);
                    } catch (e) {
                        // Ignorar si el navegador aún no permite inicializar
                    }
                },

                speak(text, isWarning = false) {
                    if (!this.voiceEnabled || !text || !('speechSynthesis' in window)) return;

                    try {
                        window.speechSynthesis.cancel();
                        if (window.speechSynthesis.paused) {
                            window.speechSynthesis.resume();
                        }

                        const utterance = new SpeechSynthesisUtterance(text);
                        utterance.lang = 'es-ES';
                        utterance.rate = isWarning ? 1.0 : 1.05;
                        utterance.pitch = isWarning ? 0.95 : 1.0;

                        const voices = window.speechSynthesis.getVoices();
                        const spanishVoice = voices.find(v => v.lang.startsWith('es') && (v.name.includes('Google') || v.name.includes('Monica') || v.name.includes('Paulina') || v.name.includes('Jorge')))
                            || voices.find(v => v.lang.startsWith('es'));

                        if (spanishVoice) {
                            utterance.voice = spanishVoice;
                        }

                        setTimeout(() => {
                            window.speechSynthesis.speak(utterance);
                        }, 60);
                    } catch (e) {
                        console.warn('No se pudo reproducir la voz:', e);
                    }
                },

                async toggleItem(item) {
                    item.is_done = !item.is_done;
                    await fetch(`/entry-items/${item.id}/toggle`, {
                        method: 'PATCH',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });
                },

                async uploadAttachment(event) {
                    const file = event.target.files[0];
                    if (!file || !this.activeEntry) return;
                    this.uploadingFile = true;
                    const form = new FormData();
                    form.append('file', file);
                    try {
                        const res = await fetch(`/entries/${this.activeEntry.id}/attachments`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: form
                        });
                        const data = await res.json();
                        if (res.ok) {
                            if (!this.activeEntry.media) this.activeEntry.media = [];
                            this.activeEntry.media.push({
                                id: data.id,
                                name: data.name,
                                file_name: data.name,
                                mime_type: data.mime_type,
                                original_url: data.url,
                                url: data.url
                            });
                        } else {
                            alert(data.message || 'No se pudo subir el archivo.');
                        }
                    } catch (err) {
                        alert('Error al subir el archivo (puede que supere el límite de tamaño del servidor).');
                    } finally {
                        this.uploadingFile = false;
                        event.target.value = '';
                    }
                },

                async sendComment() {
                    if (!this.newComment.trim() || !this.activeEntry) return;
                    const body = this.newComment.trim();
                    this.newComment = '';

                    const res = await fetch(`/entries/${this.activeEntry.id}/comments`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ body })
                    });

                    if (res.ok) {
                        const comment = await res.json();
                        if (!this.activeEntry.comments) this.activeEntry.comments = [];
                        this.activeEntry.comments.push(comment);

                        // Sincronizar también con la tarjeta principal en notes/events
                        const note = this.notes.find(n => n.id === this.activeEntry.id);
                        if (note && note !== this.activeEntry) {
                            if (!note.comments) note.comments = [];
                            note.comments.push(comment);
                        }
                        const event = this.events.find(e => e.id === this.activeEntry.id);
                        if (event && event !== this.activeEntry) {
                            if (!event.comments) event.comments = [];
                            event.comments.push(comment);
                        }
                    }
                },

                async deleteComment(entry, commentId) {
                    const res = await fetch(`/comments/${commentId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        const filterFn = c => c.id !== commentId;
                        entry.comments = (entry.comments || []).filter(filterFn);

                        const note = this.notes.find(n => n.id === entry.id);
                        if (note) note.comments = (note.comments || []).filter(filterFn);

                        const event = this.events.find(e => e.id === entry.id);
                        if (event) event.comments = (event.comments || []).filter(filterFn);

                        if (this.activeEntry && this.activeEntry.id === entry.id) {
                            this.activeEntry.comments = (this.activeEntry.comments || []).filter(filterFn);
                        }
                    }
                },

                copyInviteMessage() {
                    const inviteLink = "{{ route('login', ['code' => $calendar->invite_code]) }}";
                    const msg = `Únete a nuestro calendario "{{ $calendar->name }}" en SayPlan:\n${inviteLink}\n\nCódigo de invitación: {{ $calendar->invite_code }}`;
                    navigator.clipboard.writeText(msg);
                    this.copiedInvite = true;
                    setTimeout(() => this.copiedInvite = false, 2500);
                },

                openEdit(entry) {
                    this.editingEntry = entry;
                    const toLocalInput = (iso) => {
                        if (!iso) return '';
                        const d = new Date(iso);
                        const pad = n => String(n).padStart(2, '0');
                        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                    };
                    this.editForm = {
                        title: entry.title || '',
                        starts_at: toLocalInput(entry.starts_at),
                        ends_at: toLocalInput(entry.ends_at),
                        location: entry.location || '',
                        content: entry.content || '',
                        is_all_day: Boolean(entry.is_all_day),
                    };
                },

                async saveEdit() {
                    if (!this.editingEntry) return;
                    this.savingEdit = true;
                    try {
                        const res = await fetch(`/entries/${this.editingEntry.id}`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({
                                title: this.editForm.title.trim(),
                                starts_at: this.editForm.starts_at ? new Date(this.editForm.starts_at).toISOString() : null,
                                ends_at: this.editForm.ends_at ? new Date(this.editForm.ends_at).toISOString() : null,
                                location: this.editForm.location.trim() || null,
                                content: this.editForm.content.trim() || null,
                                is_all_day: this.editForm.is_all_day,
                            }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data.entry.type === 'event') {
                                const idx = this.events.findIndex(e => e.id === data.entry.id);
                                if (idx !== -1) this.events.splice(idx, 1, data.entry);
                            } else {
                                const idx = this.notes.findIndex(n => n.id === data.entry.id);
                                if (idx !== -1) this.notes.splice(idx, 1, data.entry);
                            }
                            if (this.activeEntry && this.activeEntry.id === data.entry.id) {
                                this.activeEntry = data.entry;
                            }
                            this.editingEntry = null;
                        }
                    } finally {
                        this.savingEdit = false;
                    }
                },
                async shareEntry(entry) {
                    if (!entry) return;

                    const lines = [];
                    const isEvent = entry.type === 'event';
                    const icon = isEvent ? '📅' : (entry.type === 'list' ? '🛒' : '📝');

                    lines.push(`${icon} ${entry.title}`);

                    // Fecha y hora (solo para eventos)
                    if (isEvent && entry.starts_at) {
                        const start = new Date(entry.starts_at);
                        const dateStr = start.toLocaleDateString('es-ES', {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                        });

                        if (entry.is_all_day) {
                            lines.push(`🕒 ${dateStr} (Todo el día)`);
                        } else {
                            const timeStr = start.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
                            let range = timeStr;
                            if (entry.ends_at) {
                                const end = new Date(entry.ends_at);
                                range += ` – ${end.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })}`;
                            }
                            lines.push(`🕒 ${dateStr} · ${range}`);
                        }
                    }

                    // Ubicación
                    if (entry.location) {
                        lines.push(`📍 ${entry.location}`);
                    }

                    // Notas o contenido
                    if (entry.content) {
                        lines.push(`📝 ${entry.content}`);
                    }

                    // Si es una lista con items
                    if (entry.type === 'list' && Array.isArray(entry.items) && entry.items.length) {
                        lines.push('');
                        entry.items.forEach(item => {
                            const mark = item.done ? '✅' : '⬜';
                            lines.push(`${mark} ${item.text ?? item.title ?? item}`);
                        });
                    }

                    lines.push('');
                    lines.push('— Enviado con SayPlan');

                    const shareText = lines.join('\n');

                    // 1. En móvil / navegadores compatibles: abre el menú nativo (WhatsApp, Mail, Telegram...)
                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: entry.title,
                                text: shareText,
                            });
                            return;
                        } catch (err) {
                            // Si el usuario cancela el menú de compartir, no hacemos nada
                            if (err.name === 'AbortError') return;
                        }
                    }

                    // 2. Fallback en PC o si navigator.share no está disponible: copiar al portapapeles
                    try {
                        await navigator.clipboard.writeText(shareText);
                        alert('Evento copiado al portapapeles. ¡Ya puedes pegarlo donde quieras!');
                    } catch {
                        // Fallback antiguo por si el navegador bloquea clipboard
                        prompt('Copia el texto para compartir:', shareText);
                    }
                },
                downloadIcs(entry) {
                    if (!entry || entry.type !== 'event' || !entry.starts_at) return;

                    const escapeIcs = (text = '') => String(text)
                        .replace(/\\/g, '\\\\')
                        .replace(/\n/g, '\\n')
                        .replace(/,/g, '\\,')
                        .replace(/;/g, '\\;');

                    const pad = n => String(n).padStart(2, '0');

                    const formatUtc = (date) => {
                        return date.getUTCFullYear()
                            + pad(date.getUTCMonth() + 1)
                            + pad(date.getUTCDate())
                            + 'T'
                            + pad(date.getUTCHours())
                            + pad(date.getUTCMinutes())
                            + pad(date.getUTCSeconds())
                            + 'Z';
                    };

                    const formatAllDay = (date) => {
                        return date.getFullYear()
                            + pad(date.getMonth() + 1)
                            + pad(date.getDate());
                    };

                    const start = new Date(entry.starts_at);
                    let dtStartLine = '';
                    let dtEndLine = '';

                    if (entry.is_all_day) {
                        const end = entry.ends_at
                            ? new Date(entry.ends_at)
                            : new Date(start.getFullYear(), start.getMonth(), start.getDate() + 1);
                        dtStartLine = `DTSTART;VALUE=DATE:${formatAllDay(start)}`;
                        dtEndLine = `DTEND;VALUE=DATE:${formatAllDay(end)}`;
                    } else {
                        const end = entry.ends_at
                            ? new Date(entry.ends_at)
                            : new Date(start.getTime() + 60 * 60 * 1000); // +1 hora por defecto
                        dtStartLine = `DTSTART:${formatUtc(start)}`;
                        dtEndLine = `DTEND:${formatUtc(end)}`;
                    }

                    const lines = [
                        'BEGIN:VCALENDAR',
                        'VERSION:2.0',
                        'PRODID:-//SayPlan//ES',
                        'CALSCALE:GREGORIAN',
                        'METHOD:PUBLISH',
                        'BEGIN:VEVENT',
                        `UID:sayplan-${entry.id}@sayplan.app`,
                        `DTSTAMP:${formatUtc(new Date())}`,
                        dtStartLine,
                        dtEndLine,
                        `SUMMARY:${escapeIcs(entry.title)}`,
                    ];

                    if (entry.location) {
                        lines.push(`LOCATION:${escapeIcs(entry.location)}`);
                    }

                    if (entry.content) {
                        lines.push(`DESCRIPTION:${escapeIcs(entry.content)}`);
                    }

                    lines.push('END:VEVENT', 'END:VCALENDAR');

                    const icsContent = lines.join('\r\n');
                    const blob = new Blob([icsContent], { type: 'text/calendar;charset=utf-8' });
                    const url = URL.createObjectURL(blob);

                    const a = document.createElement('a');
                    a.href = url;
                    const safeName = (entry.title || 'evento')
                        .toLowerCase()
                        .replace(/[^a-z0-9áéíóúüñ]+/gi, '-')
                        .replace(/^-|-$/g, '');
                    a.download = `${safeName || 'evento'}.ics`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                },

                openManual(defaultType = 'event') {
                    const pad = n => String(n).padStart(2, '0');
                    const base = this.selectedDate ? new Date(`${this.selectedDate}T09:00:00`) : new Date();
                    if (!this.selectedDate) {
                        base.setMinutes(0, 0, 0);
                        base.setHours(base.getHours() + 1);
                    }
                    const localStart = `${base.getFullYear()}-${pad(base.getMonth() + 1)}-${pad(base.getDate())}T${pad(base.getHours())}:${pad(base.getMinutes())}`;

                    this.manualForm = {
                        type: defaultType,
                        title: '',
                        starts_at: localStart,
                        ends_at: '',
                        location: '',
                        content: '',
                        is_all_day: false,
                        items: [''],
                    };
                    this.showManualModal = true;
                },

                addManualItem() {
                    this.manualForm.items.push('');
                },

                removeManualItem(index) {
                    if (this.manualForm.items.length > 1) {
                        this.manualForm.items.splice(index, 1);
                    } else {
                        this.manualForm.items[0] = '';
                    }
                },

                async saveManual() {
                    if (!this.manualForm.title.trim() || this.savingManual) return;
                    this.savingManual = true;
                    try {
                        const isEvent = this.manualForm.type === 'event';
                        const isList = this.manualForm.type === 'list';

                        const payload = {
                            type: this.manualForm.type,
                            title: this.manualForm.title.trim(),
                            starts_at: isEvent && this.manualForm.starts_at ? new Date(this.manualForm.starts_at).toISOString() : null,
                            ends_at: isEvent && this.manualForm.ends_at ? new Date(this.manualForm.ends_at).toISOString() : null,
                            location: isEvent ? (this.manualForm.location.trim() || null) : null,
                            content: !isList ? (this.manualForm.content.trim() || null) : null,
                            is_all_day: isEvent ? Boolean(this.manualForm.is_all_day) : false,
                            items: isList ? this.manualForm.items.map(i => i.trim()).filter(Boolean) : [],
                        };

                        const res = await fetch(`/calendars/${this.calendarId}/entries`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(payload),
                        });

                        if (res.ok) {
                            const data = await res.json();
                            const entry = data.entry;
                            if (entry.type === 'event') {
                                this.events.unshift(entry);
                                this.tab = 'events';
                            } else {
                                this.notes.unshift(entry);
                                this.tab = 'notes';
                            }
                            this.showManualModal = false;
                        } else {
                            const err = await res.json().catch(() => ({}));
                            alert(err.message || 'No se pudo guardar la entrada.');
                        }
                    } finally {
                        this.savingManual = false;
                    }
                },
                
            };
        }
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js');
            });
        }
    </script>
    <script>
    function calendarReorder() {
        return {
            open: false,
            saving: false,
            items: @json($calendars->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'color' => $c->color])->values()),
            move(index, direction) {
                const target = index + direction;
                if (target < 0 || target >= this.items.length) return;
                const copy = [...this.items];
                [copy[index], copy[target]] = [copy[target], copy[index]];
                this.items = copy;
            },
            async save() {
                this.saving = true;
                try {
                    const res = await fetch('{{ route('calendars.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            calendar_ids: this.items.map(c => c.id),
                        }),
                    });
                    if (!res.ok) throw new Error('Error guardando el orden');
                    window.location.reload();
                } catch (e) {
                    alert('No se pudo guardar el orden de los calendarios.');
                    this.saving = false;
                }
            }
        };
    }
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.startSayPlanTour = function () {
        const driver = window.driver.js.driver;

        const steps = [
            {
                element: '[data-tour="mic"]',
                popover: {
                    title: '1. Habla con SayPlan',
                    description: 'Pulsa una vez para dictar en manos libres o mantén pulsado para frases largas. Prueba a decir: "Dentista el martes a las 10".',
                    side: 'top',
                    align: 'center',
                }
            },
            {
                element: '[data-tour="calendar-switcher"]',
                popover: {
                    title: '2. Tus calendarios',
                    description: 'Cambia entre tus calendarios personales o compartidos y ordénalos con el botón ⇅.',
                    side: 'bottom',
                    align: 'start',
                }
            },
            {
                element: '[data-tour="share"]',
                popover: {
                    title: '3. Comparte en equipo o familia',
                    description: 'Usa tu código para invitar a otras personas y compartir eventos y listas.',
                    side: 'bottom',
                    align: 'center',
                }
            },
            {
                element: '[data-tour="google"]',
                popover: {
                    title: '4. Google Calendar',
                    description: 'Conecta tu cuenta para que todo se sincronice en tiempo real.',
                    side: 'bottom',
                    align: 'center',
                }
            },
            {
                element: '[data-tour="apple"]',
                popover: {
                    title: '5. Suscríbete en Apple Calendar',
                    description: '¿Usas iPhone, iPad o Mac? Pulsa aquí para añadir este calendario a tu app Calendario de Apple y que se actualice solo.',
                    side: 'bottom',
                    align: 'end'
                }
            },
            {
                    element: '[data-tour="help"]',
                    popover: {
                        title: '6. Guía y tour',
                        description: 'Dentro de Opciones (o en el icono 💡 en móvil) puedes ver todos los comandos de voz o repetir este tour cuando quieras.',
                        side: 'bottom',
                        align: 'center',
                    }
                }
        ].filter(step => document.querySelector(step.element)); // Ignora los que no existan en pantalla

        const tour = driver({
            showProgress: true,
            allowClose: true,
            nextBtnText: 'Siguiente →',
            prevBtnText: '← Atrás',
            doneBtnText: '¡Empezar!',
            progressText: '@{{current}} de @{{total}}',
            steps,
            onDestroyed: () => {
                localStorage.setItem('sayplan_tour_done_v1', '1');
            }
        });

        tour.drive();
    };

    // Lanzar automáticamente solo la primera vez
    if (!localStorage.getItem('sayplan_tour_done_v1')) {
        setTimeout(() => window.startSayPlanTour(), 600);
    }
});
</script>
</body>
</html>