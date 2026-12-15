<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Calendar;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'access_code' => ['required', 'string',
                function ($attribute, $value, $fail) {
                    $expected = config('app.registration_code');
                    if ($expected && trim($value) !== $expected) {
                        $fail('El código de invitación no es válido. Solicita acceso al administrador.');
                    }
                },
            ],
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $calendar = Calendar::create([
                'owner_id' => $user->id,
                'name' => 'Mi calendario',
                'color' => '#2563eb',
            ]);

            // Vincula al usuario como propietario en la tabla pivote si existe la relación
            if (method_exists($calendar, 'members')) {
                $calendar->members()->syncWithoutDetaching([
                    $user->id => ['role' => 'owner'],
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}