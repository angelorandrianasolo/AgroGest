<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\PrevisionRecolte;
use App\Models\UniteMesure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AuditService;

class PrevisionController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $pq = PrevisionRecolte::where('exploitation_id', $exploitation->id)->with(['campagne','unite','user'])->latest('cree_le');
        if ($request->filled('campagne_id')) $pq->where('campagne_id', $request->integer('campagne_id'));
        $previsions = $pq->paginate(20)->withQueryString();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('previsions.index', compact('exploitation','previsions','campagnes','unites'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'quantite_prevue' => ['required','numeric','gt:0'],
            'date_recolte_prevue' => ['required','date'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $prevision = DB::transaction(function () use ($campagne, $data, $request, $exploitation) {
            $derniere = PrevisionRecolte::where('campagne_id', $campagne->id)->lockForUpdate()->latest('numero_version')->first();
            $version = (int) ($derniere?->numero_version ?? 0);
            // gestion de conflit simple: si même quantité/date/unité que la dernière version, on refuse (évite doublon accidentel)
            if ($derniere
                && (float)$derniere->quantite_prevue === (float)$data['quantite_prevue']
                && (int)$derniere->unite_id === (int)$data['unite_id']
                && $derniere->date_recolte_prevue?->format('Y-m-d') === $data['date_recolte_prevue']) {
                throw ValidationException::withMessages(['quantite_prevue' => 'Conflit: une prévision identique existe déjà (dernière version v'.$derniere->numero_version.'). Modifiez les valeurs pour créer une nouvelle version.']);
            }
            $p = PrevisionRecolte::create([
                'exploitation_id' => $exploitation->id,
                'campagne_id' => $campagne->id,
                'unite_id' => $data['unite_id'],
                'user_id' => $request->user()->id,
                'quantite_prevue' => $data['quantite_prevue'],
                'date_recolte_prevue' => $data['date_recolte_prevue'],
                'numero_version' => $version + 1,
                'cree_le' => now(),
            ]);
            AuditService::log('prevision.version_creee', $p, $derniere?->toArray(), $p->toArray(), $exploitation->id);
            return $p;
        });
        return back()->with('success', 'Prévision enregistrée (nouvelle version immuable).');
    }
}
