<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\Parcelle;
use App\Services\CampagneService;
use Illuminate\Http\Request;
use App\Services\CacheService;
use App\Services\AuditService;

class CampagneController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $q = Campagne::where('exploitation_id', $exploitation->id)->with(['parcelle','culture']);
        if ($request->filled('statut')) $q->where('statut', $request->string('statut'));
        if ($request->filled('q')) { $term=$request->string('q'); $q->where('nom','like',"%$term%"); }
        $sort = in_array($request->string('sort')->toString(), ['nom','date_debut_prevue','statut','created_at']) ? $request->string('sort')->toString() : 'created_at';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $campagnes = $q->orderBy($sort, $dir)->paginate(15)->withQueryString();
        $parcelles = Parcelle::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $cultures = Culture::where('actif', true)->orderBy('nom')->get();
        return view('campagnes.index', compact('exploitation', 'campagnes', 'parcelles', 'cultures'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'parcelle_id' => ['required', 'integer', 'exists:parcelles,id'],
            'culture_id' => ['required', 'integer', 'exists:cultures,id'],
            'nom' => ['required', 'string', 'max:150'],
            'variete' => ['nullable', 'string', 'max:120'],
            'date_debut_prevue' => ['required', 'date'],
            'date_fin_prevue' => ['nullable', 'date', 'after_or_equal:date_debut_prevue'],
            'superficie_cultivee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $parcelle = Parcelle::where('id', $data['parcelle_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = 'planifiee';
        $campagne = Campagne::create($data);
        AuditService::log('campagne.creation', $campagne, null, $campagne->toArray(), $exploitation->id);

        CacheService::forgetDashboard();
        return back()->with('success', 'Campagne créée.');
    }

    public function demarrer(Request $request, Exploitation $exploitation, Campagne $campagne, CampagneService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($campagne->exploitation_id === $exploitation->id, 403);
        $service->demarrer($campagne);
        return back()->with('success', 'Campagne démarrée.');
    }

    public function terminer(Request $request, Exploitation $exploitation, Campagne $campagne, CampagneService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($campagne->exploitation_id === $exploitation->id, 403);
        $service->terminer($campagne);
        return back()->with('success', 'Campagne terminée.');
    }


    public function update(Request $request, Exploitation $exploitation, Campagne $campagne)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($campagne->exploitation_id === $exploitation->id, 404);
        if (in_array($campagne->statut?->value ?? $campagne->statut, ['terminee', 'annulee', 'archivee'], true)) {
            return back()->with('error', 'Campagne verrouillée : modification impossible après clôture/annulation.');
        }
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'variete' => ['nullable', 'string', 'max:120'],
            'date_debut_prevue' => ['required', 'date'],
            'date_fin_prevue' => ['nullable', 'date', 'after_or_equal:date_debut_prevue'],
            'superficie_cultivee' => ['nullable', 'numeric', 'min:0'],
        ]);
        $before = $campagne->toArray();
        $campagne->update($data);
        AuditService::log('campagne.modification', $campagne, $before, $campagne->fresh()->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Campagne mise à jour.');
    }

}
