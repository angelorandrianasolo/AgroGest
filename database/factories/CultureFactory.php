<?php

namespace Database\Factories;

use App\Models\Culture;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Culture> */
class CultureFactory extends Factory
{
    protected $model = Culture::class;

    public function definition(): array
    {
        return [
            'nom' => fake()->unique()->randomElement(['Tomate','Laitue','Carotte','Chou','Poivron','Aubergine','Oignon','Concombre','Courgette','Radis']),
            'actif' => true,
        ];
    }
}
