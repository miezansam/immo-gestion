<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Crée le compte administrateur à partir des variables d'environnement
     * ADMIN_EMAIL / ADMIN_PASSWORD. Aucun secret n'est versionné.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@immogestion.ci');
        $password = env('ADMIN_PASSWORD');
        $generated = blank($password);

        if ($generated) {
            $password = Str::password(16);
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'nom' => env('ADMIN_NOM', 'Administrateur'),
                'prenoms' => env('ADMIN_PRENOMS', 'Principal'),
                'password' => $password,
                'role' => 'admin',
                'actif' => true,
            ]
        );

        if (! $admin->email_verified_at) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        if ($admin->wasRecentlyCreated && $generated) {
            $this->command?->warn("Compte admin créé : {$email} / {$password} — changez ce mot de passe dès la première connexion.");
        }
    }
}
