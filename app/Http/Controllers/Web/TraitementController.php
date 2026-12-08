<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Traitement;
use App\Models\UniteMesure;
use App\Services\TraitementService;
use Illuminate\Http\Request;
use App\Services\AuditService;

class TraitementController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $tq = Traitement::where('exploitation_id', $exploitation->id)->with(['campagne','intrant','user','unite']);
        $campagnesQ = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom');
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $ids = $user->campagnesAffectees()->wherePivot('actif', true)->pluck('campagnes.id');
            $tq->whereIn('campagne_id', $ids);
            $campagnesQ->whereIn('id', $ids);
        }
        if ($request->filled('q')) { $term=$request->string('q'); $tq->where(function($qq) use ($term){ $qq->where('produit_snapshot','like',"%$term%")->orWhere('substance_active_snapshot','like',"%$term%"); }); }
        $sort = in_array($request->string('sort')->toString(), ['date_traitement','date_recolte_autorisee','created_at']) ? $request->string('sort')->toString() : 'date_traitement';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $traitements = $tq->orderBy($sort,$dir)->paginate(15)->withQueryString();
        $campagnes = $campagnesQ->get();
        $intrants = Intrant::where('exploitation_id', $exploitation->id)->where('is_phytosanitaire', true)->where('actif', true)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('traitements.index', compact('exploitation','traitements','campagnes','intrants','unites'));
    }

    public function store(Request $request, Exploitation $exploitation, TraitementService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'intrant_id' => ['required','integer','exists:intrants,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'quantite_appliquee' => ['required','numeric','gt:0'],
            'date_traitement' => ['required','date'],
            'photo_preuve' => ['nullable','image','max:4096'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($campagne->id, 'peut_enregistrer_traitements'), 403, 'Affectation ou permission manquante sur cette campagne.');
        }
        $data['exploitation_id'] = $exploitation->id;
        if ($request->hasFile('photo_preuve')) {
            $data['photo_preuve_path'] = $request->file('photo_preuve')->store('traitements', 'public');
        }
        $traitement = $service->enregistrer($data, $user);
        AuditService::log('traitement.creation', $traitement, null, $traitement->toArray(), $exploitation->id);
        return back()->with('success', 'Traitement phytosanitaire enregistré (DAR calculé).');
    }

    public function update(Request $request, Exploitation $exploitation, \App\Models\Traitement $traitement)
    {
        abort_unless($traitement->exploitation_id === $exploitation->id, 404);
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id), 403);
        return back()->with('error', 'Un traitement phytosanitaire est un enregistrement de traçabilité (DAR/snapshot) : il ne peut pas être modifié. Créez un nouveau traitement si nécessaire.');
    }
}
