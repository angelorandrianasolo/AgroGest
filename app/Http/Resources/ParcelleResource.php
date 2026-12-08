<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcelleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exploitation_id' => $this->exploitation_id,
            'code' => $this->code,
            'nom' => $this->nom,
            'type_unite' => $this->type_unite,
            'superficie' => $this->superficie,
            'localisation' => $this->localisation,
            'statut' => $this->statut,
        ];
    }
}
