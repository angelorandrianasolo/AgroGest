<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\ObservationCampagne;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Services\CacheService;

class ObservationController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $q = ObservationCampagne::where('exploitation_id', $exploitation->id)->with(['campagne', 'user']);
        $campagnesQ = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom');
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $ids = $user->campagnesAffectees()->wherePivot('actif', true)->pluck('campagnes.id');
            $q->whereIn('campagne_id', $ids);
            $campagnesQ->whereIn('id', $ids);
        }
        if ($request->filled('q')) { $term=$request->string('q'); $q->where(function($qq) use ($term){ $qq->where('description','like',"%$term%")->orWhere('gravite','like',"%$term%"); }); }
        $sort = in_array($request->string('sort')->toString(), ['date_observation','created_at']) ? $request->string('sort')->toString() : 'date_observation';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $observations = $q->orderBy($sort,$dir)->paginate(15)->withQueryString();
        $campagnes = $campagnesQ->get();
        return view('observations.index', compact('exploitation', 'observations', 'campagnes'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required', 'integer', 'exists:campagnes,id'],
            'date_observation' => ['required', 'date'],
            'gravite' => ['nullable', 'string', 'max:20'],
            'description' => ['required', 'string'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($campagne->id, 'peut_enregistrer_activites'), 403, 'Affectation ou permission manquante sur cette campagne.');
        }
        $observation = ObservationCampagne::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'user_id' => $user->id,
            'date_observation' => $data['date_observation'],
            'gravite' => $data['gravite'] ?? null,
            'description' => $data['description'],
        ]);
        AuditService::log('observation.creation', $observation, null, $observation->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Observation enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, \App\Models\ObservationCampagne $observation)
    {
        abort_unless($observation->exploitation_id === $exploitation->id, 404);
        $user = $request->user();
        if (!($user->is_platform_admin || $user->estGestionnaire($exploitation->id))) {
            abort_unless($observation->user_id === $user->id && $user->peutSurCampagne($observation->campagne_id, 'peut_enregistrer_activites'), 403);
        }
        $data = $request->validate([
            'gravite' => ['nullable','string','max:20'],
            'description' => ['required','string'],
            'date_observation' => ['required','date'],
        ]);
        $before = $observation->toArray();
        $observation->update($data);
        AuditService::log('observation.modification', $observation, $before, $observation->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Observation mise à jour.');
    }
}
