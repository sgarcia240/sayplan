<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:7'],
        ]);

        $color = $request->input('color', '#2563EB');

        $calendar = Calendar::create([
            'owner_id' => $request->user()->id,
            'name' => $request->name,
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
        $request->validate([
            'invite_code' => ['required', 'string', 'size:8'],
        ]);

        $calendar = Calendar::where('invite_code', strtoupper(trim($request->invite_code)))->first();

        if (! $calendar) {
            return back()->withErrors(['invite_code' => 'El código de invitación no es válido.']);
        }

        $palette = ['#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444'];
        $memberColor = $palette[$calendar->members()->count() % count($palette)];

        $calendar->members()->syncWithoutDetaching([
            $request->user()->id => [
                'role' => 'member',
                'member_color' => $memberColor,
            ],
        ]);

        return redirect()->route('dashboard', ['calendar_id' => $calendar->id]);
    }
    public function destroy(Request $request, Calendar $calendar)
    {
        $user = $request->user();

        // Solo el propietario puede eliminar el calendario
        abort_unless((int) $calendar->owner_id === (int) $user->id, 403, 'Solo el creador puede eliminar este calendario.');

        // Evitar que el usuario se quede con 0 calendarios
        if ($user->calendars()->count() <= 1) {
            return back()->with('error', 'No puedes eliminar tu único calendario.');
        }

        $calendar->delete();

        return redirect()->route('dashboard')->with('success', 'Calendario eliminado correctamente.');
    }
}