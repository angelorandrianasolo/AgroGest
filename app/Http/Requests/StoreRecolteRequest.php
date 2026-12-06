<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecolteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campagne_id' => ['required', 'integer', 'exists:campagnes,id'],
            'unite_id' => ['required', 'integer', 'exists:unites_mesure,id'],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'date_recolte' => ['required', 'date'],
        ];
    }
}
