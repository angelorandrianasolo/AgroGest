<?php

namespace Database\Factories;

use App\Enums\StatutCampagne;
use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Campagne> */
class CampagneFactory extends Factory
{
    protected $model = Campagne::class;

    public function definition(): array
    {
        $debut = fake()->dateTimeBetween('-2 months', 'now');
        return [
            'exploitation_id' => Exploitation::factory(),
            'parcelle_id' => Parcelle::factory(),
            'culture_id' => Culture::factory(),
            'nom' => 'Campagne '.fake()->unique()->word(),
            'date_debut_prevue' => $debut->format('Y-m-d'),
            'date_fin_prevue' => (clone $debut)->modify('+90 days')->format('Y-m-d'),
            'superficie_cultivee' => fake()->randomFloat(2, 0.1, 3),
            'statut' => StatutCampagne::Planifiee->value,
        ];
    }

    public function enCours(): static
    {
        return $this->state(fn () => [
            'statut' => StatutCampagne::EnCours->value,
            'date_debut_reelle' => now()->subDays(10)->toDateString(),
        ]);
    }
}
