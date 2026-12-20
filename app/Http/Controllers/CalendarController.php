<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CalendarController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $color = $validated['color'] ?? '#2563EB';

        $calendar = Calendar::create([
            'owner_id' => $request->user()->id,
            'name' => $validated['name'],
            'color' => $color,
        ]);

        $calendar->members()->attach($request->user()->id, [
            'role' => 'admin',
            'member_color' => $color,
        ]);

        return redirect()->route('dashboard', ['calendar_id' => $calendar->id]);
    }

    public function join(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'size:8'],
        ]);

        $calendar = Calendar::where('invite_code', strtoupper(trim($validated['invite_code'])))->first();

        if (! $calendar) {
            return back()->withErrors(['invite_code' => 'El código de invitación no es válido.']);
        }

        $userId = $request->user()->id;

        // Si ya es el dueño o ya está unido, no sobrescribimos su rol ni color
        if ((int) $calendar->owner_id === (int) $userId || $calendar->members()->where('user_id', $userId)->exists()) {
            return redirect()->route('dashboard', ['calendar_id' => $calendar->id]);
        }

        $palette = ['#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444'];
        $memberColor = $palette[$calendar->members()->count() % count($palette)];

        $calendar->members()->attach($userId, [
            'role' => 'member',
            'member_color' => $memberColor,
        ]);

        return redirect()->route('dashboard', ['calendar_id' => $calendar->id]);
    }

    public function destroy(Request $request, Calendar $calendar): RedirectResponse
    {
        $user = $request->user();

        abort_unless((int) $calendar->owner_id === (int) $user->id, 403, 'Solo el creador puede eliminar este calendario.');

        if ($user->calendars()->count() <= 1) {
            return back()->with('error', 'No puedes eliminar tu único calendario.');
        }

        $calendar->delete();

        return redirect()->route('dashboard')->with('success', 'Calendario eliminado correctamente.');
    }

    public function leave(Request $request, Calendar $calendar): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $calendar->members()->where('user_id', $user->id)->exists(),
            403
        );

        if ((int) $calendar->owner_id === (int) $user->id) {
            return back()->withErrors([
                'calendar' => 'Eres el creador de este calendario. Si quieres borrarlo, usa el botón Eliminar.',
            ]);
        }

        // Desvincular solo al usuario actual del calendario compartido
        $calendar->members()->detach($user->id);

        // Buscar otro calendario del usuario o crearle uno personal si era el único
        $nextCalendar = $user->calendars()->first();

        if (! $nextCalendar) {
            $nextCalendar = Calendar::create([
                'owner_id' => $user->id,
                'name' => 'Mi SayPlan',
                'color' => '#2563EB',
            ]);
            $nextCalendar->members()->attach($user->id, [
                'role' => 'admin',
                'member_color' => '#2563EB',
            ]);
        }

        return redirect()
            ->route('dashboard', ['calendar_id' => $nextCalendar->id])
            ->with('status', "Has dejado de ver el calendario «{$calendar->name}».");
    }

        public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'calendar_ids' => ['required', 'array', 'min:1'],
            'calendar_ids.*' => ['integer'],
        ]);

        $user = $request->user();
        $allowedIds = $user->calendars()->pluck('calendars.id')->all();

        $position = 1;
        foreach ($data['calendar_ids'] as $calendarId) {
            if (in_array((int) $calendarId, $allowedIds, true)) {
                $user->calendars()->updateExistingPivot((int) $calendarId, [
                    'position' => $position++,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }
}