<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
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
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);

        $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenoms' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:' . User::class],
            'telephone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'password' => ['required', 'confirmed', Rules\Password::min(8)->letters()->numbers()],
        ], [
            'telephone.regex' => 'Saisissez un numéro valide, par exemple 07 08 09 10 11.',
        ]);

        $user = User::create([
            'nom' => mb_strtoupper(trim($request->nom)),
            'prenoms' => trim($request->prenoms),
            'email' => $request->email,
            'telephone' => trim($request->telephone),
            'password' => $request->password,
            'role' => 'gestionnaire',
            'actif' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', "Bienvenue {$user->prenoms}, votre espace de gestion est prêt.");
    }
}
