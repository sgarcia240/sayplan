<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        $adminEmail = config('app.admin_email');
        abort_unless($adminEmail && strtolower($request->user()->email) === strtolower($adminEmail), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $users = User::orderByDesc('created_at')->get();
        return view('admin.users', compact('users'));
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorizeAdmin($request);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta de administrador.');
        }

        $user->delete();
        return back()->with('success', 'Usuario eliminado correctamente.');
    }
}