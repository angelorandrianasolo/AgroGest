<?php

namespace Database\Factories;

use App\Models\UniteMesure;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UniteMesure> */
class UniteMesureFactory extends Factory
{
    protected $model = UniteMesure::class;

    public function definition(): array
    {
        return [
            'nom' => fake()->unique()->word(),
            'symbole' => fake()->unique()->lexify('??'),
            'categorie' => 'masse',
            'facteur_conversion' => 1,
        ];
    }
}
