<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index()
    {
        return view('settings.index');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenoms' => 'required|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with([
            'success' => 'Votre profil a été mis à jour.',
            'updated_section' => 'profile',
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        // Le cast « hashed » du modèle User se charge du hachage.
        $request->user()->update(['password' => $validated['password']]);

        return back()->with([
            'success' => 'Votre mot de passe a été modifié.',
            'updated_section' => 'password',
        ]);
    }
}
