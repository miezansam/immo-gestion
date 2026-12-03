<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Locataire>
 */
class LocataireFactory extends Factory
{
    public function definition(): array
    {
        return [
            'civilite' => 'M',
            'nom' => fake()->lastName(),
            'prenoms' => fake()->firstName(),
            'telephone' => '05' . fake()->numerify('########'),
            'type_piece' => 'cni',
            'numero_piece' => 'CI' . fake()->unique()->numerify('##########'),
            'actif' => true,
            'gestionnaire_id' => User::factory(),
        ];
    }
}
