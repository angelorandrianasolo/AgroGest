<?php

namespace Database\Factories;

use App\Enums\StatutRecolte;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\UniteMesure;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Recolte> */
class RecolteFactory extends Factory
{
    protected $model = Recolte::class;

    public function definition(): array
    {
        return [
            'exploitation_id' => Exploitation::factory(),
            'campagne_id' => Campagne::factory(),
            'user_id' => User::factory(),
            'unite_id' => UniteMesure::factory(),
            'quantite' => fake()->randomFloat(3, 1, 200),
            'date_recolte' => now()->toDateString(),
            'statut' => StatutRecolte::EnAttente->value,
        ];
    }
}
