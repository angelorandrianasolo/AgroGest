<?php

namespace App\Http\Controllers\Web;

use App\Enums\TypeOperationFinanciere;
use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\OperationFinanciere;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estGestionnaire($exploitation->id), 403);
        $operations = OperationFinanciere::where('exploitation_id', $exploitation->id)->with(['campagne','user'])->latest('date_operation')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $recettes = (float) $operations->where('type', TypeOperationFinanciere::Recette)->sum('montant');
        $depenses = (float) $operations->where('type', TypeOperationFinanciere::Depense)->sum('montant');
        return view('finances.index', compact('exploitation','operations','campagnes','recettes','depenses'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['nullable','integer','exists:campagnes,id'],
            'type' => ['required','in:recette,depense'],
            'categorie' => ['nullable','string','max:80'],
            'montant' => ['required','numeric','min:0.01'],
            'date_operation' => ['required','date'],
            'description' => ['nullable','string'],
        ]);
        if (!empty($data['campagne_id'])) {
            Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        }
        OperationFinanciere::create($data + [
            'exploitation_id' => $exploitation->id,
            'user_id' => $request->user()->id,
        ]);
        return back()->with('success', 'Opération financière enregistrée.');
    }
}
