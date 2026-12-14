<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // contrôlé dans le contrôleur (tenant + rôle)
    }

    public function rules(): array
    {
        return [
            'campagne_id' => ['nullable', 'integer', 'exists:campagnes,id'],
            'recolte_id' => ['nullable', 'integer', 'exists:recoltes,id'],
            'lot_recolte_id' => ['nullable', 'integer', 'exists:lots_recoltes,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'numero_document' => ['nullable', 'string', 'max:60'],
            'type_document' => ['required', 'in:vente,bon_livraison,facture'],
            'date_vente' => ['required', 'date'],
            'produit' => ['required', 'string', 'max:150'],
            'quantite' => ['required', 'numeric', 'min:0.001'],
            'unite_id' => ['required', 'integer', 'exists:unites_mesure,id'],
            'prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'montant_total' => ['nullable', 'numeric', 'min:0'],
            'statut' => ['required', 'in:brouillon,confirmee,livree,payee,annulee'],
            'mode_paiement' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'enregistrer_recette' => ['nullable', 'boolean'],
        ];
    }
}
