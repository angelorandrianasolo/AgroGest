<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLotRecolteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recolte_id' => ['required', 'integer', 'exists:recoltes,id'],
            'campagne_id' => ['nullable', 'integer', 'exists:campagnes,id'],
            'code_lot' => ['nullable', 'string', 'max:60'],
            'date_conditionnement' => ['nullable', 'date'],
            'quantite' => ['required', 'numeric', 'min:0.001'],
            'unite_id' => ['required', 'integer', 'exists:unites_mesure,id'],
            'calibre' => ['nullable', 'string', 'max:50'],
            'qualite' => ['nullable', 'string', 'max:50'],
            'quantite_ecartee' => ['nullable', 'numeric', 'min:0'],
            'motif_ecart' => ['nullable', 'string', 'max:150'],
            'statut' => ['required', 'in:stocke,expedie,vendu,rejete'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
