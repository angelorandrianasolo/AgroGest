<?php

namespace App\Http\Controllers\Web;

use App\Enums\TypeOperationFinanciere;
use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\OperationFinanciere;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Services\CacheService;

class FinanceController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estGestionnaire($exploitation->id), 403);
        $base = OperationFinanciere::where('exploitation_id', $exploitation->id);
        $recettes = (float) (clone $base)->where('type', TypeOperationFinanciere::Recette)->sum('montant');
        $depenses = (float) (clone $base)->where('type', TypeOperationFinanciere::Depense)->sum('montant');
        $oq = (clone $base)->with(['campagne','user'])->latest('date_operation');
        if ($request->filled('type')) $oq->where('type', $request->string('type'));
        if ($request->filled('q')) { $term=$request->string('q'); $oq->where(function($qq) use ($term){ $qq->where('categorie','like',"%$term%")->orWhere('description','like',"%$term%"); }); }
        $operations = $oq->paginate(20)->withQueryString();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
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
        $op = OperationFinanciere::create($data + [
            'exploitation_id' => $exploitation->id,
            'user_id' => $request->user()->id,
        ]);
        AuditService::log('finance.creation', $op, null, $op->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Opération financière enregistrée.');
    }


    public function update(Request $request, Exploitation $exploitation, OperationFinanciere $operation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($operation->exploitation_id === $exploitation->id, 404);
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
        $before = $operation->toArray();
        $operation->update($data);
        \App\Services\AuditService::log('finance.modification', $operation, $before, $operation->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Opération financière mise à jour.');
    }

}
