<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTacheCulturaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campagne_id' => ['nullable', 'integer', 'exists:campagnes,id'],
            'parcelle_id' => ['nullable', 'integer', 'exists:parcelles,id'],
            'responsable_id' => ['nullable', 'integer', 'exists:users,id'],
            'titre' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'max:50'],
            'date_prevue' => ['required', 'date'],
            'date_realisation' => ['nullable', 'date'],
            'statut' => ['required', 'in:planifiee,en_cours,faite,annulee'],
            'priorite' => ['required', 'in:basse,moyenne,haute,urgente'],
            'rappel_le' => ['nullable', 'date'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
