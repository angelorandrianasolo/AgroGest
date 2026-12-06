<?php

namespace App\Http\Requests;

use App\Enums\TypeMouvementStock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMouvementStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stock_id' => ['required', 'integer', 'exists:stocks,id'],
            'campagne_id' => ['nullable', 'integer', 'exists:campagnes,id'],
            'unite_id' => ['required', 'integer', 'exists:unites_mesure,id'],
            'type_mouvement' => ['required', Rule::in(array_column(TypeMouvementStock::cases(), 'value'))],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'date_mouvement' => ['nullable', 'date'],
            'motif' => ['nullable', 'string', 'max:255'],
        ];
    }
}
