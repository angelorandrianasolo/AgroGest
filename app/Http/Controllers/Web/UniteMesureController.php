<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\UniteMesure;
use Illuminate\Http\Request;
use App\Services\AuditService;

class UniteMesureController extends Controller
{
    public function index(Request $request)
    {
        $q = UniteMesure::query()->with('reference')->orderBy('categorie')->orderBy('nom');
        if ($request->filled('q')) {
            $term = $request->string('q');
            $q->where(fn($qq) => $qq->where('nom','like',"%$term%")->orWhere('symbole','like',"%$term%")->orWhere('categorie','like',"%$term%"));
        }
        $sort = in_array($request->string('sort')->toString(), ['nom','categorie','symbole','created_at']) ? $request->string('sort')->toString() : 'categorie';
        $dir = $request->string('dir')->toString() === 'desc' ? 'desc' : 'asc';
        $unites = $q->orderBy($sort,$dir)->paginate(20)->withQueryString();
        $references = UniteMesure::orderBy('nom')->get();
        return view('unites.index', compact('unites','references'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->exploitationMembres()->where('role','gestionnaire')->where('statut','actif')->exists(), 403);
        $data = $request->validate([
            'nom' => ['required','string','max:80'],
            'symbole' => ['required','string','max:20','unique:unites_mesure,symbole'],
            'categorie' => ['required','string','max:20'],
            'unite_reference_id' => ['nullable','integer','exists:unites_mesure,id'],
            'facteur_conversion' => ['required','numeric','gt:0'],
        ]);
        $unite = UniteMesure::create($data);
        AuditService::log('unite.creation', $unite, null, $unite->toArray(), null);
        return back()->with('success', 'Unité créée.');
    }

    public function update(Request $request, \App\Models\UniteMesure $unite)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->exploitationMembres()->where('role','gestionnaire')->where('statut','actif')->exists(), 403);
        $data = $request->validate([
            'nom' => ['required','string','max:80'],
            'symbole' => ['required','string','max:20','unique:unites_mesure,symbole,'.$unite->id],
            'categorie' => ['required','string','max:20'],
            'unite_reference_id' => ['nullable','integer','exists:unites_mesure,id'],
            'facteur_conversion' => ['required','numeric','gt:0'],
        ]);
        $before = $unite->toArray();
        $unite->update($data);
        AuditService::log('unite.modification', $unite, $before, $unite->toArray(), null);
        return back()->with('success', 'Unité mise à jour.');
    }
}
