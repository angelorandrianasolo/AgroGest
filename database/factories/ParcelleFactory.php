<?php

namespace Database\Factories;

use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Parcelle> */
class ParcelleFactory extends Factory
{
    protected $model = Parcelle::class;

    public function definition(): array
    {
        return [
            'exploitation_id' => Exploitation::factory(),
            'nom' => 'Parcelle '.fake()->unique()->word(),
            'code' => strtoupper(fake()->bothify('P-##')),
            'superficie' => fake()->randomFloat(2, 0.1, 5),
            'localisation' => 'Bloc '.fake()->randomElement(['A','B','C']),
            'statut' => 'active',
        ];
    }
}
