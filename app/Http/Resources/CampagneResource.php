<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampagneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exploitation_id' => $this->exploitation_id,
            'parcelle_id' => $this->parcelle_id,
            'culture_id' => $this->culture_id,
            'nom' => $this->nom,
            'variete' => $this->variete,
            'date_debut_prevue' => $this->date_debut_prevue?->format('Y-m-d'),
            'date_fin_prevue' => $this->date_fin_prevue?->format('Y-m-d'),
            'date_debut_reelle' => $this->date_debut_reelle?->format('Y-m-d'),
            'date_fin_reelle' => $this->date_fin_reelle?->format('Y-m-d'),
            'superficie_cultivee' => $this->superficie_cultivee,
            'statut' => $this->statut?->value ?? $this->statut,
        ];
    }
}
