<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CampagneResource;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Http\Request;

class CampagneController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estMembreActif($exploitation->id) || $request->user()->is_platform_admin, 403);
        $q = Campagne::where('exploitation_id', $exploitation->id)->with(['parcelle','culture']);
        if ($request->filled('statut')) $q->where('statut', $request->string('statut'));
        return CampagneResource::collection($q->latest()->paginate(20));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'parcelle_id' => ['required','integer','exists:parcelles,id'],
            'culture_id' => ['required','integer','exists:cultures,id'],
            'nom' => ['required','string','max:150'],
            'variete' => ['nullable','string','max:120'],
            'date_debut_prevue' => ['required','date'],
            'date_fin_prevue' => ['nullable','date','after_or_equal:date_debut_prevue'],
            'superficie_cultivee' => ['nullable','numeric','min:0'],
        ]);
        Parcelle::where('id', $data['parcelle_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = 'planifiee';
        $data['cree_par'] = $request->user()->id;
        $campagne = Campagne::create($data);
        \App\Services\AuditService::log('campagne.creation', $campagne, null, $campagne->toArray(), $exploitation->id);
        \App\Services\CacheService::forgetDashboard();
        return (new CampagneResource($campagne))->response()->setStatusCode(201);
    }

    public function update(Request $request, Exploitation $exploitation, Campagne $campagne)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        abort_unless($campagne->exploitation_id === $exploitation->id, 404);
        if (in_array($campagne->statut?->value ?? $campagne->statut, ['terminee','annulee','archivee'], true)) {
            return response()->json(['message' => 'Campagne verrouillée.'], 422);
        }
        $data = $request->validate([
            'nom' => ['required','string','max:150'],
            'variete' => ['nullable','string','max:120'],
            'date_debut_prevue' => ['required','date'],
            'date_fin_prevue' => ['nullable','date','after_or_equal:date_debut_prevue'],
            'superficie_cultivee' => ['nullable','numeric','min:0'],
        ]);
        $before = $campagne->toArray();
        $campagne->update($data);
        \App\Services\AuditService::log('campagne.modification', $campagne, $before, $campagne->toArray(), $exploitation->id);
        \App\Services\CacheService::forgetDashboard();
        return (new CampagneResource($campagne->fresh(['parcelle','culture'])))->response();
    }
}
