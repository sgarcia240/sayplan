<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SayPlan — Gestión de Usuarios</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 p-4 sm:p-8">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold">Usuarios registrados ({{ $users->count() }})</h1>
                <p class="text-xs text-slate-500">Panel exclusivo de administración</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold bg-white border border-slate-200 px-3.5 py-2 rounded-xl hover:bg-slate-100">
                ← Volver al calendario
            </a>
        </div>

        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 shadow-xs">
            @foreach($users as $u)
                <div class="p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-sm text-slate-900">
                            {{ $u->name }}
                            @if($u->id === auth()->id())
                                <span class="ml-1.5 text-[10px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">Tú</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-500">{{ $u->email }} · Registrado {{ $u->created_at->diffForHumans() }}</p>
                    </div>

                    @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('¿Eliminar definitivamente a {{ $u->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                Eliminar
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>