<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecolteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exploitation_id' => $this->exploitation_id,
            'campagne_id' => $this->campagne_id,
            'user_id' => $this->user_id,
            'unite_id' => $this->unite_id,
            'quantite' => $this->quantite,
            'date_recolte' => $this->date_recolte,
            'statut' => $this->statut?->value ?? $this->statut,
            'validee_par' => $this->validee_par,
            'validee_le' => $this->validee_le,
            'motif_rejet' => $this->motif_rejet,
        ];
    }
}
