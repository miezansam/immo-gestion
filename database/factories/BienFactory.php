<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Bien>
 */
class BienFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(['villa', 'appartement', 'studio']),
            'titre' => 'Appartement ' . fake()->numberBetween(2, 5) . ' pièces',
            'adresse' => 'Rue ' . fake()->numberBetween(1, 300),
            'commune' => fake()->randomElement(['Cocody', 'Plateau', 'Marcory', 'Yopougon']),
            'quartier' => fake()->randomElement(['Riviera 2', 'Angré', 'Zone 4', 'II Plateaux']),
            'ville' => 'Abidjan',
            'prix_loyer' => 250000,
            'prix_caution' => 500000,
            'charges' => 0,
            'nom_proprietaire' => fake()->name(),
            'statut' => 'disponible',
            'gestionnaire_id' => User::factory(),
        ];
    }
}
