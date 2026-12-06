<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MouvementStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exploitation_id' => $this->exploitation_id,
            'stock_id' => $this->stock_id,
            'campagne_id' => $this->campagne_id,
            'unite_id' => $this->unite_id,
            'user_id' => $this->user_id,
            'type_mouvement' => $this->type_mouvement?->value ?? $this->type_mouvement,
            'quantite' => $this->quantite,
            'date_mouvement' => $this->date_mouvement,
            'motif' => $this->motif,
        ];
    }
}
